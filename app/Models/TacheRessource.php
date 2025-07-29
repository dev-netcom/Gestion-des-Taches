<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TacheRessource extends Model
{
    use HasFactory;

    protected $fillable = [
        'tache_id',
        'ressource_disponible_id',
        'est_personnalisee',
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
        'commentaires',
        'quantite_fournie'
    ];

    protected $casts = [
        'est_personnalisee' => 'boolean',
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

    public function ressourceDisponible()
    {
        return $this->belongsTo(RessourceDisponible::class, 'ressource_disponible_id');
    }

    // Accesseurs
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

    public function getTypeRessourceTextAttribute()
    {
        if ($this->est_personnalisee) {
            return $this->type_ressource . ' (Personnalisée)';
        }

        if ($this->ressourceDisponible) {
            $statut = $this->ressourceDisponible->est_disponible ? 'Disponible' : 'Indisponible';
            return $this->type_ressource . ' (' . $statut . ')';
        }

        return $this->type_ressource;
    }

    public function getNomRessourceCompletAttribute()
    {
        if ($this->est_personnalisee) {
            return $this->nom_ressource . ' (Demande personnalisée)';
        }

        if ($this->ressourceDisponible) {
            $statut = $this->ressourceDisponible->est_disponible ? 'Disponible' : 'Indisponible';
            return $this->nom_ressource . ' (' . $statut . ')';
        }

        return $this->nom_ressource;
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

    public function scopePersonnalisees($query)
    {
        return $query->where('est_personnalisee', true);
    }

    public function scopePredefinis($query)
    {
        return $query->where('est_personnalisee', false);
    }

    // Méthodes
    public function estDisponible()
    {
        if ($this->est_personnalisee) {
            return null; // Les ressources personnalisées n'ont pas de statut de disponibilité
        }

        return $this->ressourceDisponible ? $this->ressourceDisponible->est_disponible : false;
    }

    public function getInfosRessource()
    {
        if ($this->est_personnalisee) {
            return [
                'nom' => $this->nom_ressource,
                'type' => $this->type_ressource,
                'description' => $this->description,
                'est_personnalisee' => true,
                'disponibilite' => 'N/A'
            ];
        }

        if ($this->ressourceDisponible) {
            return [
                'nom' => $this->ressourceDisponible->nom_ressource,
                'type' => $this->ressourceDisponible->type_ressource,
                'description' => $this->ressourceDisponible->description,
                'quantite_totale' => $this->ressourceDisponible->quantite_totale,
                'quantite_disponible' => $this->ressourceDisponible->quantite_disponible,
                'localisation' => $this->ressourceDisponible->localisation,
                'est_personnalisee' => false,
                'disponibilite' => $this->ressourceDisponible->statut_disponibilite
            ];
        }

        return [
            'nom' => $this->nom_ressource,
            'type' => $this->type_ressource,
            'description' => $this->description,
            'est_personnalisee' => false,
            'disponibilite' => 'Inconnue'
        ];
    }
}