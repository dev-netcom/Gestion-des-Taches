@extends('layouts.admin')

@section('title', 'Profil de ' . $user->nom)
@section('page-title', 'Profil Utilisateur')

@section('content')
<div class="container-fluid">
    <!-- Header du profil -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="d-flex align-items-center">
                            <div class="user-avatar me-4" style="width: 80px; height: 80px; font-size: 2rem;">
                                {{ strtoupper(substr($user->nom, 0, 1)) }}
                            </div>
                            <div>
                                <h3 class="mb-1">{{ $user->nom }}</h3>
                                <p class="text-muted mb-2">{{ $user->email }}</p>
                                <div class="d-flex gap-2">
                                    <span class="badge bg-{{ $user->role === 'admin' ? 'danger' : 'primary' }}">
                                        {{ $user->role === 'admin' ? 'Administrateur' : 'Utilisateur' }}
                                    </span>
                                    <span class="badge bg-{{ $user->is_active ? 'success' : 'secondary' }}">
                                        {{ $user->is_active ? 'Actif' : 'Inactif' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left"></i> Retour
                            </a>
                            @if($user->id !== auth()->id())
                                <div class="dropdown">
                                    <button class="btn btn-admin-primary dropdown-toggle" data-bs-toggle="dropdown">
                                        Actions
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="dropdown-item">
                                                    <i class="fas fa-{{ $user->is_active ? 'user-slash' : 'user-check' }}"></i>
                                                    {{ $user->is_active ? 'Désactiver' : 'Activer' }}
                                                </button>
                                            </form>
                                        </li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.users.toggle-role', $user) }}" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="dropdown-item">
                                                    <i class="fas fa-{{ $user->role === 'admin' ? 'user-minus' : 'user-shield' }}"></i>
                                                    {{ $user->role === 'admin' ? 'Rétrograder' : 'Promouvoir Admin' }}
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistiques utilisateur -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number">{{ $userStats['taches_creees_total'] }}</div>
                        <div class="stat-label">
                            <i class="fas fa-plus"></i> Tâches Créées
                        </div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-plus fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card success">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number">{{ $userStats['taches_assignees_total'] }}</div>
                        <div class="stat-label">
                            <i class="fas fa-user"></i> Tâches Assignées
                        </div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-user fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card warning">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number">{{ $userStats['taches_terminees'] }}</div>
                        <div class="stat-label">
                            <i class="fas fa-check"></i> Terminées
                        </div>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-check fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-3 col-md-6">
            <div class="stat-card danger">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="stat-number">{{ $userStats['taux_completion'] }}%</div>
                        <div class="stat-label">
                            <i class="fas fa-percentage"></i> Taux Réussite
                        </div>
                        <small>{{ $userStats['notifications_non_lues'] }} notifications</small>
                    </div>
                    <div class="stat-icon">
                        <i class="fas fa-percentage fa-2x opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Informations détaillées -->
    <div class="row mb-4">
        <div class="col-lg-6">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-info-circle"></i> Informations Générales
                    </h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="fw-bold">Nom complet :</td>
                            <td>{{ $user->nom }}</td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Email :</td>
                            <td>{{ $user->email }}</td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Rôle :</td>
                            <td>
                                <span class="badge bg-{{ $user->role === 'admin' ? 'danger' : 'primary' }}">
                                    {{ $user->role === 'admin' ? 'Administrateur' : 'Utilisateur' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Statut :</td>
                            <td>
                                <span class="badge bg-{{ $user->is_active ? 'success' : 'secondary' }}">
                                    {{ $user->is_active ? 'Actif' : 'Inactif' }}
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Inscription :</td>
                            <td>{{ $user->created_at->format('d/m/Y à H:i') }}</td>
                        </tr>
                        <tr>
                            <td class="fw-bold">Dernière mise à jour :</td>
                            <td>{{ $user->updated_at->format('d/m/Y à H:i') }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-bell"></i> Notifications Récentes
                    </h5>
                </div>
                <div class="card-body">
                    @if($user->notifications->count() > 0)
                        <div class="notifications-list" style="max-height: 300px; overflow-y: auto;">
                            @foreach($user->notifications->take(10) as $notification)
                                <div class="d-flex align-items-start mb-3 p-2 {{ !$notification->lu ? 'bg-light' : '' }} rounded">
                                    <div class="notification-icon me-3">
                                        <i class="fas fa-{{ $notification->lu ? 'envelope-open' : 'envelope' }}"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="notification-message">
                                            {{ Str::limit($notification->message, 80) }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $notification->created_at->diffForHumans() }}
                                        </small>
                                    </div>
                                    @if(!$notification->lu)
                                        <span class="badge bg-primary">Nouveau</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-bell-slash fa-3x mb-3"></i>
                            <p>Aucune notification</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Tâches créées et assignées -->
    <div class="row">
        <div class="col-lg-6">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-plus"></i> Tâches Créées ({{ $user->tachesCreees->count() }})
                    </h5>
                </div>
                <div class="card-body">
                    @if($user->tachesCreees->count() > 0)
                        <div class="tasks-list" style="max-height: 400px; overflow-y: auto;">
                            @foreach($user->tachesCreees->take(10) as $tache)
                                <div class="d-flex justify-content-between align-items-center mb-3 p-3 border rounded">
                                    <div>
                                        <div class="fw-bold">{{ Str::limit($tache->nom, 40) }}</div>
                                        <small class="text-muted">
                                            Assignée à {{ $tache->assignee->nom }}
                                        </small>
                                        <div class="mt-1">
                                            <small class="text-muted">{{ $tache->created_at->format('d/m/Y') }}</small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-{{ getStatusColor($tache->statut) }}">
                                            {{ $tache->statut }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-plus fa-3x mb-3"></i>
                            <p>Aucune tâche créée</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h5 class="mb-0">
                        <i class="fas fa-user"></i> Tâches Assignées ({{ $user->tachesAssignees->count() }})
                    </h5>
                </div>
                <div class="card-body">
                    @if($user->tachesAssignees->count() > 0)
                        <div class="tasks-list" style="max-height: 400px; overflow-y: auto;">
                            @foreach($user->tachesAssignees->take(10) as $tache)
                                <div class="d-flex justify-content-between align-items-center mb-3 p-3 border rounded">
                                    <div>
                                        <div class="fw-bold">{{ Str::limit($tache->nom, 40) }}</div>
                                        <small class="text-muted">
                                            Créée par {{ $tache->createur->nom }}
                                        </small>
                                        <div class="mt-1">
                                            <small class="text-muted">{{ $tache->created_at->format('d/m/Y') }}</small>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-{{ getStatusColor($tache->statut) }}">
                                            {{ $tache->statut }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center text-muted py-4">
                            <i class="fas fa-user fa-3x mb-3"></i>
                            <p>Aucune tâche assignée</p>
                        </div>
                    @endif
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