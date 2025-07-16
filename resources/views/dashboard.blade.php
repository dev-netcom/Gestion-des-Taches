{{-- resources/views/dashboard.blade.php --}}
@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="row mt-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-tachometer-alt"></i> Dashboard</h2>
            <div class="d-flex gap-2">
                <!-- Composant de notification avec compteur -->
                @include('components.notification-dropdown')
                
                <a href="{{ route('taches.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Nouvelle Tâche
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Statistiques -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Tâches créées</h5>
                        <h3>{{ $tachesCreesGroupees->flatten()->count() }}</h3>
                    </div>
                    <div>
                        <i class="fas fa-plus-circle fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Tâches assignées</h5>
                        <h3>{{ $tachesAssigneesGroupees->flatten()->count() }}</h3>
                    </div>
                    <div>
                        <i class="fas fa-user-check fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Tâches en équipe</h5>
                        <h3>{{ $tachesEnEquipeGroupees->flatten()->count() }}</h3>
                    </div>
                    <div>
                        <i class="fas fa-users fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-white">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h5>Total</h5>
                        <h3>{{ $tachesCreesGroupees->flatten()->count() + $tachesAssigneesGroupees->flatten()->count() + $tachesEnEquipeGroupees->flatten()->count() }}</h3>
                    </div>
                    <div>
                        <i class="fas fa-tasks fa-2x"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Section Notifications récentes avec compteur -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="fas fa-bell"></i> Notifications récentes
                    <span class="badge bg-danger ms-2" id="notificationsBadge" style="display: none;">0</span>
                </h5>
                <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-primary">
                    Voir tout
                </a>
            </div>
            <div class="card-body" id="notificationsRecentes">
                <!-- Les notifications seront chargées ici par JavaScript -->
            </div>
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

<script>
// Variable globale pour gérer les notifications
let notificationManager = {
    init: function() {
        this.chargerNotificationsRecentes();
        this.synchroniserCompteurs();
        this.demarrerVerificationPeriodique();
        this.configurerSelectsStatut();
    },
    
    chargerNotificationsRecentes: function() {
        fetch('/api/notifications/non-lues', {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            this.mettreAJourNotificationsRecentes(data);
            this.synchroniserCompteurs();
        })
        .catch(error => {
            console.error('Erreur lors du chargement des notifications récentes:', error);
        });
    },
    
    mettreAJourNotificationsRecentes: function(data) {
        const notifications = data.notifications;
        const count = data.count;
        const container = document.getElementById('notificationsRecentes');
        const badge = document.getElementById('notificationsBadge');
        
        // Mettre à jour le badge dans la section notifications récentes
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count;
            badge.style.display = 'inline-block';
        } else {
            badge.style.display = 'none';
        }
        
        if (notifications.length > 0) {
            container.innerHTML = notifications.slice(0, 3).map(notification => `
                <div class="alert alert-info alert-dismissible fade show" role="alert">
                    <i class="${this.getNotificationIcon(notification.type)} me-2"></i>
                    ${notification.message}
                    <small class="text-muted ms-2">${this.timeAgo(notification.created_at)}</small>
                    ${notification.url ? `<a href="${notification.url}" class="btn btn-sm btn-outline-primary ms-2" onclick="notificationManager.marquerCommeLue(${notification.id})">Voir</a>` : ''}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            `).join('');
        } else {
            container.innerHTML = '<p class="text-muted mb-0">Aucune nouvelle notification</p>';
        }
    },
    
    synchroniserCompteurs: function() {
        // Synchroniser le compteur entre le dropdown et la section
        const dropdownCount = document.getElementById('notificationCount');
        const sectionBadge = document.getElementById('notificationsBadge');
        
        if (dropdownCount && sectionBadge) {
            // Observer les changements sur le dropdown
            const observer = new MutationObserver(() => {
                if (dropdownCount.style.display === 'none' || dropdownCount.textContent === '0') {
                    sectionBadge.style.display = 'none';
                } else {
                    sectionBadge.textContent = dropdownCount.textContent;
                    sectionBadge.style.display = 'inline-block';
                }
            });
            
            observer.observe(dropdownCount, { 
                attributes: true, 
                childList: true, 
                characterData: true 
            });
            
            // Synchronisation initiale
            if (dropdownCount.style.display === 'none' || dropdownCount.textContent === '0') {
                sectionBadge.style.display = 'none';
            } else {
                sectionBadge.textContent = dropdownCount.textContent;
                sectionBadge.style.display = 'inline-block';
            }
        }
    },
    
    demarrerVerificationPeriodique: function() {
        // Vérifier les nouvelles notifications toutes les 30 secondes
        setInterval(() => {
            this.chargerNotificationsRecentes();
        }, 30000);
    },
    
    configurerSelectsStatut: function() {
        // Appliquer les couleurs aux selects de statut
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
    },
    
    marquerCommeLue: function(notificationId) {
        fetch(`/notifications/${notificationId}/lue`, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Recharger les notifications avec un délai pour montrer l'action
                setTimeout(() => {
                    this.chargerNotificationsRecentes();
                    // Recharger aussi le dropdown si la fonction existe
                    if (typeof chargerNotifications === 'function') {
                        chargerNotifications();
                    }
                }, 500);
            }
        })
        .catch(error => {
            console.error('Erreur lors du marquage comme lu:', error);
        });
    },
    
    getNotificationIcon: function(type) {
        const icons = {
            'tache_assignee': 'fas fa-user-check text-success',
            'tache_en_revision': 'fas fa-eye text-warning',
            'tache_validee': 'fas fa-check-circle text-success',
            'tache_refusee': 'fas fa-times-circle text-danger',
            'document_ajoute': 'fas fa-file text-info',
            'equipe_ajoutee': 'fas fa-users text-primary',
            'equipe_retiree': 'fas fa-user-minus text-secondary',
            'ressource_demandee': 'fas fa-box text-warning',
            'ressource_reponse': 'fas fa-reply text-info',
            'commentaire_ajoute': 'fas fa-comment text-primary',
        };
        return icons[type] || 'fas fa-bell text-secondary';
    },
    
    timeAgo: function(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);
        
        if (diffInSeconds < 60) {
            return 'À l\'instant';
        } else if (diffInSeconds < 3600) {
            const minutes = Math.floor(diffInSeconds / 60);
            return `Il y a ${minutes} min`;
        } else if (diffInSeconds < 86400) {
            const hours = Math.floor(diffInSeconds / 3600);
            return `Il y a ${hours}h`;
        } else {
            const days = Math.floor(diffInSeconds / 86400);
            return `Il y a ${days}j`;
        }
    }
};

// Initialiser au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    notificationManager.init();
});

// Fonctions pour la compatibilité avec l'ancien code
function chargerNotificationsRecentes() {
    notificationManager.chargerNotificationsRecentes();
}

function marquerCommeLue(notificationId) {
    notificationManager.marquerCommeLue(notificationId);
}

function updateSelectColor(select) {
    notificationManager.updateSelectColor(select);
}

function getNotificationIcon(type) {
    return notificationManager.getNotificationIcon(type);
}

function timeAgo(dateString) {
    return notificationManager.timeAgo(dateString);
}
</script>

<style>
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
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 50%;
    animation: pulse 2s infinite;
    min-width: 1.5rem;
    height: 1.5rem;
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
    margin-bottom: 0.5rem;
}

.alert-info {
    border-left-color: #0dcaf0;
}

/* Style pour le header des notifications */
.card-header h5 {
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