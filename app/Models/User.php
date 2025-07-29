<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'nom',
        'email',
        'password',
        'role',
        'is_active'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     *
     * @return mixed
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     *
     * @return array
     */
    public function getJWTCustomClaims()
    {
        return [];
    }

    // Relations
    public function tachesCreees()
    {
        return $this->hasMany(Tache::class, 'id_user');
    }

    public function tachesAssignees()
    {
        return $this->hasMany(Tache::class, 'assigned_to');
    }

    public function tachesEnEquipe()
    {
        return $this->belongsToMany(Tache::class, 'tache_equipe')->withTimestamps();
    }

    public function documentsUploades()
    {
        return $this->hasMany(TacheDocument::class, 'uploaded_by');
    }

    public function ressourcesDemandees()
    {
        return $this->hasMany(TacheRessource::class, 'demande_par');
    }

    public function ressourcesFournies()
    {
        return $this->hasMany(TacheRessource::class, 'fourni_par');
    }
    public function notifications()
    {
        return $this->hasMany(Notification::class, 'user_id');
    }
    public function isAdmin()
    {
        return $this->role === 'admin';
    }
    public function isUser()
    {
        return $this->role === 'user';
    }

    public function isActive()
    {
        return $this->is_active;
    }

    // Scope pour les administrateurs
    public function scopeAdmins($query)
    {
        return $query->where('role', 'admin');
    }

    // Scope pour les utilisateurs actifs
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}