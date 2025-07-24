<?php
namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Tache;

class VerifierEcheancesTaches extends Command
{
    protected $signature = 'taches:verifier-echeances';
    protected $description = 'Vérifie les échéances proches des tâches pour générer des alertes';

    public function handle()
    {
        $taches = Tache::whereIn('statut', ['En cours', 'En revision'])
            ->whereNotNull('date_fin')
            ->get();

        foreach ($taches as $tache) {
            $tache->verifierEtNotifierEcheance();
        }

        $this->info('Vérification des échéances terminée.');
    }
}
