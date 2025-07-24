@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4>{{ $document->nom_fichier }}</h4>
                <div>
                    <a href="{{ asset('storage/' . $document->chemin_fichier) }}" 
                       class="btn btn-success btn-sm" download>
                        <i class="fas fa-download"></i> Télécharger
                    </a>
                    <a href="{{ route('taches.show', $tache) }}" class="btn btn-secondary btn-sm">
                        <i class="fas fa-arrow-left"></i> Retour
                    </a>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body p-0">
                    @if(in_array($document->type_fichier, ['image/jpeg', 'image/jpg', 'image/png', 'image/gif']))
                        <img src="{{ asset('storage/' . $document->chemin_fichier) }}" 
                             class="img-fluid w-100" alt="{{ $document->nom_fichier }}">
                    @elseif($document->type_fichier === 'application/pdf')
                        <iframe src="{{ asset('storage/' . $document->chemin_fichier) }}" 
                                width="100%" height="800px" frameborder="0">
                        </iframe>
                    @else
                        <div class="text-center p-5">
                            <i class="fas fa-file fa-5x text-muted mb-3"></i>
                            <h5>Aperçu non disponible</h5>
                            <p>Ce type de fichier ne peut pas être affiché directement.</p>
                            <a href="{{ asset('storage/' . $document->chemin_fichier) }}" 
                               class="btn btn-primary" download>
                                <i class="fas fa-download"></i> Télécharger le fichier
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection