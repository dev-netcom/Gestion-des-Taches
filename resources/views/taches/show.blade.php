@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4>Détails de la tâche</h4>
                    <span class="badge bg-{{ $tache->statut_badge }}">
                        {{ $tache->statut }}
                    </span>
                </div>

                <div class="card-body">
                    <div class="row">
                        <div class="col-md-12">
                            <h5 class="card-title">{{ $tache->nom }}</h5>
                            <p class="card-text">{{ $tache->desc }}</p>
                            
                            <div class="row mt-4">
                                <div class="col-md-4">
                                    <h6>Informations générales</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>Créé par:</strong> {{ $tache->createur ? $tache->createur->nom : 'Utilisateur supprimé' }}</li>
                                        <li><strong>Assigné à:</strong> {{ $tache->assignee ? $tache->assignee->nom : 'Utilisateur supprimé' }}</li>
                                        <li><strong>Statut:</strong> 
                                            <span class="badge bg-{{ $tache->statut_badge }}">
                                                {{ $tache->statut }}
                                            </span>
                                        </li>
                                        <li><strong>Créé le:</strong> {{ $tache->created_at->format('d/m/Y à H:i') }}</li>
                                        <li><strong>Modifié le:</strong> {{ $tache->updated_at->format('d/m/Y à H:i') }}</li>
                                    </ul>
                                </div>

                                <div class="col-md-4">
                                    <h6>Planification</h6>
                                    <ul class="list-unstyled">
                                        @if($tache->date_debut)
                                        <li><strong>Date de début:</strong> {{ \Carbon\Carbon::parse($tache->date_debut)->format('d/m/Y') }}</li>
                                        @else
                                        <li><strong>Date de début:</strong> <span class="text-muted">Non définie</span></li>
                                        @endif
                                        
                                        @if($tache->date_fin)
                                        <li><strong>Date de fin prévue:</strong> {{ \Carbon\Carbon::parse($tache->date_fin)->format('d/m/Y') }}</li>
                                        @else
                                        <li><strong>Date de fin prévue:</strong> <span class="text-muted">Non définie</span></li>
                                        @endif
                                        
                                        @if($tache->duree_prevue_jours)
                                        <li><strong>Durée prévue:</strong> {{ $tache->duree_prevue_jours }} jour{{ $tache->duree_prevue_jours > 1 ? 's' : '' }}</li>
                                        @else
                                        <li><strong>Durée prévue:</strong> <span class="text-muted">Non définie</span></li>
                                        @endif

                                        @if($tache->date_debut && $tache->date_fin)
                                        @php
                                            $dateDebut = \Carbon\Carbon::parse($tache->date_debut);
                                            $dateFin = \Carbon\Carbon::parse($tache->date_fin);
                                            $aujourdhui = \Carbon\Carbon::now();
                                            $joursRestants = $aujourdhui->diffInDays($dateFin, false);
                                        @endphp
                                        <li>
                                            <strong>Temps restant:</strong> 
                                            @if($joursRestants > 0)
                                                <span class="text-success">{{ $joursRestants }} jour{{ $joursRestants > 1 ? 's' : '' }}</span>
                                            @elseif($joursRestants == 0)
                                                <span class="text-warning">Aujourd'hui</span>
                                            @else
                                                <span class="text-danger">Retard de {{ abs($joursRestants) }} jour{{ abs($joursRestants) > 1 ? 's' : '' }}</span>
                                            @endif
                                        </li>
                                        @endif
                                    </ul>
                                </div>
                                
                                <div class="col-md-4">
                                    <h6>Actions</h6>
                                    <div class="d-flex flex-column gap-2">
                                        {{-- Seul le créateur peut modifier/supprimer --}}
                                        @if($tache->id_user == Auth::id())
                                            <a href="{{ route('taches.edit', $tache) }}" class="btn btn-warning btn-sm">
                                                <i class="fas fa-edit"></i> Modifier
                                            </a>
                                            <form action="{{ route('taches.destroy', $tache) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm w-100" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette tâche?')">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </button>
                                            </form>
                                        @endif
                                        
                                        {{-- Gestion des statuts selon les règles --}}
                                        @if($tache->assigned_to == Auth::id())
                                            {{-- L'assigné peut changer A faire <-> En cours et mettre En revision --}}
                                            <div class="dropdown">
                                                <button class="btn btn-success btn-sm dropdown-toggle w-100" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-tasks"></i> Changer le statut
                                                </button>
                                                <ul class="dropdown-menu">
                                                    @if($tache->statut != 'A faire')
                                                        <li>
                                                            <form action="{{ route('taches.updateStatut', $tache) }}" method="POST">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="statut" value="A faire">
                                                                <button type="submit" class="dropdown-item">A faire</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    @if($tache->statut != 'En cours')
                                                        <li>
                                                            <form action="{{ route('taches.updateStatut', $tache) }}" method="POST">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="statut" value="En cours">
                                                                <button type="submit" class="dropdown-item">En cours</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                    @if($tache->statut != 'En revision')
                                                        <li>
                                                            <form action="{{ route('taches.updateStatut', $tache) }}" method="POST">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="statut" value="En revision">
                                                                <button type="submit" class="dropdown-item">En revision</button>
                                                            </form>
                                                        </li>
                                                    @endif
                                                </ul>
                                            </div>
                                        @endif

                                        {{-- Le créateur peut valider depuis En revision --}}
                                        @if($tache->id_user == Auth::id() && $tache->statut == 'En revision')
                                            <div class="d-flex gap-1">
                                                <form action="{{ route('taches.updateStatut', $tache) }}" method="POST" class="flex-grow-1">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="statut" value="Final">
                                                    <button type="submit" class="btn btn-success btn-sm w-100">
                                                        <i class="fas fa-check"></i> Valider
                                                    </button>
                                                </form>
                                                <form action="{{ route('taches.updateStatut', $tache) }}" method="POST" class="flex-grow-1">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="statut" value="A faire">
                                                    <button type="submit" class="btn btn-warning btn-sm w-100">
                                                        <i class="fas fa-times"></i> Refuser
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Équipe Section -->
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <h6>Équipe</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-2">
                                                <small class="text-muted">Assigné principal:</small><br>
                                                <span class="badge bg-primary">{{ $tache->assignee ? $tache->assignee->nom : 'Utilisateur supprimé' }}</span>
                                            </div>
                                            
                                            @if($tache->equipe->count() > 0)
                                            <div class="mb-2">
                                                <small class="text-muted">Membres de l'équipe:</small><br>
                                                @foreach($tache->equipe as $membre)
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="badge bg-secondary">{{ $membre->user ? $membre->user->nom : 'Utilisateur supprimé' }}</span>
                                                    {{-- Seul l'assigné peut retirer des membres --}}
                                                    @if($tache->assigned_to == Auth::id())
                                                    <form action="{{ route('taches.equipe.retirer', $tache) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="user_id" value="{{ $membre->user_id }}">
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Retirer ce membre?')">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                    </form>
                                                    @endif
                                                </div>
                                                @endforeach
                                            </div>
                                            @endif
                                        </div>
                                        <div class="col-md-6">
                                            {{-- Seul l'assigné peut ajouter des membres --}}
                                            @if($tache->assigned_to == Auth::id() && isset($users))
                                            <form action="{{ route('taches.equipe.ajouter', $tache) }}" method="POST" class="mt-2">
                                                @csrf
                                                <div class="input-group input-group-sm">
                                                    <select name="user_id" class="form-select" required>
                                                        <option value="">Ajouter membre</option>
                                                        @foreach($users as $user)
                                                            @if(!$tache->equipe->contains('user_id', $user->id) && $user->id != $tache->assigned_to)
                                                            <option value="{{ $user->id }}">{{ $user->nom }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="btn btn-outline-primary">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </div>
                                            </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Documents -->
                            @if($tache->documents->count() > 0)
                            <div class="mt-4">
                                <h6>Documents</h6>
                                <div class="row">
                                    @foreach($tache->documents as $document)
                                    <div class="col-md-4 mb-2">
                                        <div class="card">
                                            <div class="card-body p-2">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                        <i class="{{ $document->icone ?? 'fas fa-file' }}"></i>
                                                        <a href="{{ route('taches.documents.view', [$tache, $document]) }}" class="text-decoration-none">
                                                            {{ Str::limit($document->nom_fichier, 20) }}
                                                        </a>
                                                        <br>
                                                        <small class="text-muted">
                                                            {{ $document->taille_fichier_humain ?? number_format($document->taille_fichier / 1024, 0) . ' KB' }} - 
                                                            par {{ $document->uploadedBy ? $document->uploadedBy->nom : 'Utilisateur supprimé' }}
                                                        </small>
                                                    </div>
                                                    {{-- Créateur ou uploader peuvent supprimer --}}
                                                    @if($tache->id_user == Auth::id() || $document->uploaded_by == Auth::id())
                                                    <form action="{{ route('taches.documents.destroy', $document) }}" method="POST" class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-outline-danger" 
                                                                onclick="return confirm('Supprimer ce document?')">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                            </div>
                            @endif

                            <!-- Ajouter des documents - Créateur, Assigné ou Membre -->
                            @if($tache->id_user == Auth::id() || $tache->assigned_to == Auth::id() || $tache->estMembreEquipe(Auth::id()))
                            <div class="mt-4">
                                <h6>Ajouter des documents</h6>
                                <form action="{{ route('taches.ajouterDocuments', $tache) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <div class="row">
                                        <div class="col-md-8">
                                            <input type="file" class="form-control" name="documents[]" multiple 
                                                   accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif" required>
                                            <small class="form-text text-muted">Formats acceptés: PDF, DOC, DOCX, JPG, JPEG, PNG, GIF (max 10 MB par fichier)</small>
                                        </div>
                                        <div class="col-md-4">
                                            <button type="submit" class="btn btn-primary">
                                                <i class="fas fa-upload"></i> Ajouter
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            @endif

                            <!-- Ressources -->
                            @if($tache->ressources->count() > 0)
                            <div class="mt-4">
                                <h6>Ressources demandées</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Ressource</th>
                                                <th>Type</th>
                                                <th>Quantité</th>
                                                <th>Priorité</th>
                                                <th>Statut</th>
                                                <th>Quantité fournie</th>
                                                <th>Dates</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($tache->ressources as $ressource)
                                            <tr>
                                                <td>
                                                    <strong>{{ $ressource->nom_ressource }}</strong><br>
                                                    <small class="text-muted">{{ Str::limit($ressource->description, 50) }}</small>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info">{{ $ressource->type_ressource }}</span>
                                                </td>
                                                <td>{{ $ressource->quantite }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $ressource->priorite == 'élevée' ? 'danger' : ($ressource->priorite == 'normale' ? 'warning' : 'secondary') }}">
                                                        {{ $ressource->priorite }}
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-{{ $ressource->statut == 'Fourni' ? 'success' : ($ressource->statut == 'Accepté' ? 'info' : ($ressource->statut == 'Refusé' ? 'danger' : 'secondary')) }}">
                                                        {{ $ressource->statut }}
                                                    </span>
                                                </td>
                                                <td>
                                                    {{ $ressource->quantite_fournie ?: '-' }}
                                                </td>
                                                <td>
                                                    <small>
                                                        <strong>Souhaitée:</strong> {{ \Carbon\Carbon::parse($ressource->date_debut_souhaitee)->format('d/m/Y') }}<br>
                                                        @if($ressource->date_fin_souhaitee)
                                                            <strong>Fin:</strong> {{ \Carbon\Carbon::parse($ressource->date_fin_souhaitee)->format('d/m/Y') }}<br>
                                                        @endif
                                                        <strong>Demandée:</strong> {{ $ressource->date_demande ? $ressource->date_demande->format('d/m/Y') : '-' }}<br>
                                                        @if($ressource->date_reponse)
                                                            <strong>Réponse:</strong> {{ $ressource->date_reponse->format('d/m/Y') }}
                                                        @endif
                                                    </small>
                                                </td>
                                                <td>
                                                    {{-- Seul le créateur peut gérer les ressources --}}
                                                    @if($tache->id_user == Auth::id() && $ressource->statut == 'demandé')
                                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ressourceModal{{ $ressource->id }}">
                                                        <i class="fas fa-cog"></i> Gérer
                                                    </button>
                                                    @endif
                                                </td>
                                            </tr>
                                            @if($ressource->commentaires)
                                            <tr>
                                                <td colspan="8">
                                                    <div class="alert alert-info py-2">
                                                        <strong>Commentaires:</strong> {{ $ressource->commentaires }}
                                                    </div>
                                                </td>
                                            </tr>
                                            @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @endif

                            <!-- Demander des ressources - Seul l'assigné -->
                            @if($tache->assigned_to == Auth::id())
                            <div class="mt-4">
                                <h6>Demander des ressources</h6>
                                <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#demandeRessourceModal">
                                    <i class="fas fa-plus"></i> Demander une ressource
                                </button>
                            </div>
                            @endif

                            <!-- Commentaires -->
                            @if($tache->commentaires->count() > 0)
                            <div class="mt-4">
                                <h6>Commentaires</h6>
                                <div class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                    @foreach($tache->commentaires as $commentaire)
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <strong>{{ $commentaire->user ? $commentaire->user->nom : 'Utilisateur supprimé' }}</strong>
                                                <small class="text-muted">{{ $commentaire->created_at->format('d/m/Y à H:i') }}</small>
                                            </div>
                                            @if($commentaire->user_id == Auth::id())
                                            <form action="{{ route('taches.commentaires.destroy', $commentaire) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Supprimer ce commentaire?')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                        <p class="mb-0">{{ $commentaire->commentaire }}</p>
                                    </div>
                                    @if(!$loop->last)
                                    <hr>
                                    @endif
                                    @endforeach
                                </div>
                            </div>
                            @endif

                            <!-- Ajouter un commentaire - Créateur, Assigné ou Membre -->
                            @if($tache->id_user == Auth::id() || $tache->assigned_to == Auth::id() || $tache->estMembreEquipe(Auth::id()))
                            <div class="mt-4">
                                <h6>Ajouter un commentaire</h6>
                                <form action="{{ route('taches.commentaires.store', $tache) }}" method="POST">
                                    @csrf
                                    <div class="mb-3">
                                        <textarea name="commentaire" class="form-control" rows="3" placeholder="Votre commentaire..." required maxlength="1000"></textarea>
                                        <div class="form-text">Maximum 1000 caractères</div>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-comment"></i> Ajouter le commentaire
                                    </button>
                                </form>
                            </div>
                            @endif

                            <!-- Bouton retour -->
                            <div class="mt-4">
                                <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Retour au dashboard
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal pour demander une ressource -->
@if($tache->assigned_to == Auth::id())
<div class="modal fade" id="demandeRessourceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Demander une ressource</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('taches.ressources.store', $tache) }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="nom_ressource" class="form-label">Nom de la ressource *</label>
                        <input type="text" class="form-control" id="nom_ressource" name="nom_ressource" required maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label for="type_ressource" class="form-label">Type de ressource *</label>
                        <select class="form-select" id="type_ressource" name="type_ressource" required>
                            <option value="">Sélectionnez un type</option>
                            <option value="matériel">Matériel</option>
                            <option value="logiciel">Logiciel</option>
                            <option value="espace">Espace</option>
                            <option value="transport">Transport</option>
                            <option value="financier">Financier</option>
                            <option value="humain">Humain</option>
                            <option value="service">Service</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">La raison *</label>
                        <textarea class="form-control" id="description" name="description" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="quantite" class="form-label">Quantité *</label>
                        <input type="text" class="form-control" id="quantite" name="quantite" required maxlength="255">
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="date_debut_souhaitee" class="form-label">Date début souhaitée *</label>
                                <input type="date" class="form-control" id="date_debut_souhaitee" name="date_debut_souhaitee" 
                                       min="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="date_fin_souhaitee" class="form-label">Date fin souhaitée</label>
                                <input type="date" class="form-control" id="date_fin_souhaitee" name="date_fin_souhaitee" 
                                       min="{{ date('Y-m-d') }}">
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="priorite" class="form-label">Priorité *</label>
                        <select class="form-select" id="priorite" name="priorite" required>
                            <option value="">Sélectionnez une priorité</option>
                            <option value="faible">Faible</option>
                            <option value="normale" selected>Normale</option>
                            <option value="élevée">Élevée</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Demander la ressource</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Modals pour gérer les ressources -->
@if($tache->id_user == Auth::id())
@foreach($tache->ressources as $ressource)
<div class="modal fade" id="ressourceModal{{ $ressource->id }}" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Gérer la ressource: {{ $ressource->nom_ressource }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('taches.ressources.update', [$tache, $ressource]) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Détails de la demande</label>
                        <div class="border rounded p-3 bg-light">
                            <p><strong>Type:</strong> {{ $ressource->type_ressource }}</p>
                            <p><strong>La raison:</strong> {{ $ressource->description }}</p>
                            <p><strong>Quantité demandée:</strong> {{ $ressource->quantite }}</p>
                            <p><strong>Priorité:</strong> {{ $ressource->priorite }}</p>
                            <p><strong>Dates souhaitées:</strong> 
                                Du {{ $ressource->date_debut_souhaitee }} 
                                @if($ressource->date_fin_souhaitee)
                                    au {{ $ressource->date_fin_souhaitee }}
                                @endif
                            </p>
                            <p><strong>Demandé par:</strong> {{ $ressource->demandePar ? $ressource->demandePar->nom : 'Utilisateur supprimé' }}</p>
                            <p><strong>Date de demande:</strong> {{ $ressource->date_demande ? $ressource->date_demande->format('d/m/Y à H:i') : '-' }}</p>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="statut{{ $ressource->id }}" class="form-label">Statut *</label>
                        <select class="form-select" id="statut{{ $ressource->id }}" name="statut" required>
                            <option value="Accepté" {{ $ressource->statut == 'Accepté' ? 'selected' : '' }}>Accepté</option>
                            <option value="Refusé" {{ $ressource->statut == 'Refusé' ? 'selected' : '' }}>Refusé</option>
                            <option value="Fourni" {{ $ressource->statut == 'Fourni' ? 'selected' : '' }}>Fourni</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="quantite_fournie{{ $ressource->id }}" class="form-label">Quantité fournie</label>
                        <input type="text" class="form-control" id="quantite_fournie{{ $ressource->id }}" 
                               name="quantite_fournie" value="{{ $ressource->quantite_fournie }}">
                    </div>
                    <div class="mb-3">
                        <label for="commentaires{{ $ressource->id }}" class="form-label">Commentaires</label>
                        <textarea class="form-control" id="commentaires{{ $ressource->id }}" 
                                  name="commentaires" rows="3">{{ $ressource->commentaires }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary">Mettre à jour</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endif

@endsection