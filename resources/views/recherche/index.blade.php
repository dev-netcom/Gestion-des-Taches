{{-- resources/views/recherche/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Recherche')

@section('content')
<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="fas fa-search"></i> Recherche</h2>
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left"></i> Retour au dashboard
                </a>
            </div>
        </div>
    </div>

    <!-- Barre de recherche principale -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('recherche.index') }}">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-search"></i>
                                    </span>
                                    <input type="text" name="q" class="form-control" 
                                           value="{{ $query }}" 
                                           placeholder="Rechercher tâches, documents, ressources, membres..."
                                           autofocus>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <select name="type" class="form-select">
                                    <option value="all" {{ $type === 'all' ? 'selected' : '' }}>Tout</option>
                                    <option value="taches" {{ $type === 'taches' ? 'selected' : '' }}>Tâches</option>
                                    <option value="documents" {{ $type === 'documents' ? 'selected' : '' }}>Documents</option>
                                    <option value="ressources" {{ $type === 'ressources' ? 'selected' : '' }}>Ressources</option>
                                    <option value="membres" {{ $type === 'membres' ? 'selected' : '' }}>Membres</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-search"></i> Rechercher
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    @if($query)
        <!-- Statistiques -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5>Résultats pour "{{ $query }}"</h5>
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="stat-item">
                                    <h3 class="text-primary">{{ $stats['total'] }}</h3>
                                    <p class="text-muted">Total</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-item">
                                    <h3 class="text-info">{{ $stats['taches'] }}</h3>
                                    <p class="text-muted">Tâches</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-item">
                                    <h3 class="text-warning">{{ $stats['documents'] }}</h3>
                                    <p class="text-muted">Documents</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-item">
                                    <h3 class="text-success">{{ $stats['ressources'] }}</h3>
                                    <p class="text-muted">Ressources</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Résultats par catégorie -->
        <div class="row">
            @if($resultats['taches']->count() > 0)
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-tasks text-primary"></i> 
                                Tâches ({{ $resultats['taches']->count() }})
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @foreach($resultats['taches'] as $tache)
                                    <div class="col-md-6 mb-3">
                                        <div class="card border-start border-primary border-3">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <h6 class="card-title">{{ $tache->nom }}</h6>
                                                    <span class="badge bg-{{ getStatusColor($tache->statut) }}">
                                                        {{ $tache->statut }}
                                                    </span>
                                                </div>
                                                <p class="card-text">{{ Str::limit($tache->desc, 100) }}</p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        Créé par {{ $tache->createur->nom }}
                                                    </small>
                                                    <a href="{{ route('taches.show', $tache) }}" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i> Voir
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if($resultats['documents']->count() > 0)
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-file-alt text-warning"></i> 
                                Documents ({{ $resultats['documents']->count() }})
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @foreach($resultats['documents'] as $document)
                                    <div class="col-md-6 mb-3">
                                        <div class="card border-start border-warning border-3">
                                            <div class="card-body">
                                                <div class="d-flex align-items-start">
                                                    <div class="flex-shrink-0 me-3">
                                                        <i class="fas fa-file-alt fa-2x text-warning"></i>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h6 class="card-title">{{ $document->nom_fichier }}</h6>
                                                        <p class="card-text">
                                                            <small class="text-muted">
                                                                Tâche: {{ $document->tache->nom }}
                                                            </small>
                                                        </p>
                                                        <div class="d-flex justify-content-between align-items-center">
                                                            <small class="text-muted">
                                                                {{ $document->created_at->format('d/m/Y') }}
                                                            </small>
                                                            <a href="{{ route('taches.show', $document->tache) }}" 
                                                               class="btn btn-sm btn-outline-warning">
                                                                <i class="fas fa-eye"></i> Voir
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if($resultats['ressources']->count() > 0)
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-cogs text-success"></i> 
                                Ressources ({{ $resultats['ressources']->count() }})
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @foreach($resultats['ressources'] as $ressource)
                                    <div class="col-md-6 mb-3">
                                        <div class="card border-start border-success border-3">
                                            <div class="card-body">
                                                <h6 class="card-title">{{ $ressource->nom_ressource }}</h6>
                                                <p class="card-text">{{ Str::limit($ressource->description, 100) }}</p>
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        Type: {{ $ressource->type_ressource }}
                                                    </small>
                                                    <a href="{{ route('taches.show', $ressource->tache) }}" 
                                                       class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-eye"></i> Voir
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if($resultats['membres']->count() > 0)
                <div class="col-12 mb-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">
                                <i class="fas fa-users text-info"></i> 
                                Membres ({{ $resultats['membres']->count() }})
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                @foreach($resultats['membres'] as $membre)
                                    <div class="col-md-6 mb-3">
                                        <div class="card border-start border-info border-3">
                                            <div class="card-body">
                                                <div class="d-flex align-items-start">
                                                    <div class="flex-shrink-0 me-3">
                                                        <div class="avatar-circle">
                                                            <i class="fas fa-user fa-2x text-info"></i>
                                                        </div>
                                                    </div>
                                                    <div class="flex-grow-1">
                                                        <h6 class="card-title">{{ $membre->nom }}</h6>
                                                        <p class="card-text">
                                                            <small class="text-muted">{{ $membre->email }}</small>
                                                        </p>
                                                        
                                                        @if($membre->taches_partagees && $membre->taches_partagees->count() > 0)
                                                            <div class="mt-3">
                                                                <h6 class="text-muted mb-2">
                                                                    <i class="fas fa-link"></i> Tâches partagées:
                                                                </h6>
                                                                @foreach($membre->taches_partagees as $tache)
                                                                    <div class="mb-2">
                                                                        <a href="{{ route('taches.show', $tache->id) }}" 
                                                                           class="text-decoration-none">
                                                                            <span class="badge bg-{{ getStatusColor($tache->statut) }} me-1">
                                                                                {{ $tache->statut }}
                                                                            </span>
                                                                            <small>{{ Str::limit($tache->nom, 30) }}</small>
                                                                        </a>
                                                                    </div>
                                                                @endforeach
                                                                
                                                                @if($membre->taches_partagees->count() >= 3)
                                                                    <small class="text-muted">
                                                                        <i class="fas fa-ellipsis-h"></i> Et plus...
                                                                    </small>
                                                                @endif
                                                            </div>
                                                        @else
                                                            <div class="mt-3">
                                                                <small class="text-muted">
                                                                    <i class="fas fa-info-circle"></i> 
                                                                    Aucune tâche partagée directement
                                                                </small>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        @if($stats['total'] == 0)
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-search fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucun résultat trouvé</h5>
                            <p class="text-muted">Essayez avec d'autres mots-clés ou vérifiez l'orthographe.</p>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>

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

<style>
.stat-item {
    padding: 1rem;
    border-radius: 0.5rem;
    background: #f8f9fa;
}

.avatar-circle {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #e9ecef;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
}

.card {
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    border: 1px solid rgba(0, 0, 0, 0.125);
}

.card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    transition: all 0.3s ease;
}
</style>
@endsection