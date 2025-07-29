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
                                            <li><strong>Créé par:</strong>
                                                {{ $tache->createur ? $tache->createur->nom : 'Utilisateur supprimé' }}</li>
                                            <li><strong>Assigné à:</strong>
                                                {{ $tache->assignee ? $tache->assignee->nom : 'Utilisateur supprimé' }}</li>
                                            <li><strong>Statut:</strong>
                                                <span class="badge bg-{{ $tache->statut_badge }}">
                                                    {{ $tache->statut }}
                                                </span>
                                            </li>
                                            <li><strong>Créé le:</strong> {{ $tache->created_at->format('d/m/Y à H:i') }}
                                            </li>
                                            <li><strong>Modifié le:</strong> {{ $tache->updated_at->format('d/m/Y à H:i') }}
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="col-md-4">
                                        <h6>Planification</h6>
                                        <ul class="list-unstyled">
                                            @if ($tache->date_debut)
                                                <li><strong>Date de début:</strong>
                                                    {{ \Carbon\Carbon::parse($tache->date_debut)->format('d/m/Y') }}</li>
                                            @else
                                                <li><strong>Date de début:</strong> <span class="text-muted">Non
                                                        définie</span></li>
                                            @endif

                                            @if ($tache->date_fin)
                                                <li><strong>Date de fin prévue:</strong>
                                                    {{ \Carbon\Carbon::parse($tache->date_fin)->format('d/m/Y') }}</li>
                                            @else
                                                <li><strong>Date de fin prévue:</strong> <span class="text-muted">Non
                                                        définie</span></li>
                                            @endif

                                            @if ($tache->duree_prevue_jours)
                                                <li><strong>Durée prévue:</strong> {{ $tache->duree_prevue_jours }}
                                                    jour{{ $tache->duree_prevue_jours > 1 ? 's' : '' }}</li>
                                            @else
                                                <li><strong>Durée prévue:</strong> <span class="text-muted">Non
                                                        définie</span></li>
                                            @endif

                                            @if ($tache->date_debut && $tache->date_fin)
                                                @php
                                                    $dateDebut = \Carbon\Carbon::parse($tache->date_debut);
                                                    $dateFin = \Carbon\Carbon::parse($tache->date_fin);
                                                    $aujourdhui = \Carbon\Carbon::now();
                                                    $joursRestants = $aujourdhui->diffInDays($dateFin, false);
                                                @endphp
                                                <li>
                                                    <strong>Temps restant:</strong>
                                                    @if ($joursRestants > 0)
                                                        <span class="text-success">{{ $joursRestants }}
                                                            jour{{ $joursRestants > 1 ? 's' : '' }}</span>
                                                    @elseif($joursRestants == 0)
                                                        <span class="text-warning">Aujourd'hui</span>
                                                    @else
                                                        <span class="text-danger">Retard de {{ abs($joursRestants) }}
                                                            jour{{ abs($joursRestants) > 1 ? 's' : '' }}</span>
                                                    @endif
                                                </li>
                                            @endif
                                        </ul>
                                    </div>

                                    <div class="col-md-4">
                                        <h6>Actions</h6>
                                        <div class="d-flex flex-column gap-2">
                                            {{-- Seul le créateur peut modifier/supprimer --}}
                                            @if ($tache->id_user == Auth::id())
                                                <a href="{{ route('taches.edit', $tache) }}"
                                                    class="btn btn-warning btn-sm">
                                                    <i class="fas fa-edit"></i> Modifier
                                                </a>
                                                @if ($tache->statut == 'A faire')
                                                    <form action="{{ route('taches.destroy', $tache) }}" method="POST"
                                                        class="d-inline">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-danger btn-sm w-100"
                                                            onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette tâche?')">
                                                            <i class="fas fa-trash"></i> Supprimer
                                                        </button>
                                                    </form>
                                                @endif
                                            @endif

                                            {{-- Gestion des statuts selon les règles --}}
                                            @if ($tache->assigned_to == Auth::id())
                                                {{-- L'assigné peut changer A faire <-> En cours et mettre En revision --}}
                                                <div class="dropdown">
                                                    <button class="btn btn-success btn-sm dropdown-toggle w-100"
                                                        type="button" data-bs-toggle="dropdown">
                                                        <i class="fas fa-tasks"></i> Changer le statut
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        @if ($tache->statut != 'A faire')
                                                            <li>
                                                                <form action="{{ route('taches.updateStatut', $tache) }}"
                                                                    method="POST">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <input type="hidden" name="statut" value="A faire">
                                                                    <button type="submit" class="dropdown-item">A
                                                                        faire</button>
                                                                </form>
                                                            </li>
                                                        @endif
                                                        @if ($tache->statut != 'En cours')
                                                            <li>
                                                                <form action="{{ route('taches.updateStatut', $tache) }}"
                                                                    method="POST">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <input type="hidden" name="statut" value="En cours">
                                                                    <button type="submit" class="dropdown-item">En
                                                                        cours</button>
                                                                </form>
                                                            </li>
                                                        @endif
                                                        @if ($tache->statut != 'En revision')
                                                            <li>
                                                                <form action="{{ route('taches.updateStatut', $tache) }}"
                                                                    method="POST">
                                                                    @csrf
                                                                    @method('PATCH')
                                                                    <input type="hidden" name="statut"
                                                                        value="En revision">
                                                                    <button type="submit" class="dropdown-item">En
                                                                        revision</button>
                                                                </form>
                                                            </li>
                                                        @endif
                                                    </ul>
                                                </div>
                                            @endif

                                            {{-- Le créateur peut valider depuis En revision --}}
                                            @if ($tache->id_user == Auth::id() && $tache->statut == 'En revision')
                                                <div class="d-flex gap-1">
                                                    <form action="{{ route('taches.updateStatut', $tache) }}"
                                                        method="POST" class="flex-grow-1">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="statut" value="Final">
                                                        <button type="submit" class="btn btn-success btn-sm w-100">
                                                            <i class="fas fa-check"></i> Valider
                                                        </button>
                                                    </form>
                                                    <form action="{{ route('taches.updateStatut', $tache) }}"
                                                        method="POST" class="flex-grow-1">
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
                                                    <span
                                                        class="badge bg-primary">{{ $tache->assignee ? $tache->assignee->nom : 'Utilisateur supprimé' }}</span>
                                                </div>

                                                @if ($tache->equipe->count() > 0)
                                                    <div class="mb-2">
                                                        <small class="text-muted">Membres de l'équipe:</small><br>
                                                        @foreach ($tache->equipe as $membre)
                                                            <div
                                                                class="d-flex justify-content-between align-items-center mb-1">
                                                                <span
                                                                    class="badge bg-secondary">{{ $membre->user ? $membre->user->nom : 'Utilisateur supprimé' }}</span>
                                                                {{-- Seul l'assigné peut retirer des membres --}}
                                                                @if ($tache->assigned_to == Auth::id())
                                                                    <form
                                                                        action="{{ route('taches.equipe.retirer', $tache) }}"
                                                                        method="POST" class="d-inline">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <input type="hidden" name="user_id"
                                                                            value="{{ $membre->user_id }}">
                                                                        <button type="submit"
                                                                            class="btn btn-sm btn-outline-danger"
                                                                            onclick="return confirm('Retirer ce membre?')">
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
                                                @if ($tache->assigned_to == Auth::id() && isset($users))
                                                    <form action="{{ route('taches.equipe.ajouter', $tache) }}"
                                                        method="POST" class="mt-2">
                                                        @csrf
                                                        <div class="input-group input-group-sm">
                                                            <select name="user_id" class="form-select" required>
                                                                <option value="">Ajouter membre</option>
                                                                @foreach ($users as $user)
                                                                    @if (!$tache->equipe->contains('user_id', $user->id) && $user->id != $tache->assigned_to)
                                                                        <option value="{{ $user->id }}">
                                                                            {{ $user->nom }}</option>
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
                                @if ($tache->documents->count() > 0)
                                    <div class="mt-4">
                                        <h6>Documents</h6>
                                        <div class="row">
                                            @foreach ($tache->documents as $document)
                                                <div class="col-md-4 mb-2">
                                                    <div class="card">
                                                        <div class="card-body p-2">
                                                            <div class="d-flex justify-content-between align-items-start">
                                                                <div>
                                                                    <i
                                                                        class="{{ $document->icone ?? 'fas fa-file' }}"></i>
                                                                    <a href="{{ route('taches.documents.view', [$tache, $document]) }}"
                                                                        class="text-decoration-none">
                                                                        {{ Str::limit($document->nom_fichier, 20) }}
                                                                    </a>
                                                                    <br>
                                                                    <small class="text-muted">
                                                                        {{ $document->taille_fichier_humain ?? number_format($document->taille_fichier / 1024, 0) . ' KB' }}
                                                                        -
                                                                        par
                                                                        {{ $document->uploadedBy ? $document->uploadedBy->nom : 'Utilisateur supprimé' }}
                                                                    </small>
                                                                </div>
                                                                {{-- Créateur ou uploader peuvent supprimer --}}
                                                                @if ($tache->id_user == Auth::id() || $document->uploaded_by == Auth::id())
                                                                    <form
                                                                        action="{{ route('taches.documents.destroy', $document) }}"
                                                                        method="POST" class="d-inline">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit"
                                                                            class="btn btn-sm btn-outline-danger"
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
                                @if ($tache->id_user == Auth::id() || $tache->assigned_to == Auth::id() || $tache->estMembreEquipe(Auth::id()))
                                    <div class="mt-4">
                                        <h6>Ajouter des documents</h6>
                                        <form action="{{ route('taches.ajouterDocuments', $tache) }}" method="POST"
                                            enctype="multipart/form-data">
                                            @csrf
                                            <div class="row">
                                                <div class="col-md-8">
                                                    <input type="file" class="form-control" name="documents[]"
                                                        multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif" required>
                                                    <small class="form-text text-muted">Formats acceptés: PDF, DOC, DOCX,
                                                        JPG, JPEG, PNG, GIF (max 10 MB par fichier)</small>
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
                                <!-- Ressources mises à jour -->
                                @if ($tache->ressources->count() > 0)
                                    <div class="mt-4">
                                        <h6>Ressources demandées</h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Ressource</th>
                                                        <th>Type</th>
                                                        <th>Disponibilité</th>
                                                        <th>Quantité</th>
                                                        <th>Priorité</th>
                                                        <th>Statut</th>
                                                        <th>Quantité fournie</th>
                                                        <th>Dates</th>
                                                        <th>Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($tache->ressources as $ressource)
                                                        <tr>
                                                            <td>
                                                                <div>
                                                                    <strong>{{ $ressource->nom_ressource }}</strong>
                                                                    @if ($ressource->est_personnalisee)
                                                                        <br><small class="text-muted">
                                                                            <i class="fas fa-star text-warning"></i>
                                                                            Demande personnalisée
                                                                        </small>
                                                                    @endif
                                                                    <br><small
                                                                        class="text-muted">{{ Str::limit($ressource->description, 50) }}</small>
                                                                </div>
                                                            </td>
                                                            <td>
                                                                <span
                                                                    class="badge bg-info">{{ $ressource->type_ressource }}</span>
                                                                @if ($ressource->est_personnalisee)
                                                                    <br><small class="text-muted">Personnalisée</small>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if ($ressource->est_personnalisee)
                                                                    <span class="badge bg-secondary">N/A</span>
                                                                    <br><small class="text-muted">Ressource à créer</small>
                                                                @elseif($ressource->ressourceDisponible)
                                                                    <span
                                                                        class="badge bg-{{ $ressource->ressourceDisponible->statut_disponibilite_badge }}">
                                                                        {{ $ressource->ressourceDisponible->statut_disponibilite }}
                                                                    </span>
                                                                    @if ($ressource->ressourceDisponible->quantite_disponible)
                                                                        <br><small class="text-muted">
                                                                            {{ $ressource->ressourceDisponible->quantite_disponible }}
                                                                            {{ $ressource->ressourceDisponible->unite }}
                                                                            disponible(s)
                                                                        </small>
                                                                    @endif
                                                                    @if ($ressource->ressourceDisponible->localisation)
                                                                        <br><small class="text-muted">
                                                                            <i class="fas fa-map-marker-alt"></i>
                                                                            {{ $ressource->ressourceDisponible->localisation }}
                                                                        </small>
                                                                    @endif
                                                                @else
                                                                    <span class="badge bg-warning">Inconnue</span>
                                                                @endif
                                                            </td>
                                                            <td>{{ $ressource->quantite }}</td>
                                                            <td>
                                                                <span
                                                                    class="badge bg-{{ $ressource->priorite == 'élevée' ? 'danger' : ($ressource->priorite == 'normale' ? 'warning' : 'secondary') }}">
                                                                    {{ $ressource->priorite }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                <span
                                                                    class="badge bg-{{ $ressource->statut == 'Fourni' ? 'success' : ($ressource->statut == 'Accepté' ? 'info' : ($ressource->statut == 'Refusé' ? 'danger' : 'secondary')) }}">
                                                                    {{ $ressource->statut }}
                                                                </span>
                                                            </td>
                                                            <td>
                                                                {{ $ressource->quantite_fournie ?: '-' }}
                                                            </td>
                                                            <td>
                                                                <small>
                                                                    <strong>Souhaitée:</strong>
                                                                    {{ \Carbon\Carbon::parse($ressource->date_debut_souhaitee)->format('d/m/Y') }}<br>
                                                                    @if ($ressource->date_fin_souhaitee)
                                                                        <strong>Fin:</strong>
                                                                        {{ \Carbon\Carbon::parse($ressource->date_fin_souhaitee)->format('d/m/Y') }}<br>
                                                                    @endif
                                                                    <strong>Demandée:</strong>
                                                                    {{ $ressource->date_demande ? $ressource->date_demande->format('d/m/Y') : '-' }}<br>
                                                                    @if ($ressource->date_reponse)
                                                                        <strong>Réponse:</strong>
                                                                        {{ $ressource->date_reponse->format('d/m/Y') }}
                                                                    @endif
                                                                </small>
                                                            </td>
                                                            <td>
                                                                {{-- Seul le créateur peut gérer les ressources --}}
                                                                @if ($tache->id_user == Auth::id() && $ressource->statut == 'demandé')
                                                                    <button class="btn btn-sm btn-outline-primary"
                                                                        data-bs-toggle="modal"
                                                                        data-bs-target="#ressourceModal{{ $ressource->id }}">
                                                                        <i class="fas fa-cog"></i> Gérer
                                                                    </button>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                        @if ($ressource->commentaires)
                                                            <tr>
                                                                <td colspan="9">
                                                                    <div class="alert alert-info py-2">
                                                                        <strong>Commentaires:</strong>
                                                                        {{ $ressource->commentaires }}
                                                                        @if ($ressource->fourniPar)
                                                                            <br><small class="text-muted">
                                                                                Par {{ $ressource->fourniPar->nom }}
                                                                                {{ $ressource->date_reponse ? 'le ' . $ressource->date_reponse->format('d/m/Y à H:i') : '' }}
                                                                            </small>
                                                                        @endif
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
                                @if ($tache->assigned_to == Auth::id())
                                    <div class="mt-4">
                                        <h6>Demander des ressources</h6>
                                        <button class="btn btn-primary" data-bs-toggle="modal"
                                            data-bs-target="#demandeRessourceModal">
                                            Demander une ressource
                                        </button>

                                    </div>
                                @endif

                                <!-- Commentaires -->
                                @if ($tache->commentaires->count() > 0)
                                    <div class="mt-4">
                                        <h6>Commentaires</h6>
                                        <div class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                            @foreach ($tache->commentaires as $commentaire)
                                                <div class="mb-3">
                                                    <div class="d-flex justify-content-between align-items-start">
                                                        <div>
                                                            <strong>{{ $commentaire->user ? $commentaire->user->nom : 'Utilisateur supprimé' }}</strong>
                                                            <small
                                                                class="text-muted">{{ $commentaire->created_at->format('d/m/Y à H:i') }}</small>
                                                        </div>
                                                        @if ($commentaire->user_id == Auth::id())
                                                            <form
                                                                action="{{ route('taches.commentaires.destroy', $commentaire) }}"
                                                                method="POST" class="d-inline">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit"
                                                                    class="btn btn-sm btn-outline-danger"
                                                                    onclick="return confirm('Supprimer ce commentaire?')">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                    <p class="mb-0">{{ $commentaire->commentaire }}</p>
                                                </div>
                                                @if (!$loop->last)
                                                    <hr>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- Ajouter un commentaire - Créateur, Assigné ou Membre -->
                                @if ($tache->id_user == Auth::id() || $tache->assigned_to == Auth::id() || $tache->estMembreEquipe(Auth::id()))
                                    <div class="mt-4">
                                        <h6>Ajouter un commentaire</h6>
                                        <form action="{{ route('taches.commentaires.store', $tache) }}" method="POST">
                                            @csrf
                                            <div class="mb-3">
                                                <textarea name="commentaire" class="form-control" rows="3" placeholder="Votre commentaire..." required
                                                    maxlength="1000"></textarea>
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
                                    <div class="d-flex gap-2 flex-wrap">
                                        <!-- Bouton dashboard normal -->
                                        <a href="{{ route('dashboard') }}" class="btn btn-secondary">
                                            <i class="fas fa-arrow-left"></i> Retour au dashboard
                                        </a>

                                        <!-- Bouton dashboard admin (visible uniquement pour les admins) -->
                                        @if (Auth::user()->isAdmin())
                                            <a href="{{ route('admin.dashboard') }}" class="btn btn-warning">
                                                <i class="fas fa-user-shield"></i> Dashboard Admin
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal pour demander une ressource - VERSION CORRIGÉE -->
    <div class="modal fade" id="demandeRessourceModal" tabindex="-1" aria-labelledby="demandeRessourceModalLabel"
        aria-hidden="true" data-bs-backdrop="true" data-bs-keyboard="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="demandeRessourceModalLabel">
                        <i class="fas fa-box me-2"></i>Demander une ressource
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('taches.ressources.store', $tache) }}" method="POST" id="demandeRessourceForm">
                    @csrf
                    <div class="modal-body">
                        <!-- Type de demande -->
                        <div class="mb-4">
                            <label class="form-label fw-bold">Type de demande</label>
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="type_demande" id="demande_predefinie"
                                    value="predefinie" checked>
                                <label class="btn btn-outline-primary" for="demande_predefinie">
                                    <i class="fas fa-list me-2"></i>Ressource existante
                                    <small class="d-block text-muted">Choisir parmi les ressources disponibles</small>
                                </label>

                                <input type="radio" class="btn-check" name="type_demande" id="demande_personnalisee"
                                    value="personnalisee">
                                <label class="btn btn-outline-secondary" for="demande_personnalisee">
                                    <i class="fas fa-plus me-2"></i>Demande personnalisée
                                    <small class="d-block text-muted">Créer une nouvelle demande</small>
                                </label>
                            </div>
                        </div>

                        <!-- Section ressource prédéfinie -->
                        <div id="section_predefinie">
                            <div class="mb-3">
                                <label for="type_ressource_select" class="form-label fw-bold">
                                    <i class="fas fa-tags me-1"></i>Type de ressource *
                                </label>
                                <select class="form-select" id="type_ressource_select" name="type_ressource_select">
                                    <option value="">Sélectionnez un type</option>
                                    <option value="matériel">🔧 Matériel</option>
                                    <option value="logiciel">💻 Logiciel</option>
                                    <option value="espace">🏢 Espace</option>
                                    <option value="transport">🚗 Transport</option>
                                    <option value="financier">💰 Financier</option>
                                    <option value="humain">👥 Humain</option>
                                    <option value="service">🛠️ Service</option>
                                </select>
                            </div>

                            <div class="mb-3" id="ressource_select_container" style="display: none;">
                                <label for="ressource_disponible_id" class="form-label fw-bold">
                                    <i class="fas fa-box me-1"></i>Ressource disponible *
                                </label>
                                <select class="form-select" id="ressource_disponible_id" name="ressource_disponible_id">
                                    <option value="">Chargement...</option>
                                </select>

                                <div id="ressource_info" class="mt-3" style="display: none;">
                                    <div class="card bg-light border-primary">
                                        <div class="card-header bg-primary text-white py-2">
                                            <small><i class="fas fa-info-circle me-1"></i>Détails de la ressource</small>
                                        </div>
                                        <div class="card-body p-3">
                                            <div id="ressource_details"></div>
                                        </div>
                                    </div>
                                </div>

                                <small class="text-muted mt-2 d-block">
                                    <i class="fas fa-question-circle me-1"></i>Aucune ressource disponible de ce type?
                                    <a href="#" id="switch_to_custom" class="text-decoration-none fw-bold">
                                        Faire une demande personnalisée
                                    </a>
                                </small>
                            </div>

                            <div class="mb-3" id="description_predefinie_container" style="display: none;">
                                <label for="description_predefinie" class="form-label fw-bold">
                                    <i class="fas fa-comment me-1"></i>Raison de la demande
                                </label>
                                <textarea class="form-control" id="description_predefinie" name="description_predefinie" rows="2"
                                    placeholder="Expliquez pourquoi vous avez besoin de cette ressource..."></textarea>
                                <small class="text-muted">Optionnel, mais recommandé pour faciliter la validation</small>
                            </div>
                        </div>

                        <!-- Section demande personnalisée -->
                        <div id="section_personnalisee" style="display: none;">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Demande personnalisée</strong><br>
                                Cette ressource n'existe pas encore dans le système et devra être validée par
                                l'administrateur.
                            </div>

                            <div class="mb-3">
                                <label for="nom_ressource" class="form-label fw-bold">
                                    <i class="fas fa-tag me-1"></i>Nom de la ressource *
                                </label>
                                <input type="text" class="form-control" id="nom_ressource" name="nom_ressource"
                                    maxlength="255" placeholder="ex: Projecteur HD, Salle de réunion 20 personnes...">
                            </div>

                            <div class="mb-3">
                                <label for="type_ressource" class="form-label fw-bold">
                                    <i class="fas fa-tags me-1"></i>Type de ressource *
                                </label>
                                <select class="form-select" id="type_ressource" name="type_ressource">
                                    <option value="">Sélectionnez un type</option>
                                    <option value="matériel">🔧 Matériel</option>
                                    <option value="logiciel">💻 Logiciel</option>
                                    <option value="espace">🏢 Espace</option>
                                    <option value="transport">🚗 Transport</option>
                                    <option value="financier">💰 Financier</option>
                                    <option value="humain">👥 Humain</option>
                                    <option value="service">🛠️ Service</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label fw-bold">
                                    <i class="fas fa-align-left me-1"></i>Description / Raison *
                                </label>
                                <textarea class="form-control" id="description" name="description" rows="3"
                                    placeholder="Décrivez précisément la ressource et pourquoi vous en avez besoin..."></textarea>
                                <small class="text-muted">Plus votre description est détaillée, plus votre demande a de
                                    chances d'être acceptée</small>
                            </div>
                        </div>

                        <!-- Informations communes -->
                        <hr class="my-4">
                        <h6 class="text-primary mb-3">
                            <i class="fas fa-cog me-1"></i>Paramètres de la demande
                        </h6>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="quantite" class="form-label fw-bold">
                                        <i class="fas fa-calculator me-1"></i>Quantité demandée *
                                    </label>
                                    <input type="text" class="form-control" id="quantite" name="quantite"
                                        maxlength="255" placeholder="ex: 2 unités, 5 heures, 100€">
                                    <small class="text-muted">Soyez précis sur la quantité nécessaire</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="priorite" class="form-label fw-bold">
                                        <i class="fas fa-exclamation-triangle me-1"></i>Priorité *
                                    </label>
                                    <select class="form-select" id="priorite" name="priorite">
                                        <option value="faible">⬇️ Faible</option>
                                        <option value="normale" selected>➡️ Normale</option>
                                        <option value="élevée">⬆️ Élevée</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date_debut_souhaitee" class="form-label fw-bold">
                                        <i class="fas fa-calendar-plus me-1"></i>Date début souhaitée *
                                    </label>
                                    <input type="date" class="form-control" id="date_debut_souhaitee"
                                        name="date_debut_souhaitee" min="{{ date('Y-m-d') }}">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="date_fin_souhaitee" class="form-label fw-bold">
                                        <i class="fas fa-calendar-minus me-1"></i>Date fin souhaitée
                                    </label>
                                    <input type="date" class="form-control" id="date_fin_souhaitee"
                                        name="date_fin_souhaitee" min="{{ date('Y-m-d') }}">
                                    <small class="text-muted">Optionnel - Laissez vide si pas de date limite</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-2"></i>Annuler
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-2"></i>Envoyer la demande
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modals pour gérer les ressources -->
    @if ($tache->id_user == Auth::id())
        @foreach ($tache->ressources as $ressource)
            <div class="modal fade" id="ressourceModal{{ $ressource->id }}" tabindex="-1"
                aria-labelledby="ressourceModalLabel{{ $ressource->id }}" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="ressourceModalLabel{{ $ressource->id }}">Gérer la ressource:
                                {{ $ressource->nom_ressource }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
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
                                            @if ($ressource->date_fin_souhaitee)
                                                au {{ $ressource->date_fin_souhaitee }}
                                            @endif
                                        </p>
                                        <p><strong>Demandé par:</strong>
                                            {{ $ressource->demandePar ? $ressource->demandePar->nom : 'Utilisateur supprimé' }}
                                        </p>
                                        <p><strong>Date de demande:</strong>
                                            {{ $ressource->date_demande ? $ressource->date_demande->format('d/m/Y à H:i') : '-' }}
                                        </p>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="statut{{ $ressource->id }}" class="form-label">Statut *</label>
                                    <select class="form-select" id="statut{{ $ressource->id }}" name="statut" required>
                                        <option value="Accepté" {{ $ressource->statut == 'Accepté' ? 'selected' : '' }}>
                                            Accepté</option>
                                        <option value="Refusé" {{ $ressource->statut == 'Refusé' ? 'selected' : '' }}>
                                            Refusé</option>
                                        <option value="Fourni" {{ $ressource->statut == 'Fourni' ? 'selected' : '' }}>
                                            Fourni</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label for="quantite_fournie{{ $ressource->id }}" class="form-label">Quantité
                                        fournie</label>
                                    <input type="text" class="form-control" id="quantite_fournie{{ $ressource->id }}"
                                        name="quantite_fournie" value="{{ $ressource->quantite_fournie }}">
                                </div>
                                <div class="mb-3">
                                    <label for="commentaires{{ $ressource->id }}" class="form-label">Commentaires</label>
                                    <textarea class="form-control" id="commentaires{{ $ressource->id }}" name="commentaires" rows="3">{{ $ressource->commentaires }}</textarea>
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

    <!-- Script JavaScript corrigé -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Vérifier que Bootstrap est bien chargé
            if (typeof bootstrap === 'undefined') {
                console.error('Bootstrap n\'est pas chargé !');
                return;
            }

            // Variables pour les éléments du modal
            const typeDemandeRadios = document.querySelectorAll('input[name="type_demande"]');
            const sectionPredefinie = document.getElementById('section_predefinie');
            const sectionPersonnalisee = document.getElementById('section_personnalisee');
            const typeRessourceSelect = document.getElementById('type_ressource_select');
            const ressourceSelectContainer = document.getElementById('ressource_select_container');
            const ressourceSelect = document.getElementById('ressource_disponible_id');
            const ressourceInfo = document.getElementById('ressource_info');
            const ressourceDetails = document.getElementById('ressource_details');
            const descriptionPredefContainer = document.getElementById('description_predefinie_container');
            const switchToCustom = document.getElementById('switch_to_custom');

            // Initialiser le modal
            const modalElement = document.getElementById('demandeRessourceModal');
            let modalInstance = null;

            if (modalElement) {
                modalInstance = new bootstrap.Modal(modalElement, {
                    backdrop: true,
                    keyboard: true,
                    focus: true
                });

                // Event listener pour le bouton d'ouverture du modal
                const openModalBtn = document.querySelector('[data-bs-target="#demandeRessourceModal"]');
                if (openModalBtn) {
                    openModalBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        e.stopPropagation();

                        // Réinitialiser le formulaire
                        document.getElementById('demandeRessourceForm').reset();

                        // Réinitialiser l'affichage des sections
                        sectionPredefinie.style.display = 'block';
                        sectionPersonnalisee.style.display = 'none';
                        ressourceSelectContainer.style.display = 'none';
                        ressourceInfo.style.display = 'none';
                        descriptionPredefContainer.style.display = 'none';

                        // Cocher le bouton prédéfini par défaut
                        document.getElementById('demande_predefinie').checked = true;

                        // Ouvrir le modal
                        modalInstance.show();
                    });
                }

                // Event listener pour la fermeture du modal
                modalElement.addEventListener('hidden.bs.modal', function() {
                    // Nettoyer le formulaire
                    document.getElementById('demandeRessourceForm').reset();
                });
            }

            // Basculer entre les types de demande
            if (typeDemandeRadios) {
                typeDemandeRadios.forEach(radio => {
                    radio.addEventListener('change', function() {
                        if (this.value === 'predefinie') {
                            sectionPredefinie.style.display = 'block';
                            sectionPersonnalisee.style.display = 'none';
                        } else {
                            sectionPredefinie.style.display = 'none';
                            sectionPersonnalisee.style.display = 'block';
                        }
                    });
                });
            }

            // Basculer vers demande personnalisée
            if (switchToCustom) {
                switchToCustom.addEventListener('click', function(e) {
                    e.preventDefault();
                    document.getElementById('demande_personnalisee').checked = true;
                    sectionPredefinie.style.display = 'none';
                    sectionPersonnalisee.style.display = 'block';
                });
            }

            // Charger les ressources par type
            if (typeRessourceSelect) {
                typeRessourceSelect.addEventListener('change', function() {
                    const type = this.value;
                    if (!type) {
                        ressourceSelectContainer.style.display = 'none';
                        ressourceInfo.style.display = 'none';
                        descriptionPredefContainer.style.display = 'none';
                        return;
                    }

                    // Afficher le loader
                    ressourceSelect.innerHTML = '<option value="">🔄 Chargement des ressources...</option>';
                    ressourceSelectContainer.style.display = 'block';
                    const selectedType = type;
                    // Route corrigée pour Laravel
                    const url = 'http://localhost/tache/public/taches/ressources/by-type?type=' +
                        encodeURIComponent(selectedType);

                    // Charger les ressources via AJAX
                    fetch(url)
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Erreur réseau');
                            }
                            return response.json();
                        })
                        .then(data => {
                            ressourceSelect.innerHTML =
                                '<option value="">Sélectionnez une ressource</option>';

                            if (data.ressources && data.ressources.length > 0) {
                                // Grouper les ressources par disponibilité
                                const disponibles = data.ressources.filter(r => r.est_disponible);
                                const indisponibles = data.ressources.filter(r => !r.est_disponible);

                                // Ajouter les ressources disponibles en premier
                                if (disponibles.length > 0) {
                                    const optgroupDisponible = document.createElement('optgroup');
                                    optgroupDisponible.label = '✅ Ressources disponibles';

                                    disponibles.forEach(ressource => {
                                        const option = document.createElement('option');
                                        option.value = ressource.id;
                                        let quantiteText = ressource.quantite_disponible || '?';
                                        if (ressource.unite) {
                                            quantiteText += ' ' + ressource.unite;
                                        }
                                        option.textContent =
                                            `${ressource.nom_ressource} (${quantiteText} disponible${parseFloat(ressource.quantite_disponible) > 1 ? 's' : ''})`;
                                        option.dataset.ressource = JSON.stringify(ressource);
                                        option.style.color = '#28a745';
                                        option.style.fontWeight = 'bold';
                                        optgroupDisponible.appendChild(option);
                                    });

                                    ressourceSelect.appendChild(optgroupDisponible);
                                }

                                // Ajouter les ressources indisponibles
                                if (indisponibles.length > 0) {
                                    const optgroupIndisponible = document.createElement('optgroup');
                                    optgroupIndisponible.label = '❌ Ressources indisponibles';

                                    indisponibles.forEach(ressource => {
                                        const option = document.createElement('option');
                                        option.value = ressource.id;
                                        option.textContent =
                                            `${ressource.nom_ressource} (Indisponible)`;
                                        option.dataset.ressource = JSON.stringify(ressource);
                                        option.style.color = '#dc3545';
                                        option.style.fontStyle = 'italic';
                                        optgroupIndisponible.appendChild(option);
                                    });

                                    ressourceSelect.appendChild(optgroupIndisponible);
                                }
                            } else {
                                const noResourceOption = document.createElement('option');
                                noResourceOption.value = '';
                                noResourceOption.textContent =
                                    '❌ Aucune ressource disponible pour ce type';
                                noResourceOption.disabled = true;
                                ressourceSelect.appendChild(noResourceOption);
                            }
                        })
                        .catch(error => {
                            console.error('Erreur:', error);
                            ressourceSelect.innerHTML =
                                '<option value="">⚠️ Erreur de chargement - Réessayez</option>';
                        });
                });
            }

            // Afficher les détails de la ressource sélectionnée
            if (ressourceSelect) {
                ressourceSelect.addEventListener('change', function() {
                    const selectedOption = this.options[this.selectedIndex];

                    if (this.value && selectedOption.dataset.ressource) {
                        const ressource = JSON.parse(selectedOption.dataset.ressource);

                        let statusBadge, statusIcon, statusClass;
                        if (ressource.est_disponible) {
                            statusBadge =
                                '<span class="badge bg-success fs-6"><i class="fas fa-check-circle me-1"></i>Disponible</span>';
                            statusIcon = '✅';
                            statusClass = 'border-success';
                        } else {
                            statusBadge =
                                '<span class="badge bg-danger fs-6"><i class="fas fa-times-circle me-1"></i>Indisponible</span>';
                            statusIcon = '❌';
                            statusClass = 'border-warning';
                        }

                        let quantiteText = ressource.quantite_disponible || '?';
                        if (ressource.unite) {
                            quantiteText += ' ' + ressource.unite;
                        }

                        let quantiteTotaleText = ressource.quantite_totale || '?';
                        if (ressource.unite) {
                            quantiteTotaleText += ' ' + ressource.unite;
                        }

                        let localisationHtml = ressource.localisation ?
                            `<p class="mb-1"><strong>📍 Localisation:</strong> <span class="badge bg-info">${ressource.localisation}</span></p>` :
                            '<p class="mb-1 text-muted"><em><i class="fas fa-map-marker-alt-slash"></i> Localisation non spécifiée</em></p>';

                        let availabilityAlert = '';
                        if (!ressource.est_disponible) {
                            availabilityAlert = `
                                <div class="alert alert-warning py-2 mt-2">
                                    <i class="fas fa-exclamation-triangle me-1"></i>
                                    <small><strong>Ressource actuellement indisponible</strong><br>
                                    Vous pouvez quand même faire la demande. Elle pourrait devenir disponible ou être fournie autrement.</small>
                                </div>
                            `;
                        } else if (parseFloat(ressource.quantite_disponible) <= 1) {
                            availabilityAlert = `
                                <div class="alert alert-info py-2 mt-2">
                                    <i class="fas fa-info-circle me-1"></i>
                                    <small><strong>Quantité limitée disponible</strong><br>
                                    Dépêchez-vous de faire votre demande !</small>
                                </div>
                            `;
                        }

                        // Mise à jour du header de la card
                        const headerElement = document.querySelector('#ressource_info .card-header');
                        if (headerElement) {
                            headerElement.innerHTML =
                                `<small><i class="fas fa-info-circle me-1"></i>Détails - ${ressource.nom_ressource} ${statusIcon}</small>`;
                        }

                        const cardElement = document.querySelector('#ressource_info .card');
                        if (cardElement) {
                            cardElement.className = `card bg-light ${statusClass}`;
                        }

                        ressourceDetails.innerHTML = `
    <div class="row">
        <div class="col-md-6">
            <p class="mb-2"><strong>Statut:</strong> ${statusBadge}</p>
            <p class="mb-2"><strong>📦 Quantité disponible:</strong> 
                <span class="badge bg-${ressource.est_disponible ? 'success' : 'secondary'} fs-6">${quantiteText}</span>
            </p>
        </div>
        <div class="col-md-6">
            ${localisationHtml}
            <p class="mb-1"><strong>🏷️ Type:</strong> <span class="badge bg-secondary">${ressource.type_ressource}</span></p>
        </div>
    </div>
    ${ressource.description ? `
                        <div class="mt-3 p-2 bg-white rounded border-start border-primary border-3">
                            <strong>📋 Description:</strong> 
                            <p class="text-muted mb-0 mt-1">${ressource.description}</p>
                        </div>` : ''}
    ${availabilityAlert}
`;

                        ressourceInfo.style.display = 'block';
                        descriptionPredefContainer.style.display = 'block';

                        // Animation d'apparition
                        ressourceInfo.style.opacity = '0';
                        setTimeout(() => {
                            ressourceInfo.style.transition = 'opacity 0.3s ease-in-out';
                            ressourceInfo.style.opacity = '1';
                        }, 100);

                    } else {
                        ressourceInfo.style.display = 'none';
                        descriptionPredefContainer.style.display = 'none';
                    }
                });
            }

            // Validation du formulaire
            const form = document.getElementById('demandeRessourceForm');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const typeDemandeValue = document.querySelector('input[name="type_demande"]:checked')
                        ?.value;

                    if (typeDemandeValue === 'predefinie') {
                        if (!document.getElementById('type_ressource_select').value) {
                            e.preventDefault();
                            alert('⚠️ Veuillez sélectionner un type de ressource.');
                            document.getElementById('type_ressource_select').focus();
                            return;
                        }
                        if (!document.getElementById('ressource_disponible_id').value) {
                            e.preventDefault();
                            alert('⚠️ Veuillez sélectionner une ressource.');
                            document.getElementById('ressource_disponible_id').focus();
                            return;
                        }
                    } else {
                        if (!document.getElementById('nom_ressource').value ||
                            !document.getElementById('type_ressource').value ||
                            !document.getElementById('description').value) {
                            e.preventDefault();
                            alert(
                                '⚠️ Veuillez remplir tous les champs obligatoires pour la demande personnalisée.'
                            );
                            return;
                        }
                    }

                    if (!document.getElementById('quantite').value ||
                        !document.getElementById('date_debut_souhaitee').value) {
                        e.preventDefault();
                        alert('⚠️ Veuillez remplir la quantité et la date de début souhaitée.');
                        return;
                    }

                    // Validation des dates
                    const dateDebut = new Date(document.getElementById('date_debut_souhaitee').value);
                    const dateFin = document.getElementById('date_fin_souhaitee').value;

                    if (dateFin && new Date(dateFin) < dateDebut) {
                        e.preventDefault();
                        alert('⚠️ La date de fin ne peut pas être antérieure à la date de début.');
                        return;
                    }

                    // Confirmation pour ressource indisponible
                    if (typeDemandeValue === 'predefinie') {
                        const selectedOption = document.getElementById('ressource_disponible_id')
                            .selectedOptions[0];
                        if (selectedOption && selectedOption.dataset.ressource) {
                            const ressource = JSON.parse(selectedOption.dataset.ressource);
                            if (!ressource.est_disponible) {
                                if (!confirm(
                                        '⚠️ Cette ressource est actuellement indisponible.\n\nVoulez-vous quand même faire la demande ?\n\nElle pourrait devenir disponible ou être fournie par d\'autres moyens.'
                                    )) {
                                    e.preventDefault();
                                    return;
                                }
                            }
                        }
                    }

                    // Animation de soumission
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        const originalText = submitBtn.innerHTML;
                        submitBtn.innerHTML =
                            '<i class="fas fa-spinner fa-spin me-2"></i>Envoi en cours...';
                        submitBtn.disabled = true;

                        // Réactiver le bouton après 3 secondes en cas d'erreur
                        setTimeout(() => {
                            submitBtn.innerHTML = originalText;
                            submitBtn.disabled = false;
                        }, 3000);
                    }
                });
            }

            // Gestion des autres modals pour les ressources
            const ressourceModals = document.querySelectorAll('[id^="ressourceModal"]');
            ressourceModals.forEach(modal => {
                if (modal) {
                    new bootstrap.Modal(modal, {
                        backdrop: true,
                        keyboard: true,
                        focus: false
                    });
                }
            });

            // Debug - vérifier que tout est bien initialisé
            console.log('Script de ressources initialisé avec succès');
            console.log('Modal principal:', modalElement ? 'Trouvé' : 'Non trouvé');
            console.log('Bootstrap version:', bootstrap.Tooltip.VERSION || 'Inconnue');
        });

        // Fonction globale pour débugger
        window.debugModal = function() {
            const modal = document.getElementById('demandeRessourceModal');
            const backdrop = document.querySelector('.modal-backdrop');

            console.log('Modal element:', modal);
            console.log('Modal classes:', modal ? modal.className : 'N/A');
            console.log('Modal style display:', modal ? modal.style.display : 'N/A');
            console.log('Backdrop element:', backdrop);
            console.log('Bootstrap modal instance:', modal ? bootstrap.Modal.getInstance(modal) : 'N/A');

            // Forcer l'ouverture du modal
            if (modal) {
                const modalInstance = bootstrap.Modal.getOrCreateInstance(modal);
                modalInstance.show();
            }
        };

        // Fonction pour forcer la fermeture de tous les modals
        window.closeAllModals = function() {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(modal => {
                const modalInstance = bootstrap.Modal.getInstance(modal);
                if (modalInstance) {
                    modalInstance.hide();
                }
            });

            // Supprimer les backdrops restants
            const backdrops = document.querySelectorAll('.modal-backdrop');
            backdrops.forEach(backdrop => backdrop.remove());

            // Remettre le scroll sur le body
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        };
    </script>
    <script>
        function forceModalReset() {
            // Fermer tous les modals
            document.querySelectorAll('.modal.show').forEach(modal => {
                const instance = bootstrap.Modal.getInstance(modal);
                if (instance) {
                    instance.hide();
                }
            });

            // Supprimer les backdrop restants
            document.querySelectorAll('.modal-backdrop').forEach(backdrop => backdrop.remove());

            // Réinitialiser le body
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        }

        // Quand la fenêtre retrouve le focus (après imprimer ou autre)
        window.addEventListener('focus', () => {
            forceModalReset();
        });

        // Correction si on appuie sur Échap
        window.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                forceModalReset();
            }
        });

        // Au cas où le bouton "Demander une ressource" est utilisé sans reset
        document.querySelectorAll('[data-bs-target="#demandeRessourceModal"]').forEach(btn => {
            btn.addEventListener('click', () => {
                forceModalReset();
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Fonction pour supprimer les modals et backdrops bloqués
            function cleanBackdrops() {
                document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
                document.body.classList.remove('modal-open');
                document.body.style.overflow = '';
                document.body.style.paddingRight = '';
            }

            // Appliquer la correction à CHAQUE ouverture de modal Bootstrap
            const allModals = document.querySelectorAll('.modal');
            allModals.forEach(modal => {
                modal.addEventListener('shown.bs.modal', () => {
                    // Petit délai pour laisser Bootstrap afficher le modal
                    setTimeout(cleanBackdrops, 500);
                });
            });

            // Appliquer aussi à CHAQUE fermeture
            allModals.forEach(modal => {
                modal.addEventListener('hidden.bs.modal', cleanBackdrops);
            });

            // Cas extrême : nettoyage à chaque clic dans le document (sécurisé)
            document.body.addEventListener('click', () => {
                const activeModal = document.querySelector('.modal.show');
                if (activeModal) cleanBackdrops();
            });
        });
    </script>




    <!-- Styles CSS additionnels pour corriger les problèmes de modal -->
    <style>
        /* Corrections pour les modals Bootstrap */
        .modal {
            z-index: 1055 !important;
        }

        .modal-backdrop {
            z-index: 1050 !important;
        }

        /* S'assurer que le modal est clickable */
        .modal-dialog {
            pointer-events: auto;
            z-index: 1056;
        }

        /* Corrections pour les éléments du formulaire dans le modal */
        .modal .form-control,
        .modal .form-select,
        .modal .btn {
            pointer-events: auto;
        }

        /* Animation personnalisée pour l'apparition du modal */
        .modal.fade .modal-dialog {
            transition: transform 0.3s ease-out;
            transform: translate(0, -50px);
        }

        .modal.show .modal-dialog {
            transform: none;
        }

        /* Styles pour les ressources dans le select */
        .form-select option[style*="color: #28a745"] {
            background-color: #d4edda;
        }

        .form-select option[style*="color: #dc3545"] {
            background-color: #f8d7da;
        }

        /* Amélioration visuelle des badges dans les détails de ressource */
        .badge.fs-6 {
            font-size: 0.875rem !important;
        }

        /* Animation pour l'apparition des détails de ressource */
        #ressource_info {
            transition: opacity 0.3s ease-in-out;
        }

        /* Styles pour les alertes dans le modal */
        .modal .alert {
            margin-bottom: 0.5rem;
        }

        .modal .alert.py-2 {
            padding-top: 0.5rem !important;
            padding-bottom: 0.5rem !important;
        }

        /* Amélioration de l'apparence des boutons radio */
        .btn-group .btn-check:checked+.btn {
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }

        /* Styles pour les icônes dans les labels */
        .form-label .fas {
            color: #6c757d;
        }

        /* Responsive design pour le modal */
        @media (max-width: 768px) {
            .modal-lg {
                max-width: 95%;
                margin: 1rem auto;
            }

            .modal-body {
                padding: 1rem;
            }

            .btn-group .btn {
                font-size: 0.875rem;
                padding: 0.5rem;
            }
        }
    </style>

@endsection
