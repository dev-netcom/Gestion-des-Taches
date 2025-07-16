<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'message',
        'url',
        'lu',
        'created_at'
    ];

    protected $casts = [
        'lu' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relations
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Accesseurs
    public function getTypeIconeAttribute()
    {
        $icones = [
            'tache_assignee' => 'fas fa-user-check text-success',
            'tache_en_revision' => 'fas fa-eye text-warning',
            'tache_validee' => 'fas fa-check-circle text-success',
            'tache_refusee' => 'fas fa-times-circle text-danger',
            'document_ajoute' => 'fas fa-file text-info',
            'equipe_ajoutee' => 'fas fa-users text-primary',
            'equipe_retiree' => 'fas fa-user-minus text-secondary',
            'ressource_demandee' => 'fas fa-box text-warning',
            'ressource_reponse' => 'fas fa-reply text-info',
            'commentaire_ajoute' => 'fas fa-comment text-primary',
        ];
        return $icones[$this->type] ?? 'fas fa-bell text-secondary';
    }

    public function getTypeBadgeAttribute()
    {
        $badges = [
            'tache_assignee' => 'success',
            'tache_en_revision' => 'warning',
            'tache_validee' => 'success',
            'tache_refusee' => 'danger',
            'document_ajoute' => 'info',
            'equipe_ajoutee' => 'primary',
            'equipe_retiree' => 'secondary',
            'ressource_demandee' => 'warning',
            'ressource_reponse' => 'info',
            'commentaire_ajoute' => 'primary',
        ];
        return $badges[$this->type] ?? 'secondary';
    }

    // Scopes
    public function scopeNonLues($query)
    {
        return $query->where('lu', false);
    }

    public function scopeLues($query)
    {
        return $query->where('lu', true);
    }

    public function scopeRecentes($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    public function scopeParType($query, $type)
    {
        return $query->where('type', $type);
    }

    // Méthodes utilitaires
    public function marquerCommeLue()
    {
        $this->update(['lu' => true]);
    }

    public function marquerCommeNonLue()
    {
        $this->update(['lu' => false]);
    }
}