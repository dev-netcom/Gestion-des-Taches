@extends('layouts.admin')

@section('title', 'Gestion des Tâches')
@section('page-title', 'Supervision des Tâches - Lecture Seule')

@section('content')
<div class="container-fluid">
    <!-- Header avec statistiques rapides -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">
                            <i class="fas fa-tasks"></i> Toutes les Tâches ({{ $taches->total() }})
                        </h5>
                        <small class="text-muted">Supervision complète en lecture seule - Pas de modification de statut</small>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary" onclick="exportTaches()">
                            <i class="fas fa-download"></i> Exporter Excel
                        </button>
                        <a href="{{ route('taches.create') }}" class="btn btn-admin-primary">
                            <i class="fas fa-plus"></i> Nouvelle Tâche
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filtres avancés -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-lg-3 col-md-6">
                            <label class="form-label">Recherche</label>
                            <input type="text" name="search" class="form-control" 
                                   placeholder="Nom ou description..." value="{{ request('search') }}">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Assigné à</label>
                            <select name="assignee" class="form-select">
                                <option value="">Tous les assignés</option>
                                @foreach($assignees as $assignee)
                                    <option value="{{ $assignee->id }}" {{ request('assignee') == $assignee->id ? 'selected' : '' }}>
                                        {{ $assignee->nom }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Date début</label>
                            <input type="date" name="date_debut" class="form-control" value="{{ request('date_debut') }}">
                        </div>
                        <div class="col-lg-2 col-md-6">
                            <label class="form-label">Date fin</label>
                            <input type="date" name="date_fin" class="form-control" value="{{ request('date_fin') }}">
                        </div>
                        <div class="col-lg-1 col-md-6">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-flex gap-1">
                                <button type="submit" class="btn btn-admin-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                                <a href="{{ route('admin.taches.index') }}" class="btn btn-outline-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Liste des tâches avec TOUS LES DÉTAILS -->
    <div class="row">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Tâche</th>
                                    <th>Participants</th>
                                    <th>Statut</th>
                                    <th>Dates</th>
                                    <th>Progression</th>
                                    <th>Activité</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($taches as $tache)
                                    <tr class="{{ $tache->date_fin && $tache->date_fin < now() && $tache->statut !== 'Final' ? 'table-warning' : '' }}">
                                        <td>
                                            <div>
                                                <div class="fw-bold">{{ Str::limit($tache->nom, 35) }}</div>
                                                <small class="text-muted">{{ Str::limit($tache->desc, 50) }}</small>
                                                @if($tache->date_fin && $tache->date_fin < now() && $tache->statut !== 'Final')
                                                    <div class="text-danger small">
                                                        <i class="fas fa-exclamation-triangle"></i> En retard
                                                    </div>
                                                @endif
                                            </div>
                                        </td>
                                        <td>
                                            <!-- Créateur -->
                                            <div class="d-flex align-items-center mb-1">
                                                <div class="user-avatar me-2" style="width: 25px; height: 25px; font-size: 0.6rem;">
                                                    {{ strtoupper(substr($tache->createur->nom, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <div class="small fw-bold">{{ Str::limit($tache->createur->nom, 15) }}</div>
                                                    <small class="text-muted">Créateur</small>
                                                </div>
                                            </div>
                                            <!-- Assigné -->
                                            <div class="d-flex align-items-center mb-1">
                                                <div class="user-avatar me-2" style="width: 25px; height: 25px; font-size: 0.6rem;">
                                                    {{ strtoupper(substr($tache->assignee->nom, 0, 1)) }}
                                                </div>
                                                <div>
                                                    <div class="small fw-bold">{{ Str::limit($tache->assignee->nom, 15) }}</div>
                                                    <small class="text-muted">Assigné</small>
                                                </div>
                                            </div>
                                            <!-- Équipe -->
                                            @if($tache->equipe->count() > 0)
                                                <small class="badge bg-info">+{{ $tache->equipe->count() }} équipe</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ getStatusColor($tache->statut) }}">
                                                {{ $tache->statut }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <div><strong>Début:</strong> {{ $tache->date_debut ? $tache->date_debut->format('d/m/Y') : 'N/A' }}</div>
                                                <div><strong>Fin:</strong> {{ $tache->date_fin ? $tache->date_fin->format('d/m/Y') : 'N/A' }}</div>
                                                <div class="text-muted">Créée: {{ $tache->created_at->format('d/m/Y') }}</div>
                                            </div>
                                        </td>
                                        <td>
                                            @php
                                                $progression = match($tache->statut) {
                                                    'A faire' => 0,
                                                    'En cours' => 50,
                                                    'En revision' => 80,
                                                    'Final' => 100,
                                                    default => 0
                                                };
                                            @endphp
                                            <div class="progress" style="height: 8px;">
                                                <div class="progress-bar bg-{{ getStatusColor($tache->statut) }}" 
                                                     style="width: {{ $progression }}%"></div>
                                            </div>
                                            <small class="text-muted">{{ $progression }}%</small>
                                        </td>
                                        <td>
                                            <!-- ACCÈS COMPLET ADMIN: Documents, Commentaires, Ressources -->
                                            <div class="small">
                                                @if($tache->documents->count() > 0)
                                                    <div class="mb-1">
                                                        <i class="fas fa-file text-primary"></i>
                                                        <span class="badge bg-primary">{{ $tache->documents->count() }}</span>
                                                    </div>
                                                @endif
                                                @if($tache->commentaires->count() > 0)
                                                    <div class="mb-1">
                                                        <i class="fas fa-comments text-success"></i>
                                                        <span class="badge bg-success">{{ $tache->commentaires->count() }}</span>
                                                    </div>
                                                @endif
                                                @if($tache->ressources->count() > 0)
                                                    <div class="mb-1">
                                                        <i class="fas fa-tools text-warning"></i>
                                                        <span class="badge bg-warning">{{ $tache->ressources->count() }}</span>
                                                    </div>
                                                @endif
                                                <small class="text-muted">{{ $tache->updated_at->diffForHumans() }}</small>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="dropdown">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                        data-bs-toggle="dropdown">
                                                    Actions
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('admin.taches.show', $tache) }}">
                                                            <i class="fas fa-eye"></i> Vue admin complète
                                                        </a>
                                                    </li>
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('taches.show', $tache) }}">
                                                            <i class="fas fa-external-link-alt"></i> Vue utilisateur
                                                        </a>
                                                    </li>
                                                    <li><hr class="dropdown-divider"></li>
                                                    
                                                    <!-- ACCÈS COMPLET ADMIN - LECTURE SEULE -->
                                                    @if($tache->documents->count() > 0)
                                                        <li>
                                                            <button class="dropdown-item" onclick="voirDocuments({{ $tache->id }}, '{{ addslashes($tache->nom) }}')">
                                                                <i class="fas fa-file"></i> Voir documents ({{ $tache->documents->count() }})
                                                            </button>
                                                        </li>
                                                    @endif
                                                    
                                                    @if($tache->commentaires->count() > 0)
                                                        <li>
                                                            <button class="dropdown-item" onclick="voirCommentaires({{ $tache->id }}, '{{ addslashes($tache->nom) }}')">
                                                                <i class="fas fa-comments"></i> Voir commentaires ({{ $tache->commentaires->count() }})
                                                            </button>
                                                        </li>
                                                    @endif
                                                    
                                                    @if($tache->ressources->count() > 0)
                                                        <li>
                                                            <button class="dropdown-item" onclick="voirRessources({{ $tache->id }}, '{{ addslashes($tache->nom) }}')">
                                                                <i class="fas fa-tools"></i> Voir ressources ({{ $tache->ressources->count() }})
                                                            </button>
                                                        </li>
                                                    @endif
                                                    
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <a class="dropdown-item" href="{{ route('admin.taches.export', $tache) }}">
                                                            <i class="fas fa-download"></i> Exporter détail Excel
                                                        </a>
                                                    </li>
                                                    
                                                    <!-- SUPPRIMÉ: Le bouton de changement de statut -->
                                                    <!-- 
                                                    <li>
                                                        <button class="dropdown-item text-warning" onclick="changeStatus({{ $tache->id }}, '{{ addslashes($tache->nom) }}')">
                                                            <i class="fas fa-edit"></i> Forcer changement statut
                                                        </button>
                                                    </li>
                                                    -->
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4">
                                            <div class="text-muted">
                                                <i class="fas fa-tasks fa-3x mb-3"></i>
                                                <p>Aucune tâche trouvée</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                
                @if($taches->hasPages())
                    <div class="card-footer bg-white">
                        {{ $taches->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- SUPPRIMÉ: Modal Changer Statut -->
<!-- 
<div class="modal fade" id="changeStatusModal" tabindex="-1">
    ...Modal supprimé car l'admin ne peut plus changer le statut...
</div>
-->

<!-- Modal Documents -->
<div class="modal fade" id="documentsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Documents de la tâche: <span id="documentsTaskName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="documentsContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Commentaires -->
<div class="modal fade" id="commentairesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Commentaires de la tâche: <span id="commentairesTaskName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="commentairesContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Ressources -->
<div class="modal fade" id="ressourcesModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ressources de la tâche: <span id="ressourcesTaskName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="ressourcesContent">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Chargement...</span>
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
// SUPPRIMÉ: fonction changeStatus car l'admin ne peut plus changer le statut
// function changeStatus(tacheId, tacheName) { ... }

// FONCTIONS POUR ACCÈS COMPLET ADMIN - LECTURE SEULE
function voirDocuments(tacheId, tacheName) {
    const taskNameElement = document.getElementById('documentsTaskName');
    const contentElement = document.getElementById('documentsContent');
    
    if (taskNameElement && contentElement) {
        taskNameElement.textContent = tacheName;
        
        // Afficher le spinner
        contentElement.innerHTML = `
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
            </div>
        `;
        
        // Charger les documents via AJAX
        fetch(`/admin/taches/${tacheId}/documents`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur réseau');
                }
                return response.json();
            })
            .then(data => {
                let content = '<div class="table-responsive"><table class="table table-sm">';
                content += '<thead><tr><th>Nom</th><th>Type</th><th>Taille</th><th>Uploadé par</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
                
                if (data.documents && data.documents.length > 0) {
                    data.documents.forEach(doc => {
                        content += `<tr>
                            <td><i class="fas fa-file me-2"></i>${doc.nom_original}</td>
                            <td><span class="badge bg-secondary">${doc.extension}</span></td>
                            <td>${doc.taille_formatee}</td>
                            <td>${doc.uploaded_by}</td>
                            <td>${doc.date}</td>
                            <td><a href="${doc.download_url}" class="btn btn-sm btn-primary"><i class="fas fa-download"></i></a></td>
                        </tr>`;
                    });
                } else {
                    content += '<tr><td colspan="6" class="text-center">Aucun document trouvé</td></tr>';
                }
                
                content += '</tbody></table></div>';
                contentElement.innerHTML = content;
            })
            .catch(error => {
                console.error('Erreur:', error);
                contentElement.innerHTML = '<div class="alert alert-danger">Erreur de chargement des documents</div>';
            });
        
        new bootstrap.Modal(document.getElementById('documentsModal')).show();
    }
}

function voirCommentaires(tacheId, tacheName) {
    const taskNameElement = document.getElementById('commentairesTaskName');
    const contentElement = document.getElementById('commentairesContent');
    
    if (taskNameElement && contentElement) {
        taskNameElement.textContent = tacheName;
        
        // Afficher le spinner
        contentElement.innerHTML = `
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
            </div>
        `;
        
        fetch(`/admin/taches/${tacheId}/commentaires`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur réseau');
                }
                return response.json();
            })
            .then(data => {
                let content = '';
                if (data.commentaires && data.commentaires.length > 0) {
                    data.commentaires.forEach(comment => {
                        content += `<div class="d-flex mb-3 pb-3 border-bottom">
                            <div class="user-avatar me-3" style="width: 40px; height: 40px;">
                                ${comment.user_initial}
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between">
                                    <strong>${comment.user_nom}</strong>
                                    <small class="text-muted">${comment.date}</small>
                                </div>
                                <div class="mt-2">${comment.contenu}</div>
                            </div>
                        </div>`;
                    });
                } else {
                    content = '<div class="text-center text-muted">Aucun commentaire trouvé</div>';
                }
                contentElement.innerHTML = content;
            })
            .catch(error => {
                console.error('Erreur:', error);
                contentElement.innerHTML = '<div class="alert alert-danger">Erreur de chargement des commentaires</div>';
            });
        
        new bootstrap.Modal(document.getElementById('commentairesModal')).show();
    }
}

function voirRessources(tacheId, tacheName) {
    const taskNameElement = document.getElementById('ressourcesTaskName');
    const contentElement = document.getElementById('ressourcesContent');
    
    if (taskNameElement && contentElement) {
        taskNameElement.textContent = tacheName;
        
        // Afficher le spinner
        contentElement.innerHTML = `
            <div class="text-center">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
            </div>
        `;
        
        fetch(`/admin/taches/${tacheId}/ressources`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Erreur réseau');
                }
                return response.json();
            })
            .then(data => {
                let content = '<div class="table-responsive"><table class="table table-sm">';
                content += '<thead><tr><th>Ressource</th><th>Type</th><th>Demandée par</th><th>Statut</th><th>Date demande</th></tr></thead><tbody>';
                
                if (data.ressources && data.ressources.length > 0) {
                    data.ressources.forEach(res => {
                        content += `<tr>
                            <td>
                                <strong>${res.nom_ressource}</strong>
                                <br><small class="text-muted">${res.description}</small>
                            </td>
                            <td><span class="badge bg-info">${res.type_ressource}</span></td>
                            <td>${res.demande_par}</td>
                            <td><span class="badge bg-${res.statut_color}">${res.statut}</span></td>
                            <td>${res.date_demande}</td>
                        </tr>`;
                    });
                } else {
                    content += '<tr><td colspan="5" class="text-center">Aucune ressource trouvée</td></tr>';
                }
                
                content += '</tbody></table></div>';
                contentElement.innerHTML = content;
            })
            .catch(error => {
                console.error('Erreur:', error);
                contentElement.innerHTML = '<div class="alert alert-danger">Erreur de chargement des ressources</div>';
            });
        
        new bootstrap.Modal(document.getElementById('ressourcesModal')).show();
    }
}

function exportTaches() {
    const params = new URLSearchParams(window.location.search);
    params.set('export', 'excel');
    window.location.href = `{{ route('admin.taches.index') }}?${params.toString()}`;
}

// Gestion des erreurs globales
window.addEventListener('error', function(e) {
    if (e.message.includes('Cannot set properties of null')) {
        console.error('Erreur DOM: Élément non trouvé', e);
    }
});
</script>
@endpush