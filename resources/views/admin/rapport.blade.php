@extends('layouts.admin')

@section('title', 'Rapports d\'Activité')
@section('page-title', 'Rapports et Analyses')

@section('content')
<div class="container-fluid">
    <!-- Header avec sélection de période ET filtres par date -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar"></i> Rapport d'Activité
                        </h5>
                        <small class="text-muted">Analyse des performances sur {{ $data['periode'] }} jours</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-success btn-sm" onclick="exportRapport()">
                            <i class="fas fa-file-excel"></i> Exporter
                        </button>
                        <button class="btn btn-outline-primary btn-sm" onclick="imprimerRapport()">
                            <i class="fas fa-print"></i> Imprimer
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTRES PAR PÉRIODE ET DATES PERSONNALISÉES -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-body">
                    <form method="GET" class="row g-3" id="filtreForm">
                        <div class="col-lg-3">
                            <label class="form-label">Période prédéfinie</label>
                            <div class="btn-group w-100" role="group">
                                <a href="{{ route('admin.rapport', ['periode' => 7]) }}" 
                                   class="btn btn-{{ request('periode', 30) == 7 ? 'admin-primary' : 'outline-secondary' }} btn-sm">
                                    7 jours
                                </a>
                                <a href="{{ route('admin.rapport', ['periode' => 30]) }}" 
                                   class="btn btn-{{ request('periode', 30) == 30 ? 'admin-primary' : 'outline-secondary' }} btn-sm">
                                    30 jours
                                </a>
                                <a href="{{ route('admin.rapport', ['periode' => 90]) }}" 
                                   class="btn btn-{{ request('periode', 30) == 90 ? 'admin-primary' : 'outline-secondary' }} btn-sm">
                                    90 jours
                                </a>
                            </div>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label">Ou Date début personnalisée</label>
                            <input type="date" name="date_debut" class="form-control" 
                                   value="{{ request('date_debut', $data['date_debut']) }}"
                                   onchange="document.getElementById('filtreForm').submit()">
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label">Date fin personnalisée</label>
                            <input type="date" name="date_fin" class="form-control" 
                                   value="{{ request('date_fin', $data['date_fin']) }}"
                                   onchange="document.getElementById('filtreForm').submit()">
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-admin-primary btn-sm">
                                    <i class="fas fa-search"></i> Filtrer
                                </button>
                                <a href="{{ route('admin.rapport') }}" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-refresh"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 MÉTRIQUES ESSENTIELLES SIMPLIFIÉES -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card primary">
                <div class="card-body text-center py-4">
                    <div class="stat-number display-4 fw-bold text-primary mb-2">
                        {{ App\Models\User::count() }}
                    </div>
                    <div class="stat-label h6 text-muted mb-0">
                        Utilisateurs Total
                    </div>
                    <small class="text-muted">
                        {{ App\Models\User::where('is_active', true)->count() }} actifs
                    </small>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card info">
                <div class="card-body text-center py-4">
                    <div class="stat-number display-4 fw-bold text-info mb-2">
                        {{ App\Models\Tache::count() }}
                    </div>
                    <div class="stat-label h6 text-muted mb-0">
                        Total des Tâches
                    </div>
                    <small class="text-muted">
                        Toutes périodes confondues
                    </small>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card success">
                <div class="card-body text-center py-4">
                    <div class="stat-number display-4 fw-bold text-success mb-2">
                        {{ App\Models\Tache::where('statut', 'Final')->count() }}
                    </div>
                    <div class="stat-label h6 text-muted mb-0">
                        Tâches Terminées
                    </div>
                    <small class="text-success">
                        @php
                            $totalTaches = App\Models\Tache::count();
                            $tachesTerminees = App\Models\Tache::where('statut', 'Final')->count();
                            $pourcentage = $totalTaches > 0 ? round(($tachesTerminees / $totalTaches) * 100, 1) : 0;
                        @endphp
                        {{ $pourcentage }}% du total
                    </small>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6 mb-3">
            <div class="stat-card danger">
                <div class="card-body text-center py-4">
                    <div class="stat-number display-4 fw-bold text-danger mb-2">
                        {{ $data['taches_en_retard'] }}
                    </div>
                    <div class="stat-label h6 text-muted mb-0">
                        Tâches en Retard
                    </div>
                    <small class="text-danger">
                        @if($data['taches_en_retard'] == 0)
                            Aucun retard !
                        @else
                            Nécessite attention
                        @endif
                    </small>
                </div>
            </div>
        </div>
    </div>

    <!-- Graphique simplifié et analyse -->
    <div class="row mb-4">
        <div class="col-lg-8">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">
                        <i class="fas fa-chart-line"></i> Évolution des Tâches
                    </h6>
                </div>
                <div class="card-body">
                    <canvas id="activityChart" height="120"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle"></i> Résumé Période
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-12 mb-3">
                            <div class="border-bottom pb-2">
                                <div class="h4 text-primary mb-1">{{ $data['nouvelles_taches'] }}</div>
                                <small class="text-muted">Nouvelles tâches</small>
                            </div>
                        </div>
                        <div class="col-12 mb-3">
                            <div class="border-bottom pb-2">
                                <div class="h4 text-success mb-1">{{ $data['taches_terminees'] }}</div>
                                <small class="text-muted">Terminées période</small>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="h4 text-info mb-1">{{ $data['utilisateurs_actifs'] }}</div>
                            <small class="text-muted">Utilisateurs actifs</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tableau de performance simplifié -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">
                        <i class="fas fa-table"></i> Indicateurs de Performance
                    </h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Indicateur</th>
                                    <th class="text-center">Valeur</th>
                                    <th class="text-center">Statut</th>
                                    <th>Commentaire</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold">Taux de Complétion Global</td>
                                    <td class="text-center">
                                        <span class="h5 text-{{ $pourcentage >= 70 ? 'success' : ($pourcentage >= 50 ? 'warning' : 'danger') }}">
                                            {{ $pourcentage }}%
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($pourcentage >= 70)
                                            <span class="badge bg-success">Excellent</span>
                                        @elseif($pourcentage >= 50)
                                            <span class="badge bg-warning">Correct</span>
                                        @else
                                            <span class="badge bg-danger">À améliorer</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ App\Models\Tache::where('statut', 'Final')->count() }} tâches terminées sur {{ App\Models\Tache::count() }} au total
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Tâches en Retard</td>
                                    <td class="text-center">
                                        <span class="h5 text-{{ $data['taches_en_retard'] == 0 ? 'success' : 'danger' }}">
                                            {{ $data['taches_en_retard'] }}
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        @if($data['taches_en_retard'] == 0)
                                            <span class="badge bg-success">Parfait</span>
                                        @elseif($data['taches_en_retard'] <= 3)
                                            <span class="badge bg-warning">Acceptable</span>
                                        @else
                                            <span class="badge bg-danger">Critique</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($data['taches_en_retard'] == 0)
                                            Aucune tâche en retard - Excellent suivi !
                                        @else
                                            {{ $data['taches_en_retard'] }} tâche(s) dépassent leur échéance
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Activité Utilisateurs</td>
                                    <td class="text-center">
                                        <span class="h5 text-info">{{ $data['utilisateurs_actifs'] }}</span>
                                    </td>
                                    <td class="text-center">
                                        @if($data['utilisateurs_actifs'] >= 10)
                                            <span class="badge bg-success">Très bon</span>
                                        @elseif($data['utilisateurs_actifs'] >= 5)
                                            <span class="badge bg-warning">Modéré</span>
                                        @else
                                            <span class="badge bg-secondary">Faible</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $data['utilisateurs_actifs'] }} utilisateurs ont été actifs sur la période de {{ $data['periode'] }} jours
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // GRAPHIQUE D'ÉVOLUTION SIMPLIFIÉ
    const activityCtx = document.getElementById('activityChart').getContext('2d');
    
    // Utiliser les données réelles du contrôleur
    const evolutionData = @json($data['evolution_taches']);
    
    const labels = evolutionData.map(item => item.date_formatee);
    const tachesCreees = evolutionData.map(item => item.taches_creees);
    const tachesTerminees = evolutionData.map(item => item.taches_terminees);
    
    new Chart(activityCtx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Nouvelles tâches',
                    data: tachesCreees,
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    borderWidth: 3,
                    fill: false,
                    tension: 0.3,
                    pointRadius: 4,
                    pointHoverRadius: 6
                },
                {
                    label: 'Tâches terminées',
                    data: tachesTerminees,
                    borderColor: '#27ae60',
                    backgroundColor: 'rgba(39, 174, 96, 0.1)',
                    borderWidth: 3,
                    fill: false,
                    tension: 0.3,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index'
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: { 
                        color: 'rgba(0,0,0,0.1)',
                        drawBorder: false
                    },
                    ticks: {
                        stepSize: 1,
                        font: { size: 12 }
                    }
                },
                x: {
                    grid: { 
                        color: 'rgba(0,0,0,0.1)',
                        drawBorder: false
                    },
                    ticks: {
                        font: { size: 12 }
                    }
                }
            },
            plugins: {
                legend: { 
                    display: true,
                    position: 'top',
                    labels: {
                        padding: 20,
                        font: { size: 13 },
                        usePointStyle: true
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    cornerRadius: 6,
                    displayColors: true
                }
            }
        }
    });
});

// FONCTION D'EXPORT EXCEL
function exportRapport() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'excel');
    
    // Conserver les filtres actuels
    if (document.querySelector('input[name="date_debut"]').value) {
        params.set('date_debut', document.querySelector('input[name="date_debut"]').value);
    }
    if (document.querySelector('input[name="date_fin"]').value) {
        params.set('date_fin', document.querySelector('input[name="date_fin"]').value);
    }
    
    window.location.href = `{{ route('admin.rapport') }}?${params.toString()}`;
}

function imprimerRapport() {
    window.print();
}
</script>

<style>
.stat-card {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-radius: 10px;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    background: white;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
}

.stat-card.primary {
    border-left: 4px solid #3498db;
}

.stat-card.info {
    border-left: 4px solid #17a2b8;
}

.stat-card.success {
    border-left: 4px solid #28a745;
}

.stat-card.danger {
    border-left: 4px solid #dc3545;
}

.admin-card {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    border-radius: 8px;
}

.table th {
    font-weight: 600;
    color: #495057;
    border-bottom: 2px solid #dee2e6;
}

.badge {
    font-size: 0.75rem;
    padding: 0.4em 0.8em;
}

@media print {
    .btn, .dropdown, .modal { display: none !important; }
    .admin-card { break-inside: avoid; margin-bottom: 1rem; }
    .stat-card { break-inside: avoid; }
    .card-body { padding: 1rem !important; }
}

@media (max-width: 768px) {
    .stat-number {
        font-size: 2rem !important;
    }
    
    .col-lg-3 {
        margin-bottom: 1rem;
    }
}
</style>
@endpush