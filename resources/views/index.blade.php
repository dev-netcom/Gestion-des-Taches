@extends('layouts.app')

@section('title', 'Mon Profil')

@section('content')
<div class="container mt-4">
    <div class="row">
        <div class="col-md-8 mx-auto">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4><i class="fas fa-user-circle"></i> Mon Profil</h4>
                    <a href="{{ route('modifierC', Auth::user()->id) }}" class="btn btn-primary">
                        <i class="fas fa-edit"></i> Modifier mon profil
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

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-4 text-center">
                            <div class="profile-avatar mb-3">
                                <div class="avatar-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto" 
                                     style="width: 120px; height: 120px; border-radius: 50%; font-size: 2.5rem;">
                                    <i class="fas fa-user"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="profile-info">
                                <div class="row mb-3">
                                    <div class="col-sm-4">
                                        <strong><i class="fas fa-user text-primary"></i> Nom :</strong>
                                    </div>
                                    <div class="col-sm-8">
                                        {{ Auth::user()->nom }}
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-4">
                                        <strong><i class="fas fa-envelope text-primary"></i> Email :</strong>
                                    </div>
                                    <div class="col-sm-8">
                                        {{ Auth::user()->email }}
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-4">
                                        <strong><i class="fas fa-calendar-alt text-primary"></i> Membre depuis :</strong>
                                    </div>
                                    <div class="col-sm-8">
                                        {{ Auth::user()->created_at->format('d/m/Y à H:i') }}
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-4">
                                        <strong><i class="fas fa-clock text-primary"></i> Dernière modification :</strong>
                                    </div>
                                    <div class="col-sm-8">
                                        {{ Auth::user()->updated_at->format('d/m/Y à H:i') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <div class="row">
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i> 
                                Compte créé il y a {{ Auth::user()->created_at->diffForHumans() }}
                            </small>
                        </div>
                        <div class="col-md-6 text-end">
                            <a href="{{ route('dashboard') }}" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-arrow-left"></i> Retour au dashboard
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<style>
    .stat-card {
        border: 1px solid #e9ecef;
        border-radius: 10px;
        transition: all 0.3s ease;
    }
    
    .stat-card:hover {
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        transform: translateY(-2px);
    }
    
    .profile-info .row {
        border-bottom: 1px solid #f8f9fa;
        padding: 10px 0;
    }
    
    .profile-info .row:last-child {
        border-bottom: none;
    }
</style>
@endsection