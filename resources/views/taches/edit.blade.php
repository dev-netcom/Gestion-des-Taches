@extends('layouts.app')

@section('title', 'Modifier la tâche')

@section('content')
<div class="row justify-content-center mt-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h4><i class="fas fa-edit"></i> Modifier la tâche: {{ $tache->nom }}</h4>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('taches.update', $tache) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    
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
                                        <option value="{{ $user->id }}" {{ old('assigned_to', $tache->assigned_to) == $user->id ? 'selected' : '' }}>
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
                    
                    <div class="mb-3">
                        <label for="documents" class="form-label">Ajouter des documents (optionnel)</label>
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

                    @if($tache->documents->count() > 0)
                    <div class="mb-3">
                        <h6>Documents actuels:</h6>
                        <div class="row">
                            @foreach($tache->documents as $document)
                            <div class="col-md-4 mb-2">
                                <div class="card">
                                    <div class="card-body p-2">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <i class="{{ $document->icone }}"></i>
                                                <a href="{{ $document->url }}" target="_blank" class="text-decoration-none">
                                                    {{ Str::limit($document->nom_fichier, 20) }}
                                                </a>
                                                <br>
                                                <small class="text-muted">
                                                    {{ $document->taille_fichier_humain }} - 
                                                    par {{ $document->uploadedBy->nom }}
                                                </small>
                                            </div>
                                            <form action="{{ route('taches.documents.destroy', $document) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                        onclick="return confirm('Supprimer ce document?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                    
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('taches.show', $tache) }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Retour
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Mettre à jour
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection