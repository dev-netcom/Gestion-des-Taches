<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class NotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $type;
    public $message;
    public $url;
    public $subject;
    
    public function __construct($user, $type, $message, $url = null)
    {
        $this->user = $user;
        $this->type = $type;
        $this->message = $message;
        $this->url = $url;
        $this->subject = $this->getSubjectByType($type);
    }
    
    public function build()
    {
        return $this->subject($this->subject)
                    ->view('notifications.notification') 
                    ->with([
                        'userName' => $this->user->nom,
                        'notificationType' => $this->type,
                        'notificationMessage' => $this->message,
                        'notificationUrl' => $this->url,
                        'typeIcon' => $this->getTypeIcon(),
                        'typeColor' => $this->getTypeColor(),
                        'subject' => $this->subject
                    ]);
    }
    
    private function getSubjectByType($type)
    {
        $subjects = [
            // Notifications de tâches existantes
            'tache_assignee' => 'Nouvelle tâche assignée',
            'tache_en_revision' => 'Tâche en révision',
            'tache_validee' => 'Tâche validée',
            'tache_refusee' => 'Tâche refusée',
            'document_ajoute' => 'Nouveau document ajouté',
            'equipe_ajoutee' => 'Ajouté à une équipe',
            'equipe_retiree' => 'Retiré d\'une équipe',
            'commentaire_ajoute' => 'Nouveau commentaire',
            'compte_cree' => 'Bienvenue ! Votre compte a été créé',
            'statut_change' => 'Changement de statut d\'une tâche',
            'test' => 'Test de notification email',
            'alerte_echeance' => 'Alerte échéance d\'une tâche',
            'delai_depasse' => 'Tâche en retard',

            // ====== NOUVELLES NOTIFICATIONS RESSOURCES ======
            'ressource_demandee' => '📦 Nouvelle demande de ressource',
            'ressource_reponse' => '✉️ Réponse à votre demande de ressource',
            'ressource_update' => '🔄 Mise à jour de ressource',
            'ressource_admin_update' => '👨‍💼 Gestion de ressource (Admin)',
            'stock_critique' => '⚠️ Alerte stock critique',
            'stock_insuffisant' => '❌ Stock insuffisant',
            'ressource_assignee' => '🎯 Ressource assignée',
            'ressource_retournee' => '↩️ Ressource retournée',
            'ressource_expiration' => '⏰ Ressource bientôt à retourner'
        ];
        
        return $subjects[$type] ?? 'Nouvelle notification';
    }
    
    private function getTypeIcon()
    {
        $icones = [
            // Icônes existantes
            'tache_assignee' => '✅',
            'tache_en_revision' => '👀',
            'tache_validee' => '✅',
            'tache_refusee' => '❌',
            'document_ajoute' => '📄',
            'equipe_ajoutee' => '👥',
            'equipe_retiree' => '👤',
            'commentaire_ajoute' => '💬',
            'compte_cree' => '🎉',
            'statut_change' => '🔄',
            'test' => '🧪',
            'alerte_echeance' => '⏰',
            'delai_depasse' => '⏱️',

            // ====== NOUVELLES ICÔNES RESSOURCES ======
            'ressource_demandee' => '📦',
            'ressource_reponse' => '✉️',
            'ressource_update' => '🔄',
            'ressource_admin_update' => '👨‍💼',
            'stock_critique' => '⚠️',
            'stock_insuffisant' => '❌',
            'ressource_assignee' => '🎯',
            'ressource_retournee' => '↩️',
            'ressource_expiration' => '⏰'
        ];
        
        return $icones[$this->type] ?? '🔔';
    }
    
    private function getTypeColor()
    {
        $colors = [
            // Couleurs existantes
            'tache_assignee' => '#28a745',
            'tache_en_revision' => '#ffc107',
            'tache_validee' => '#28a745',
            'tache_refusee' => '#dc3545',
            'document_ajoute' => '#17a2b8',
            'equipe_ajoutee' => '#007bff',
            'equipe_retiree' => '#6c757d',
            'commentaire_ajoute' => '#007bff',
            'compte_cree' => '#28a745',
            'statut_change' => '#fd7e14',
            'alerte_echeance' => '#ffc107',
            'delai_depasse' => '#dc3545',
            'test' => '#17a2b8',

            // ====== NOUVELLES COULEURS RESSOURCES ======
            'ressource_demandee' => '#007bff',      // Bleu - nouvelle demande
            'ressource_reponse' => '#28a745',       // Vert - réponse positive
            'ressource_update' => '#fd7e14',        // Orange - mise à jour
            'ressource_admin_update' => '#6f42c1',  // Violet - action admin
            'stock_critique' => '#ffc107',          // Jaune - attention
            'stock_insuffisant' => '#dc3545',       // Rouge - alerte
            'ressource_assignee' => '#20c997',      // Turquoise - assignation
            'ressource_retournee' => '#6c757d',     // Gris - retour
            'ressource_expiration' => '#fd7e14'     // Orange - expiration
        ];
        
        return $colors[$this->type] ?? '#6c757d';
    }

    /**
     * Obtenir le template d'email selon le type (pour personnalisation future)
     */
    public function getTemplate()
    {
        // Types nécessitant un template spécial
        $specialTemplates = [
            'ressource_demandee',
            'ressource_reponse',
            'stock_critique',
            'stock_insuffisant'
        ];

        if (in_array($this->type, $specialTemplates)) {
            return 'notifications.ressource-notification';
        }

        return 'notifications.notification';
    }

    /**
     * Obtenir la priorité de l'email
     */
    public function getPriorite()
    {
        $hautePriorite = [
            'stock_critique',
            'stock_insuffisant',
            'delai_depasse',
            'ressource_reponse'
        ];

        return in_array($this->type, $hautePriorite) ? 'high' : 'normal';
    }

    /**
     * Déterminer si l'email doit être envoyé immédiatement ou en différé
     */
    public function shouldSendImmediately()
    {
        $envoyerImmediat = [
            'ressource_reponse',
            'stock_critique',
            'stock_insuffisant',
            'tache_assignee',
            'delai_depasse'
        ];

        return in_array($this->type, $envoyerImmediat);
    }
}