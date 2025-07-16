@extends('layouts.app')

@section('title', 'Accueil - Gestion des Tâches')

@section('content')
<div class="hero-section" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 100px 0;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-4">Gestion des Tâches</h1>
                <p class="lead mb-4">Organisez, suivez et gérez vos tâches en équipe de manière efficace. Notre plateforme vous permet de créer, assigner et suivre l'avancement de vos projets.</p>
                <div class="d-flex gap-3">
                        <a href="{{ route('show') }}" class="btn btn-light btn-lg">
                            <i class="fas fa-sign-in-alt"></i> Se connecter
                        </a>
                        <a href="{{ route('ajouterC') }}" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-user-plus"></i> S'inscrire
                        </a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <i class="fas fa-tasks" style="font-size: 200px; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-users fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">Travail en équipe</h5>
                    <p class="card-text">Collaborez efficacement avec votre équipe. Assignez des tâches, ajoutez des membres et suivez les progrès en temps réel.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-chart-line fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Suivi des progrès</h5>
                    <p class="card-text">Visualisez l'avancement de vos tâches avec des statuts clairs : À faire, En cours, En révision, Terminé.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 text-center">
                <div class="card-body">
                    <i class="fas fa-file-alt fa-3x text-info mb-3"></i>
                    <h5 class="card-title">Gestion de documents</h5>
                    <p class="card-text">Partagez et gérez facilement les documents liés à vos tâches. Supportez plusieurs formats de fichiers.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="bg-light py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8 mx-auto text-center">
                <h2 class="mb-4">Prêt à commencer ?</h2>
                <p class="lead mb-4">Rejoignez notre plateforme et commencez à organiser vos tâches dès maintenant.</p>
                @guest
                    <a href="{{ route('show') }}" class="btn btn-primary btn-lg me-3">
                        <i class="fas fa-sign-in-alt"></i> Se connecter
                    </a>
                    <a href="{{ route('ajouterC') }}" class="btn btn-outline-primary btn-lg">
                        <i class="fas fa-rocket"></i> Commencer maintenant
                    </a>
                @endguest
            </div>
        </div>
    </div>
</div>
@endsection