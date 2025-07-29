@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Administrateur')

@section('content')
<div class="container-fluid">
    <!-- Row 1: Statistiques principales -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number">{{ $stats['users_total'] }}</div>
                        <div class="stat-label">
                            <i class="fas fa-users"></i> Utilisateurs Total
                        </div>
                        <small>+{{ $stats['users_today'] }} aujourd'hui</small>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-users fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number">{{ $stats['taches_total'] }}</div>
                        <div class="stat-label">
                            <i class="fas fa-tasks"></i> Tâches Total
                        </div>
                        <small>{{ $stats['taches_terminees'] }} terminées</small>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-tasks fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number">{{ $stats['taches_en_cours'] }}</div>
                        <div class="stat-label">
                            <i class="fas fa-spinner"></i> En Cours
                        </div>
                        <small>{{ $stats['taches_en_retard'] }} en retard</small>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-spinner fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number">{{ $stats['users_actifs'] }}</div>
                        <div class="stat-label">
                            <i class="fas fa-user-check"></i> Utilisateurs Actifs
                        </div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-user-check fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row 2: Graphiques -->
    <div class="row mb-4">
        <div class="col-lg-8">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie"></i> Répartition des Tâches par Statut
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="tachesChart" height="100"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-trophy"></i> Top Utilisateurs
                    </h5>
                </div>
                <div class="card-body">
                    @foreach($utilisateursActifs->take(5) as $user)
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div class="d-flex align-items-center">
                                <div class="user-avatar me-3" style="width: 35px; height: 35px; font-size: 0.8rem;">
                                    {{ strtoupper(substr($user->nom, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="fw-bold">{{ $user->nom }}</div>
                                    <small class="text-muted">{{ $user->email }}</small>
                                </div>
                            </div>
                            <div class="text-end">
                                <div class="badge bg-primary">{{ $user->taches_creees_count }} créées</div>
                                <div class="badge bg-success">{{ $user->taches_assignees_count }} assignées</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Row 3: Évolution et tâches récentes -->
    <div class="row mb-4">
        <div class="col-lg-6">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-line"></i> Évolution Mensuelle
                    </h5>
                </div>
                <div class="card-body">
                    <canvas id="evolutionChart" height="150"></canvas>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="admin-card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="fas fa-clock"></i> Tâches Récentes
                    </h5>
                    <a href="{{ route('admin.taches.index') }}" class="btn btn-sm btn-admin-primary">
                        Voir tout
                    </a>
                </div>
                <div class="card-body">
                    @foreach($tachesRecentes->take(5) as $tache)
                        <div class="d-flex justify-content-between align-items-center mb-3 p-2 border-bottom">
                            <div>
                                <div class="fw-bold">{{ Str::limit($tache->nom, 30) }}</div>
                                <small class="text-muted">
                                    Par {{ $tache->createur->nom }} → {{ $tache->assignee->nom }}
                                </small>
                            </div>
                            <div class="text-end">
                                <span class="badge badge-admin bg-{{ getStatusColor($tache->statut) }}">
                                    {{ $tache->statut }}
                                </span>
                                <div class="small text-muted">
                                    {{ $tache->created_at->diffForHumans() }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Row 4: Actions rapides -->
    <div class="row">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-bolt"></i> Actions Rapides
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-admin-primary w-100 mb-2">
                                <i class="fas fa-user-plus"></i>
                                Gérer les Utilisateurs
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('admin.taches.index') }}" class="btn btn-admin-primary w-100 mb-2">
                                <i class="fas fa-tasks"></i>
                                Superviser les Tâches
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('admin.rapport') }}" class="btn btn-admin-primary w-100 mb-2">
                                <i class="fas fa-chart-bar"></i>
                                Générer un Rapport
                            </a>
                        </div>
                        <div class="col-md-3">
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary w-100 mb-2">
                                <i class="fas fa-eye"></i>
                                Vue Utilisateur
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@php
function getStatusColor($statut) {
    switch($statut) {
        case 'A faire': return 'secondary';
        case 'En cours': return 'warning';
        case 'En revision': return 'info';
        case 'Final': return 'success';
        default: return 'secondary';
    }
}
@endphp
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Graphique des tâches par statut
    const tachesCtx = document.getElementById('tachesChart').getContext('2d');
    const tachesData = @json($tachesParStatut);
    
    new Chart(tachesCtx, {
        type: 'doughnut',
        data: {
            labels: tachesData.map(item => item.statut),
            datasets: [{
                data: tachesData.map(item => item.total),
                backgroundColor: [
                    '#6c757d', // A faire
                    '#ffc107', // En cours
                    '#17a2b8', // En revision
                    '#28a745'  // Final
                ],
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                }
            }
        }
    });

    // Graphique d'évolution
    const evolutionCtx = document.getElementById('evolutionChart').getContext('2d');
    const evolutionData = @json($evolutionTaches);
    
    new Chart(evolutionCtx, {
        type: 'line',
        data: {
            labels: evolutionData.map(item => item.mois).reverse(),
            datasets: [{
                label: 'Nouvelles tâches',
                data: evolutionData.map(item => item.total).reverse(),
                borderColor: '#2c3e50',
                backgroundColor: 'rgba(44, 62, 80, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                },
                x: {
                    grid: {
                        color: 'rgba(0,0,0,0.1)'
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
</script>
@endpush