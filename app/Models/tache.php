<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Tache extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'desc',
        'id_user',
        'assigned_to',
        'statut',
        'date_debut',
        'date_fin',
        'duree_prevue_jours'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'date_debut' => 'date',
        'date_fin' => 'date'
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

    // Méthodes utilitaires existantes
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

    // Nouvelles méthodes pour la gestion des dates

    /**
     * Calculer la date de fin basée sur la date de début et la durée prévue
     */
    public function calculerDateFin($dateDebut = null, $dureePrevue = null)
    {
        $dateDebut = $dateDebut ? Carbon::parse($dateDebut) : ($this->date_debut ? Carbon::parse($this->date_debut) : Carbon::now());
        $duree = $dureePrevue ?? $this->duree_prevue_jours;

        if (!$duree) {
            return null;
        }

        switch ($this->statut) {
            case 'En cours':
                return $dateDebut->copy()->addDays($duree);

            case 'En revision':
                // Durée prévue + maximum 2 jours pour la révision
                return $dateDebut->copy()->addDays($duree + 2);

            case 'A faire':
            case 'Final':
            default:
                return $dateDebut->copy()->addDays($duree);
        }
    }

    /**
     * Vérifier si la tâche est en retard
     */
    public function estEnRetard()
    {
        if (!$this->date_fin || $this->statut === 'Final') {
            return false;
        }

        return Carbon::now()->gt(Carbon::parse($this->date_fin));
    }

    /**
     * Obtenir le nombre de jours restants
     */
    public function getJoursRestants()
    {
        if (!$this->date_fin || $this->statut === 'Final') {
            return null;
        }

        $joursRestants = Carbon::now()->diffInDays(Carbon::parse($this->date_fin), false);
        return $joursRestants >= 0 ? $joursRestants : 0;
    }

    /**
     * Obtenir la durée totale de la tâche en jours
     */
    public function getDureeTotale()
    {
        if (!$this->date_debut || !$this->date_fin) {
            return null;
        }

        return Carbon::parse($this->date_debut)->diffInDays(Carbon::parse($this->date_fin));
    }

    /**
     * Mettre à jour la date de fin lors du changement de statut
     */
    public function mettreAJourDateFinPourStatut($nouveauStatut)
    {
        $maintenant = Carbon::now();

        switch ($nouveauStatut) {
            case 'En cours':
                // Si pas de date de début, l'initialiser à maintenant
                if (!$this->date_debut) {
                    $this->date_debut = $maintenant->toDateString();
                }

                // Calculer la date de fin si on a une durée prévue
                if ($this->duree_prevue_jours) {
                    $this->date_fin = $this->calculerDateFin()->toDateString();
                }
                break;

            case 'En revision':
                // Ajouter 2 jours maximum pour la révision
                if ($this->date_fin) {
                    $dateFin = Carbon::parse($this->date_fin);
                    $this->date_fin = $dateFin->copy()->addDays(2)->toDateString();
                } else if ($this->date_debut && $this->duree_prevue_jours) {
                    $this->date_fin = $this->calculerDateFin()->toDateString();
                }
                break;

            case 'Final':
                // La tâche est terminée, garder la date de fin actuelle
                break;

            case 'A faire':
                // Si retour en "A faire" depuis "En revision", ajuster si nécessaire
                if ($this->statut == 'En revision' && $this->date_debut && $this->duree_prevue_jours) {
                    $this->date_fin = Carbon::parse($this->date_debut)->addDays($this->duree_prevue_jours)->toDateString();
                }
                break;
        }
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

    public function scopeEnRetard($query)
    {
        return $query->where('date_fin', '<', Carbon::now())
            ->whereNotIn('statut', ['Final']);
    }

    public function scopeAvecDates($query)
    {
        return $query->whereNotNull('date_debut')
            ->whereNotNull('date_fin');
    }
    public function verifierEtNotifierEcheance()
    {
        $maintenant = Carbon::now();
        $dateFin = Carbon::parse($this->date_fin);
        $diffHeures = $maintenant->diffInHours($dateFin, false);

        if ($this->statut === 'En cours' && $diffHeures <= 24 && $diffHeures > 23) {
            $this->notifierEcheance('Il reste moins de 24h pour terminer la tâche "' . $this->nom . '"', 'warning');
        }

        if ($this->statut === 'En revision' && $diffHeures <= 12 && $diffHeures > 11) {
            $this->notifierEcheance('Il reste moins de 12h pour la révision de la tâche "' . $this->nom . '"', 'danger');
        }
    }
    public function notifierEcheance($message, $type)
    {
        $destinataires = [$this->assigned_to, $this->id_user];

        foreach ($destinataires as $userId) {
            // Vérifier si une notification similaire n’existe pas déjà
            $dejaNotifie = Notification::where('user_id', $userId)
                ->where('message', $message)
                ->whereDate('created_at', Carbon::today())
                ->exists();

            if (!$dejaNotifie) {
                Notification::create([
                    'user_id' => $userId,
                    'type' => 'alerte_echeance',
                    'message' => $message,
                    'url' => route('taches.show', $this->id),
                    'lu' => false,
                ]);
            }
        }
    }


}