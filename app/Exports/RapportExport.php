<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RapportExport implements FromArray, WithHeadings, WithStyles, WithTitle
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function array(): array
    {
        return [
            ['Période analysée', $this->data['periode'] . ' jours'],
            ['Date début', $this->data['date_debut']],
            ['Date fin', $this->data['date_fin']],
            [''],
            ['STATISTIQUES GÉNÉRALES', ''],
            ['Nouveaux utilisateurs', $this->data['nouveaux_utilisateurs']],
            ['Nouvelles tâches', $this->data['nouvelles_taches']],
            ['Tâches terminées', $this->data['taches_terminees']],
            ['Utilisateurs actifs', $this->data['utilisateurs_actifs']],
            ['Tâches en retard', $this->data['taches_en_retard']],
            [''],
            ['ÉVOLUTION QUOTIDIENNE', ''],
            ['Date', 'Tâches créées', 'Tâches terminées'],
            ...collect($this->data['evolution_taches'])->map(function($jour) {
                return [
                    $jour['date_formatee'],
                    $jour['taches_creees'],
                    $jour['taches_terminees']
                ];
            })->toArray()
        ];
    }

    public function headings(): array
    {
        return [
            'Métrique',
            'Valeur'
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            5 => ['font' => ['bold' => true, 'size' => 12]],
            12 => ['font' => ['bold' => true, 'size' => 12]],
            13 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Rapport d\'Activité';
    }
}