@extends('layouts.app')

@section('title', 'Créer une tâche')

@section('content')
<div class="row justify-content-center mt-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-plus"></i> Créer une nouvelle tâche</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('taches.store') }}" enctype="multipart/form-data">
                    @csrf
                    
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom de la tâche *</label>
                        <input type="text" class="form-control @error('nom') is-invalid @enderror" 
                               id="nom" name="nom" value="{{ old('nom') }}" required>
                        @error('nom')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="mb-3">
                        <label for="desc" class="form-label">Description *</label>
                        <textarea class="form-control @error('desc') is-invalid @enderror" 
                                  id="desc" name="desc" rows="4" required>{{ old('desc') }}</textarea>
                        @error('desc')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="assigned_to" class="form-label">Assigner à *</label>
                                <select class="form-select @error('assigned_to') is-invalid @enderror" 
                                        id="assigned_to" name="assigned_to" required>
                                    <option value="">Sélectionner un utilisateur</option>
                                    @foreach($users as $user)
                                        <option value="{{ $user->id }}" {{ old('assigned_to') == $user->id ? 'selected' : '' }}>
                                            {{ $user->nom }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('assigned_to')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="statut" class="form-label">Statut *</label>
                                <select class="form-select @error('statut') is-invalid @enderror" 
                                        id="statut" name="statut" required>
                                    <option value="A faire" {{ old('statut') == 'A faire' ? 'selected' : '' }}>À faire</option>
                                    <option value="En cours" {{ old('statut') == 'En cours' ? 'selected' : '' }}>En cours</option>
                                    <option value="En revision" {{ old('statut') == 'En revision' ? 'selected' : '' }}>En révision</option>
                                    <option value="Final" {{ old('statut') == 'Final' ? 'selected' : '' }}>Final</option>
                                </select>
                                @error('statut')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <!-- Section des dates et durée -->
                    <div class="card mb-3">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="fas fa-calendar-alt"></i> Planification temporelle</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="date_debut" class="form-label">Date de début</label>
                                        <input type="date" class="form-control @error('date_debut') is-invalid @enderror" 
                                               id="date_debut" name="date_debut" value="{{ old('date_debut') }}" 
                                               min="{{ date('Y-m-d') }}">
                                        <div class="form-text">
                                            Si vide, sera automatiquement définie lors du passage en "En cours"
                                        </div>
                                        @error('date_debut')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="duree_prevue_jours" class="form-label">Durée prévue (en jours)</label>
                                        <input type="number" class="form-control @error('duree_prevue_jours') is-invalid @enderror" 
                                               id="duree_prevue_jours" name="duree_prevue_jours" value="{{ old('duree_prevue_jours') }}" 
                                               min="1" max="365" placeholder="Ex: 5">
                                        <div class="form-text">
                                            Durée prévue pour le statut "En cours". +2 jours max pour "En révision"
                                        </div>
                                        @error('duree_prevue_jours')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Aperçu des dates calculées -->
                            <div id="apercu-dates" class="alert alert-info d-none">
                                <strong><i class="fas fa-info-circle"></i> Aperçu des dates calculées :</strong>
                                <ul class="mb-0 mt-2">
                                    <li id="date-fin-en-cours" class="d-none">
                                        <strong>Date de fin prévue (En cours) :</strong> <span class="text-primary"></span>
                                    </li>
                                    <li id="date-fin-revision" class="d-none">
                                        <strong>Date limite avec révision :</strong> <span class="text-warning"></span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="documents" class="form-label">Documents (optionnel)</label>
                        <input type="file" class="form-control @error('documents.*') is-invalid @enderror" 
                               id="documents" name="documents[]" multiple 
                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif">
                        <div class="form-text">
                            Formats acceptés: PDF, DOC, DOCX, JPG, JPEG, PNG, GIF. Taille max: 10MB par fichier.
                        </div>
                        @error('documents.*')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Créer la tâche
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dateDebutInput = document.getElementById('date_debut');
    const dureePrevueInput = document.getElementById('duree_prevue_jours');
    const apercuDatesDiv = document.getElementById('apercu-dates');
    const dateFinEnCoursLi = document.getElementById('date-fin-en-cours');
    const dateFinRevisionLi = document.getElementById('date-fin-revision');

    function calculerEtAfficherDates() {
        const dateDebut = dateDebutInput.value;
        const dureePrevue = parseInt(dureePrevueInput.value);

        if (dateDebut && dureePrevue && dureePrevue > 0) {
            const debut = new Date(dateDebut);
            
            // Calculer date de fin pour "En cours"
            const finEnCours = new Date(debut);
            finEnCours.setDate(debut.getDate() + dureePrevue);
            
            // Calculer date limite avec révision (durée + 2 jours)
            const finRevision = new Date(debut);
            finRevision.setDate(debut.getDate() + dureePrevue + 2);

            // Afficher les résultats
            dateFinEnCoursLi.querySelector('span').textContent = finEnCours.toLocaleDateString('fr-FR');
            dateFinRevisionLi.querySelector('span').textContent = finRevision.toLocaleDateString('fr-FR');
            
            dateFinEnCoursLi.classList.remove('d-none');
            dateFinRevisionLi.classList.remove('d-none');
            apercuDatesDiv.classList.remove('d-none');
        } else {
            apercuDatesDiv.classList.add('d-none');
            dateFinEnCoursLi.classList.add('d-none');
            dateFinRevisionLi.classList.add('d-none');
        }
    }

    // Écouter les changements
    dateDebutInput.addEventListener('change', calculerEtAfficherDates);
    dureePrevueInput.addEventListener('input', calculerEtAfficherDates);

    // Calculer lors du chargement si des valeurs sont déjà présentes
    calculerEtAfficherDates();
});
</script>
@endsection