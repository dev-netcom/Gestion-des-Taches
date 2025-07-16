<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TacheRessource extends Model
{
    use HasFactory;

    protected $fillable = [
        'tache_id',
        'nom_ressource',
        'type_ressource',
        'description',
        'quantite',
        'date_debut_souhaitee',
        'date_fin_souhaitee',
        'priorite',
        'statut',
        'demande_par',
        'fourni_par',
        'date_demande',
        'date_reponse',
        'commentaires'
    ];

    protected $casts = [
        'date_debut_souhaitee' => 'date',
        'date_fin_souhaitee' => 'date',
        'date_demande' => 'datetime',
        'date_reponse' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relations
    public function tache()
    {
        return $this->belongsTo(Tache::class);
    }

    public function demandePar()
    {
        return $this->belongsTo(User::class, 'demande_par');
    }

    public function fourniPar()
    {
        return $this->belongsTo(User::class, 'fourni_par');
    }

    // Accesseurs
    // Dans TacheRessource.php - Remplacer la méthode getStatutBadgeAttribute

public function getStatutBadgeAttribute()
{
    $badges = [
        'demandé' => 'warning',
        'Accepté' => 'info',
        'Refusé' => 'danger',
        'Fourni' => 'success'
    ];
    return $badges[$this->statut] ?? 'secondary';
}

    public function getPrioriteBadgeAttribute()
    {
        $badges = [
            'faible' => 'secondary',
            'normale' => 'primary',
            'élevée' => 'danger'
        ];
        return $badges[$this->priorite] ?? 'secondary';
    }

    public function getTypeRessourceBadgeAttribute()
    {
        $badges = [
            'matériel' => 'info',
            'logiciel' => 'success',
            'espace' => 'warning',
            'transport' => 'primary',
            'financier' => 'danger',
            'humain' => 'dark',
            'service' => 'secondary'
        ];
        return $badges[$this->type_ressource] ?? 'secondary';
    }

    public function getTypeRessourceIconeAttribute()
    {
        $icons = [
            'matériel' => 'fas fa-tools',
            'logiciel' => 'fas fa-laptop-code',
            'espace' => 'fas fa-building',
            'transport' => 'fas fa-car',
            'financier' => 'fas fa-dollar-sign',
            'humain' => 'fas fa-users',
            'service' => 'fas fa-concierge-bell'
        ];
        return $icons[$this->type_ressource] ?? 'fas fa-box';
    }

    public function getPrioriteIconeAttribute()
    {
        $icons = [
            'faible' => 'fas fa-arrow-down',
            'normale' => 'fas fa-minus',
            'élevée' => 'fas fa-arrow-up'
        ];
        return $icons[$this->priorite] ?? 'fas fa-minus';
    }

    // Scopes
    public function scopeWithStatus($query, $status)
    {
        return $query->where('statut', $status);
    }

    public function scopeWithPriority($query, $priority)
    {
        return $query->where('priorite', $priority);
    }

    public function scopeWithType($query, $type)
    {
        return $query->where('type_ressource', $type);
    }

    public function scopeRequestedBy($query, $userId)
    {
        return $query->where('demande_par', $userId);
    }

    public function scopeProvidedBy($query, $userId)
    {
        return $query->where('fourni_par', $userId);
    }
}