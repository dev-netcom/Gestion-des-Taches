<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TacheDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'tache_id',
        'nom_fichier',
        'chemin_fichier',
        'type_fichier',
        'taille_fichier',
        'uploaded_by'
    ];

    protected $casts = [
        'taille_fichier' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relations
    public function tache()
    {
        return $this->belongsTo(Tache::class);
    }

    public function uploadedBy()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // Accesseurs
    public function getTailleFichierHumainAttribute()
    {
        $bytes = $this->taille_fichier;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }

    public function getExtensionAttribute()
    {
        return pathinfo($this->nom_fichier, PATHINFO_EXTENSION);
    }

    public function getUrlAttribute()
    {
        return asset('storage/' . $this->chemin_fichier);
    }

    public function getIconeAttribute()
    {
        $extension = $this->extension;
        $icons = [
            'pdf' => 'fas fa-file-pdf text-danger',
            'doc' => 'fas fa-file-word text-primary',
            'docx' => 'fas fa-file-word text-primary',
            'jpg' => 'fas fa-file-image text-success',
            'jpeg' => 'fas fa-file-image text-success',
            'png' => 'fas fa-file-image text-success',
            'gif' => 'fas fa-file-image text-success',
        ];
        
        return $icons[$extension] ?? 'fas fa-file text-secondary';
    }
}