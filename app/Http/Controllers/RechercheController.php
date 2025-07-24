<?php

namespace App\Http\Controllers;

use App\Models\Tache;
use App\Models\TacheDocument;
use App\Models\TacheRessource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RechercheController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $query = $request->get('q');
        $type = $request->get('type', 'all'); // all, taches, documents, ressources, membres
        $statut = $request->get('statut');
        $user = Auth::user();

        $resultats = [
            'taches' => collect(),
            'documents' => collect(),
            'ressources' => collect(),
            'membres' => collect()
        ];

        $stats = [
            'total' => 0,
            'taches' => 0,
            'documents' => 0,
            'ressources' => 0,
            'membres' => 0
        ];

        if ($query && strlen($query) >= 2) {
            // Recherche dans les tâches
            if ($type === 'all' || $type === 'taches') {
                $resultats['taches'] = $this->rechercherTaches($query, $statut, $user);
                $stats['taches'] = $resultats['taches']->count();
            }

            // Recherche dans les documents
            if ($type === 'all' || $type === 'documents') {
                $resultats['documents'] = $this->rechercherDocuments($query, $user);
                $stats['documents'] = $resultats['documents']->count();
            }

            // Recherche dans les ressources
            if ($type === 'all' || $type === 'ressources') {
                $resultats['ressources'] = $this->rechercherRessources($query, $user);
                $stats['ressources'] = $resultats['ressources']->count();
            }

            // Recherche dans les membres
            if ($type === 'all' || $type === 'membres') {
                $resultats['membres'] = $this->rechercherMembres($query, $user);
                $stats['membres'] = $resultats['membres']->count();
            }

            $stats['total'] = $stats['taches'] + $stats['documents'] + $stats['ressources'] + $stats['membres'];
        }

        return view('recherche.index', compact('resultats', 'stats', 'query', 'type', 'statut'));
    }

    private function rechercherTaches($query, $statut, $user)
    {
        $tachesQuery = Tache::with(['createur', 'assignee', 'documents', 'equipe.user'])
            ->where(function ($q) use ($user) {
                $q->where('id_user', $user->id)
                  ->orWhere('assigned_to', $user->id)
                  ->orWhereHas('equipe', function ($eq) use ($user) {
                      $eq->where('user_id', $user->id);
                  });
            })
            ->where(function ($q) use ($query) {
                $q->where('nom', 'LIKE', "%{$query}%")
                  ->orWhere('desc', 'LIKE', "%{$query}%");
            });

        if ($statut) {
            $tachesQuery->where('statut', $statut);
        }

        return $tachesQuery->orderBy('updated_at', 'desc')->get();
    }

    private function rechercherDocuments($query, $user)
    {
        return TacheDocument::with(['tache', 'uploadedBy'])
            ->whereHas('tache', function ($q) use ($user) {
                $q->where('id_user', $user->id)
                  ->orWhere('assigned_to', $user->id)
                  ->orWhereHas('equipe', function ($eq) use ($user) {
                      $eq->where('user_id', $user->id);
                  });
            })
            ->where('nom_fichier', 'LIKE', "%{$query}%")
            ->orderBy('created_at', 'desc')
            ->get();
    }

    private function rechercherRessources($query, $user)
    {
        return TacheRessource::with(['tache', 'demandePar', 'fourniPar'])
            ->whereHas('tache', function ($q) use ($user) {
                $q->where('id_user', $user->id)
                  ->orWhere('assigned_to', $user->id)
                  ->orWhereHas('equipe', function ($eq) use ($user) {
                      $eq->where('user_id', $user->id);
                  });
            })
            ->where(function ($q) use ($query) {
                $q->where('nom_ressource', 'LIKE', "%{$query}%")
                  ->orWhere('description', 'LIKE', "%{$query}%")
                  ->orWhere('type_ressource', 'LIKE', "%{$query}%");
            })
            ->orderBy('created_at', 'desc')
            ->get();
    }

    private function rechercherMembres($query, $user)
    {
        // Récupérer les IDs des tâches où l'utilisateur est impliqué
        $tachesIds = Tache::where('id_user', $user->id)
            ->orWhere('assigned_to', $user->id)
            ->orWhereHas('equipe', function ($eq) use ($user) {
                $eq->where('user_id', $user->id);
            })
            ->pluck('id');

        // Chercher les utilisateurs qui collaborent sur ces tâches
        $membresIds = collect();
        
        // Créateurs et assignés
        $membresIds = $membresIds->merge(
            Tache::whereIn('id', $tachesIds)->pluck('id_user')
        )->merge(
            Tache::whereIn('id', $tachesIds)->pluck('assigned_to')
        );

        // Membres d'équipe
        $membresIds = $membresIds->merge(
            DB::table('tache_equipe')
                ->whereIn('tache_id', $tachesIds)
                ->pluck('user_id')
        );

        $membres = User::whereIn('id', $membresIds->unique())
            ->where('id', '!=', $user->id) // Exclure l'utilisateur actuel
            ->where('nom', 'LIKE', "%{$query}%")
            ->orderBy('nom')
            ->get();

        // Pour chaque membre, récupérer les tâches partagées avec l'utilisateur actuel
        foreach ($membres as $membre) {
            $tachesPartagees = collect();
            
            // Tâches où l'utilisateur actuel est créateur et le membre est assigné
            $tachesPartagees = $tachesPartagees->merge(
                Tache::where('id_user', $user->id)
                    ->where('assigned_to', $membre->id)
                    ->get(['id', 'nom', 'statut'])
            );
            
            // Tâches où l'utilisateur actuel est assigné et le membre est créateur
            $tachesPartagees = $tachesPartagees->merge(
                Tache::where('id_user', $membre->id)
                    ->where('assigned_to', $user->id)
                    ->get(['id', 'nom', 'statut'])
            );
            
            // Tâches où les deux sont dans la même équipe
            $tachesEquipePartagees = Tache::whereHas('equipe', function ($eq) use ($user) {
                    $eq->where('user_id', $user->id);
                })
                ->whereHas('equipe', function ($eq) use ($membre) {
                    $eq->where('user_id', $membre->id);
                })
                ->get(['id', 'nom', 'statut']);
            
            $tachesPartagees = $tachesPartagees->merge($tachesEquipePartagees);
            
            // Tâches créées par l'utilisateur actuel où le membre est dans l'équipe
            $tachesCreerParUser = Tache::where('id_user', $user->id)
                ->whereHas('equipe', function ($eq) use ($membre) {
                    $eq->where('user_id', $membre->id);
                })
                ->get(['id', 'nom', 'statut']);
            
            $tachesPartagees = $tachesPartagees->merge($tachesCreerParUser);
            
            // Tâches créées par le membre où l'utilisateur actuel est dans l'équipe
            $tachesCreerParMembre = Tache::where('id_user', $membre->id)
                ->whereHas('equipe', function ($eq) use ($user) {
                    $eq->where('user_id', $user->id);
                })
                ->get(['id', 'nom', 'statut']);
            
            $tachesPartagees = $tachesPartagees->merge($tachesCreerParMembre);
            
            // Supprimer les doublons et limiter à 3 tâches
            $tachesPartagees = $tachesPartagees->unique('id')->take(3);
            
            // Ajouter les tâches partagées au membre
            $membre->taches_partagees = $tachesPartagees;
        }

        return $membres;
    }

    public function suggestions(Request $request)
    {
        try {
            $query = $request->input('q');
            $user = Auth::user();

            if (!$query || strlen($query) < 2) {
                return response()->json([]);
            }

            $suggestions = [];

            // Suggestions de tâches
            $taches = Tache::where(function ($q) use ($user) {
                    $q->where('id_user', $user->id)
                      ->orWhere('assigned_to', $user->id)
                      ->orWhereHas('equipe', function ($eq) use ($user) {
                          $eq->where('user_id', $user->id);
                      });
                })
                ->where('nom', 'LIKE', "%{$query}%")
                ->limit(5)
                ->get(['id', 'nom', 'statut']);

            foreach ($taches as $tache) {
                $suggestions[] = [
                    'type' => 'tache',
                    'id' => $tache->id,
                    'text' => $tache->nom,
                    'statut' => $tache->statut,
                    'url' => route('taches.show', $tache)
                ];
            }

            // Suggestions de documents
            $documents = TacheDocument::with(['tache'])
                ->whereHas('tache', function ($q) use ($user) {
                    $q->where('id_user', $user->id)
                      ->orWhere('assigned_to', $user->id)
                      ->orWhereHas('equipe', function ($eq) use ($user) {
                          $eq->where('user_id', $user->id);
                      });
                })
                ->where('nom_fichier', 'LIKE', "%{$query}%")
                ->limit(3)
                ->get(['id', 'nom_fichier', 'tache_id']);

            foreach ($documents as $document) {
                $suggestions[] = [
                    'type' => 'document',
                    'id' => $document->id,
                    'text' => $document->nom_fichier,
                    'statut' => null,
                    'url' => route('taches.show', $document->tache_id)
                ];
            }

            // Suggestions de ressources
            $ressources = TacheRessource::with(['tache'])
                ->whereHas('tache', function ($q) use ($user) {
                    $q->where('id_user', $user->id)
                      ->orWhere('assigned_to', $user->id)
                      ->orWhereHas('equipe', function ($eq) use ($user) {
                          $eq->where('user_id', $user->id);
                      });
                })
                ->where('nom_ressource', 'LIKE', "%{$query}%")
                ->limit(3)
                ->get(['id', 'nom_ressource', 'tache_id']);

            foreach ($ressources as $ressource) {
                $suggestions[] = [
                    'type' => 'ressource',
                    'id' => $ressource->id,
                    'text' => $ressource->nom_ressource,
                    'statut' => null,
                    'url' => route('taches.show', $ressource->tache_id)
                ];
            }

            return response()->json($suggestions);

        } catch (\Exception $e) {
            Log::error('Erreur dans suggestions: ' . $e->getMessage());
            return response()->json(['error' => 'Erreur lors de la recherche'], 500);
        }
    }
}