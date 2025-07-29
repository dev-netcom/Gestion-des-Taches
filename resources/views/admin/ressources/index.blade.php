@extends('layouts.admin')

@section('title', 'Gestion des Ressources')
@section('page-title', 'Gestion des Ressources')

@push('styles')
<style>
.stat-card {
    background: white;
    border-radius: 10px;
    padding: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    text-align: center;
    border-left: 4px solid #007bff;
    transition: transform 0.2s;
}

.stat-card:hover {
    transform: translateY(-2px);
}

.stat-card.success { border-left-color: #28a745; }
.stat-card.danger { border-left-color: #dc3545; }
.stat-card.warning { border-left-color: #ffc107; }

.stat-number {
    font-size: 2rem;
    font-weight: bold;
    color: #333;
}

.stat-label {
    color: #666;
    font-size: 0.9rem;
    margin-top: 5px;
}

.admin-card {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    border-radius: 10px;
}

.admin-table {
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.admin-table table {
    margin-bottom: 0;
}

.admin-table th {
    background-color: #f8f9fa;
    border-bottom: 2px solid #dee2e6;
    font-weight: 600;
    color: #495057;
}

.badge-admin {
    padding: 0.5em 0.75em;
    font-size: 0.75em;
    border-radius: 0.375rem;
}

.btn-admin-primary {
    background-color: #007bff;
    border-color: #007bff;
    color: white;
    border-radius: 8px;
    padding: 0.5rem 1rem;
    font-weight: 500;
    transition: all 0.2s;
}

.btn-admin-primary:hover {
    background-color: #0056b3;
    border-color: #0056b3;
    transform: translateY(-1px);
}

.modal-content {
    border: none;
    border-radius: 15px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.2);
}

.modal-header {
    border-bottom: 1px solid #dee2e6;
    border-radius: 15px 15px 0 0;
    background-color: #f8f9fa;
}

.form-control, .form-select {
    border-radius: 8px;
    border: 1px solid #ced4da;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.form-control:focus, .form-select:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.btn-group-sm > .btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.875rem;
    border-radius: 4px;
}

.alert {
    border: none;
    border-radius: 8px;
}

.spinner-border-sm {
    width: 1rem;
    height: 1rem;
}

@media (max-width: 768px) {
    .stat-card {
        margin-bottom: 1rem;
    }
    
    .btn-group {
        display: flex;
        flex-direction: column;
    }
    
    .btn-group > .btn {
        border-radius: 4px !important;
        margin-bottom: 2px;
    }
}
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Messages d'alerte -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- En-tête avec statistiques -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-number">{{ $ressources->total() }}</div>
                <div class="stat-label">Total Ressources</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card success">
                <div class="stat-number">{{ $ressources->where('est_disponible', true)->count() }}</div>
                <div class="stat-label">Disponibles</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card danger">
                <div class="stat-number">{{ $ressources->where('est_disponible', false)->count() }}</div>
                <div class="stat-label">Indisponibles</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card warning">
                <div class="stat-number">{{ count($types) }}</div>
                <div class="stat-label">Types de Ressources</div>
            </div>
        </div>
    </div>

    <!-- Filtres et Actions -->
    <div class="card admin-card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">
                <i class="fas fa-filter me-2"></i>Filtres et Actions
            </h5>
            <button class="btn btn-admin-primary" data-bs-toggle="modal" data-bs-target="#createRessourceModal">
                <i class="fas fa-plus me-2"></i>Nouvelle Ressource
            </button>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.ressources.index') }}" class="row g-3" id="filterForm">
                <div class="col-md-4">
                    <label for="search" class="form-label">Rechercher</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           value="{{ request('search') }}" placeholder="Nom ou description...">
                </div>
                <div class="col-md-3">
                    <label for="type" class="form-label">Type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">Tous les types</option>
                        @foreach($types as $key => $label)
                            <option value="{{ $key }}" {{ request('type') == $key ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="disponibilite" class="form-label">Disponibilité</label>
                    <select class="form-select" id="disponibilite" name="disponibilite">
                        <option value="">Toutes</option>
                        <option value="disponible" {{ request('disponibilite') == 'disponible' ? 'selected' : '' }}>
                            Disponibles
                        </option>
                        <option value="indisponible" {{ request('disponibilite') == 'indisponible' ? 'selected' : '' }}>
                            Indisponibles
                        </option>
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-admin-primary me-2">
                        <i class="fas fa-search"></i>
                    </button>
                    <a href="{{ route('admin.ressources.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-times"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Liste des Ressources -->
    <div class="admin-table">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Ressource</th>
                    <th>Type</th>
                    <th>Quantité</th>
                    <th>Disponibilité</th>
                    <th>Localisation</th>
                    <th>Créé par</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ressources as $ressource)
                    <tr>
                        <td>
                            <div>
                                <strong>{{ $ressource->nom_ressource }}</strong>
                                @if($ressource->description)
                                    <br><small class="text-muted">{{ Str::limit($ressource->description, 50) }}</small>
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-{{ $ressource->type_ressource_badge }}">
                                <i class="{{ $ressource->type_ressource_icone }} me-1"></i>
                                {{ ucfirst($ressource->type_ressource) }}
                            </span>
                        </td>
                        <td>
                            <div>
                                <strong>{{ $ressource->quantite_disponible }}</strong>
                                @if($ressource->quantite_numerique <= 1 && $ressource->est_disponible)
                                    <i class="fas fa-exclamation-triangle text-warning ms-1" title="Stock critique"></i>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($ressource->est_disponible)
                                <span class="badge bg-success">
                                    <i class="fas fa-check-circle me-1"></i>Disponible
                                </span>
                            @else
                                <span class="badge bg-danger">
                                    <i class="fas fa-times-circle me-1"></i>Indisponible
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($ressource->localisation)
                                <i class="fas fa-map-marker-alt text-primary me-1"></i>
                                {{ $ressource->localisation }}
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            {{ $ressource->createur->nom ?? 'Inconnu' }}
                            <br>
                            <small class="text-muted">{{ $ressource->created_at->format('d/m/Y') }}</small>
                        </td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <button class="btn btn-outline-info" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#viewRessourceModal{{ $ressource->id }}"
                                        title="Voir détails">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn btn-outline-primary" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editRessourceModal{{ $ressource->id }}"
                                        title="Modifier">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="{{ route('admin.ressources.toggle-disponibilite', $ressource) }}" 
                                      method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" 
                                            class="btn btn-outline-{{ $ressource->est_disponible ? 'warning' : 'success' }}"
                                            title="{{ $ressource->est_disponible ? 'Marquer indisponible' : 'Marquer disponible' }}"
                                            onclick="return confirm('Êtes-vous sûr de vouloir changer la disponibilité?')">
                                        <i class="fas fa-{{ $ressource->est_disponible ? 'times' : 'check' }}"></i>
                                    </button>
                                </form>
                                <form action="{{ route('admin.ressources.destroy', $ressource) }}" 
                                      method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" 
                                            class="btn btn-outline-danger"
                                            onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette ressource? Cette action est irréversible.')"
                                            title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-4">
                            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                            <p class="text-muted">Aucune ressource trouvée</p>
                            @if(request()->hasAny(['search', 'type', 'disponibilite']))
                                <a href="{{ route('admin.ressources.index') }}" class="btn btn-outline-primary">
                                    <i class="fas fa-times me-1"></i>Effacer les filtres
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    @if($ressources->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $ressources->appends(request()->query())->links() }}
        </div>
    @endif
</div>

<!-- Modal Création -->
<div class="modal fade" id="createRessourceModal" tabindex="-1" aria-labelledby="createRessourceModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="createRessourceModalLabel">
                    <i class="fas fa-plus me-2"></i>Nouvelle Ressource
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('admin.ressources.store') }}" method="POST" id="createRessourceForm">
                @csrf
                <div class="modal-body">
                    <!-- Affichage des erreurs -->
                    <div id="error-container" class="alert alert-danger d-none">
                        <ul id="error-list" class="mb-0"></ul>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="nom_ressource" class="form-label">
                                    Nom de la ressource <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control @error('nom_ressource') is-invalid @enderror" 
                                       id="nom_ressource" name="nom_ressource" 
                                       value="{{ old('nom_ressource') }}" required
                                       placeholder="Ex: Ordinateur portable Dell">
                                @error('nom_ressource')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="type_ressource" class="form-label">
                                    Type <span class="text-danger">*</span>
                                </label>
                                <select class="form-select @error('type_ressource') is-invalid @enderror" 
                                        id="type_ressource" name="type_ressource" required>
                                    <option value="">Sélectionnez un type</option>
                                    @foreach($types as $key => $label)
                                        <option value="{{ $key }}" {{ old('type_ressource') == $key ? 'selected' : '' }}>
                                            {{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('type_ressource')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control @error('description') is-invalid @enderror" 
                                  id="description" name="description" rows="2"
                                  placeholder="Description détaillée de la ressource...">{{ old('description') }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="quantite_disponible" class="form-label">
                                    Quantité disponible <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control @error('quantite_disponible') is-invalid @enderror" 
                                       id="quantite_disponible" name="quantite_disponible" 
                                       value="{{ old('quantite_disponible') }}" required 
                                       placeholder="Ex: 5, 10 unités, 2.5 kg, Illimité...">
                                <div class="form-text">
                                    Exemples: "5", "10 unités", "2.5 kg", "100 €", "Illimité"
                                </div>
                                @error('quantite_disponible')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="localisation" class="form-label">Localisation</label>
                                <input type="text" class="form-control @error('localisation') is-invalid @enderror" 
                                       id="localisation" name="localisation" 
                                       value="{{ old('localisation') }}" 
                                       placeholder="Ex: Bureau 205, Entrepôt A, Local technique...">
                                @error('localisation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="notes" class="form-label">Notes</label>
                        <textarea class="form-control @error('notes') is-invalid @enderror" 
                                  id="notes" name="notes" rows="2"
                                  placeholder="Notes supplémentaires, conditions d'utilisation...">{{ old('notes') }}</textarea>
                        @error('notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-admin-primary" id="submitBtn">
                        <span class="spinner-border spinner-border-sm d-none me-2" role="status" aria-hidden="true"></span>
                        <span class="button-text">Créer la ressource</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modals pour chaque ressource (voir et modifier) -->
@foreach($ressources as $ressource)
    <!-- Modal Voir -->
    <div class="modal fade" id="viewRessourceModal{{ $ressource->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-eye me-2"></i>{{ $ressource->nom_ressource }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Type:</strong> 
                                <span class="badge bg-{{ $ressource->type_ressource_badge }}">
                                    <i class="{{ $ressource->type_ressource_icone }} me-1"></i>
                                    {{ ucfirst($ressource->type_ressource) }}
                                </span>
                            </p>
                            <p><strong>Disponibilité:</strong> 
                                @if($ressource->est_disponible)
                                    <span class="badge bg-success">
                                        <i class="fas fa-check-circle me-1"></i>Disponible
                                    </span>
                                @else
                                    <span class="badge bg-danger">
                                        <i class="fas fa-times-circle me-1"></i>Indisponible
                                    </span>
                                @endif
                            </p>
                            <p><strong>Quantité disponible:</strong> {{ $ressource->quantite_disponible }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Localisation:</strong> {{ $ressource->localisation ?: 'Non spécifiée' }}</p>
                            <p><strong>Créé par:</strong> {{ $ressource->createur->nom ?? 'Inconnu' }}</p>
                            <p><strong>Créé le:</strong> {{ $ressource->created_at->format('d/m/Y à H:i') }}</p>
                            @if($ressource->updated_at != $ressource->created_at)
                                <p><strong>Modifié le:</strong> {{ $ressource->updated_at->format('d/m/Y à H:i') }}</p>
                            @endif
                        </div>
                    </div>
                    @if($ressource->description)
                        <hr>
                        <p><strong>Description:</strong></p>
                        <p class="text-muted">{{ $ressource->description }}</p>
                    @endif
                    @if($ressource->notes)
                        <hr>
                        <p><strong>Notes:</strong></p>
                        <p class="text-muted">{{ $ressource->notes }}</p>
                    @endif
                    
                    <!-- Statistiques d'utilisation -->
                    <hr>
                    <h6><i class="fas fa-chart-line me-2"></i>Statistiques d'utilisation</h6>
                    @php
                        $stats = $ressource->getStatistiquesUtilisation();
                    @endphp
                    <div class="row text-center">
                        <div class="col-3">
                            <small class="text-muted">Total demandes</small>
                            <div class="fw-bold">{{ $stats['total_demandes'] ?? 0 }}</div>
                        </div>
                        <div class="col-3">
                            <small class="text-muted">Acceptées</small>
                            <div class="fw-bold text-success">{{ $stats['demandes_acceptees'] ?? 0 }}</div>
                        </div>
                        <div class="col-3">
                            <small class="text-muted">En attente</small>
                            <div class="fw-bold text-warning">{{ $stats['demandes_en_attente'] ?? 0 }}</div>
                        </div>
                        <div class="col-3">
                            <small class="text-muted">Taux succès</small>
                            <div class="fw-bold">{{ $stats['taux_acceptation'] ?? 0 }}%</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Modifier -->
    <div class="modal fade" id="editRessourceModal{{ $ressource->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>Modifier {{ $ressource->nom_ressource }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('admin.ressources.update', $ressource) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nom_ressource_{{ $ressource->id }}" class="form-label">
                                        Nom de la ressource <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="nom_ressource_{{ $ressource->id }}" 
                                           name="nom_ressource" value="{{ $ressource->nom_ressource }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="type_ressource_{{ $ressource->id }}" class="form-label">
                                        Type <span class="text-danger">*</span>
                                    </label>
                                    <select class="form-select" id="type_ressource_{{ $ressource->id }}" name="type_ressource" required>
                                        @foreach($types as $key => $label)
                                            <option value="{{ $key }}" {{ $ressource->type_ressource == $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="description_{{ $ressource->id }}" class="form-label">Description</label>
                            <textarea class="form-control" id="description_{{ $ressource->id }}" 
                                      name="description" rows="2">{{ $ressource->description }}</textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="quantite_disponible_{{ $ressource->id }}" class="form-label">
                                        Quantité disponible <span class="text-danger">*</span>
                                    </label>
                                    <input type="text" class="form-control" id="quantite_disponible_{{ $ressource->id }}" 
                                           name="quantite_disponible" value="{{ $ressource->quantite_disponible }}" required>
                                    <div class="form-text">
                                        Quantité actuelle: {{ $ressource->quantite_disponible }}
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="localisation_{{ $ressource->id }}" class="form-label">Localisation</label>
                                    <input type="text" class="form-control" id="localisation_{{ $ressource->id }}" 
                                           name="localisation" value="{{ $ressource->localisation }}" 
                                           placeholder="Où se trouve cette ressource">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="notes_{{ $ressource->id }}" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes_{{ $ressource->id }}" 
                                      name="notes" rows="2">{{ $ressource->notes }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-admin-primary">
                            <i class="fas fa-save me-1"></i>Mettre à jour
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endforeach

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gestion du formulaire de création
    const form = document.getElementById('createRessourceForm');
    const submitBtn = document.getElementById('submitBtn');
    const spinner = submitBtn.querySelector('.spinner-border');
    const buttonText = submitBtn.querySelector('.button-text');
    
    // Validation en temps réel
    const nomInput = document.getElementById('nom_ressource');
    const typeSelect = document.getElementById('type_ressource');
    const quantiteInput = document.getElementById('quantite_disponible');
    
    function validateForm() {
        const nom = nomInput.value.trim();
        const type = typeSelect.value;
        const quantite = quantiteInput.value.trim();
        
        const isValid = nom && type && quantite;
        submitBtn.disabled = !isValid;
        
        return isValid;
    }
    
    // Event listeners pour la validation
    [nomInput, typeSelect, quantiteInput].forEach(input => {
        input.addEventListener('input', function() {
            this.classList.remove('is-invalid');
            validateForm();
        });
        
        input.addEventListener('change', function() {
            this.classList.remove('is-invalid');
            validateForm();
        });
    });
    
    // Gestion de la soumission
    form.addEventListener('submit', function(e) {
        if (!validateForm()) {
            e.preventDefault();
            return;
        }
        
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');
        buttonText.textContent = 'Création en cours...';
    });
    
    // Réinitialiser le modal à la fermeture
    const modal = document.getElementById('createRessourceModal');
    modal.addEventListener('hidden.bs.modal', function() {
        form.reset();
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        submitBtn.disabled = false;
        spinner.classList.add('d-none');
        buttonText.textContent = 'Créer la ressource';
        document.getElementById('error-container').classList.add('d-none');
    });
    
    // Auto-submit du formulaire de filtres avec délai
    let filterTimeout;
    const filterForm = document.getElementById('filterForm');
    const searchInput = filterForm.querySelector('#search');
    
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(filterTimeout);
            filterTimeout = setTimeout(() => {
                filterForm.submit();
            }, 500);
        });
    }
    
    // Confirmation des actions dangereuses
    document.querySelectorAll('form[method="POST"]').forEach(form => {
        const deleteBtn = form.querySelector('button[title*="Supprimer"]');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', function(e) {
                if (!confirm('Êtes-vous absolument sûr de vouloir supprimer cette ressource?\n\nCette action est définitive et irréversible.')) {
                    e.preventDefault();
                }
            });
        }
    });
    
    // Auto-masquage des alertes après 5 secondes
    setTimeout(() => {
        document.querySelectorAll('.alert').forEach(alert => {
            const closeBtn = alert.querySelector('.btn-close');
            if (closeBtn) {
                closeBtn.click();
            }
        });
    }, 5000);
});

// Affichage des erreurs de validation côté serveur
@if($errors->any())
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            const modal = new bootstrap.Modal(document.getElementById('createRessourceModal'));
            modal.show();
            
            const errorContainer = document.getElementById('error-container');
            const errorList = document.getElementById('error-list');
            
            errorList.innerHTML = '';
            @foreach($errors->all() as $error)
                errorList.innerHTML += '<li>{{ addslashes($error) }}</li>';
            @endforeach
            
            errorContainer.classList.remove('d-none');
        }, 100);
    });
@endif
</script>
@endpush