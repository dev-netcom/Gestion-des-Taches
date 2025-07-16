<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tache;
use App\Models\User;

class TacheSeeder extends Seeder
{
    public function run()
    {
        $users = User::all();
        
        Tache::create([
            'nom' => 'Développement de l\'interface utilisateur',
            'desc' => 'Créer une interface utilisateur moderne et responsive pour l\'application web',
            'id_user' => $users->random()->id,
            'assigned_to' => $users->random()->id,
            'statut' => 'En cours',
        ]);

        Tache::create([
            'nom' => 'Configuration de la base de données',
            'desc' => 'Mettre en place la structure de la base de données et les migrations nécessaires',
            'id_user' => $users->random()->id,
            'assigned_to' => $users->random()->id,
            'statut' => 'Final',
        ]);

        Tache::create([
            'nom' => 'Tests unitaires',
            'desc' => 'Écrire des tests unitaires pour les fonctionnalités principales',
            'id_user' => $users->random()->id,
            'assigned_to' => $users->random()->id,
            'statut' => 'A faire',
        ]);

        Tache::create([
            'nom' => 'Documentation technique',
            'desc' => 'Rédiger la documentation technique complète du projet',
            'id_user' => $users->random()->id,
            'assigned_to' => $users->random()->id,
            'statut' => 'En revision',
        ]);

        Tache::create([
            'nom' => 'Déploiement en production',
            'desc' => 'Préparer et effectuer le déploiement de l\'application en production',
            'id_user' => $users->random()->id,
            'assigned_to' => $users->random()->id,
            'statut' => 'A faire',
        ]);
    }
}