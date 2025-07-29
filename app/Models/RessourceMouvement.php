<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RessourceMouvement extends Model
{
    use HasFactory;

    protected $table = 'ressources_mouvements';

    protected $fillable = [
        'ressource_disponible_id',
        'tache_ressource_id',
        'user_id',
        'type_mouvement',
        'quantite_avant',
        'quantite_apres',
        'quantite_mouvement',
        'motif',
        'donnees_supplementaires'
    ];

    protected $casts = [
        'donnees_supplementaires' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // Relations

    /**
     * Relation avec la ressource disponible
     */
    public function ressourceDisponible()
    {
        return $this->belongsTo(RessourceDisponible::class, 'ressource_disponible_id');
    }

    /**
     * Relation avec la demande de ressource de tâche
     */
    public function tacheRessource()
    {
        return $this->belongsTo(TacheRessource::class, 'tache_ressource_id');
    }

    /**
     * Relation avec l'utilisateur qui a effectué le mouvement
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes

    /**
     * Scope pour les mouvements récents
     */
    public function scopeRecents($query, $jours = 7)
    {
        return $query->where('created_at', '>=', now()->subDays($jours));
    }

    /**
     * Scope pour les sorties
     */
    public function scopeSorties($query)
    {
        return $query->where('type_mouvement', 'sortie');
    }

    /**
     * Scope pour les retours
     */
    public function scopeRetours($query)
    {
        return $query->where('type_mouvement', 'retour');
    }

    /**
     * Scope pour les ajustements
     */
    public function scopeAjustements($query)
    {
        return $query->where('type_mouvement', 'ajustement');
    }

    // Accesseurs et Mutateurs

    /**
     * Obtenir le label du type de mouvement
     */
    public function getTypeMouvementLabelAttribute()
    {
        $labels = [
            'sortie' => 'Sortie',
            'retour' => 'Retour',
            'ajustement' => 'Ajustement'
        ];

        return $labels[$this->type_mouvement] ?? 'Inconnu';
    }

    /**
     * Obtenir l'icône du type de mouvement
     */
    public function getTypeMouvementIconeAttribute()
    {
        $icones = [
            'sortie' => 'fas fa-arrow-down text-danger',
            'retour' => 'fas fa-arrow-up text-success',
            'ajustement' => 'fas fa-edit text-warning'
        ];

        return $icones[$this->type_mouvement] ?? 'fas fa-exchange-alt';
    }

    /**
     * Obtenir la couleur du badge
     */
    public function getBadgeColorAttribute()
    {
        $couleurs = [
            'sortie' => 'danger',
            'retour' => 'success',
            'ajustement' => 'warning'
        ];

        return $couleurs[$this->type_mouvement] ?? 'secondary';
    }

    // Méthodes statiques

    /**
     * Créer un mouvement de sortie
     */
    public static function creerSortie($ressourceId, $tacheRessourceId, $userId, $quantiteAvant, $quantiteApres, $quantiteMouvement, $motif = null)
    {
        return self::create([
            'ressource_disponible_id' => $ressourceId,
            'tache_ressource_id' => $tacheRessourceId,
            'user_id' => $userId,
            'type_mouvement' => 'sortie',
            'quantite_avant' => $quantiteAvant,
            'quantite_apres' => $quantiteApres,
            'quantite_mouvement' => $quantiteMouvement,
            'motif' => $motif
        ]);
    }

    /**
     * Créer un mouvement de retour
     */
    public static function creerRetour($ressourceId, $tacheRessourceId, $userId, $quantiteAvant, $quantiteApres, $quantiteMouvement, $motif = null)
    {
        return self::create([
            'ressource_disponible_id' => $ressourceId,
            'tache_ressource_id' => $tacheRessourceId,
            'user_id' => $userId,
            'type_mouvement' => 'retour',
            'quantite_avant' => $quantiteAvant,
            'quantite_apres' => $quantiteApres,
            'quantite_mouvement' => $quantiteMouvement,
            'motif' => $motif
        ]);
    }

    /**
     * Créer un mouvement d'ajustement
     */
    public static function creerAjustement($ressourceId, $userId, $quantiteAvant, $quantiteApres, $quantiteMouvement, $motif = null)
    {
        return self::create([
            'ressource_disponible_id' => $ressourceId,
            'tache_ressource_id' => null,
            'user_id' => $userId,
            'type_mouvement' => 'ajustement',
            'quantite_avant' => $quantiteAvant,
            'quantite_apres' => $quantiteApres,
            'quantite_mouvement' => $quantiteMouvement,
            'motif' => $motif
        ]);
    }

    /**
     * Obtenir les mouvements par période
     */
    public static function getMovementsParPeriode($ressourceId = null, $periode = 'semaine')
    {
        $query = self::with(['ressourceDisponible', 'user']);

        if ($ressourceId) {
            $query->where('ressource_disponible_id', $ressourceId);
        }

        switch ($periode) {
            case 'jour':
                $query->where('created_at', '>=', now()->startOfDay());
                break;
            case 'semaine':
                $query->where('created_at', '>=', now()->startOfWeek());
                break;
            case 'mois':
                $query->where('created_at', '>=', now()->startOfMonth());
                break;
            case 'annee':
                $query->where('created_at', '>=', now()->startOfYear());
                break;
        }

        return $query->orderByDesc('created_at')->get();
    }

    /**
     * Nettoyer les anciens mouvements (plus de X jours)
     */
    public static function nettoyerAnciensMouvements($joursPourConserver = 365)
    {
        return self::where('created_at', '<', now()->subDays($joursPourConserver))->delete();
    }
}