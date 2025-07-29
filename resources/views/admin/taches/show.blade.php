@extends('layouts.admin')

@section('title', 'Détails de la Tâche')
@section('page-title', 'Supervision - Détails de la Tâche')

@section('content')
<div class="container-fluid">
    <!-- Header avec actions -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="admin-card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">
                            <i class="fas fa-eye"></i> {{ $tache->nom }}
                        </h5>
                        <small class="text-muted">Vue administrative détaillée</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('admin.taches.index') }}" class="btn btn-outline-secondary">
                            <i class="fas fa-arrow-left"></i> Retour à la liste
                        </a>
                        <a href="{{ route('taches.show', $tache) }}" class="btn btn-outline-primary">
                            <i class="fas fa-external-link-alt"></i> Vue utilisateur
                        </a>
                        <button class="btn btn-success" onclick="exportTacheExcel({{ $tache->id }})">
                            <i class="fas fa-file-excel"></i> Export Excel
                        </button>
                        <button class="btn btn-info" onclick="imprimerTache()">
                            <i class="fas fa-print"></i> Imprimer
                        </button>
                        <button class="btn btn-warning" onclick="changeStatus({{ $tache->id }}, '{{ addslashes($tache->nom) }}')">
                            <i class="fas fa-edit"></i> Forcer statut
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Informations principales -->
        <div class="col-lg-8">
            <div class="admin-card mb-4">
                <div class="card-header bg-white">
                    <h6 class="mb-0">
                        <i class="fas fa-info-circle"></i> Informations Générales
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold">Nom:</td>
                                    <td>{{ $tache->nom }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Statut:</td>
                                    <td>
                                        <span class="badge bg-{{ getStatusColor($tache->statut) }} fs-6">
                                            {{ $tache->statut }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Créée le:</td>
                                    <td>{{ $tache->created_at->format('d/m/Y à H:i') }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Dernière MAJ:</td>
                                    <td>{{ $tache->updated_at->format('d/m/Y à H:i') }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <td class="fw-bold">Date début:</td>
                                    <td>{{ $tache->date_debut ? $tache->date_debut->format('d/m/Y') : 'Non définie' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Date fin:</td>
                                    <td>
                                        {{ $tache->date_fin ? $tache->date_fin->format('d/m/Y') : 'Non définie' }}
                                        @if($tache->date_fin && $tache->date_fin < now() && $tache->statut !== 'Final')
                                            <span class="text-danger small">
                                                <i class="fas fa-exclamation-triangle"></i> En retard
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Durée prévue:</td>
                                    <td>{{ $tache->duree_prevue_jours ? $tache->duree_prevue_jours . ' jours' : 'Non définie' }}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Progression:</td>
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
                                        <div class="progress mb-1" style="height: 10px;">
                                            <div class="progress-bar bg-{{ getStatusColor($tache->statut) }}" 
                                                 style="width: {{ $progression }}%"></div>
                                        </div>
                                        <small>{{ $progression }}%</small>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    @if($tache->desc)
                        <div class="mt-3">
                            <h6>Description:</h6>
                            <div class="bg-light p-3 rounded">
                                {{ $tache->desc }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Documents -->
            @if($tache->documents->count() > 0)
                <div class="admin-card mb-4">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">
                            <i class="fas fa-file-alt"></i> Documents ({{ $tache->documents->count() }})
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Type</th>
                                        <th>Taille</th>
                                        <th>Uploadé par</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($tache->documents as $document)
                                        <tr>
                                            <td>
                                                <i class="fas fa-file me-2"></i>
                                                {{ $document->nom_original ?? $document->nom_fichier }}
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    {{ strtoupper(pathinfo($document->nom_original ?? $document->nom_fichier, PATHINFO_EXTENSION)) }}
                                                </span>
                                            </td>
                                            <td>{{ number_format(($document->taille_fichier ?? 0) / 1024, 2) }} KB</td>
                                            <td>{{ $document->uploadedBy->nom ?? 'Inconnu' }}</td>
                                            <td>{{ $document->created_at->format('d/m/Y H:i') }}</td>
                                            <td>
                                                <a href="{{ route('documents.download', $document) }}" 
                                                   class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Participants -->
            <div class="admin-card mb-4">
                <div class="card-header bg-white">
                    <h6 class="mb-0">
                        <i class="fas fa-users"></i> Participants
                    </h6>
                </div>
                <div class="card-body">
                    <!-- Créateur -->
                    <div class="d-flex align-items-center mb-3">
                        <div class="user-avatar me-3" style="width: 35px; height: 35px;">
                            {{ strtoupper(substr($tache->createur->nom, 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-bold">{{ $tache->createur->nom }}</div>
                            <small class="text-muted">
                                <i class="fas fa-crown text-warning"></i> Créateur
                            </small>
                            <div class="small text-muted">{{ $tache->createur->email }}</div>
                        </div>
                    </div>

                    <!-- Assigné -->
                    <div class="d-flex align-items-center mb-3">
                        <div class="user-avatar me-3" style="width: 35px; height: 35px;">
                            {{ strtoupper(substr($tache->assignee->nom, 0, 1)) }}
                        </div>
                        <div>
                            <div class="fw-bold">{{ $tache->assignee->nom }}</div>
                            <small class="text-muted">
                                <i class="fas fa-user-check text-success"></i> Assigné
                            </small>
                            <div class="small text-muted">{{ $tache->assignee->email }}</div>
                        </div>
                    </div>

                    <!-- Équipe -->
                    @if($tache->equipe->count() > 0)
                        <hr>
                        <h6 class="text-muted mb-2">Équipe ({{ $tache->equipe->count() }} membre(s))</h6>
                        @foreach($tache->equipe as $membre)
                            <div class="d-flex align-items-center mb-2">
                                <div class="user-avatar me-2" style="width: 30px; height: 30px; font-size: 0.7rem;">
                                    {{ strtoupper(substr($membre->user->nom, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="small fw-bold">{{ $membre->user->nom }}</div>
                                    <div class="small text-muted">{{ $membre->user->email }}</div>
                                </div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <!-- Ressources -->
            @if($tache->ressources->count() > 0)
                <div class="admin-card mb-4">
                    <div class="card-header bg-white">
                        <h6 class="mb-0">
                            <i class="fas fa-tools"></i> Ressources ({{ $tache->ressources->count() }})
                        </h6>
                    </div>
                    <div class="card-body">
                        @foreach($tache->ressources as $ressource)
                            <div class="mb-3 p-3 bg-light rounded">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div class="fw-bold">{{ $ressource->nom_ressource }}</div>
                                    <span class="badge bg-{{ $ressource->statut === 'Fourni' ? 'success' : ($ressource->statut === 'Accepté' ? 'info' : ($ressource->statut === 'Refusé' ? 'danger' : 'warning')) }}">
                                        {{ $ressource->statut ?? 'En attente' }}
                                    </span>
                                </div>
                                <div class="small text-muted mb-2">
                                    <strong>Type:</strong> {{ ucfirst($ressource->type_ressource) }}
                                </div>
                                @if($ressource->description)
                                    <div class="small mb-2">{{ $ressource->description }}</div>
                                @endif
                                <div class="small text-muted">
                                    <strong>Demandée par:</strong> {{ $ressource->demandePar->nom ?? 'Inconnu' }}
                                    @if($ressource->fourniPar)
                                        <br><strong>Fournie par:</strong> {{ $ressource->fourniPar->nom }}
                                    @endif
                                    <br><strong>Priorité:</strong> {{ ucfirst($ressource->priorite ?? 'normale') }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Actions d'administration -->
            <div class="admin-card">
                <div class="card-header bg-white">
                    <h6 class="mb-0">
                        <i class="fas fa-cogs"></i> Actions Administrateur
                    </h6>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <button class="btn btn-warning btn-sm" 
                                onclick="changeStatus({{ $tache->id }}, '{{ addslashes($tache->nom) }}')">
                            <i class="fas fa-edit"></i> Forcer changement statut
                        </button>
                        <a href="{{ route('taches.show', $tache) }}" 
                           class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-external-link-alt"></i> Ouvrir en vue utilisateur
                        </a>
                        <hr>
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i>
                            ID Tâche: {{ $tache->id }}<br>
                            Créée le: {{ $tache->created_at->format('d/m/Y H:i') }}<br>
                            Modifiée le: {{ $tache->updated_at->format('d/m/Y H:i') }}
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Changer Statut -->
<div class="modal fade" id="changeStatusModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="changeStatusForm">
                @csrf
                @method('PATCH')
                <div class="modal-header">
                    <h5 class="modal-title">Forcer le Changement de Statut</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        Vous êtes sur le point de modifier le statut de la tâche <strong id="taskNameModal"></strong>.
                        Cette action notifiera tous les participants.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Statut actuel</label>
                        <input type="text" class="form-control" value="{{ $tache->statut }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nouveau statut</label>
                        <select name="statut" class="form-select" required>
                            <option value="">Sélectionner un statut</option>
                            <option value="A faire" {{ $tache->statut === 'A faire' ? 'selected' : '' }}>À faire</option>
                            <option value="En cours" {{ $tache->statut === 'En cours' ? 'selected' : '' }}>En cours</option>
                            <option value="En revision" {{ $tache->statut === 'En revision' ? 'selected' : '' }}>En révision</option>
                            <option value="Final" {{ $tache->statut === 'Final' ? 'selected' : '' }}>Final</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-warning">Confirmer le changement</button>
                </div>
            </form>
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

function getPriorityColor($priorite) {
    switch($priorite) {
        case 'haute': return 'danger';
        case 'moyenne': return 'warning';
        case 'basse': return 'success';
        default: return 'secondary';
    }
}
@endphp
@endsection

@push('scripts')
<script>
// CORRECTION DE LA FONCTION changeStatus
function changeStatus(tacheId, tacheName) {
    // Utiliser les bons IDs d'éléments
    const taskNameElement = document.getElementById('taskNameModal');
    const formElement = document.getElementById('changeStatusForm');
    
    if (taskNameElement && formElement) {
        taskNameElement.textContent = tacheName;
        formElement.action = `/admin/taches/${tacheId}/force-statut`;
        
        // Créer et afficher le modal
        const modal = new bootstrap.Modal(document.getElementById('changeStatusModal'));
        modal.show();
        
        console.log('Modal configuré avec succès:', {
            tacheId: tacheId,
            tacheName: tacheName,
            formAction: formElement.action
        });
    } else {
        console.error('Éléments du modal non trouvés:', {
            taskNameElement: taskNameElement,
            formElement: formElement
        });
        
        // Fallback - essayer de créer les éléments manquants
        if (!taskNameElement) {
            console.error('Élément taskNameModal non trouvé');
        }
        if (!formElement) {
            console.error('Élément changeStatusForm non trouvé');
        }
    }
}

// NOUVELLE FONCTION : Export Excel d'une tâche
function exportTacheExcel(tacheId) {
    // Rediriger vers la route d'export
    window.location.href = `{{ url('admin/taches') }}/${tacheId}/export`;
}

// NOUVELLE FONCTION : Impression de la tâche
function imprimerTache() {
    // Cacher les éléments non nécessaires à l'impression
    const elementsToHide = [
        '.btn', 
        '.dropdown', 
        '.modal', 
        '.navbar',
        '.sidebar',
        '.admin-sidebar',
        '.floating-menu'
    ];
    
    // Sauvegarder les styles originaux
    const originalStyles = [];
    elementsToHide.forEach(selector => {
        const elements = document.querySelectorAll(selector);
        elements.forEach(el => {
            originalStyles.push({
                element: el,
                display: el.style.display
            });
            el.style.display = 'none';
        });
    });
    
    // Ajouter des styles spécifiques pour l'impression
    const printStyles = document.createElement('style');
    printStyles.textContent = `
        @media print {
            body { 
                font-size: 12px; 
                margin: 0;
                padding: 20px;
            }
            .admin-card { 
                break-inside: avoid; 
                margin-bottom: 1rem; 
                border: 1px solid #dee2e6 !important;
                box-shadow: none !important;
                page-break-inside: avoid;
            }
            .card-header { 
                background-color: #f8f9fa !important; 
                border-bottom: 1px solid #dee2e6 !important;
                font-weight: bold;
            }
            .user-avatar {
                border: 1px solid #000 !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            .badge {
                border: 1px solid #000 !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
                color-adjust: exact;
            }
            .table {
                border-collapse: collapse;
                width: 100%;
            }
            .table th, .table td {
                border: 1px solid #dee2e6 !important;
                padding: 8px;
                font-size: 11px;
            }
            .container-fluid {
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .row {
                margin: 0 !important;
            }
            .col-lg-4, .col-lg-8 {
                max-width: none !important;
                flex: none !important;
                width: 100% !important;
            }
            .col-lg-8 {
                width: 70% !important;
                float: left;
            }
            .col-lg-4 {
                width: 30% !important;
                float: right;
            }
            .progress {
                border: 1px solid #000 !important;
            }
            .bg-light {
                background-color: #f8f9fa !important;
                border: 1px solid #dee2e6 !important;
            }
            h5, h6 {
                color: #000 !important;
            }
            .text-muted {
                color: #666 !important;
            }
            .fw-bold {
                font-weight: bold !important;
            }
        }
    `;
    document.head.appendChild(printStyles);
    
    // Lancer l'impression
    window.print();
    
    // Restaurer les styles après impression
    window.addEventListener('afterprint', function() {
        // Supprimer les styles d'impression
        document.head.removeChild(printStyles);
        
        // Restaurer l'affichage des éléments
        originalStyles.forEach(item => {
            item.element.style.display = item.display;
        });
    }, { once: true });
}

// Vérification au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier que tous les éléments nécessaires sont présents
    const requiredElements = [
        'changeStatusModal',
        'taskNameModal', 
        'changeStatusForm'
    ];
    
    const missingElements = requiredElements.filter(id => !document.getElementById(id));
    
    if (missingElements.length > 0) {
        console.error('Éléments manquants dans le DOM:', missingElements);
    } else {
        console.log('Tous les éléments du modal sont présents');
    }
});

// Gestion des erreurs globales
window.addEventListener('error', function(e) {
    if (e.message.includes('Cannot set properties of null')) {
        console.error('Erreur DOM: Élément non trouvé', {
            message: e.message,
            filename: e.filename,
            lineno: e.lineno
        });
    }
});
</script>
@endpush