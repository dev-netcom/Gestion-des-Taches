@extends('layouts.app')

@section('title', 'Gestion des utilisateurs')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4><i class="fas fa-users"></i> Gestion des utilisateurs</h4>
                    <a href="{{ route('ajouterC') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Ajouter un utilisateur
                    </a>
                </div>
                
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i> {{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('successModif'))
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            <i class="fas fa-edit"></i> {{ session('successModif') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('successSupp'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <i class="fas fa-trash"></i> {{ session('successSupp') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($Users->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>ID</th>
                                        <th>Nom</th>
                                        <th>Email</th>
                                        <th>Date de création</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($Users as $user)
                                    <tr>
                                        <td>{{ $user->id }}</td>
                                        <td>
                                            <i class="fas fa-user"></i> {{ $user->nom }}
                                            @if(session('user_id') && $user->id == session('user_id'))
                                                <span class="badge bg-success ms-2">Vous</span>
                                            @endif
                                        </td>
                                        <td>
                                            <i class="fas fa-envelope"></i> {{ $user->email }}
                                        </td>
                                        <td>
                                            <i class="fas fa-calendar"></i> {{ $user->created_at->format('d/m/Y H:i') }}
                                        </td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('modifierC', $user->id) }}" 
                                                   class="btn btn-warning btn-sm" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                @if(session('user_id') && $user->id != session('user_id'))
                                                <a href="{{ route('supprimerC', $user->id) }}" 
                                                   class="btn btn-danger btn-sm" 
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')"
                                                   title="Supprimer">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="d-flex justify-content-center">
                            {{ $Users->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-users fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucun utilisateur trouvé</h5>
                            <p class="text-muted">Commencez par ajouter votre premier utilisateur.</p>
                            <a href="{{ route('ajouterC') }}" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Ajouter un utilisateur
                            </a>
                        </div>
                    @endif
                </div>

                <div class="card-footer">
                    <small class="text-muted">
                        <i class="fas fa-info-circle"></i> 
                        Total: {{ $Users->total() }} utilisateur(s)
                    </small>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection