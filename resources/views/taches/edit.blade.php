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
                <!-- Vérification du token CSRF -->
                <div class="mb-3">
                    <small class="text-muted">Token CSRF: {{ csrf_token() }}</small>
                </div>
                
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

<!-- Debug des informations -->
<div class="row justify-content-center mt-2">
    <div class="col-md-8">
        <div class="alert alert-info">
            <small>
                <strong>Debug Info:</strong><br>
                Route: {{ route('taches.update', $tache->id) }}<br>
                Tâche ID: {{ $tache->id }}<br>
                User ID: {{ Auth::id() }}<br>
                Créateur ID: {{ $tache->id_user }}<br>
                Peut modifier: {{ $tache->id_user == Auth::id() ? 'Oui' : 'Non' }}
            </small>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formModifier');
    const btnModifier = document.getElementById('btnModifier');
    
    console.log('Form action:', form.action);
    console.log('CSRF Token:', document.querySelector('input[name="_token"]').value);
    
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