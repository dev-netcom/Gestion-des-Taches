<?php

namespace App\Exports;

use App\Models\Tache;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TacheDetailExport implements FromArray, WithHeadings, WithStyles, WithTitle
{
    protected $tache;

    public function __construct(Tache $tache)
    {
        $this->tache = $tache;
    }

    public function array(): array
    {
        $data = [
            ['DÉTAILS DE LA TÂCHE', ''],
            [''],
            ['Nom de la tâche', $this->tache->nom],
            ['Description', $this->tache->desc ?? 'Non spécifiée'],
            ['Statut', $this->tache->statut],
            [''],
            ['DATES ET PLANIFICATION', ''],
            ['Date de création', $this->tache->created_at->format('d/m/Y H:i')],
            ['Date de début', $this->tache->date_debut ? $this->tache->date_debut->format('d/m/Y') : 'Non définie'],
            ['Date de fin', $this->tache->date_fin ? $this->tache->date_fin->format('d/m/Y') : 'Non définie'],
            ['Durée prévue (jours)', $this->tache->duree_prevue_jours ?? 'Non spécifiée'],
            ['Dernière mise à jour', $this->tache->updated_at->format('d/m/Y H:i')],
            [''],
            ['PARTICIPANTS', ''],
            ['Créateur', $this->tache->createur->nom ?? 'Inconnu'],
            ['Email créateur', $this->tache->createur->email ?? 'Non renseigné'],
            ['Assigné à', $this->tache->assignee->nom ?? 'Inconnu'],
            ['Email assigné', $this->tache->assignee->email ?? 'Non renseigné'],
            ['']
        ];

        // Ajouter l'équipe
        if ($this->tache->equipe && $this->tache->equipe->count() > 0) {
            $data[] = ['ÉQUIPE (' . $this->tache->equipe->count() . ' membre(s))', ''];
            foreach ($this->tache->equipe as $index => $membre) {
                $data[] = ['Membre ' . ($index + 1), $membre->user->nom ?? 'Inconnu'];
                $data[] = ['Email membre ' . ($index + 1), $membre->user->email ?? 'Non renseigné'];
            }
            $data[] = [''];
        }

        // Ajouter les ressources
        if ($this->tache->ressources && $this->tache->ressources->count() > 0) {
            $data[] = ['RESSOURCES (' . $this->tache->ressources->count() . ' ressource(s))', ''];
            $data[] = ['Nom Ressource', 'Type', 'Statut', 'Demandée par', 'Priorité'];
            foreach ($this->tache->ressources as $ressource) {
                $data[] = [
                    $ressource->nom_ressource,
                    ucfirst($ressource->type_ressource),
                    $ressource->statut ?? 'En attente',
                    $ressource->demandePar->nom ?? 'Inconnu',
                    ucfirst($ressource->priorite ?? 'normale')
                ];
            }
            $data[] = [''];
        }

        // Ajouter les documents
        if ($this->tache->documents && $this->tache->documents->count() > 0) {
            $data[] = ['DOCUMENTS (' . $this->tache->documents->count() . ' document(s))', ''];
            $data[] = ['Nom Document', 'Type', 'Taille (KB)', 'Uploadé par', 'Date upload'];
            foreach ($this->tache->documents as $document) {
                $extension = strtoupper(pathinfo($document->nom_original ?? $document->nom_fichier, PATHINFO_EXTENSION));
                $taille = number_format(($document->taille_fichier ?? 0) / 1024, 2);
                $data[] = [
                    $document->nom_original ?? $document->nom_fichier,
                    $extension,
                    $taille,
                    $document->uploadedBy->nom ?? 'Inconnu',
                    $document->created_at->format('d/m/Y H:i')
                ];
            }
            $data[] = [''];
        }

        // Progression et statistiques
        $progression = match($this->tache->statut) {
            'A faire' => '0%',
            'En cours' => '50%',
            'En revision' => '80%',
            'Final' => '100%',
            default => '0%'
        };

        $data[] = ['PROGRESSION ET STATISTIQUES', ''];
        $data[] = ['Progression', $progression];
        $data[] = ['Nombre de documents', $this->tache->documents->count()];
        $data[] = ['Nombre de ressources', $this->tache->ressources->count()];
        $data[] = ['Nombre de membres d\'équipe', $this->tache->equipe->count()];
        $data[] = ['Nombre de commentaires', $this->tache->commentaires->count()];

        // Vérifier si en retard
        if ($this->tache->date_fin && $this->tache->date_fin < now() && $this->tache->statut !== 'Final') {
            $data[] = ['Statut retard', 'EN RETARD'];
            $data[] = ['Jours de retard', now()->diffInDays($this->tache->date_fin)];
        } else {
            $data[] = ['Statut retard', 'Dans les temps'];
        }

        return $data;
    }

    public function headings(): array
    {
        return [
            'Champ',
            'Valeur'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 16, 'color' => ['rgb' => '2c3e50']]],
            7 => ['font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '2980b9']]],
            14 => ['font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '27ae60']]],
            // Styles pour les en-têtes de sections
            'A:A' => ['font' => ['bold' => true]],
            // Largeur des colonnes
            'A' => ['width' => 25],
            'B' => ['width' => 40],
        ];
    }

    public function title(): string
    {
        return 'Tâche - ' . substr($this->tache->nom, 0, 20);
    }
}