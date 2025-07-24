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
            'tache_assignee' => 'Nouvelle tâche assignée',
            'tache_en_revision' => 'Tâche en révision',
            'tache_validee' => 'Tâche validée',
            'tache_refusee' => 'Tâche refusée',
            'document_ajoute' => 'Nouveau document ajouté',
            'equipe_ajoutee' => 'Ajouté à une équipe',
            'equipe_retiree' => 'Retiré d\'une équipe',
            'ressource_demandee' => 'Demande de ressource',
            'ressource_reponse' => 'Réponse à votre demande de ressource',
            'commentaire_ajoute' => 'Nouveau commentaire',
            'compte_cree' => 'Bienvenue ! Votre compte a été créé',
            'statut_change' => 'Changement de statut d\'une tâche',
            'test' => 'Test de notification email'
        ];
        return $subjects[$type] ?? 'Nouvelle notification';
    }
    private function getTypeIcon()
    {
        $icones = [
            'tache_assignee' => '✅',
            'tache_en_revision' => '👀',
            'tache_validee' => '✅',
            'tache_refusee' => '❌',
            'document_ajoute' => '📄',
            'equipe_ajoutee' => '👥',
            'equipe_retiree' => '👤',
            'ressource_demandee' => '📦',
            'ressource_reponse' => '↩️',
            'commentaire_ajoute' => '💬',
            'compte_cree' => '🎉',
            'statut_change' => '🔄',
            'test' => '🧪'
        ];
        return $icones[$this->type] ?? '🔔';
    }
    private function getTypeColor()
    {
        $colors = [
            'tache_assignee' => '#28a745',
            'tache_en_revision' => '#ffc107',
            'tache_validee' => '#28a745',
            'tache_refusee' => '#dc3545',
            'document_ajoute' => '#17a2b8',
            'equipe_ajoutee' => '#007bff',
            'equipe_retiree' => '#6c757d',
            'ressource_demandee' => '#ffc107',
            'ressource_reponse' => '#17a2b8',
            'commentaire_ajoute' => '#007bff',
            'compte_cree' => '#28a745',
            'statut_change' => '#fd7e14',
            'test' => '#17a2b8'
        ];
        return $colors[$this->type] ?? '#6c757d';
    }
}