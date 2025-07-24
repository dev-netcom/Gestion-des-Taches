<?php

namespace App\Http\Controllers;

use App\Models\Tache;
use App\Models\TacheCommentaire;
use App\Models\User;
use App\Models\TacheDocument;
use App\Models\TacheEquipe;
use App\Models\TacheRessource;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use App\Mail\NotificationMail;
use Illuminate\Support\Facades\Mail;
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
            'statut' => 'required|in:A faire,En cours,En revision,Final',
            'date_debut' => 'nullable|date|after_or_equal:today',
            'duree_prevue_jours' => 'nullable|integer|min:1|max:365',
            'documents.*' => 'file|max:10240|mimes:pdf,doc,docx,jpg,jpeg,png,gif'
        ]);

        // Calculer la date de fin basée sur la durée prévue et le statut
        $dateFin = null;
        if ($request->date_debut && $request->duree_prevue_jours) {
            $dateFin = $this->calculerDateFin($request->date_debut, $request->duree_prevue_jours, $request->statut);
        }

        $tache = Tache::create([
            'nom' => $request->nom,
            'desc' => $request->desc,
            'id_user' => Auth::id(),
            'assigned_to' => $request->assigned_to,
            'statut' => $request->statut,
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
        // Seul l'assigné peut demander des ressources
        if ($tache->assigned_to != Auth::id()) {
            return redirect()->route('dashboard')->with('error', 'Seul l\'assigné peut demander des ressources');
        }

        $request->validate([
            'nom_ressource' => 'required|string|max:255',
            'type_ressource' => 'required|in:matériel,logiciel,espace,transport,financier,humain,service',
            'description' => 'required|string',
            'quantite' => 'required|string|max:255',
            'date_debut_souhaitee' => 'required|date',
            'date_fin_souhaitee' => 'nullable|date|after_or_equal:date_debut_souhaitee',
            'priorite' => 'required|in:faible,normale,élevée'
        ]);

        $ressource = TacheRessource::create([
            'tache_id' => $tache->id,
            'nom_ressource' => $request->nom_ressource,
            'type_ressource' => $request->type_ressource,
            'description' => $request->description,
            'quantite' => $request->quantite,
            'date_debut_souhaitee' => $request->date_debut_souhaitee,
            'date_fin_souhaitee' => $request->date_fin_souhaitee,
            'priorite' => $request->priorite,
            'demande_par' => Auth::id(),
            'statut' => 'demandé',
            'date_demande' => now()
        ]);

        // Notification détaillée au créateur
        $this->creerNotification(
            $tache->id_user,
            'ressource_demandee',
            "Demande de ressource pour la tâche \"{$tache->nom}\" : {$request->nom_ressource} ({$request->type_ressource}) - Priorité: {$request->priorite}",
            route('taches.show', $tache)
        );

        return back()->with('success', 'Ressource demandée avec succès! Le créateur de la tâche a été notifié.');
    }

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

        $ressource->update([
            'statut' => $request->statut,
            'commentaires' => $request->commentaires,
            'quantite_fournie' => $request->quantite_fournie,
            'fourni_par' => Auth::id(),
            'date_reponse' => now()
        ]);

        // Notification détaillée à l'assigné selon le statut
        $messages = [
            'Accepté' => "✅ Ressource acceptée : \"{$ressource->nom_ressource}\" pour la tâche \"{$tache->nom}\"",
            'Refusé' => "❌ Ressource refusée : \"{$ressource->nom_ressource}\" pour la tâche \"{$tache->nom}\"",
            'Fourni' => "✅ Ressource fournie : \"{$ressource->nom_ressource}\" pour la tâche \"{$tache->nom}\""
        ];

        $message = $messages[$request->statut];

        // Ajouter les commentaires s'ils existent
        if ($request->commentaires) {
            $message .= " - Commentaire: " . $request->commentaires;
        }

        $this->creerNotification(
            $tache->assigned_to,
            'ressource_reponse',
            $message,
            route('taches.show', $tache)
        );

        $statusMessages = [
            'Accepté' => 'Ressource acceptée avec succès! L\'assigné a été notifié.',
            'Refusé' => 'Ressource refusée avec succès! L\'assigné a été notifié.',
            'Fourni' => 'Ressource marquée comme fournie avec succès! L\'assigné a été notifié.'
        ];

        return back()->with('success', $statusMessages[$request->statut]);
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
        return $tache->id_user == Auth::id() ||
            $tache->assigned_to == Auth::id() ||
            $tache->estMembreEquipe(Auth::id());
    }

    private function creerNotification($userId, $type, $message, $url = null)
    {
        // Vérifier que l'utilisateur existe
        $user = User::find($userId);
        if (!$user) {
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
        $this->envoyerNotificationEmail($notification);

        // Envoyer l'email de notification
        try {
            Mail::to($user->email)->send(new NotificationMail($user, $type, $message, $url));

            // Log pour debug
            Log::info('Email de notification envoyé', [
                'user_id' => $userId,
                'user_email' => $user->email,
                'type' => $type,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            // En cas d'erreur d'envoi d'email, on log l'erreur mais on ne bloque pas le processus
            Log::error('Erreur lors de l\'envoi de l\'email de notification: ' . $e->getMessage(), [
                'user_id' => $userId,
                'user_email' => $user->email,
                'type' => $type,
                'error' => $e->getMessage()
            ]);
        }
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
}