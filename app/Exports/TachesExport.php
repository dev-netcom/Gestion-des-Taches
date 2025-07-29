<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TachesExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    protected $taches;

    public function __construct($taches)
    {
        $this->taches = $taches;
    }

    public function collection()
    {
        return $this->taches;
    }

    public function headings(): array
    {
        return [
            'ID',
            'Nom de la Tâche',
            'Description',
            'Créateur',
            'Assigné à',
            'Statut',
            'Date Début',
            'Date Fin',
            'Date Création',
            'Équipe',
            'Documents',
            'Ressources',
            'Commentaires'
        ];
    }

    public function map($tache): array
    {
        return [
            $tache->id,
            $tache->nom,
            substr($tache->desc, 0, 100) . (strlen($tache->desc) > 100 ? '...' : ''),
            $tache->createur->nom ?? 'N/A',
            $tache->assignee->nom ?? 'N/A',
            $tache->statut,
            $tache->date_debut ? $tache->date_debut->format('d/m/Y') : 'N/A',
            $tache->date_fin ? $tache->date_fin->format('d/m/Y') : 'N/A',
            $tache->created_at->format('d/m/Y H:i'),
            $tache->equipe->count() . ' membre(s)',
            $tache->documents->count() . ' document(s)',
            $tache->ressources->count() . ' ressource(s)',
            $tache->commentaires->count() . ' commentaire(s)'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}