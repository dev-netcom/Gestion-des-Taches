@extends('layouts.app')

@section('title', 'Bienvenue')

@section('content')
<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4><i class="fas fa-star"></i> Bienvenue {{ Auth::user()->nom }} !</h4>
                </div>
                <div class="card-body">
                    <h5>Félicitations ! Votre compte a été créé avec succès.</h5>
                    <p>Vous pouvez maintenant :</p>
                    <ul>
                        <li>Créer et gérer vos tâches</li>
                        <li>Collaborer avec votre équipe</li>
                        <li>Suivre l'avancement de vos projets</li>
                    </ul>
                    <div class="mt-4">
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">
                            <i class="fas fa-tachometer-alt"></i> Aller au tableau de bord
                        </a>
                        <a href="{{ route('taches.create') }}" class="btn btn-success">
                            <i class="fas fa-plus"></i> Créer ma première tâche
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection