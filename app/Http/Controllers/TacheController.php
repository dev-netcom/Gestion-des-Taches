<?php

namespace App\Http\Controllers;

use App\Models\Tache;
use Symfony\Component\HttpFoundation\Response;
use App\Models\TacheCommentaire;
use App\Models\User;
use App\Models\TacheDocument;
use App\Models\TacheEquipe;
use App\Models\TacheRessource;
use App\Models\TacheRessourceDisponible;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Mail\NotificationMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class TacheController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $tachesCreees = $user->tachesCreees()->with(['assignee', 'documents', 'equipe.user', 'ressources'])->get();
        $tachesAssignees = $user->tachesAssignees()->with(['createur', 'documents', 'equipe.user', 'ressources'])->get();
        $tachesEnEquipe = $user->tachesEnEquipe()->with(['createur', 'assignee', 'documents', 'equipe.user', 'ressources'])->get();

        $tachesCreesGroupees = $tachesCreees->groupBy('statut');
        $tachesAssigneesGroupees = $tachesAssignees->groupBy('statut');
        $tachesEnEquipeGroupees = $tachesEnEquipe->groupBy('statut');

        $statuts = ['A faire', 'En cours', 'En revision', 'Final'];

        return view('dashboard', compact('tachesCreesGroupees', 'tachesAssigneesGroupees', 'tachesEnEquipeGroupees', 'statuts'));
    }

    public function create()
    {
        $users = User::all();
        return view('taches.create', compact('users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nom' => 'required|string|max:255',
            'desc' => 'required|string',
            'assigned_to' => 'required|exists:users,id',
            // Retirer la validation du statut car il sera forcé à "A faire"
            'date_debut' => 'nullable|date|after_or_equal:today',
            'duree_prevue_jours' => 'nullable|integer|min:1|max:365',
            'documents.*' => 'file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png,gif'
        ]);

        // Calculer la date de fin basée sur la durée prévue et le statut
        $dateFin = null;
        if ($request->date_debut && $request->duree_prevue_jours) {
            $dateFin = $this->calculerDateFin($request->date_debut, $request->duree_prevue_jours, 'A faire');
        }

        $tache = Tache::create([
            'nom' => $request->nom,
            'desc' => $request->desc,
            'id_user' => Auth::id(),
            'assigned_to' => $request->assigned_to,
            'statut' => 'A faire', // Forcer le statut à "A faire"
            'date_debut' => $request->date_debut,
            'date_fin' => $dateFin,
            'duree_prevue_jours' => $request->duree_prevue_jours
        ]);

        // Notification à l'assigné
        $this->creerNotification(
            $request->assigned_to,
            'tache_assignee',
            "Nouvelle tâche assignée : " . $tache->nom,
            route('taches.show', $tache)
        );

        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->store('taches_documents', 'public');

                TacheDocument::create([
                    'tache_id' => $tache->id,
                    'nom_fichier' => $fileName,
                    'chemin_fichier' => $filePath,
                    'type_fichier' => $file->getMimeType(),
                    'taille_fichier' => $file->getSize(),
                    'uploaded_by' => Auth::id()
                ]);
            }
        }

        return redirect()->route('dashboard')->with('success', 'Tâche créée avec succès!');
    }

    public function show(Tache $tache)
    {
        // Vérifier les permissions d'accès
        if (!$this->peutVoirTache($tache)) {
            return redirect()->route('dashboard')->with('error', 'Accès non autorisé');
        }

        // Charger toutes les relations nécessaires
        $tache->load([
            'createur',
            'assignee',
            'documents.uploadedBy',
            'ressources.demandePar',
            'ressources.fourniPar',
            'equipe.user',
            'commentaires.user'
        ]);

        // Récupérer tous les utilisateurs pour le formulaire d'ajout à l'équipe
        $users = User::whereNotIn('id', [$tache->id_user, $tache->assigned_to])
            ->whereNotIn('id', $tache->equipe->pluck('user_id'))
            ->get();

        return view('taches.show', compact('tache', 'users'));
    }

    public function edit(Tache $tache)
    {
        if ($tache->id_user != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Vous n\'êtes pas autorisé à modifier cette tâche.');
        }

        $users = User::all();
        return view('taches.edit', compact('tache', 'users'));
    }

    public function update(Request $request, Tache $tache)
    {
        if ($tache->id_user != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Vous n\'êtes pas autorisé à modifier cette tâche.');
        }

        $request->validate([
            'nom' => 'required|string|max:255',
            'desc' => 'required|string',
            'assigned_to' => 'required|exists:users,id',
            'statut' => 'required|in:A faire,En cours,En revision,Final',
            'date_debut' => 'nullable|date',
            'duree_prevue_jours' => 'nullable|integer|min:1|max:365',
            'documents.*' => 'file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png,gif'
        ]);

        $ancienAssigne = $tache->assigned_to;

        // Calculer la nouvelle date de fin si nécessaire
        $dateFin = $tache->date_fin;
        if ($request->date_debut && $request->duree_prevue_jours) {
            $dateFin = $this->calculerDateFin($request->date_debut, $request->duree_prevue_jours, $request->statut);
        }

        $tache->update([
            'nom' => $request->nom,
            'desc' => $request->desc,
            'assigned_to' => $request->assigned_to,
            'statut' => $request->statut,
            'date_debut' => $request->date_debut,
            'date_fin' => $dateFin,
            'duree_prevue_jours' => $request->duree_prevue_jours
        ]);

        // Notification si changement d'assigné
        if ($ancienAssigne != $request->assigned_to) {
            $this->creerNotification(
                $request->assigned_to,
                'tache_assignee',
                "Tâche réassignée : " . $tache->nom,
                route('taches.show', $tache)
            );
        }

        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->store('taches_documents', 'public');

                TacheDocument::create([
                    'tache_id' => $tache->id,
                    'nom_fichier' => $fileName,
                    'chemin_fichier' => $filePath,
                    'type_fichier' => $file->getMimeType(),
                    'taille_fichier' => $file->getSize(),
                    'uploaded_by' => Auth::id()
                ]);
            }
        }

        return redirect()->route('dashboard')->with('success', 'Tâche modifiée avec succès!');
    }

    public function destroy(Tache $tache)
    {
        if ($tache->id_user != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Seul le créateur peut supprimer cette tâche');
        }

        foreach ($tache->documents as $document) {
            Storage::disk('public')->delete($document->chemin_fichier);
        }

        $tache->delete();

        return redirect()->route('dashboard')->with('success', 'Tâche supprimée avec succès!');
    }

    public function updateStatut(Request $request, Tache $tache)
    {
        $request->validate([
            'statut' => 'required|in:A faire,En cours,En revision,Final'
        ]);

        $nouveauStatut = $request->statut;
        $statutActuel = $tache->statut;

        // RÈGLES DE GESTION DES STATUTS
        if ($nouveauStatut == 'Final') {
            // Seul le créateur peut valider en Final depuis "En revision"
            if ($tache->id_user != Auth::id()) {
                return back()->with('error', 'Seul le créateur peut valider une tâche en Final');
            }
            if ($statutActuel != 'En revision') {
                return back()->with('error', 'Une tâche ne peut être mise en Final que depuis "En revision"');
            }

        } elseif ($nouveauStatut == 'En revision') {
            // Seul l'assigné peut mettre en revision
            if ($tache->assigned_to != Auth::id()) {
                return back()->with('error', 'Seul l\'assigné peut mettre la tâche en revision');
            }

        } elseif (in_array($nouveauStatut, ['A faire', 'En cours'])) {
            // Deux cas possibles :
            // 1. L'assigné peut changer entre A faire et En cours
            // 2. Le créateur peut remettre à faire depuis En revision (refus de validation)

            if ($nouveauStatut == 'A faire' && $statutActuel == 'En revision') {
                // Refus de validation par le créateur
                if ($tache->id_user != Auth::id()) {
                    return back()->with('error', 'Seul le créateur peut refuser une validation');
                }

            } else {
                // Changement normal par l'assigné
                if ($tache->assigned_to != Auth::id()) {
                    return back()->with('error', 'Seul l\'assigné peut modifier le statut de la tâche');
                }
            }
        }

        // Vérifier que la tâche n'est pas déjà terminée
        if ($statutActuel == 'Final' && $tache->id_user != Auth::id()) {
            return back()->with('error', 'Une tâche terminée ne peut être modifiée que par son créateur');
        }

        // Mettre à jour les dates en fonction du nouveau statut
        $updateData = ['statut' => $nouveauStatut];
        $this->mettreAJourDatesStatut($tache, $nouveauStatut, $updateData);

        $tache->update($updateData);

        // NOUVELLES NOTIFICATIONS POUR CHANGEMENT DE STATUT
        $this->notifierChangementStatut($tache, $statutActuel, $nouveauStatut);

        return redirect()->route('dashboard')->with('success', 'Statut mis à jour avec succès!');
    }

    /**
     * Notifier tous les participants d'un changement de statut (sauf celui qui l'a changé)
     */
    private function notifierChangementStatut(Tache $tache, $ancienStatut, $nouveauStatut)
    {
        try {
            // Récupérer tous les participants à la tâche (créateur, assigné, équipe)
            $participantsIds = collect([$tache->id_user, $tache->assigned_to])
                ->merge($tache->equipe->pluck('user_id'))
                ->unique()
                ->filter(function ($id) {
                    return $id != Auth::id(); // Exclure l'utilisateur qui a fait le changement
                });

            // Préparer le message selon le changement de statut
            $messages = $this->genererMessagesStatut($tache, $ancienStatut, $nouveauStatut);

            // Créer les notifications pour chaque participant
            foreach ($participantsIds as $userId) {
                $this->creerNotification(
                    $userId,
                    'statut_change',
                    $messages['message'],
                    route('taches.show', $tache)
                );
            }

            Log::info('Notifications de changement de statut envoyées', [
                'tache_id' => $tache->id,
                'tache_nom' => $tache->nom,
                'ancien_statut' => $ancienStatut,
                'nouveau_statut' => $nouveauStatut,
                'participants_notifies' => $participantsIds->toArray(),
                'change_par' => Auth::id()
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'envoi des notifications de changement de statut: ' . $e->getMessage(), [
                'tache_id' => $tache->id,
                'ancien_statut' => $ancienStatut,
                'nouveau_statut' => $nouveauStatut,
                'error' => $e->getMessage()
            ]);
        }
    }
    public function viewDocument(Tache $tache, TacheDocument $document)
    {
        // Vérifier les permissions
        if (!$this->peutVoirTache($tache)) {
            return redirect()->route('dashboard')->with('error', 'Accès non autorisé');
        }

        return view('taches.document-viewer', compact('tache', 'document'));
    }
    private function genererMessagesStatut(Tache $tache, $ancienStatut, $nouveauStatut)
    {
        $userWhoChanged = Auth::user()->nom;
        $tacheNom = $tache->nom;

        // Messages personnalisés selon les transitions de statut
        $transitions = [
            'A faire_En cours' => "📋 {$userWhoChanged} a commencé à travailler sur la tâche \"{$tacheNom}\"",
            'En cours_En revision' => "👀 {$userWhoChanged} a soumis la tâche \"{$tacheNom}\" pour révision",
            'En revision_Final' => "✅ {$userWhoChanged} a validé et finalisé la tâche \"{$tacheNom}\"",
            'En revision_A faire' => "🔄 {$userWhoChanged} a refusé la validation et remis à faire la tâche \"{$tacheNom}\"",
            'En cours_A faire' => "⏸️ {$userWhoChanged} a remis en attente la tâche \"{$tacheNom}\"",
            'Final_En revision' => "🔄 {$userWhoChanged} a rouvert la tâche \"{$tacheNom}\" pour révision",
            'Final_En cours' => "🔄 {$userWhoChanged} a rouvert la tâche \"{$tacheNom}\" en cours",
            'Final_A faire' => "🔄 {$userWhoChanged} a rouvert la tâche \"{$tacheNom}\" à faire"
        ];

        $transitionKey = $ancienStatut . '_' . $nouveauStatut;

        $message = $transitions[$transitionKey] ??
            "🔄 {$userWhoChanged} a changé le statut de la tâche \"{$tacheNom}\" de \"{$ancienStatut}\" vers \"{$nouveauStatut}\"";

        return [
            'message' => $message,
            'type' => 'statut_change'
        ];
    }

    public function ajouterDocuments(Request $request, Tache $tache)
    {
        // Vérifier les permissions : créateur, assigné ou membre peuvent ajouter des documents
        if (!$this->peutAjouterDocuments($tache)) {
            return redirect()->route('dashboard')->with('error', 'Accès non autorisé');
        }

        $request->validate([
            'documents.*' => 'required|file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png,gif'
        ]);

        if ($request->hasFile('documents')) {
            foreach ($request->file('documents') as $file) {
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->store('taches_documents', 'public');

                TacheDocument::create([
                    'tache_id' => $tache->id,
                    'nom_fichier' => $fileName,
                    'chemin_fichier' => $filePath,
                    'type_fichier' => $file->getMimeType(),
                    'taille_fichier' => $file->getSize(),
                    'uploaded_by' => Auth::id()
                ]);
            }

            // Notification aux autres participants (sauf l'uploader)
            $participantsIds = collect([$tache->id_user, $tache->assigned_to])
                ->merge($tache->equipe->pluck('user_id'))
                ->unique()
                ->filter(function ($id) {
                    return $id != Auth::id();
                });

            foreach ($participantsIds as $userId) {
                $this->creerNotification(
                    $userId,
                    'document_ajoute',
                    "Nouveau document ajouté à la tâche : " . $tache->nom,
                    route('taches.show', $tache)
                );
            }
        }

        return back()->with('success', 'Documents ajoutés avec succès!');
    }

    public function ajouterEquipe(Request $request, Tache $tache)
    {
        // Seul l'assigné peut gérer l'équipe
        if ($tache->assigned_to != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Seul l\'assigné peut gérer l\'équipe');
        }

        $request->validate([
            'user_id' => 'required|exists:users,id'
        ]);

        if ($request->user_id == $tache->id_user) {
            return back()->with('error', 'Vous ne pouvez pas ajouter le créateur dans l\'équipe');
        }

        if ($tache->equipe()->where('user_id', $request->user_id)->exists()) {
            return back()->with('error', 'Cet utilisateur fait déjà partie de l\'équipe');
        }

        TacheEquipe::create([
            'tache_id' => $tache->id,
            'user_id' => $request->user_id,
            'added_by' => Auth::id()
        ]);

        // Notification au nouveau membre
        $this->creerNotification(
            $request->user_id,
            'equipe_ajoutee',
            "Vous avez été ajouté à l'équipe de la tâche : " . $tache->nom,
            route('taches.show', $tache)
        );

        return back()->with('success', 'Membre ajouté à l\'équipe avec succès!');
    }

    public function retirerEquipe(Request $request, Tache $tache)
    {
        // Seul l'assigné peut gérer l'équipe
        if ($tache->assigned_to != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Seul l\'assigné peut gérer l\'équipe');
        }

        TacheEquipe::where('tache_id', $tache->id)
            ->where('user_id', $request->user_id)
            ->delete();

        // Notification au membre retiré
        $this->creerNotification(
            $request->user_id,
            'equipe_retiree',
            "Vous avez été retiré de l'équipe de la tâche : " . $tache->nom,
            route('taches.show', $tache)
        );

        return back()->with('success', 'Membre retiré de l\'équipe avec succès!');
    }

    public function ajouterRessource(Request $request, Tache $tache)
    {
        // Vérifier que seul l'assigné peut demander des ressources
        if ($tache->assigned_to !== Auth::id()) {
            return back()->with('error', 'Seul l\'assigné de la tâche peut demander des ressources.');
        }

        $typedemande = $request->input('type_demande', 'predefinie');

        if ($typedemande === 'predefinie') {
            // Demande de ressource existante
            $request->validate([
                'ressource_disponible_id' => 'required|exists:ressources_disponibles,id',
                'quantite' => 'required|string|max:255',
                'priorite' => 'required|in:faible,normale,élevée',
                'date_debut_souhaitee' => 'required|date|after_or_equal:today',
                'date_fin_souhaitee' => 'nullable|date|after_or_equal:date_debut_souhaitee',
                'description_predefinie' => 'nullable|string|max:1000'
            ]);

            $ressourceDisponible = \App\Models\RessourceDisponible::find($request->ressource_disponible_id);

            $tacheRessource = \App\Models\TacheRessource::create([
                'tache_id' => $tache->id,
                'ressource_disponible_id' => $ressourceDisponible->id,
                'nom_ressource' => $ressourceDisponible->nom_ressource,
                'type_ressource' => $ressourceDisponible->type_ressource,
                'description' => $request->description_predefinie ?: "Demande de: {$ressourceDisponible->nom_ressource}",
                'quantite' => $request->quantite,
                'priorite' => $request->priorite,
                'statut' => 'demandé',
                'date_debut_souhaitee' => $request->date_debut_souhaitee,
                'date_fin_souhaitee' => $request->date_fin_souhaitee,
                'date_demande' => now(),
                'demande_par' => Auth::id(),
                'est_personnalisee' => false
            ]);

            $message = "Demande de ressource '{$ressourceDisponible->nom_ressource}' envoyée avec succès!";
            $nomRessource = $ressourceDisponible->nom_ressource;

        } else {
            // Demande personnalisée
            $request->validate([
                'nom_ressource' => 'required|string|max:255',
                'type_ressource' => 'required|in:matériel,logiciel,espace,transport,financier,humain,service',
                'description' => 'required|string|max:1000',
                'quantite' => 'required|string|max:255',
                'priorite' => 'required|in:faible,normale,élevée',
                'date_debut_souhaitee' => 'required|date|after_or_equal:today',
                'date_fin_souhaitee' => 'nullable|date|after_or_equal:date_debut_souhaitee'
            ]);

            $tacheRessource = \App\Models\TacheRessource::create([
                'tache_id' => $tache->id,
                'ressource_disponible_id' => null,
                'nom_ressource' => $request->nom_ressource,
                'type_ressource' => $request->type_ressource,
                'description' => $request->description,
                'quantite' => $request->quantite,
                'priorite' => $request->priorite,
                'statut' => 'demandé',
                'date_debut_souhaitee' => $request->date_debut_souhaitee,
                'date_fin_souhaitee' => $request->date_fin_souhaitee,
                'date_demande' => now(),
                'demande_par' => Auth::id(),
                'est_personnalisee' => true
            ]);

            $message = "Demande personnalisée '{$request->nom_ressource}' envoyée avec succès!";
            $nomRessource = $request->nom_ressource;
        }

        // ====== NOTIFICATIONS AMÉLIORÉES ======

        // 1. Notification au créateur de la tâche (avec email)
        $this->creerNotification(
            $tache->id_user,
            'ressource_demandee',
            "💼 " . Auth::user()->nom . " a demandé la ressource \"{$nomRessource}\" pour la tâche \"{$tache->nom}\"",
            route('taches.show', $tache)
        );

        // 2. Notifications aux admins (avec email)
        $admins = \App\Models\User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $typeMessage = $typedemande === 'personnalisee' ? 'personnalisée' : 'standard';
            $prioriteIcon = $this->getPrioriteIcon($request->priorite);

            $this->creerNotification(
                $admin->id,
                'ressource_demandee',
                "🔧 Nouvelle demande de ressource {$typeMessage} {$prioriteIcon}\n" .
                "👤 Demandeur: " . Auth::user()->nom . "\n" .
                "📋 Tâche: \"{$tache->nom}\"\n" .
                "🎯 Ressource: \"{$nomRessource}\"\n" .
                "⏰ Priorité: {$request->priorite}",
                route('admin.ressources.index')
            );
        }

        // 3. Log de l'activité
        Log::info('Nouvelle demande de ressource créée', [
            'tache_id' => $tache->id,
            'tache_nom' => $tache->nom,
            'ressource_nom' => $nomRessource,
            'type_ressource' => $typedemande === 'predefinie' ? $ressourceDisponible->type_ressource : $request->type_ressource,
            'priorite' => $request->priorite,
            'demande_par' => Auth::id(),
            'demande_par_nom' => Auth::user()->nom,
            'est_personnalisee' => $typedemande === 'personnalisee'
        ]);

        return back()->with('success', $message);
    }

    // Méthode gererRessource() mise à jour avec notifications complètes
    public function gererRessource(Request $request, Tache $tache, TacheRessource $ressource)
    {
        // Seul le créateur peut gérer les ressources
        if ($tache->id_user != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Seul le créateur peut gérer les ressources');
        }

        $request->validate([
            'statut' => 'required|in:Accepté,Refusé,Fourni',
            'commentaires' => 'nullable|string',
            'quantite_fournie' => 'nullable|string'
        ]);

        $ancienStatut = $ressource->statut;
        $nouveauStatut = $request->statut;
        $commentaires = $request->commentaires;
        $quantiteFournie = $request->quantite_fournie ?: $ressource->quantite;

        // ====== VÉRIFICATION DU STOCK AVANT ALLOCATION ======
        if (
            in_array($nouveauStatut, ['Accepté', 'Fourni']) &&
            !in_array($ancienStatut, ['Accepté', 'Fourni']) &&
            $ressource->ressource_disponible_id &&
            !$ressource->est_personnalisee
        ) {

            $ressourceDisponible = $ressource->ressourceDisponible;

            if ($ressourceDisponible) {
                $stockActuel = $this->extraireQuantiteNumerique($ressourceDisponible->quantite_disponible);
                $quantiteNumerique = $this->extraireQuantiteNumerique($quantiteFournie);

                if (!$ressourceDisponible->est_disponible || $stockActuel < $quantiteNumerique) {
                    return back()->with(
                        'error',
                        "❌ Stock insuffisant pour cette allocation !\n" .
                        "📦 Ressource: \"{$ressourceDisponible->nom_ressource}\"\n" .
                        "📊 Stock disponible: {$ressourceDisponible->quantite_disponible}\n" .
                        "📈 Quantité demandée: {$quantiteFournie}\n" .
                        "💡 Veuillez ajuster la quantité ou réapprovisionner le stock."
                    );
                }
            }
        }

        // **LOGIQUE DE GESTION DU STOCK** (avec vérifications renforcées)
        if ($ressource->ressource_disponible_id && !$ressource->est_personnalisee) {
            $ressourceDisponible = $ressource->ressourceDisponible;

            if ($ressourceDisponible) {
                if (!in_array($ancienStatut, ['Accepté', 'Fourni']) && in_array($nouveauStatut, ['Accepté', 'Fourni'])) {
                    if (!$this->decrementerStock($ressourceDisponible, $ressource, $request->quantite_fournie)) {
                        return back()->with('error', 'Erreur lors de l\'allocation de la ressource. Stock insuffisant.');
                    }
                } elseif (in_array($ancienStatut, ['Accepté', 'Fourni']) && $nouveauStatut === 'Refusé') {
                    $this->incrementerStock($ressourceDisponible, $ressource);
                } elseif (in_array($ancienStatut, ['Accepté', 'Fourni']) && in_array($nouveauStatut, ['Accepté', 'Fourni'])) {
                    $this->ajusterStock($ressourceDisponible, $ressource, $request->quantite_fournie);
                }
            }
        }

        // Mettre à jour la ressource
        $ressource->update([
            'statut' => $nouveauStatut,
            'commentaires' => $commentaires,
            'quantite_fournie' => $quantiteFournie,
            'fourni_par' => Auth::id(),
            'date_reponse' => now()
        ]);

        // ====== NOTIFICATIONS COMPLÈTES POUR LA RÉPONSE ======

        // 1. Notification au demandeur (assigné de la tâche) - avec email
        $messageDemandeur = $this->genererMessageReponseRessource($ressource, $nouveauStatut, $commentaires);

        $this->creerNotification(
            $ressource->demande_par,
            'ressource_reponse',
            $messageDemandeur,
            route('taches.show', $tache)
        );

        // 2. Notification aux autres membres de l'équipe (si applicable)
        $participantsIds = collect([$tache->assigned_to])
            ->merge($tache->equipe->pluck('user_id'))
            ->unique()
            ->filter(function ($id) use ($ressource) {
                return $id != Auth::id() && $id != $ressource->demande_par;
            });

        foreach ($participantsIds as $userId) {
            $messageEquipe = "🔧 Mise à jour de ressource sur la tâche \"{$tache->nom}\"\n" .
                "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
                "📊 Nouveau statut: {$this->getStatutIcon($nouveauStatut)} {$nouveauStatut}\n" .
                "👤 Géré par: " . Auth::user()->nom;

            $this->creerNotification(
                $userId,
                'ressource_update',
                $messageEquipe,
                route('taches.show', $tache)
            );
        }

        // 3. Notification aux admins pour suivi
        $admins = \App\Models\User::where('role', 'admin')
            ->where('id', '!=', Auth::id())
            ->get();

        foreach ($admins as $admin) {
            $messageAdmin = "📊 Réponse à une demande de ressource\n" .
                "👤 Gestionnaire: " . Auth::user()->nom . "\n" .
                "📋 Tâche: \"{$tache->nom}\"\n" .
                "🎯 Ressource: \"{$ressource->nom_ressource}\"\n" .
                "📈 Statut: {$ancienStatut} → {$this->getStatutIcon($nouveauStatut)} {$nouveauStatut}";

            if ($commentaires) {
                $messageAdmin .= "\n💬 Commentaire: " . Str::limit($commentaires, 100);
            }

            $this->creerNotification(
                $admin->id,
                'ressource_admin_update',
                $messageAdmin,
                route('admin.ressources.index')
            );
        }

        // 4. Log détaillé
        Log::info('Réponse à une demande de ressource', [
            'tache_id' => $tache->id,
            'tache_nom' => $tache->nom,
            'ressource_id' => $ressource->id,
            'ressource_nom' => $ressource->nom_ressource,
            'ancien_statut' => $ancienStatut,
            'nouveau_statut' => $nouveauStatut,
            'quantite_fournie' => $quantiteFournie,
            'commentaires' => $commentaires,
            'demande_par' => $ressource->demande_par,
            'gere_par' => Auth::id(),
            'gere_par_nom' => Auth::user()->nom
        ]);

        $messageSuccess = $this->genererMessageSuccessGestion($nouveauStatut, $ressource->nom_ressource);

        return back()->with('success', $messageSuccess);
    }
    private function genererMessageReponseRessource($ressource, $nouveauStatut, $commentaires = null)
    {
        $gestionnaire = Auth::user()->nom;
        $statutIcon = $this->getStatutIcon($nouveauStatut);

        $message = "🔔 Réponse à votre demande de ressource\n" .
            "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
            "📊 Statut: {$statutIcon} {$nouveauStatut}\n" .
            "👤 Géré par: {$gestionnaire}\n" .
            "📋 Tâche: \"{$ressource->tache->nom}\"";

        if ($nouveauStatut === 'Accepté') {
            $message .= "\n✅ Votre demande a été acceptée !";
            if ($ressource->quantite_fournie) {
                $message .= "\n📊 Quantité allouée: {$ressource->quantite_fournie}";
            }
        } elseif ($nouveauStatut === 'Refusé') {
            $message .= "\n❌ Votre demande a été refusée.";
        } elseif ($nouveauStatut === 'Fourni') {
            $message .= "\n🎉 La ressource vous a été fournie !";
            if ($ressource->quantite_fournie) {
                $message .= "\n📊 Quantité fournie: {$ressource->quantite_fournie}";
            }
        }

        if ($commentaires) {
            $message .= "\n💬 Commentaire: " . $commentaires;
        }

        return $message;
    }

    /**
     * Générer le message de succès pour la gestion
     */
    private function genererMessageSuccessGestion($statut, $nomRessource)
    {
        $messages = [
            'Accepté' => "✅ Demande de ressource \"{$nomRessource}\" acceptée avec succès !",
            'Refusé' => "❌ Demande de ressource \"{$nomRessource}\" refusée.",
            'Fourni' => "🎉 Ressource \"{$nomRessource}\" marquée comme fournie !"
        ];

        return $messages[$statut] ?? "Ressource \"{$nomRessource}\" mise à jour avec succès !";
    }

    /**
     * Obtenir l'icône de priorité
     */
    private function getPrioriteIcon($priorite)
    {
        return match ($priorite) {
            'élevée' => '🔴',
            'normale' => '🟡',
            'faible' => '🟢',
            default => '⚪'
        };
    }

    /**
     * Obtenir l'icône de statut
     */
    private function getStatutIcon($statut)
    {
        return match ($statut) {
            'demandé' => '⏳',
            'Accepté' => '✅',
            'Refusé' => '❌',
            'Fourni' => '🎉',
            default => '📊'
        };
    }


    // Méthodes de gestion du stock - DÉJÀ IMPLÉMENTÉES

    private function decrementerStock($ressourceDisponible, $ressource, $quantiteFournie = null)
    {
        try {
            $quantiteADecrémenter = $quantiteFournie ?: $ressource->quantite;
            $quantiteNumerique = $this->extraireQuantiteNumerique($quantiteADecrémenter);
            $stockActuel = $this->extraireQuantiteNumerique($ressourceDisponible->quantite_disponible);

            // VÉRIFICATIONS CRITIQUES
            if ($quantiteNumerique <= 0) {
                \Log::warning('Quantité invalide pour décrémentation', [
                    'ressource_id' => $ressourceDisponible->id,
                    'quantite' => $quantiteADecrémenter,
                    'user_id' => Auth::id()
                ]);
                return false;
            }

            if ($stockActuel < $quantiteNumerique) {
                \Log::error('Stock insuffisant détecté', [
                    'ressource_id' => $ressourceDisponible->id,
                    'ressource_nom' => $ressourceDisponible->nom_ressource,
                    'stock_actuel' => $stockActuel,
                    'quantite_demandee' => $quantiteNumerique,
                    'user_id' => Auth::id(),
                    'tache_id' => $ressource->tache_id
                ]);

                // Notifier les admins du problème
                $this->notifierStockInsuffisant($ressourceDisponible, $ressource, $quantiteNumerique, $stockActuel);
                return false;
            }

            $nouveauStock = $stockActuel - $quantiteNumerique;

            // Créer l'historique de mouvement
            if (class_exists('App\Models\RessourceMouvement')) {
                \App\Models\RessourceMouvement::create([
                    'ressource_disponible_id' => $ressourceDisponible->id,
                    'tache_ressource_id' => $ressource->id,
                    'user_id' => Auth::id(),
                    'type_mouvement' => 'sortie',
                    'quantite_avant' => $ressourceDisponible->quantite_disponible,
                    'quantite_apres' => $this->formaterQuantite($nouveauStock, $ressourceDisponible->quantite_disponible),
                    'quantite_mouvement' => $quantiteADecrémenter,
                    'motif' => "Ressource acceptée/fournie pour la tâche: {$ressource->tache->nom}",
                ]);
            }

            // Mettre à jour le stock
            $ressourceDisponible->update([
                'quantite_disponible' => $this->formaterQuantite($nouveauStock, $ressourceDisponible->quantite_disponible),
                'est_disponible' => $nouveauStock > 0
            ]);

            // Vérifier si le stock devient critique
            $this->verifierStockCritique($ressourceDisponible, $nouveauStock);

            \Log::info('Stock décrementé avec succès', [
                'ressource_id' => $ressourceDisponible->id,
                'ancien_stock' => $stockActuel,
                'nouveau_stock' => $nouveauStock,
                'user_id' => Auth::id()
            ]);

            return true;

        } catch (\Exception $e) {
            \Log::error("Erreur lors de la décrémentation du stock: " . $e->getMessage());
            return false;
        }
    }

    private function incrementerStock($ressourceDisponible, $ressource)
    {
        try {
            $quantiteARestituer = $ressource->quantite_fournie ?: $ressource->quantite;
            $quantiteNumerique = $this->extraireQuantiteNumerique($quantiteARestituer);
            $stockActuel = $this->extraireQuantiteNumerique($ressourceDisponible->quantite_disponible);

            if ($quantiteNumerique > 0) {
                $nouveauStock = $stockActuel + $quantiteNumerique;

                // Créer l'historique de mouvement
                if (class_exists('App\Models\RessourceMouvement')) {
                    \App\Models\RessourceMouvement::create([
                        'ressource_disponible_id' => $ressourceDisponible->id,
                        'tache_ressource_id' => $ressource->id,
                        'user_id' => Auth::id(),
                        'type_mouvement' => 'retour',
                        'quantite_avant' => $ressourceDisponible->quantite_disponible,
                        'quantite_apres' => $this->formaterQuantite($nouveauStock, $ressourceDisponible->quantite_disponible),
                        'quantite_mouvement' => $quantiteARestituer,
                        'motif' => "Ressource refusée pour la tâche: {$ressource->tache->nom}",
                    ]);
                }

                // Mettre à jour le stock
                $ressourceDisponible->update([
                    'quantite_disponible' => $this->formaterQuantite($nouveauStock, $ressourceDisponible->quantite_disponible),
                    'est_disponible' => $nouveauStock > 0
                ]);
            }
        } catch (\Exception $e) {
            \Log::error("Erreur lors de la restitution du stock: " . $e->getMessage());
        }
    }

    // MÉTHODES UTILITAIRES À AJOUTER SI MANQUANTES

    private function extraireQuantiteNumerique($quantiteString)
    {
        // Extraire le nombre de la chaîne de caractères
        preg_match('/\d+(?:\.\d+)?/', $quantiteString, $matches);
        return isset($matches[0]) ? (float) $matches[0] : 0;
    }

    private function formaterQuantite($nouvelleQuantite, $ancienFormat)
    {
        // Conserver le format de l'ancienne quantité
        if (strpos($ancienFormat, 'unité') !== false) {
            return $nouvelleQuantite . ' unités';
        } elseif (strpos($ancienFormat, 'kg') !== false) {
            return $nouvelleQuantite . ' kg';
        } elseif (strpos($ancienFormat, 'L') !== false) {
            return $nouvelleQuantite . ' L';
        }

        return (string) $nouvelleQuantite;
    }

    private function verifierStockCritique($ressourceDisponible, $nouveauStock)
    {
        // Stock critique si moins de 1 unité
        if ($nouveauStock <= 1 && $ressourceDisponible->est_disponible) {
            $admins = \App\Models\User::where('role', 'admin')->get();
            foreach ($admins as $admin) {
                \App\Models\Notification::create([
                    'user_id' => $admin->id,
                    'titre' => 'Stock critique',
                    'message' => "⚠️ Stock critique pour la ressource \"{$ressourceDisponible->nom_ressource}\" (Reste: {$ressourceDisponible->quantite_disponible})",
                    'type' => 'stock_critique',
                    'url' => route('admin.ressources.show', $ressourceDisponible),
                    'lu' => false
                ]);
            }
        }
    }

    private function notifierStockInsuffisant($ressourceDisponible, $ressource, $quantiteDemandee, $stockActuel)
    {
        $admins = \App\Models\User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->creerNotification(
                $admin->id,
                'stock_insuffisant',
                "❌ STOCK INSUFFISANT DÉTECTÉ\n" .
                "📦 Ressource: \"{$ressourceDisponible->nom_ressource}\"\n" .
                "📊 Stock disponible: {$stockActuel}\n" .
                "📈 Quantité demandée: {$quantiteDemandee}\n" .
                "📋 Tâche: \"{$ressource->tache->nom}\"\n" .
                "👤 Demandeur: " . ($ressource->demandePar->nom ?? 'N/A') . "\n" .
                "🛡️ Action automatiquement bloquée",
                route('admin.ressources.show', $ressourceDisponible)
            );
        }
    }

    /**
     * NOUVELLE MÉTHODE : Ajuster le stock lors d'un changement de quantité
     */
    private function ajusterStock($ressourceDisponible, $ressource, $nouvelleQuantite)
    {
        try {
            $ancienneQuantite = $this->extraireQuantiteNumerique($ressource->quantite_fournie ?: $ressource->quantite);
            $nouvelleQuantiteNumerique = $this->extraireQuantiteNumerique($nouvelleQuantite);
            $stockActuel = $this->extraireQuantiteNumerique($ressourceDisponible->quantite_disponible);

            $difference = $nouvelleQuantiteNumerique - $ancienneQuantite;

            if ($difference > 0) {
                // Besoin de plus de ressources
                if ($stockActuel < $difference) {
                    \Log::error('Stock insuffisant pour ajustement', [
                        'ressource_id' => $ressourceDisponible->id,
                        'stock_actuel' => $stockActuel,
                        'difference_requise' => $difference
                    ]);
                    return false;
                }
                $nouveauStock = $stockActuel - $difference;
            } else {
                // Libération de ressources
                $nouveauStock = $stockActuel + abs($difference);
            }

            $ressourceDisponible->update([
                'quantite_disponible' => $this->formaterQuantite($nouveauStock, $ressourceDisponible->quantite_disponible),
                'est_disponible' => $nouveauStock > 0
            ]);

            return true;

        } catch (\Exception $e) {
            \Log::error("Erreur lors de l'ajustement du stock: " . $e->getMessage());
            return false;
        }
    }

    /**
     * API pour récupérer les ressources disponibles par type - AMÉLIORÉE
     */
    public function getRessourcesDisponibles(Request $request)
    {
        $type = $request->get('type');

        if (!$type) {
            return response()->json(['error' => 'Type de ressource requis'], 400);
        }

        try {
            $ressources = \App\Models\RessourceDisponible::where('type_ressource', $type)
                ->orderByDesc('est_disponible') // Disponibles en premier
                ->orderBy('nom_ressource')
                ->get([
                    'id',
                    'nom_ressource',
                    'description',
                    'quantite_disponible',
                    'est_disponible',
                    'localisation',
                    'type_ressource'
                ]);

            // Ajouter des informations supplémentaires pour chaque ressource
            $ressources = $ressources->map(function ($ressource) {
                return [
                    'id' => $ressource->id,
                    'nom_ressource' => $ressource->nom_ressource,
                    'description' => $ressource->description,
                    'quantite_disponible' => $ressource->quantite_disponible,
                    'est_disponible' => $ressource->est_disponible,
                    'localisation' => $ressource->localisation,
                    'type_ressource' => $ressource->type_ressource,
                    'statut_text' => $ressource->est_disponible ? 'Disponible' : 'Indisponible',
                    'statut_color' => $ressource->est_disponible ? 'success' : 'danger',
                ];
            });

            return response()->json([
                'success' => true,
                'ressources' => $ressources,
                'total' => $ressources->count(),
                'disponibles' => $ressources->where('est_disponible', true)->count(),
                'indisponibles' => $ressources->where('est_disponible', false)->count()
            ]);

        } catch (\Exception $e) {
            \Log::error('Erreur lors de la récupération des ressources: ' . $e->getMessage());

            return response()->json([
                'error' => 'Erreur lors de la récupération des ressources',
                'message' => 'Veuillez réessayer plus tard'
            ], 500);
        }
    }

    public function supprimerDocument(TacheDocument $document)
    {
        $tache = $document->tache;

        if ($tache->id_user != Auth::id() && $document->uploaded_by != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Accès non autorisé');
        }

        Storage::disk('public')->delete($document->chemin_fichier);
        $document->delete();

        return back()->with('success', 'Document supprimé avec succès!');
    }

    public function ajouterCommentaire(Request $request, Tache $tache)
    {
        if (!$this->peutCommenter($tache)) {
            return redirect()->route('dashboard')->with('error', 'Accès non autorisé');
        }

        $request->validate([
            'commentaire' => 'required|string|max:1000'
        ]);

        TacheCommentaire::create([
            'tache_id' => $tache->id,
            'user_id' => Auth::id(),
            'commentaire' => $request->commentaire
        ]);

        // Notification aux autres participants (sauf l'auteur du commentaire)
        $participantsIds = collect([$tache->id_user, $tache->assigned_to])
            ->merge($tache->equipe->pluck('user_id'))
            ->unique()
            ->filter(function ($id) {
                return $id != Auth::id();
            });

        foreach ($participantsIds as $userId) {
            $this->creerNotification(
                $userId,
                'commentaire_ajoute',
                "Nouveau commentaire sur la tâche : " . $tache->nom,
                route('taches.show', $tache)
            );
        }

        return back()->with('success', 'Commentaire ajouté avec succès!');
    }

    public function supprimerCommentaire(TacheCommentaire $commentaire)
    {
        if ($commentaire->user_id != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Seul l\'auteur peut supprimer ce commentaire');
        }

        $commentaire->delete();

        return back()->with('success', 'Commentaire supprimé avec succès!');
    }

    // Méthodes privées pour vérifier les permissions
    private function peutVoirTache(Tache $tache)
    {
        $user = Auth::user();

        // ADMIN A ACCÈS À TOUT
        if ($user->role === 'admin') {
            return true;
        }
        return $tache->id_user == Auth::id() ||
            $tache->assigned_to == Auth::id() ||
            $tache->estMembreEquipe(Auth::id());
    }

    private function peutAjouterDocuments(Tache $tache)
    {
        return $tache->id_user == Auth::id() ||
            $tache->assigned_to == Auth::id() ||
            $tache->estMembreEquipe(Auth::id());
    }

    private function peutCommenter(Tache $tache)
    {
        $user = Auth::user();

        // ADMIN A ACCÈS À TOUT
        if ($user->role === 'admin') {
            return true;
        }
        return $tache->id_user == Auth::id() ||
            $tache->assigned_to == Auth::id() ||
            $tache->estMembreEquipe(Auth::id());
    }

    private function creerNotification($userId, $type, $message, $url = null)
    {
        // Vérifier que l'utilisateur existe
        $user = User::find($userId);
        if (!$user) {
            Log::warning('Tentative de création de notification pour utilisateur inexistant', [
                'user_id' => $userId,
                'type' => $type
            ]);
            return;
        }

        // Créer la notification en base de données
        $notification = Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'message' => $message,
            'url' => $url,
            'lu' => false,
            'created_at' => now()
        ]);

        // Envoyer l'email de notification
        try {
            Mail::to($user->email)->send(new NotificationMail($user, $type, $message, $url));

            Log::info('Notification créée et email envoyé', [
                'notification_id' => $notification->id,
                'user_id' => $userId,
                'user_email' => $user->email,
                'type' => $type,
                'message_preview' => Str::limit($message, 100)
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'envoi de l\'email de notification', [
                'notification_id' => $notification->id,
                'user_id' => $userId,
                'user_email' => $user->email,
                'type' => $type,
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);
        }

        return $notification;
    }

    /**
     * Calculer la date de fin basée sur la durée prévue et le statut
     */
    private function calculerDateFin($dateDebut, $dureePrevueJours, $statut)
    {
        $dateDebut = Carbon::parse($dateDebut);

        switch ($statut) {
            case 'En cours':
                return $dateDebut->copy()->addDays($dureePrevueJours);

            case 'En revision':
                // Maximum 2 jours pour la révision
                return $dateDebut->copy()->addDays($dureePrevueJours + 2);

            case 'A faire':
            case 'Final':
            default:
                return $dateDebut->copy()->addDays($dureePrevueJours);
        }
    }

    /**
     * Mettre à jour les dates lors du changement de statut
     */
    private function mettreAJourDatesStatut(Tache $tache, $nouveauStatut, &$updateData)
    {
        $maintenant = Carbon::now();

        switch ($nouveauStatut) {
            case 'En cours':
                // Si on passe en cours et qu'il n'y a pas de date de début, l'initialiser
                if (!$tache->date_debut) {
                    $updateData['date_debut'] = $maintenant->toDateString();

                    // Calculer la date de fin si on a une durée prévue
                    if ($tache->duree_prevue_jours) {
                        $updateData['date_fin'] = $maintenant->copy()->addDays($tache->duree_prevue_jours)->toDateString();
                    }
                } else if ($tache->duree_prevue_jours) {
                    $updateData['date_fin'] = $this->calculerDateFin($tache->date_debut, $tache->duree_prevue_jours, $nouveauStatut);
                }
                break;

            case 'En revision':
                if ($tache->date_fin) {
                    $dateFin = Carbon::parse($tache->date_fin);
                    $updateData['date_fin'] = $dateFin->copy()->addDays(2)->toDateString();
                } else if ($tache->date_debut && $tache->duree_prevue_jours) {
                    $updateData['date_fin'] = $this->calculerDateFin($tache->date_debut, $tache->duree_prevue_jours, $nouveauStatut);
                }
                break;

            case 'Final':
                break;

            case 'A faire':
                if ($tache->statut == 'En revision') {
                    // Si c'est un refus de validation, on peut garder les dates existantes
                    // ou les ajuster selon les besoins métier
                }
                break;
        }
    }
    private function envoyerNotificationEmail($notification)
    {
        $user = $notification->user;
        if ($user && $user->email) {
            Mail::to($user->email)->send(new NotificationMail(
                $user,
                $notification->type,
                $notification->message,
                $notification->url
            ));
        }
    }
    public function downloadDocument($documentId)
    {
        try {
            // Récupérer le document (ajuste selon ton modèle)
            $document = \App\Models\Document::findOrFail($documentId);

            // Récupérer la tâche associée
            $tache = $document->tache;

            // Vérifier les permissions
            if (!$this->canAccessTache($tache)) {
                abort(403, 'Accès non autorisé à ce document');
            }

            // Construire le chemin du fichier
            $filePath = storage_path('app/documents/' . $document->nom_fichier);

            // Vérifier que le fichier existe
            if (!file_exists($filePath)) {
                return back()->with('error', 'Fichier non trouvé');
            }

            // Nom du fichier pour le téléchargement
            $fileName = $document->nom_original ?? $document->nom_fichier;

            // Retourner le téléchargement
            return response()->download($filePath, $fileName);

        } catch (\Exception $e) {
            return back()->with('error', 'Erreur lors du téléchargement du document');
        }
    }

    /**
     * Vérifier si l'utilisateur peut accéder à une tâche
     */
    private function canAccessTache($tache)
    {
        $user = auth()->user();

        // Admin a accès à tout
        if ($user->role === 'admin') {
            return true;
        }

        // Créateur de la tâche
        if ($tache->id_user === $user->id) {
            return true;
        }

        // Assigné à la tâche
        if ($tache->assigned_to === $user->id) {
            return true;
        }

        // Membre de l'équipe
        if ($tache->equipe && $tache->equipe->contains('user_id', $user->id)) {
            return true;
        }

        return false;
    }
}