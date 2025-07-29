<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Tache;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TachesExport;
use App\Exports\RapportExport;
use App\Exports\TacheDetailExport;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    /**
     * Dashboard administrateur avec statistiques globales
     */
    public function dashboard()
    {
        // Statistiques générales
        $stats = [
            'users_total' => User::count(),
            'users_actifs' => User::where('is_active', true)->count(),
            'users_today' => User::whereDate('created_at', today())->count(),
            'taches_total' => Tache::count(),
            'taches_terminees' => Tache::where('statut', 'Final')->count(),
            'taches_en_cours' => Tache::where('statut', 'En cours')->count(),
            'taches_en_retard' => Tache::enRetard()->count(),
            'notifications_non_lues' => Notification::where('lu', false)->count()
        ];

        // Graphiques - Répartition des tâches par statut
        $tachesParStatut = Tache::select('statut', DB::raw('count(*) as total'))
            ->groupBy('statut')
            ->get();

        // Utilisateurs les plus actifs (créateurs de tâches)
        $utilisateursActifs = User::withCount(['tachesCreees', 'tachesAssignees'])
            ->orderBy('taches_creees_count', 'desc')
            ->limit(10)
            ->get();

        // Tâches récentes
        $tachesRecentes = Tache::with(['createur', 'assignee'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Évolution mensuelle des tâches
        $evolutionTaches = Tache::select(
                DB::raw('DATE_FORMAT(created_at, "%Y-%m") as mois'),
                DB::raw('count(*) as total')
            )
            ->groupBy('mois')
            ->orderBy('mois', 'desc')
            ->limit(12)
            ->get();

        return view('admin.dashboard', compact(
            'stats', 
            'tachesParStatut', 
            'utilisateursActifs', 
            'tachesRecentes', 
            'evolutionTaches'
        ));
    }

    /**
     * Gestion des utilisateurs
     */
    public function users(Request $request)
    {
        $query = User::withCount(['tachesCreees', 'tachesAssignees', 'notifications']);

        // Filtres
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $users = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('admin.users.index', compact('users'));
    }

    /**
     * Voir le profil détaillé d'un utilisateur
     */
    public function showUser(User $user)
    {
        $user->load([
            'tachesCreees.assignee',
            'tachesAssignees.createur',
            'notifications' => function($query) {
                $query->orderBy('created_at', 'desc')->limit(20);
            }
        ]);

        // Statistiques de l'utilisateur
        $userStats = [
            'taches_creees_total' => $user->tachesCreees->count(),
            'taches_assignees_total' => $user->tachesAssignees->count(),
            'taches_terminees' => $user->tachesAssignees->where('statut', 'Final')->count(),
            'taux_completion' => $user->tachesAssignees->count() > 0 
                ? round(($user->tachesAssignees->where('statut', 'Final')->count() / $user->tachesAssignees->count()) * 100, 2)
                : 0,
            'notifications_non_lues' => $user->notifications->where('lu', false)->count()
        ];

        return view('admin.users.show', compact('user', 'userStats'));
    }

    /**
     * Activer/Désactiver un utilisateur
     */
    public function toggleUserStatus(User $user)
    {
        $user->update(['is_active' => !$user->is_active]);

        $message = $user->is_active ? 'Utilisateur activé' : 'Utilisateur désactivé';
        
        return back()->with('success', $message);
    }

    /**
     * Promouvoir/Rétrograder un utilisateur
     */
    public function toggleUserRole(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Vous ne pouvez pas modifier votre propre rôle');
        }

        $newRole = $user->role === 'admin' ? 'user' : 'admin';
        $user->update(['role' => $newRole]);

        $message = $newRole === 'admin' ? 'Utilisateur promu administrateur' : 'Utilisateur rétrogradé en utilisateur standard';
        
        return back()->with('success', $message);
    }

    /**
     * Vue globale des tâches - ACCÈS COMPLET ADMIN (LECTURE SEULE)
     */
    public function taches(Request $request)
    {
        // ADMIN A ACCÈS À TOUTES LES TÂCHES AVEC TOUTES LES RELATIONS (LECTURE SEULE)
        $query = Tache::with([
            'createur', 
            'assignee', 
            'equipe.user',
            'documents.uploadedBy',
            'ressources.demandePar',
            'ressources.fourniPar',
            'commentaires.user'
        ]);

        // Filtres
        if ($request->filled('search')) {
            $query->where(function($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->search . '%')
                  ->orWhere('desc', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('assignee')) {
            $query->where('assigned_to', $request->assignee);
        }

        if ($request->filled('date_debut')) {
            $query->whereDate('date_debut', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('date_fin', '<=', $request->date_fin);
        }

        // Export Excel
        if ($request->has('export') && $request->export === 'excel') {
            return Excel::download(new TachesExport($query->get()), 'taches_' . date('Y-m-d') . '.xlsx');
        }

        $taches = $query->orderBy('created_at', 'desc')->paginate(20);

        // Données pour les filtres
        $assignees = User::whereHas('tachesAssignees')->get(['id', 'nom']);

        return view('admin.taches.index', compact('taches', 'assignees'));
    }

    /**
     * Voir les détails d'une tâche (vue admin) - ACCÈS COMPLET LECTURE SEULE
     */
    public function showTache(Tache $tache)
    {
        // ADMIN VOIT ABSOLUMENT TOUT MAIS EN LECTURE SEULE
        $tache->load([
            'createur',
            'assignee',
            'documents.uploadedBy',
            'ressources.demandePar',
            'ressources.fourniPar',
            'equipe.user',
            'commentaires.user'
        ]);

        return view('admin.taches.show', compact('tache'));
    }

    /**
     * Export Excel d'une tâche individuelle
     */
    public function exportTacheDetail(Tache $tache)
    {
        // ADMIN VOIT ABSOLUMENT TOUT - charger toutes les relations
        $tache->load([
            'createur',
            'assignee',
            'documents.uploadedBy',
            'ressources.demandePar',
            'ressources.fourniPar',
            'equipe.user',
            'commentaires.user'
        ]);

        $fileName = 'tache_' . $tache->id . '_' . str_replace(' ', '_', $tache->nom) . '_' . date('Y-m-d') . '.xlsx';
        
        return Excel::download(new TacheDetailExport($tache), $fileName);
    }

    /**
     * FONCTION SUPPRIMÉE - L'admin ne peut plus forcer le changement de statut
     * 
     * public function forceUpdateTacheStatut(Request $request, Tache $tache)
     * {
     *     // Cette fonction a été supprimée pour empêcher l'admin de modifier les statuts
     *     return back()->with('error', 'Les administrateurs ne peuvent pas modifier le statut des tâches');
     * }
     */

    /**
     * Créer un nouvel utilisateur
     */
    public function createUser(Request $request)
    {
        $request->validate([
            'nom' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:user,admin'
        ]);

        User::create([
            'nom' => $request->nom,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'is_active' => true
        ]);

        return back()->with('success', 'Utilisateur créé avec succès');
    }

    /**
     * Supprimer un utilisateur (soft delete recommandé)
     */
    public function deleteUser(User $user, Request $request)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Vous ne pouvez pas supprimer votre propre compte');
        }

        // Vérifier s'il a des tâches en cours
        $tachesEnCours = $user->tachesAssignees()->whereNotIn('statut', ['Final'])->count();
        
        if ($tachesEnCours > 0 && !$request->has('force')) {
            return back()->with('warning', 
                "Cet utilisateur a {$tachesEnCours} tâche(s) en cours. Confirmez la suppression si vous souhaitez continuer."
            );
        }

        // Désactiver l'utilisateur au lieu de le supprimer
        $user->update(['is_active' => false]);

        return back()->with('success', 'Utilisateur désactivé avec succès');
    }

    /**
     * Rapport d'activité avec FILTRAGE PAR DATE FONCTIONNEL
     */
    public function rapport(Request $request)
    {
        $periode = $request->get('periode', 30); // 30 jours par défaut
        
        // CORRECTION : Gérer les filtres de date personnalisés
        if ($request->filled('date_debut') && $request->filled('date_fin')) {
            $dateDebut = Carbon::parse($request->date_debut);
            $dateFin = Carbon::parse($request->date_fin);
            $periode = $dateDebut->diffInDays($dateFin);
        } else {
            $dateDebut = Carbon::now()->subDays($periode);
            $dateFin = Carbon::now();
        }

        $data = [
            'periode' => $periode,
            'date_debut' => $dateDebut->format('Y-m-d'),
            'date_fin' => $dateFin->format('Y-m-d'),
            'nouveaux_utilisateurs' => User::whereBetween('created_at', [$dateDebut, $dateFin])->count(),
            'nouvelles_taches' => Tache::whereBetween('created_at', [$dateDebut, $dateFin])->count(),
            'taches_terminees' => Tache::where('statut', 'Final')
                ->whereBetween('updated_at', [$dateDebut, $dateFin])->count(),
            'utilisateurs_actifs' => User::whereHas('tachesCreees', function($q) use ($dateDebut, $dateFin) {
                $q->whereBetween('created_at', [$dateDebut, $dateFin]);
            })->orWhereHas('tachesAssignees', function($q) use ($dateDebut, $dateFin) {
                $q->whereBetween('updated_at', [$dateDebut, $dateFin]);
            })->count(),
            'taches_en_retard' => Tache::enRetard()->count(),
            // DONNÉES POUR GRAPHIQUE D'ÉVOLUTION DES TÂCHES
            'evolution_taches' => $this->getEvolutionTaches($dateDebut, $dateFin)
        ];

        // Export Excel du rapport
        if ($request->has('export') && $request->export === 'excel') {
            return Excel::download(new RapportExport($data), 'rapport_activite_' . date('Y-m-d') . '.xlsx');
        }

        return view('admin.rapport', compact('data'));
    }

    /**
     * Obtenir les données d'évolution des tâches pour le graphique
     */
    private function getEvolutionTaches($dateDebut, $dateFin)
    {
        $evolution = [];
        $currentDate = $dateDebut->copy();

        while ($currentDate <= $dateFin) {
            $tachesCreees = Tache::whereDate('created_at', $currentDate)->count();
            $tachesTerminees = Tache::where('statut', 'Final')
                ->whereDate('updated_at', $currentDate)->count();
            
            $evolution[] = [
                'date' => $currentDate->format('Y-m-d'),
                'date_formatee' => $currentDate->format('d/m'),
                'taches_creees' => $tachesCreees,
                'taches_terminees' => $tachesTerminees
            ];
            
            $currentDate->addDay();
        }

        return $evolution;
    }

    /**
     * API pour récupérer les documents d'une tâche (accès admin - LECTURE SEULE)
     */
    public function getTacheDocuments(Tache $tache)
    {
        $documents = $tache->documents->map(function($document) {
            return [
                'id' => $document->id,
                'nom_original' => $document->nom_original ?? $document->nom_fichier,
                'extension' => strtoupper(pathinfo($document->nom_original ?? $document->nom_fichier, PATHINFO_EXTENSION)),
                'taille_formatee' => number_format(($document->taille_fichier ?? $document->taille ?? 0) / 1024, 2) . ' KB',
                'uploaded_by' => $document->uploadedBy->nom ?? 'Inconnu',
                'date' => $document->created_at->format('d/m/Y H:i'),
                'download_url' => route('documents.download', $document)
            ];
        });

        return response()->json(['documents' => $documents]);
    }

    /**
     * API pour récupérer les commentaires d'une tâche (accès admin - LECTURE SEULE)
     */
    public function getTacheCommentaires(Tache $tache)
    {
        $commentaires = $tache->commentaires->map(function($commentaire) {
            return [
                'id' => $commentaire->id,
                'contenu' => $commentaire->commentaire ?? $commentaire->contenu,
                'user_nom' => $commentaire->user->nom,
                'user_initial' => strtoupper(substr($commentaire->user->nom, 0, 1)),
                'date' => $commentaire->created_at->diffForHumans()
            ];
        });

        return response()->json(['commentaires' => $commentaires]);
    }

    /**
     * API pour récupérer les ressources d'une tâche (accès admin - LECTURE SEULE)
     */
    public function getTacheRessources(Tache $tache)
    {
        $ressources = $tache->ressources->map(function($ressource) {
            $statutColor = match($ressource->statut) {
                'demandé' => 'secondary',
                'Accepté' => 'success',
                'Refusé' => 'danger',
                'Fourni' => 'primary',
                default => 'secondary'
            };

            return [
                'id' => $ressource->id,
                'nom_ressource' => $ressource->nom_ressource,
                'description' => $ressource->description,
                'type_ressource' => ucfirst($ressource->type_ressource),
                'demande_par' => $ressource->demandePar->nom ?? 'Inconnu',
                'statut' => $ressource->statut,
                'statut_color' => $statutColor,
                'date_demande' => $ressource->created_at->format('d/m/Y H:i'),
                'priorite' => $ressource->priorite ?? 'normale'
            ];
        });

        return response()->json(['ressources' => $ressources]);
    }

    /**
     * Gestion des spécialités/départements (extension future)
     */
    public function specialites()
    {
        // Pour une évolution future : gestion des départements, équipes, etc.
        return view('admin.specialites.index');
    }
}