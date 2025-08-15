{{-- resources/views/notifications/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Notifications')

@section('content')
<div class="row mt-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-bell"></i> Mes Notifications</h2>
            <div class="btn-group">
                <form method="POST" action="{{ route('notifications.marquerToutesCommeLues') }}" class="d-inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="fas fa-check-double"></i> Tout marquer comme lu
                    </button>
                </form>
                <form method="POST" action="{{ route('notifications.supprimerToutesLues') }}" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer toutes les notifications lues ?')">
                        <i class="fas fa-trash"></i> Supprimer les lues
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        @if($notifications->count() > 0)
            <div class="card">
                <div class="card-body p-0">
                    @foreach($notifications as $notification)
                        <div class="notification-item d-flex align-items-center p-3 border-bottom {{ !$notification->lu ? 'bg-light' : '' }}">
                            <div class="notification-icon me-3">
                                <i class="{{ $notification->type_icone }}"></i>
                            </div>
                            
                            <div class="notification-content flex-grow-1">
                                <div class="notification-message">
                                    {{ $notification->message }}
                                </div>
                                <div class="notification-meta d-flex align-items-center mt-1">
                                    <small class="text-muted me-3">
                                        <i class="fas fa-clock"></i> {{ $notification->created_at->diffForHumans() }}
                                    </small>
                                    @if(!$notification->lu)
                                        <span class="badge bg-primary">Nouveau</span>
                                    @endif
                                </div>
                            </div>
                            
                            <div class="notification-actions">
                                @if($notification->url)
                                    <a href="{{ $notification->url }}" class="btn btn-sm btn-outline-primary me-2" onclick="marquerCommeLue({{ $notification->id }})">
                                        <i class="fas fa-eye"></i> Voir
                                    </a>
                                @endif
                                
                                @if(!$notification->lu)
                                    <form method="POST" action="{{ route('notifications.marquerCommeLue', $notification) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-success me-2">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                @endif
                                
                                <form method="POST" action="{{ route('notifications.supprimer', $notification) }}" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette notification ?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            
            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $notifications->links('pagination::bootstrap-4') }}

            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                <h4 class="text-muted">Aucune notification</h4>
                <p class="text-muted">Vous n'avez aucune notification pour le moment.</p>
            </div>
        @endif
    </div>
</div>

<script>
function marquerCommeLue(notificationId) {
    fetch(`/notifications/${notificationId}/lue`, {
        method: 'PATCH',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Content-Type': 'application/json',
        }
    });
}
</script>

<style>
.notification-item:hover {
    background-color: #f8f9fa !important;
}

.notification-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    background-color: #e9ecef;
}

.notification-item:not(.bg-light) .notification-icon {
    opacity: 0.7;
}

.notification-message {
    font-weight: 500;
    color: #212529;
}

.notification-item:not(.bg-light) .notification-message {
    font-weight: 400;
    color: #6c757d;
}
</style>
@endsection