<?php

namespace App\Http\Controllers;

use App\Models\RessourceDisponible;
use App\Models\TacheRessource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminRessourcesController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    /**
     * Afficher la liste des ressources disponibles
     */
    public function index(Request $request)
    {
        $query = RessourceDisponible::with('createur');

        // Filtres
        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('nom_ressource', 'like', '%' . $request->search . '%')
                    ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('type')) {
            $query->where('type_ressource', $request->type);
        }

        if ($request->filled('disponibilite')) {
            $query->where('est_disponible', $request->disponibilite === 'disponible');
        }

        $ressources = $query->orderBy('nom_ressource')->paginate(20);

        // Types pour le filtre - CORRECTION: Retourner un array au lieu d'une Collection
        $types = [
            'matériel' => 'Matériel',
            'logiciel' => 'Logiciel',
            'espace' => 'Espace',
            'transport' => 'Transport',
            'financier' => 'Financier',
            'humain' => 'Humain',
            'service' => 'Service'
        ];

        return view('admin.ressources.index', compact('ressources', 'types'));
    }

    // Dans AdminRessourcesController.php - Méthodes mises à jour avec notifications

    /**
     * Créer une nouvelle ressource avec notifications
     */
    public function store(Request $request)
    {
        $request->validate([
            'nom_ressource' => 'required|string|max:255',
            'type_ressource' => 'required|in:matériel,logiciel,espace,transport,financier,humain,service',
            'description' => 'nullable|string',
            'quantite_disponible' => 'required|string|max:255',
            'localisation' => 'nullable|string|max:255',
            'notes' => 'nullable|string'
        ]);

        $ressource = RessourceDisponible::create([
            'nom_ressource' => $request->nom_ressource,
            'type_ressource' => $request->type_ressource,
            'description' => $request->description,
            'quantite_disponible' => $request->quantite_disponible,
            'est_disponible' => (float) $request->quantite_disponible > 0,
            'localisation' => $request->localisation,
            'notes' => $request->notes,
            'cree_par' => Auth::id()
        ]);

        // ====== NOTIFICATION NOUVELLE RESSOURCE ======

        // Notifier tous les utilisateurs actifs qu'une nouvelle ressource est disponible
        $users = \App\Models\User::where('is_active', true)
            ->where('id', '!=', Auth::id())
            ->get();

        foreach ($users as $user) {
            $this->creerNotification(
                $user->id,
                'nouvelle_ressource',
                "🆕 Nouvelle ressource disponible !\n" .
                "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
                "🏷️ Type: " . ucfirst($ressource->type_ressource) . "\n" .
                "📊 Quantité: {$ressource->quantite_disponible}\n" .
                "📍 Localisation: " . ($ressource->localisation ?: 'Non spécifiée') . "\n" .
                "👤 Ajoutée par: " . Auth::user()->nom,
                route('dashboard')
            );
        }

        // Log de création
        \Log::info('Nouvelle ressource créée par admin', [
            'ressource_id' => $ressource->id,
            'nom_ressource' => $ressource->nom_ressource,
            'type_ressource' => $ressource->type_ressource,
            'cree_par' => Auth::id(),
            'cree_par_nom' => Auth::user()->nom,
            'users_notifies' => $users->count()
        ]);

        return back()->with('success', 'Ressource créée avec succès! ' . $users->count() . ' utilisateurs notifiés.');
    }

    /**
     * Mettre à jour une ressource avec notifications
     */
    public function update(Request $request, RessourceDisponible $ressource)
    {
        $request->validate([
            'nom_ressource' => 'required|string|max:255',
            'type_ressource' => 'required|in:matériel,logiciel,espace,transport,financier,humain,service',
            'description' => 'nullable|string',
            'quantite_disponible' => 'required|string|max:255',
            'localisation' => 'nullable|string|max:255',
            'notes' => 'nullable|string'
        ]);

        // Sauvegarder les anciennes valeurs pour comparaison
        $ancienneQuantite = $ressource->quantite_disponible;
        $ancienneDisponibilite = $ressource->est_disponible;
        $ancienNom = $ressource->nom_ressource;

        $ressource->update([
            'nom_ressource' => $request->nom_ressource,
            'type_ressource' => $request->type_ressource,
            'description' => $request->description,
            'quantite_disponible' => $request->quantite_disponible,
            'est_disponible' => (float) $request->quantite_disponible > 0,
            'localisation' => $request->localisation,
            'notes' => $request->notes
        ]);

        // ====== NOTIFICATIONS SELON LES CHANGEMENTS ======

        // 1. Si la quantité a augmenté significativement
        $ancienneQteNumerique = $this->extraireQuantiteNumerique($ancienneQuantite);
        $nouvelleQteNumerique = $this->extraireQuantiteNumerique($request->quantite_disponible);

        if ($nouvelleQteNumerique > $ancienneQteNumerique) {
            // Notifier les utilisateurs ayant des demandes en attente pour cette ressource
            $demandesEnAttente = \App\Models\TacheRessource::where('ressource_disponible_id', $ressource->id)
                ->where('statut', 'demandé')
                ->with(['tache', 'demandePar'])
                ->get();

            foreach ($demandesEnAttente as $demande) {
                $this->creerNotification(
                    $demande->demande_par,
                    'ressource_reapprovisionee',
                    "📈 Ressource réapprovisionnée !\n" .
                    "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
                    "📊 Nouvelle quantité: {$request->quantite_disponible}\n" .
                    "📋 Votre demande en attente pour la tâche \"{$demande->tache->nom}\" peut maintenant être traitée\n" .
                    "👤 Mise à jour par: " . Auth::user()->nom,
                    route('taches.show', $demande->tache)
                );
            }
        }

        // 2. Si la ressource redevient disponible
        if (!$ancienneDisponibilite && $ressource->est_disponible) {
            $utilisateursActifs = \App\Models\User::where('is_active', true)
                ->where('id', '!=', Auth::id())
                ->limit(50) // Limiter pour éviter le spam
                ->get();

            foreach ($utilisateursActifs as $user) {
                $this->creerNotification(
                    $user->id,
                    'ressource_disponible',
                    "✅ Ressource de nouveau disponible !\n" .
                    "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
                    "🏷️ Type: " . ucfirst($ressource->type_ressource) . "\n" .
                    "📊 Quantité: {$ressource->quantite_disponible}\n" .
                    "👤 Mise à jour par: " . Auth::user()->nom,
                    route('dashboard')
                );
            }
        }

        // 3. Si le nom de la ressource a changé, notifier ceux qui l'ont en cours d'utilisation
        if ($ancienNom !== $request->nom_ressource) {
            $utilisateursAvecRessource = \App\Models\TacheRessource::where('ressource_disponible_id', $ressource->id)
                ->whereIn('statut', ['Accepté', 'Fourni'])
                ->with(['demandePar', 'tache'])
                ->get();

            foreach ($utilisateursAvecRessource as $demande) {
                $this->creerNotification(
                    $demande->demande_par,
                    'ressource_renommee',
                    "🏷️ Ressource renommée\n" .
                    "📦 Ancien nom: \"{$ancienNom}\"\n" .
                    "📦 Nouveau nom: \"{$request->nom_ressource}\"\n" .
                    "📋 Tâche concernée: \"{$demande->tache->nom}\"\n" .
                    "👤 Modifié par: " . Auth::user()->nom,
                    route('taches.show', $demande->tache)
                );
            }
        }

        return back()->with('success', 'Ressource mise à jour avec succès!');
    }

    /**
     * Basculer la disponibilité d'une ressource avec notifications
     */
    public function toggleDisponibilite(RessourceDisponible $ressource)
    {
        $ancienneDisponibilite = $ressource->est_disponible;
        $ressource->update(['est_disponible' => !$ressource->est_disponible]);

        // ====== NOTIFICATIONS SELON LE CHANGEMENT ======

        if (!$ancienneDisponibilite && $ressource->est_disponible) {
            // La ressource devient disponible - notifier ceux qui l'attendent
            $demandesEnAttente = \App\Models\TacheRessource::where('ressource_disponible_id', $ressource->id)
                ->where('statut', 'demandé')
                ->with(['tache', 'demandePar'])
                ->get();

            foreach ($demandesEnAttente as $demande) {
                $this->creerNotification(
                    $demande->demande_par,
                    'ressource_disponible',
                    "✅ Bonne nouvelle ! La ressource est maintenant disponible\n" .
                    "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
                    "📋 Votre demande pour la tâche \"{$demande->tache->nom}\" peut être traitée\n" .
                    "👤 Activée par: " . Auth::user()->nom,
                    route('taches.show', $demande->tache)
                );
            }

            $message = 'Ressource marquée comme disponible. ' . $demandesEnAttente->count() . ' demandeurs notifiés.';

        } else {
            // La ressource devient indisponible - notifier ceux qui l'utilisent
            $utilisateursConcernes = \App\Models\TacheRessource::where('ressource_disponible_id', $ressource->id)
                ->whereIn('statut', ['Accepté', 'Fourni'])
                ->with(['tache', 'demandePar'])
                ->get();

            foreach ($utilisateursConcernes as $demande) {
                $this->creerNotification(
                    $demande->demande_par,
                    'ressource_indisponible',
                    "⚠️ Ressource temporairement indisponible\n" .
                    "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
                    "📋 Tâche concernée: \"{$demande->tache->nom}\"\n" .
                    "💡 Contactez l'administrateur si nécessaire\n" .
                    "👤 Désactivée par: " . Auth::user()->nom,
                    route('taches.show', $demande->tache)
                );
            }

            $message = 'Ressource marquée comme indisponible. ' . $utilisateursConcernes->count() . ' utilisateurs notifiés.';
        }

        return back()->with('success', $message);
    }

    /**
     * Supprimer une ressource avec notifications
     */
    public function destroy(RessourceDisponible $ressource)
    {
        // Vérifier s'il y a des demandes liées
        $demandesLiees = $ressource->demandesRessources()->count();

        if ($demandesLiees > 0) {
            return back()->with('error', "Cette ressource ne peut pas être supprimée car elle a {$demandesLiees} demande(s) associée(s).");
        }

        // Notifier tous les utilisateurs actifs de la suppression
        $utilisateursActifs = \App\Models\User::where('is_active', true)
            ->where('id', '!=', Auth::id())
            ->get();

        foreach ($utilisateursActifs as $user) {
            $this->creerNotification(
                $user->id,
                'ressource_supprimee',
                "🗑️ Ressource supprimée\n" .
                "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
                "🏷️ Type: " . ucfirst($ressource->type_ressource) . "\n" .
                "👤 Supprimée par: " . Auth::user()->nom . "\n" .
                "💡 Cette ressource n'est plus disponible pour les nouvelles demandes",
                route('dashboard')
            );
        }

        // Log de suppression
        \Log::info('Ressource supprimée par admin', [
            'ressource_id' => $ressource->id,
            'nom_ressource' => $ressource->nom_ressource,
            'type_ressource' => $ressource->type_ressource,
            'supprime_par' => Auth::id(),
            'supprime_par_nom' => Auth::user()->nom,
            'users_notifies' => $utilisateursActifs->count()
        ]);

        $ressource->delete();

        return back()->with('success', 'Ressource supprimée avec succès! ' . $utilisateursActifs->count() . ' utilisateurs notifiés.');
    }

    /**
     * Gérer une demande de ressource depuis l'interface admin
     */
    public function gererDemandeRessource(Request $request, \App\Models\TacheRessource $demandeRessource)
    {
        $request->validate([
            'statut' => 'required|in:Accepté,Refusé,Fourni',
            'commentaires' => 'nullable|string',
            'quantite_fournie' => 'nullable|string'
        ]);

        $ancienStatut = $demandeRessource->statut;
        $nouveauStatut = $request->statut;
        $commentaires = $request->commentaires;
        $quantiteFournie = $request->quantite_fournie ?: $demandeRessource->quantite;

        // ====== VÉRIFICATION DU STOCK AVANT ACCEPTATION/FOURNITURE ======
        if (
            in_array($nouveauStatut, ['Accepté', 'Fourni']) &&
            !in_array($ancienStatut, ['Accepté', 'Fourni']) &&
            $demandeRessource->ressource_disponible_id &&
            !$demandeRessource->est_personnalisee
        ) {

            $ressourceDisponible = $demandeRessource->ressourceDisponible;

            if ($ressourceDisponible && !$this->verifierDisponibiliteStock($ressourceDisponible, $quantiteFournie)) {
                $stockActuel = $this->extraireQuantiteNumerique($ressourceDisponible->quantite_disponible);
                $quantiteDemandee = $this->extraireQuantiteNumerique($quantiteFournie);

                return back()->with(
                    'error',
                    "❌ Stock insuffisant ! Ressource: \"{$ressourceDisponible->nom_ressource}\"\n" .
                    "📊 Stock disponible: {$ressourceDisponible->quantite_disponible}\n" .
                    "📈 Quantité demandée: {$quantiteFournie}\n" .
                    "💡 Veuillez réduire la quantité ou réapprovisionner le stock."
                );
            }
        }

        // Mettre à jour la demande
        $demandeRessource->update([
            'statut' => $nouveauStatut,
            'commentaires' => $commentaires,
            'quantite_fournie' => $quantiteFournie,
            'fourni_par' => Auth::id(),
            'date_reponse' => now()
        ]);

        // ====== NOTIFICATIONS COMPLÈTES ======
        // 1. Notification au demandeur
        $messageDemandeur = $this->genererMessageReponseRessource($demandeRessource, $nouveauStatut, $commentaires);

        $this->creerNotification(
            $demandeRessource->demande_par,
            'ressource_reponse',
            $messageDemandeur,
            route('taches.show', $demandeRessource->tache)
        );

        // 2. Notification au créateur de la tâche (si différent du demandeur)
        if ($demandeRessource->tache->id_user != $demandeRessource->demande_par) {
            $messageCreateur = "📊 Réponse admin à une demande de ressource\n" .
                "📋 Tâche: \"{$demandeRessource->tache->nom}\"\n" .
                "📦 Ressource: \"{$demandeRessource->nom_ressource}\"\n" .
                "📈 Statut: {$this->getStatutIcon($nouveauStatut)} {$nouveauStatut}\n" .
                "👤 Géré par: " . Auth::user()->nom;

            $this->creerNotification(
                $demandeRessource->tache->id_user,
                'ressource_admin_response',
                $messageCreateur,
                route('taches.show', $demandeRessource->tache)
            );
        }

        // 3. Gestion du stock APRÈS validation des quantités
        if ($demandeRessource->ressource_disponible_id && !$demandeRessource->est_personnalisee) {
            $this->gererStockDepuisAdmin($demandeRessource, $ancienStatut, $nouveauStatut, $quantiteFournie);
        }

        $messageSuccess = $this->genererMessageSuccessGestion($nouveauStatut, $demandeRessource->nom_ressource);

        return back()->with('success', $messageSuccess);
    }

    /**
     * NOUVELLE MÉTHODE : Vérifier la disponibilité du stock avant allocation
     */
    private function verifierDisponibiliteStock($ressourceDisponible, $quantiteDemandee)
    {
        try {
            if (!$ressourceDisponible || !$ressourceDisponible->est_disponible) {
                return false;
            }

            $stockActuel = $this->extraireQuantiteNumerique($ressourceDisponible->quantite_disponible);
            $quantiteNumerique = $this->extraireQuantiteNumerique($quantiteDemandee);

            // Vérifier s'il y a assez de stock
            return $stockActuel >= $quantiteNumerique;

        } catch (\Exception $e) {
            \Log::error("Erreur lors de la vérification du stock: " . $e->getMessage());
            return false;
        }
    }

    // ====== MÉTHODES UTILITAIRES ======

    /**
     * Créer une notification avec email
     */
    private function creerNotification($userId, $type, $message, $url = null)
    {
        $user = \App\Models\User::find($userId);
        if (!$user) {
            return;
        }

        // Créer la notification en base
        $notification = \App\Models\Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'message' => $message,
            'url' => $url,
            'lu' => false,
            'created_at' => now()
        ]);

        // Envoyer l'email
        try {
            \Illuminate\Support\Facades\Mail::to($user->email)
                ->send(new \App\Mail\NotificationMail($user, $type, $message, $url));

            \Log::info('Notification admin créée et email envoyé', [
                'notification_id' => $notification->id,
                'user_id' => $userId,
                'type' => $type,
                'admin_id' => Auth::id()
            ]);
        } catch (\Exception $e) {
            \Log::error('Erreur email notification admin: ' . $e->getMessage());
        }

        return $notification;
    }

    /**
     * Extraire la quantité numérique d'une chaîne
     */
    private function extraireQuantiteNumerique($quantiteString)
    {
        preg_match('/\d+(?:\.\d+)?/', $quantiteString, $matches);
        return isset($matches[0]) ? (float) $matches[0] : 0;
    }

    /**
     * Générer le message de réponse
     */
    private function genererMessageReponseRessource($ressource, $nouveauStatut, $commentaires = null)
    {
        $gestionnaire = Auth::user()->nom;
        $statutIcon = $this->getStatutIcon($nouveauStatut);

        $message = "🔔 Réponse administrative à votre demande\n" .
            "📦 Ressource: \"{$ressource->nom_ressource}\"\n" .
            "📊 Statut: {$statutIcon} {$nouveauStatut}\n" .
            "👨‍💼 Géré par: {$gestionnaire} (Admin)\n" .
            "📋 Tâche: \"{$ressource->tache->nom}\"";

        if ($nouveauStatut === 'Accepté') {
            $message .= "\n✅ Votre demande a été acceptée par l'administration !";
        } elseif ($nouveauStatut === 'Refusé') {
            $message .= "\n❌ Votre demande a été refusée par l'administration.";
        } elseif ($nouveauStatut === 'Fourni') {
            $message .= "\n🎉 La ressource vous a été fournie par l'administration !";
        }

        if ($commentaires) {
            $message .= "\n💬 Commentaire admin: " . $commentaires;
        }

        return $message;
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

    /**
     * Générer le message de succès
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
     * Gérer le stock depuis l'interface admin
     */
    private function gererStockDepuisAdmin($demandeRessource, $ancienStatut, $nouveauStatut, $quantiteFournie)
    {
        $ressourceDisponible = $demandeRessource->ressourceDisponible;

        if (!$ressourceDisponible) {
            return;
        }

        // Logique similaire à celle du TacheController mais avec logging admin
        if (!in_array($ancienStatut, ['Accepté', 'Fourni']) && in_array($nouveauStatut, ['Accepté', 'Fourni'])) {
            $this->decrementerStock($ressourceDisponible, $demandeRessource, $quantiteFournie);
        } elseif (in_array($ancienStatut, ['Accepté', 'Fourni']) && $nouveauStatut === 'Refusé') {
            $this->incrementerStock($ressourceDisponible, $demandeRessource);
        }
    }

    /**
     * Décrémenter le stock (simplifié)
     */
    private function decrementerStock($ressourceDisponible, $demande, $quantiteFournie = null)
    {
        try {
            $quantiteADecrémenter = $quantiteFournie ?: $demande->quantite;
            $quantiteNumerique = $this->extraireQuantiteNumerique($quantiteADecrémenter);
            $stockActuel = $this->extraireQuantiteNumerique($ressourceDisponible->quantite_disponible);

            // VÉRIFICATION CRITIQUE : Stock suffisant ?
            if ($quantiteNumerique <= 0) {
                \Log::warning('Tentative de décrémentation avec quantité invalide', [
                    'ressource_id' => $ressourceDisponible->id,
                    'quantite_demandee' => $quantiteADecrémenter,
                    'admin_id' => Auth::id()
                ]);
                return false;
            }

            if ($stockActuel < $quantiteNumerique) {
                \Log::error('ALERTE: Tentative d\'allocation supérieure au stock disponible', [
                    'ressource_id' => $ressourceDisponible->id,
                    'ressource_nom' => $ressourceDisponible->nom_ressource,
                    'stock_actuel' => $stockActuel,
                    'quantite_demandee' => $quantiteNumerique,
                    'admin_id' => Auth::id(),
                    'admin_nom' => Auth::user()->nom,
                    'demande_id' => $demande->id
                ]);

                // Notifier les autres admins de cette tentative
                $this->notifierTentativeAllocationExcessive($ressourceDisponible, $stockActuel, $quantiteNumerique, $demande);
                return false;
            }

            $nouveauStock = $stockActuel - $quantiteNumerique;

            $ressourceDisponible->update([
                'quantite_disponible' => $this->formaterQuantite($nouveauStock, $ressourceDisponible->quantite_disponible),
                'est_disponible' => $nouveauStock > 0
            ]);

            \Log::info('Stock décrementé avec succès par admin', [
                'ressource_id' => $ressourceDisponible->id,
                'ancien_stock' => $stockActuel,
                'nouveau_stock' => $nouveauStock,
                'quantite_allouee' => $quantiteNumerique,
                'admin_id' => Auth::id()
            ]);

            return true;

        } catch (\Exception $e) {
            \Log::error("Erreur critique lors de la décrémentation du stock: " . $e->getMessage(), [
                'ressource_id' => $ressourceDisponible->id ?? 'N/A',
                'demande_id' => $demande->id ?? 'N/A',
                'admin_id' => Auth::id()
            ]);
            return false;
        }
    }

    /**
     * NOUVELLE MÉTHODE : Notifier les admins d'une tentative d'allocation excessive
     */
    private function notifierTentativeAllocationExcessive($ressourceDisponible, $stockActuel, $quantiteDemandee, $demande)
    {
        $admins = \App\Models\User::where('role', 'admin')
            ->where('id', '!=', Auth::id())
            ->get();

        foreach ($admins as $admin) {
            $this->creerNotification(
                $admin->id,
                'allocation_excessive',
                "🚨 ALERTE : Tentative d'allocation excessive bloquée\n" .
                "📦 Ressource: \"{$ressourceDisponible->nom_ressource}\"\n" .
                "📊 Stock disponible: {$stockActuel}\n" .
                "📈 Quantité demandée: {$quantiteDemandee}\n" .
                "👤 Tentative par: " . Auth::user()->nom . "\n" .
                "📋 Tâche: \"{$demande->tache->nom}\"\n" .
                "💡 Action bloquée automatiquement pour préserver l'intégrité du stock",
                route('admin.ressources.show', $ressourceDisponible)
            );
        }
    }

    /**
     * Incrémenter le stock (simplifié)
     */
    private function incrementerStock($ressourceDisponible, $demande)
    {
        try {
            $quantiteARestituer = $demande->quantite_fournie ?: $demande->quantite;
            $quantiteNumerique = $this->extraireQuantiteNumerique($quantiteARestituer);
            $stockActuel = $this->extraireQuantiteNumerique($ressourceDisponible->quantite_disponible);

            if ($quantiteNumerique > 0) {
                $nouveauStock = $stockActuel + $quantiteNumerique;

                $ressourceDisponible->update([
                    'quantite_disponible' => $this->formaterQuantite($nouveauStock, $ressourceDisponible->quantite_disponible),
                    'est_disponible' => $nouveauStock > 0
                ]);

                \Log::info('Stock incrémenté par admin', [
                    'ressource_id' => $ressourceDisponible->id,
                    'ancien_stock' => $stockActuel,
                    'nouveau_stock' => $nouveauStock,
                    'admin_id' => Auth::id()
                ]);
            }
        } catch (\Exception $e) {
            \Log::error("Erreur incrémentation stock admin: " . $e->getMessage());
        }
    }

    /**
     * Formater la quantité
     */
    private function formaterQuantite($nouvelleQuantite, $ancienFormat)
    {
        if (strpos($ancienFormat, 'unité') !== false) {
            return $nouvelleQuantite . ' unités';
        } elseif (strpos($ancienFormat, 'kg') !== false) {
            return $nouvelleQuantite . ' kg';
        } elseif (strpos($ancienFormat, 'L') !== false) {
            return $nouvelleQuantite . ' L';
        }
        return (string) $nouvelleQuantite;
    }

    /**
     * Voir les détails d'une ressource et ses demandes
     */
    public function show(RessourceDisponible $ressource)
    {
        $ressource->load([
            'createur',
            'demandesRessources.tache',
            'demandesRessources.demandePar',
            'demandesRessources.fourniPar'
        ]);

        return view('admin.ressources.show', compact('ressource'));
    }

    /**
     * API pour récupérer les ressources disponibles par type - AMÉLIORÉE
     */
    public function getRessourcesByType(Request $request)
    {
        $type = $request->get('type');

        if (!$type) {
            return response()->json(['error' => 'Type requis'], 400);
        }

        $ressources = RessourceDisponible::where('type_ressource', $type)
            ->orderByDesc('est_disponible') // Disponibles en premier
            ->orderBy('nom_ressource')
            ->get([
                'id',
                'nom_ressource',
                'description',
                'quantite_disponible',
                'est_disponible',
                'localisation'
            ]);

        return response()->json(['ressources' => $ressources]);
    }

    /**
     * Statistiques des ressources pour le dashboard admin
     */
    public function getStats()
    {
        $stats = [
            'total_ressources' => RessourceDisponible::count(),
            'ressources_disponibles' => RessourceDisponible::where('est_disponible', true)->count(),
            'ressources_indisponibles' => RessourceDisponible::where('est_disponible', false)->count(),
            'demandes_en_attente' => TacheRessource::where('statut', 'demandé')->count(),
            'ressources_par_type' => RessourceDisponible::selectRaw('type_ressource, COUNT(*) as total')
                ->groupBy('type_ressource')
                ->pluck('total', 'type_ressource')
                ->toArray()
        ];

        return response()->json($stats);
    }
    
}