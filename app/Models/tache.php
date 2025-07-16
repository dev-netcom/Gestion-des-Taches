<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tache extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'desc',
        'id_user',
        'assigned_to',
        'statut'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relations
    public function createur()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function documents()
    {
        return $this->hasMany(TacheDocument::class);
    }

    public function equipe()
    {
        return $this->hasMany(TacheEquipe::class);
    }

    public function ressources()
    {
        return $this->hasMany(TacheRessource::class);
    }

    public function membresEquipe()
    {
        return $this->belongsToMany(User::class, 'tache_equipe')->withTimestamps();
    }

    /**
     * Relation avec les commentaires
     */
    public function commentaires()
    {
        return $this->hasMany(TacheCommentaire::class);
    }

    // Méthodes utilitaires
    public function peutGererEquipe($userId)
    {
        return $this->assigned_to == $userId;
    }

    public function peutGererRessources($userId)
    {
        return $this->id_user == $userId;
    }

    public function estMembreEquipe($userId)
    {
        return $this->equipe()->where('user_id', $userId)->exists() || 
               $this->assigned_to == $userId;
    }

    /**
     * Méthodes utilitaires pour les badges et couleurs
     */
    public function getStatutBadgeAttribute()
    {
        $badges = [
            'A faire' => 'secondary',
            'En cours' => 'primary',
            'En revision' => 'warning',
            'Final' => 'success'
        ];
        
        return $badges[$this->statut] ?? 'secondary';
    }

    // Scopes
    public function scopeCreatedBy($query, $userId)
    {
        return $query->where('id_user', $userId);
    }

    public function scopeAssignedTo($query, $userId)
    {
        return $query->where('assigned_to', $userId);
    }

    public function scopeWithStatus($query, $status)
    {
        return $query->where('statut', $status);
    }
}