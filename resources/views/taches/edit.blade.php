@extends('layouts.app')

@section('title', 'Modifier la tâche')

@section('content')
<div class="row justify-content-center mt-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-edit"></i> Modifier la tâche : {{ $tache->nom }}</h4>
            </div>
            <div class="card-body">
                
                <form method="POST" action="{{ route('taches.update', $tache->id) }}" enctype="multipart/form-data" id="formModifier">
                    @csrf
                    @method('PUT')
                    
                    <!-- Token CSRF explicite -->
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="_method" value="PUT">
                    
                    <div class="mb-3">
                        <label for="nom" class="form-label">Nom de la tâche *</label>
                        <input type="text" class="form-control @error('nom') is-invalid @enderror" 
                               id="nom" name="nom" value="{{ old('nom', $tache->nom) }}" required>
                        @error('nom')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="mb-3">
                        <label for="desc" class="form-label">Description *</label>
                        <textarea class="form-control @error('desc') is-invalid @enderror" 
                                  id="desc" name="desc" rows="4" required>{{ old('desc', $tache->desc) }}</textarea>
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
                                        <option value="{{ $user->id }}" 
                                                {{ old('assigned_to', $tache->assigned_to) == $user->id ? 'selected' : '' }}>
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
                                    <option value="A faire" {{ old('statut', $tache->statut) == 'A faire' ? 'selected' : '' }}>À faire</option>
                                    <option value="En cours" {{ old('statut', $tache->statut) == 'En cours' ? 'selected' : '' }}>En cours</option>
                                    <option value="En revision" {{ old('statut', $tache->statut) == 'En revision' ? 'selected' : '' }}>En révision</option>
                                    <option value="Final" {{ old('statut', $tache->statut) == 'Final' ? 'selected' : '' }}>Final</option>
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
                                               id="date_debut" name="date_debut" 
                                               value="{{ old('date_debut', $tache->date_debut ? $tache->date_debut->format('Y-m-d') : '') }}">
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
                                               id="duree_prevue_jours" name="duree_prevue_jours" 
                                               value="{{ old('duree_prevue_jours', $tache->duree_prevue_jours) }}" 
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
                            
                            <!-- Affichage des dates actuelles -->
                            @if($tache->date_debut || $tache->date_fin)
                            <div class="alert alert-secondary">
                                <strong><i class="fas fa-info-circle"></i> Dates actuelles :</strong>
                                <ul class="mb-0 mt-2">
                                    @if($tache->date_debut)
                                    <li><strong>Date de début actuelle :</strong> {{ $tache->date_debut->format('d/m/Y') }}</li>
                                    @endif
                                    @if($tache->date_fin)
                                    <li><strong>Date de fin actuelle :</strong> {{ $tache->date_fin->format('d/m/Y') }}</li>
                                    @endif
                                    @if($tache->date_debut && $tache->date_fin)
                                    <li><strong>Durée totale :</strong> {{ $tache->date_debut->diffInDays($tache->date_fin) }} jours</li>
                                    @endif
                                </ul>
                            </div>
                            @endif
                            
                            <!-- Aperçu des dates calculées -->
                            <div id="apercu-dates" class="alert alert-info d-none">
                                <strong><i class="fas fa-calculator"></i> Nouvelles dates calculées :</strong>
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
                    
                    <!-- Affichage des documents existants -->
                    @if($tache->documents->count() > 0)
                        <div class="mb-3">
                            <label class="form-label">Documents existants</label>
                            <div class="row">
                                @foreach($tache->documents as $document)
                                    <div class="col-md-6 mb-2">
                                        <div class="card">
                                            <div class="card-body py-2">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <i class="fas fa-file"></i>
                                                        <span class="ms-2">{{ $document->nom_fichier }}</span>
                                                        <small class="text-muted d-block">
                                                            {{ number_format($document->taille_fichier / 1024, 2) }} KB
                                                        </small>
                                                    </div>
                                                    <div>
                                                        <a href="{{ Storage::url($document->chemin_fichier) }}" 
                                                           class="btn btn-sm btn-outline-primary me-1" 
                                                           target="_blank">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        @if($document->uploaded_by == Auth::id())
                                                            <form method="POST" action="{{ route('taches.documents.destroy', $document) }}" 
                                                                  class="d-inline" 
                                                                  onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce document ?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    
                    <div class="mb-3">
                        <label for="documents" class="form-label">Ajouter de nouveaux documents (optionnel)</label>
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
                        <div>
                            <a href="{{ route('taches.show', $tache) }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Retour
                            </a>
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary ms-2">
                                <i class="fas fa-home"></i> Dashboard
                            </a>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-primary" id="btnModifier">
                                <i class="fas fa-save"></i> Modifier la tâche
                            </button>
                        </div>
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
    const form = document.getElementById('formModifier');
    const btnModifier = document.getElementById('btnModifier');
    const dateDebutInput = document.getElementById('date_debut');
    const dureePrevueInput = document.getElementById('duree_prevue_jours');
    const apercuDatesDiv = document.getElementById('apercu-dates');
    const dateFinEnCoursLi = document.getElementById('date-fin-en-cours');
    const dateFinRevisionLi = document.getElementById('date-fin-revision');
    
    console.log('Form action:', form.action);
    console.log('CSRF Token:', document.querySelector('input[name="_token"]').value);
    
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

    // Écouter les changements pour le calcul des dates
    dateDebutInput.addEventListener('change', calculerEtAfficherDates);
    dureePrevueInput.addEventListener('input', calculerEtAfficherDates);

    // Calculer lors du chargement si des valeurs sont déjà présentes
    calculerEtAfficherDates();
    
    // Vérifier la session avant soumission
    btnModifier.addEventListener('click', function(e) {
        e.preventDefault();
        
        console.log('Bouton cliqué - Vérification session...');
        
        // Vérifier si on est toujours connecté
        fetch('/dashboard', {
            method: 'GET',
            credentials: 'include'
        })
        .then(response => {
            console.log('Response status:', response.status);
            if (response.status === 200) {
                console.log('Session valide, soumission du formulaire...');
                
                // Créer FormData pour debug
                const formData = new FormData(form);
                console.log('FormData entries:');
                for (let [key, value] of formData.entries()) {
                    console.log(key, value);
                }
                
                // Soumettre le formulaire
                form.submit();
            } else {
                console.error('Session expirée');
                alert('Votre session a expiré. Veuillez vous reconnecter.');
                window.location.href = '/';
            }
        })
        .catch(error => {
            console.error('Erreur de vérification session:', error);
            // Tenter quand même la soumission
            form.submit();
        });
    });
    
    // Alternative: soumission directe sans preventDefault
    form.addEventListener('submit', function(e) {
        console.log('Formulaire soumis directement');
        console.log('Action:', this.action);
        console.log('Method:', this.method);
        
        // Vérifier tous les champs requis
        const requiredFields = this.querySelectorAll('[required]');
        let isValid = true;
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                console.log('Champ requis vide:', field.name);
                isValid = false;
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Veuillez remplir tous les champs requis');
        }
    });
});
</script>
@endsection