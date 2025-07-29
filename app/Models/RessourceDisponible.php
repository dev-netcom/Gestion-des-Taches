<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class RessourceDisponible extends Model
{
    use HasFactory;
    
    protected $table = 'ressources_disponibles';

    protected $fillable = [
        'nom_ressource',
        'type_ressource',
        'description',
        'quantite_disponible',
        'est_disponible',
        'localisation',
        'notes',
        'cree_par'
    ];

    protected $casts = [
        'est_disponible' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // ===== RELATIONS =====

    /**
     * Relation avec le créateur de la ressource
     */
    public function createur()
    {
        return $this->belongsTo(User::class, 'cree_par');
    }

    /**
     * Relation avec les demandes de ressources
     */
    public function demandesRessources()
    {
        return $this->hasMany(TacheRessource::class, 'ressource_disponible_id');
    }

    /**
     * Relation avec les mouvements de stock
     */
    public function mouvements()
    {
        return $this->hasMany(RessourceMouvement::class, 'ressource_disponible_id');
    }

    // ===== ACCESSEURS =====

    /**
     * Obtenir le statut de disponibilité en texte
     */
    public function getStatutDisponibiliteAttribute()
    {
        return $this->est_disponible ? 'Disponible' : 'Indisponible';
    }

    /**
     * Obtenir la classe CSS pour le badge de disponibilité
     */
    public function getStatutDisponibiliteBadgeAttribute()
    {
        return $this->est_disponible ? 'success' : 'danger';
    }

    /**
     * Obtenir la classe CSS pour le badge de type
     */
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

    /**
     * Obtenir l'icône du type de ressource
     */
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

    /**
     * Obtenir la quantité totale (pour affichage)
     */
    public function getQuantiteTotaleAttribute()
    {
        // Pour l'instant, on retourne la quantité disponible
        // Dans une version future, on pourrait calculer depuis les mouvements
        return $this->quantite_disponible;
    }

    /**
     * Obtenir la quantité numérique pure
     */
    public function getQuantiteNumeriqueAttribute()
    {
        return $this->extraireQuantiteNumerique($this->quantite_disponible);
    }

    // ===== SCOPES =====

    /**
     * Scope pour les ressources disponibles
     */
    public function scopeDisponibles($query)
    {
        return $query->where('est_disponible', true);
    }

    /**
     * Scope pour les ressources indisponibles
     */
    public function scopeIndisponibles($query)
    {
        return $query->where('est_disponible', false);
    }

    /**
     * Scope pour filtrer par type
     */
    public function scopeParType($query, $type)
    {
        return $query->where('type_ressource', $type);
    }

    /**
     * Scope pour rechercher par nom ou description
     */
    public function scopeRecherche($query, $terme)
    {
        return $query->where(function ($q) use ($terme) {
            $q->where('nom_ressource', 'like', '%' . $terme . '%')
              ->orWhere('description', 'like', '%' . $terme . '%');
        });
    }

    /**
     * Scope pour les ressources avec stock critique
     */
    public function scopeStockCritique($query, $seuil = 1)
    {
        return $query->where('est_disponible', true)
                    ->where(function ($q) use ($seuil) {
                        // Pour les ressources avec quantité numérique
                        $q->whereRaw('CAST(REGEXP_SUBSTR(quantite_disponible, "[0-9]+(\.[0-9]+)?") AS DECIMAL(10,2)) <= ?', [$seuil]);
                    });
    }

    // ===== MÉTHODES PUBLIQUES =====

    /**
     * Vérifier si la ressource est disponible en quantité suffisante
     */
    public function estDisponibleEnQuantite($quantiteDemandee)
    {
        try {
            if (!$this->est_disponible) {
                return false;
            }

            $stockActuel = $this->extraireQuantiteNumerique($this->quantite_disponible);
            $quantiteNumerique = $this->extraireQuantiteNumerique($quantiteDemandee);

            return $stockActuel >= $quantiteNumerique;

        } catch (\Exception $e) {
            Log::error('Erreur vérification disponibilité quantité: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Réduire la quantité disponible
     */
    public function reduireQuantite($quantite, $motif = null)
    {
        try {
            $quantiteActuelle = $this->extraireQuantiteNumerique($this->quantite_disponible);
            $quantiteAReduire = $this->extraireQuantiteNumerique($quantite);
            
            if ($quantiteAReduire <= 0) {
                Log::warning('Tentative de réduction avec quantité invalide', [
                    'ressource_id' => $this->id,
                    'quantite' => $quantite
                ]);
                return false;
            }

            if ($quantiteActuelle < $quantiteAReduire) {
                Log::warning('Tentative de réduction supérieure au stock', [
                    'ressource_id' => $this->id,
                    'stock_actuel' => $quantiteActuelle,
                    'quantite_demandee' => $quantiteAReduire
                ]);
                return false;
            }

            $nouvelleQuantite = max(0, $quantiteActuelle - $quantiteAReduire);
            
            $this->update([
                'quantite_disponible' => $this->formaterQuantite($nouvelleQuantite),
                'est_disponible' => $nouvelleQuantite > 0
            ]);

            // Créer un mouvement si le modèle existe
            if (class_exists('App\\Models\\RessourceMouvement')) {
                RessourceMouvement::creerSortie(
                    $this->id,
                    null,
                    auth()->id(),
                    $this->formaterQuantite($quantiteActuelle),
                    $this->quantite_disponible,
                    $quantite,
                    $motif
                );
            }

            Log::info('Quantité réduite avec succès', [
                'ressource_id' => $this->id,
                'ancienne_quantite' => $quantiteActuelle,
                'nouvelle_quantite' => $nouvelleQuantite
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Erreur lors de la réduction de quantité: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Augmenter la quantité disponible
     */
    public function augmenterQuantite($quantite, $motif = null)
    {
        try {
            $quantiteActuelle = $this->extraireQuantiteNumerique($this->quantite_disponible);
            $quantiteAAjouter = $this->extraireQuantiteNumerique($quantite);
            
            if ($quantiteAAjouter <= 0) {
                Log::warning('Tentative d\'augmentation avec quantité invalide', [
                    'ressource_id' => $this->id,
                    'quantite' => $quantite
                ]);
                return false;
            }

            $nouvelleQuantite = $quantiteActuelle + $quantiteAAjouter;
            
            $this->update([
                'quantite_disponible' => $this->formaterQuantite($nouvelleQuantite),
                'est_disponible' => true
            ]);

            // Créer un mouvement si le modèle existe
            if (class_exists('App\\Models\\RessourceMouvement')) {
                RessourceMouvement::creerRetour(
                    $this->id,
                    null,
                    auth()->id(),
                    $this->formaterQuantite($quantiteActuelle),
                    $this->quantite_disponible,
                    $quantite,
                    $motif
                );
            }

            Log::info('Quantité augmentée avec succès', [
                'ressource_id' => $this->id,
                'ancienne_quantite' => $quantiteActuelle,
                'nouvelle_quantite' => $nouvelleQuantite
            ]);

            return true;

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'augmentation de quantité: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Vérifier et corriger la disponibilité
     */
    public function verifierDisponibilite()
    {
        try {
            $quantiteNumerique = $this->extraireQuantiteNumerique($this->quantite_disponible);
            $nouvelleDisponibilite = $quantiteNumerique > 0;
            
            if ($this->est_disponible !== $nouvelleDisponibilite) {
                $this->update(['est_disponible' => $nouvelleDisponibilite]);
                
                Log::info('Disponibilité corrigée', [
                    'ressource_id' => $this->id,
                    'ancienne_disponibilite' => $this->est_disponible,
                    'nouvelle_disponibilite' => $nouvelleDisponibilite
                ]);
            }
            
            return $nouvelleDisponibilite;

        } catch (\Exception $e) {
            Log::error('Erreur vérification disponibilité: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtenir les statistiques d'utilisation
     */
    public function getStatistiquesUtilisation()
    {
        try {
            $stats = [
                'total_demandes' => $this->demandesRessources()->count(),
                'demandes_acceptees' => $this->demandesRessources()->where('statut', 'Accepté')->count(),
                'demandes_fournies' => $this->demandesRessources()->where('statut', 'Fourni')->count(),
                'demandes_refusees' => $this->demandesRessources()->where('statut', 'Refusé')->count(),
                'demandes_en_attente' => $this->demandesRessources()->where('statut', 'demandé')->count(),
            ];

            $stats['taux_acceptation'] = $stats['total_demandes'] > 0 
                ? round(($stats['demandes_acceptees'] + $stats['demandes_fournies']) / $stats['total_demandes'] * 100, 2)
                : 0;

            return $stats;

        } catch (\Exception $e) {
            Log::error('Erreur calcul statistiques: ' . $e->getMessage());
            return [];
        }
    }

    // ===== MÉTHODES PRIVÉES =====

    /**
     * Extraire la quantité numérique d'une chaîne
     */
    private function extraireQuantiteNumerique($quantiteString)
    {
        if (empty($quantiteString)) {
            return 0;
        }

        // Gérer les cas spéciaux
        if (stripos($quantiteString, 'illimité') !== false || 
            stripos($quantiteString, 'unlimited') !== false) {
            return PHP_INT_MAX;
        }

        // Extraire le nombre avec gestion des décimales
        preg_match('/\d+(?:\.\d+)?/', (string)$quantiteString, $matches);
        return isset($matches[0]) ? (float)$matches[0] : 0;
    }

    /**
     * Formater la quantité selon le format existant
     */
    private function formaterQuantite($nouvelleQuantite)
    {
        $ancienFormat = $this->getOriginal('quantite_disponible') ?? $this->quantite_disponible;
        
        if (empty($ancienFormat)) {
            return (string) $nouvelleQuantite;
        }

        // Conserver l'unité de l'ancien format
        if (stripos($ancienFormat, 'unité') !== false) {
            return $nouvelleQuantite . ($nouvelleQuantite > 1 ? ' unités' : ' unité');
        } elseif (stripos($ancienFormat, 'kg') !== false) {
            return $nouvelleQuantite . ' kg';
        } elseif (stripos($ancienFormat, 'L') !== false || stripos($ancienFormat, 'litre') !== false) {
            return $nouvelleQuantite . ' L';
        } elseif (stripos($ancienFormat, 'h') !== false || stripos($ancienFormat, 'heure') !== false) {
            return $nouvelleQuantite . ' h';
        } elseif (stripos($ancienFormat, 'm²') !== false) {
            return $nouvelleQuantite . ' m²';
        } elseif (stripos($ancienFormat, '€') !== false || stripos($ancienFormat, 'euro') !== false) {
            return $nouvelleQuantite . ' €';
        }

        return (string) $nouvelleQuantite;
    }

    // ===== MÉTHODES STATIQUES =====

    /**
     * Obtenir les types de ressources disponibles
     */
    public static function getTypesRessources()
    {
        return [
            'matériel' => [
                'label' => 'Matériel',
                'icon' => 'fas fa-tools',
                'badge' => 'info'
            ],
            'logiciel' => [
                'label' => 'Logiciel',
                'icon' => 'fas fa-laptop-code',
                'badge' => 'success'
            ],
            'espace' => [
                'label' => 'Espace',
                'icon' => 'fas fa-building',
                'badge' => 'warning'
            ],
            'transport' => [
                'label' => 'Transport',
                'icon' => 'fas fa-car',
                'badge' => 'primary'
            ],
            'financier' => [
                'label' => 'Financier',
                'icon' => 'fas fa-dollar-sign',
                'badge' => 'danger'
            ],
            'humain' => [
                'label' => 'Humain',
                'icon' => 'fas fa-users',
                'badge' => 'dark'
            ],
            'service' => [
                'label' => 'Service',
                'icon' => 'fas fa-concierge-bell',
                'badge' => 'secondary'
            ]
        ];
    }

    /**
     * Obtenir les statistiques globales des ressources
     */
    public static function getStatistiquesGlobales()
    {
        try {
            return [
                'total' => self::count(),
                'disponibles' => self::where('est_disponible', true)->count(),
                'indisponibles' => self::where('est_disponible', false)->count(),
                'par_type' => self::selectRaw('type_ressource, COUNT(*) as total')
                    ->groupBy('type_ressource')
                    ->pluck('total', 'type_ressource')
                    ->toArray(),
                'stock_critique' => self::stockCritique()->count(),
                'plus_demandees' => self::withCount('demandesRessources')
                    ->orderByDesc('demandes_ressources_count')
                    ->limit(5)
                    ->get()
            ];

        } catch (\Exception $e) {
            Log::error('Erreur calcul statistiques globales: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Nettoyer les ressources obsolètes
     */
    public static function nettoyerRessourcesObsoletes($joursInactivite = 365)
    {
        try {
            // Ressources sans demandes depuis X jours et sans stock
            $ressourcesObsoletes = self::where('est_disponible', false)
                ->where('updated_at', '<', now()->subDays($joursInactivite))
                ->whereDoesntHave('demandesRessources', function ($query) use ($joursInactivite) {
                    $query->where('created_at', '>=', now()->subDays($joursInactivite));
                })
                ->get();

            $count = 0;
            foreach ($ressourcesObsoletes as $ressource) {
                // Vérifier qu'il n'y a pas de demandes actives
                if ($ressource->demandesRessources()->whereIn('statut', ['demandé', 'Accepté', 'Fourni'])->count() === 0) {
                    $ressource->delete();
                    $count++;
                }
            }

            Log::info("Nettoyage ressources obsolètes terminé: {$count} ressources supprimées");
            return $count;

        } catch (\Exception $e) {
            Log::error('Erreur nettoyage ressources obsolètes: ' . $e->getMessage());
            return 0;
        }
    }
}