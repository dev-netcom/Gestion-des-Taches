{{-- resources/views/dashboard.blade.php --}}
@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="row mt-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
            <div class="d-flex gap-2">
                <!-- Composant de notification avec compteur -->
                @include('components.notification-dropdown')
                
                <a href="{{ route('taches.create') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Nouvelle Tâche
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Statistiques compactes en haut -->
<div class="row mb-3">
    <div class="col-md-3 col-6">
        <div class="card bg-primary text-white stats-card">
            <div class="card-body p-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Créées</h6>
                        <h4 class="mb-0">{{ $tachesCreesGroupees->flatten()->count() }}</h4>
                    </div>
                    <i class="fas fa-plus-circle fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card bg-success text-white stats-card">
            <div class="card-body p-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Assignées</h6>
                        <h4 class="mb-0">{{ $tachesAssigneesGroupees->flatten()->count() }}</h4>
                    </div>
                    <i class="fas fa-user-check fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card bg-info text-white stats-card">
            <div class="card-body p-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Équipe</h6>
                        <h4 class="mb-0">{{ $tachesEnEquipeGroupees->flatten()->count() }}</h4>
                    </div>
                    <i class="fas fa-users fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card bg-warning text-white stats-card">
            <div class="card-body p-2">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-0">Total</h6>
                        <h4 class="mb-0">{{ $tachesCreesGroupees->flatten()->count() + $tachesAssigneesGroupees->flatten()->count() + $tachesEnEquipeGroupees->flatten()->count() }}</h4>
                    </div>
                    <i class="fas fa-tasks fa-lg"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Barre de recherche compacte -->
<div class="row mb-3">
    <div class="col-12">
        <div class="d-flex justify-content-center">
            @include('components.search-bar')
        </div>
    </div>
</div>
<!-- Onglets -->
<ul class="nav nav-tabs" id="myTab" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="creees-tab" data-bs-toggle="tab" data-bs-target="#creees" type="button">
            <i class="fas fa-plus-circle"></i> Tâches créées
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="assignees-tab" data-bs-toggle="tab" data-bs-target="#assignees" type="button">
            <i class="fas fa-user-check"></i> Tâches assignées
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="equipe-tab" data-bs-toggle="tab" data-bs-target="#equipe" type="button">
            <i class="fas fa-users"></i> Tâches en équipe
        </button>
    </li>
</ul>

<div class="tab-content mt-3" id="myTabContent">
    <!-- Tâches créées -->
    <div class="tab-pane fade show active" id="creees" role="tabpanel">
        <div class="row">
            @foreach($statuts as $statut)
                <div class="col-md-3 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <span class="badge bg-{{ getStatusColor($statut) }}">{{ $statut }}</span>
                                <span class="ms-2">({{ $tachesCreesGroupees->get($statut, collect())->count() }})</span>
                            </h6>
                        </div>
                        <div class="card-body p-2" style="max-height: 400px; overflow-y: auto;">
                            @foreach($tachesCreesGroupees->get($statut, collect()) as $tache)
                                <div class="card mb-2">
                                    <div class="card-body p-2">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0">{{ $tache->nom }}</h6>
                                            <span class="badge bg-{{ getStatusColor($tache->statut) }} small">{{ $tache->statut }}</span>
                                        </div>
                                        <p class="card-text small">{{ Str::limit($tache->desc, 50) }}</p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">{{ $tache->assignee->nom }}</small>
                                            <div class="btn-group btn-group-sm">
                                                <a href="{{ route('taches.show', $tache) }}" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('taches.edit', $tache) }}" class="btn btn-outline-secondary btn-sm">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Tâches assignées -->
    <div class="tab-pane fade" id="assignees" role="tabpanel">
        <div class="row">
            @foreach($statuts as $statut)
                <div class="col-md-3 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <span class="badge bg-{{ getStatusColor($statut) }}">{{ $statut }}</span>
                                <span class="ms-2">({{ $tachesAssigneesGroupees->get($statut, collect())->count() }})</span>
                            </h6>
                        </div>
                        <div class="card-body p-2" style="max-height: 400px; overflow-y: auto;">
                            @foreach($tachesAssigneesGroupees->get($statut, collect()) as $tache)
                                <div class="card mb-2">
                                    <div class="card-body p-2">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0">{{ $tache->nom }}</h6>
                                            <span class="badge bg-{{ getStatusColor($tache->statut) }} small">{{ $tache->statut }}</span>
                                        </div>
                                        <p class="card-text small">{{ Str::limit($tache->desc, 50) }}</p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">Par: {{ $tache->createur->nom }}</small>
                                            <div class="btn-group btn-group-sm">
                                                <a href="{{ route('taches.show', $tache) }}" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <form method="POST" action="{{ route('taches.updateStatut', $tache) }}" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="statut" class="form-select form-select-sm status-select" onchange="this.form.submit()">
                                                        @foreach(['A faire', 'En cours', 'En revision', 'Final'] as $s)
                                                            <option value="{{ $s }}" {{ $tache->statut == $s ? 'selected' : '' }} data-color="{{ getStatusColor($s) }}">{{ $s }}</option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Tâches en équipe -->
    <div class="tab-pane fade" id="equipe" role="tabpanel">
        <div class="row">
            @foreach($statuts as $statut)
                <div class="col-md-3 mb-4">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h6 class="mb-0">
                                <span class="badge bg-{{ getStatusColor($statut) }}">{{ $statut }}</span>
                                <span class="ms-2">({{ $tachesEnEquipeGroupees->get($statut, collect())->count() }})</span>
                            </h6>
                        </div>
                        <div class="card-body p-2" style="max-height: 400px; overflow-y: auto;">
                            @foreach($tachesEnEquipeGroupees->get($statut, collect()) as $tache)
                                <div class="card mb-2">
                                    <div class="card-body p-2">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h6 class="card-title mb-0">{{ $tache->nom }}</h6>
                                            <span class="badge bg-{{ getStatusColor($tache->statut) }} small">{{ $tache->statut }}</span>
                                        </div>
                                        <p class="card-text small">{{ Str::limit($tache->desc, 50) }}</p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <small class="text-muted">{{ $tache->createur->nom }}</small>
                                            <a href="{{ route('taches.show', $tache) }}" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
<!-- Section Notifications récentes compacte -->
<div class="row mb-3">
    <div class="col-12">
        <div class="card notifications-card">
            <div class="card-header py-2">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">
                        <i class="fas fa-bell"></i> Notifications récentes
                        <span class="badge bg-danger ms-2" id="notificationsBadge" style="display: none;">0</span>
                    </h6>
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-primary btn-xs">
                        Voir tout
                    </a>
                </div>
            </div>
            <div class="card-body p-2" id="notificationsRecentes" style="max-height: 150px; overflow-y: auto;">
                <!-- Les notifications seront chargées ici par JavaScript -->
            </div>
        </div>
    </div>
</div>
<script>
// Simplification du dashboard - utilise le gestionnaire unifié
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Dashboard chargé');
    
    // Attendre que le gestionnaire unifié soit initialisé
    setTimeout(() => {
        if (window.NotificationManager && window.NotificationManager.initialized) {
            console.log('✅ Gestionnaire unifié disponible');
            
            // Configuration spécifique au dashboard
            const dashboardConfig = {
                configurerSelectsStatut: function() {
                    document.querySelectorAll('.status-select').forEach(select => {
                        this.updateSelectColor(select);
                        
                        select.addEventListener('change', () => {
                            this.updateSelectColor(select);
                        });
                    });
                },
                
                updateSelectColor: function(select) {
                    const selectedOption = select.options[select.selectedIndex];
                    const color = selectedOption.getAttribute('data-color');
                    select.className = `form-select form-select-sm status-select bg-${color} text-white`;
                }
            };
            
            // Initialiser les configurations du dashboard
            dashboardConfig.configurerSelectsStatut();
            
        } else {
            console.warn('⚠️ Gestionnaire unifié non disponible');
        }
    }, 200);
});
</script>

<style>
/* Styles pour les cards de statistiques compactes */
.stats-card {
    height: 70px;
    border-radius: 8px;
    transition: transform 0.2s;
}

.stats-card:hover {
    transform: translateY(-2px);
}

.stats-card .card-body {
    padding: 0.75rem !important;
}

.stats-card h6 {
    font-size: 0.8rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.stats-card h4 {
    font-size: 1.5rem;
    font-weight: bold;
}

.stats-card i {
    opacity: 0.8;
}

/* Styles pour la section notifications compacte */
.notifications-card {
    border-radius: 8px;
}

.notifications-card .card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    padding: 0.5rem 0.75rem;
}

.notifications-card .card-body {
    background-color: #fdfdfd;
}

.btn-xs {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    line-height: 1.2;
}

/* Styles existants améliorés */
.status-select {
    font-size: 0.8rem;
    border: none;
    font-weight: 500;
}

.status-select:focus {
    box-shadow: none;
    border-color: transparent;
}

.badge {
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
}

.card-header .badge {
    font-size: 0.8rem;
    padding: 0.35rem 0.7rem;
}

/* Style pour le badge de notifications dans la section */
#notificationsBadge {
    font-size: 0.65rem;
    padding: 0.2rem 0.4rem;
    border-radius: 50%;
    animation: pulse 2s infinite;
    min-width: 1.2rem;
    height: 1.2rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

/* Synchronisation des styles avec le dropdown */
.notification-sync {
    color: #dc3545;
    font-weight: bold;
}

/* Amélioration visuelle des notifications */
.alert {
    border-left: 4px solid;
    margin-bottom: 0.3rem;
    padding: 0.5rem;
}

.alert-info {
    border-left-color: #0dcaf0;
}

/* Style pour le header des notifications */
.card-header h6 {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

/* Animation pour nouvelles notifications */
@keyframes newNotification {
    0% { background-color: #fff3cd; }
    100% { background-color: #d1ecf1; }
}

.new-notification {
    animation: newNotification 2s ease-in-out;
}

/* Responsive pour mobile */
@media (max-width: 768px) {
    .stats-card {
        height: 60px;
        margin-bottom: 0.5rem;
    }
    
    .stats-card h4 {
        font-size: 1.2rem;
    }
    
    .stats-card h6 {
        font-size: 0.7rem;
    }
    
    .stats-card i {
        font-size: 1rem !important;
    }
}
</style>

@php
function getStatusColor($statut) {
    switch($statut) {
        case 'A faire':
            return 'secondary';
        case 'En cours':
            return 'warning';
        case 'En revision':
            return 'info';
        case 'Final':
            return 'success';
        default:
            return 'secondary';
    }
}
@endphp
@endsection