{{-- resources/views/components/notification-dropdown.blade.php --}}
<div class="dropdown">
    <button class="btn btn-outline-primary position-relative" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-bell"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationCount" style="display: none;">
            0
        </span>
    </button>
    
    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="width: 350px; max-height: 400px; overflow-y: auto;">
        <li>
            <div class="dropdown-header d-flex justify-content-between align-items-center">
                <span>Notifications</span>
                <div>
                    <button class="btn btn-sm btn-outline-primary" onclick="notificationDropdownManager.marquerToutesCommeLues()" title="Marquer toutes comme lues">
                        <i class="fas fa-check-double"></i>
                    </button>
                    <a href="{{ route('notifications.index') }}" class="btn btn-sm btn-outline-secondary" title="Voir toutes les notifications">
                        <i class="fas fa-eye"></i>
                    </a>
                </div>
            </div>
        </li>
        <li><hr class="dropdown-divider"></li>
        
        <div id="notificationsList">
            <!-- Les notifications seront chargées ici par JavaScript -->
        </div>
        
        <li><hr class="dropdown-divider"></li>
        <li>
            <a class="dropdown-item text-center" href="{{ route('notifications.index') }}">
                <i class="fas fa-eye"></i> Voir toutes les notifications
            </a>
        </li>
    </ul>
</div>

<script>
let notificationDropdownManager = {
    notificationCheckInterval: null,
    lastNotificationCount: 0,
    
    init: function() {
        this.chargerNotifications();
        this.demarrerVerificationPeriodique();
        this.configurerEvenements();
        this.configurerSynchronisation();
    },
    
    chargerNotifications: function() {
        fetch('/api/notifications/non-lues', {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            this.mettreAJourDropdown(data);
            this.synchroniserAvecDashboard(data);
        })
        .catch(error => {
            console.error('Erreur lors du chargement des notifications:', error);
        });
    },
    
    mettreAJourDropdown: function(data) {
        const count = data.count;
        const notifications = data.notifications;
        
        // Mettre à jour le compteur avec animation
        const countBadge = document.getElementById('notificationCount');
        const currentCount = parseInt(countBadge.textContent) || 0;
        
        if (count > 0) {
            countBadge.textContent = count > 99 ? '99+' : count;
            countBadge.style.display = 'block';
            
            // Animation si nouvelles notifications
            if (count > currentCount) {
                countBadge.classList.add('notification-pulse');
                setTimeout(() => {
                    countBadge.classList.remove('notification-pulse');
                }, 1000);
                
                // Notification sonore ou visuelle pour nouvelles notifications
                this.notifierNouvellesNotifications(count - currentCount);
            }
        } else {
            countBadge.style.display = 'none';
        }
        
        this.lastNotificationCount = count;
        
        // Mettre à jour la liste
        const notificationsList = document.getElementById('notificationsList');
        notificationsList.innerHTML = '';
        
        if (notifications.length > 0) {
            notifications.slice(0, 5).forEach(notification => {
                const notificationItem = document.createElement('li');
                notificationItem.innerHTML = `
                    <div class="dropdown-item-text notification-item p-3 border-bottom ${notification.read_at ? '' : 'bg-light'}">
                        <div class="d-flex align-items-start">
                            <div class="me-3">
                                <i class="${this.getNotificationIcon(notification.type)}"></i>
                            </div>
                            <div class="flex-grow-1">
                                <div class="notification-message small">${notification.message}</div>
                                <div class="notification-time text-muted" style="font-size: 0.75rem;">
                                    ${this.timeAgo(notification.created_at)}
                                </div>
                            </div>
                            <div class="ms-2">
                                ${notification.url ? `<a href="${notification.url}" class="btn btn-sm btn-outline-primary" onclick="notificationDropdownManager.marquerCommeLue(${notification.id})"><i class="fas fa-eye"></i></a>` : ''}
                                <button class="btn btn-sm btn-outline-secondary" onclick="notificationDropdownManager.marquerCommeLue(${notification.id})" title="Marquer comme lu">
                                    <i class="fas fa-check"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
                notificationsList.appendChild(notificationItem);
            });
        } else {
            notificationsList.innerHTML = `
                <li>
                    <div class="dropdown-item-text text-center text-muted p-3">
                        <i class="fas fa-bell-slash"></i><br>
                        Aucune nouvelle notification
                    </div>
                </li>
            `;
        }
    },
    
    synchroniserAvecDashboard: function(data) {
        // Déclencher un événement personnalisé pour synchroniser avec le dashboard
        const event = new CustomEvent('notificationsUpdated', {
            detail: { 
                count: data.count, 
                notifications: data.notifications,
                timestamp: new Date().toISOString()
            }
        });
        document.dispatchEvent(event);
        
        // Mettre à jour directement le badge du dashboard si disponible
        const dashboardBadge = document.getElementById('notificationsBadge');
        if (dashboardBadge) {
            if (data.count > 0) {
                dashboardBadge.textContent = data.count > 99 ? '99+' : data.count;
                dashboardBadge.style.display = 'inline-block';
            } else {
                dashboardBadge.style.display = 'none';
            }
        }
    },
    
    configurerSynchronisation: function() {
        // Écouter les événements de synchronisation depuis le dashboard
        document.addEventListener('dashboardNotificationsRequest', () => {
            this.chargerNotifications();
        });
        
        // Synchroniser quand le dropdown est ouvert
        document.getElementById('notificationDropdown').addEventListener('show.bs.dropdown', () => {
            this.chargerNotifications();
        });
    },
    
    demarrerVerificationPeriodique: function() {
        // Vérifier les nouvelles notifications toutes les 30 secondes
        this.notificationCheckInterval = setInterval(() => {
            this.chargerNotifications();
        }, 30000);
    },
    
    configurerEvenements: function() {
        // Écouter les événements de fermeture de la page
        window.addEventListener('beforeunload', () => {
            if (this.notificationCheckInterval) {
                clearInterval(this.notificationCheckInterval);
            }
        });
        
        // Écouter les changements de focus de la page
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                // Recharger les notifications quand la page redevient visible
                this.chargerNotifications();
            }
        });
    },
    
    notifierNouvellesNotifications: function(count) {
        // Notification visuelle discrète
        const notification = document.createElement('div');
        notification.className = 'alert alert-info position-fixed';
        notification.style.cssText = `
            top: 20px;
            right: 20px;
            z-index: 9999;
            width: 300px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #0dcaf0;
        `;
        notification.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-bell me-2"></i>
                <span>Vous avez ${count} nouvelle${count > 1 ? 's' : ''} notification${count > 1 ? 's' : ''}</span>
                <button type="button" class="btn-close ms-auto" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Supprimer automatiquement après 5 secondes
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    },
    
    marquerCommeLue: function(notificationId) {
        fetch(`/notifications/${notificationId}/lue`, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Recharger les notifications
                this.chargerNotifications();
                
                // Déclencher un événement pour synchroniser avec le dashboard
                const event = new CustomEvent('notificationMarkedAsRead', {
                    detail: { notificationId: notificationId }
                });
                document.dispatchEvent(event);
            }
        })
        .catch(error => {
            console.error('Erreur lors du marquage comme lu:', error);
        });
    },
    
    marquerToutesCommeLues: function() {
        fetch('/notifications/marquer-toutes-lues', {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Recharger les notifications
                this.chargerNotifications();
                
                // Déclencher un événement pour synchroniser avec le dashboard
                const event = new CustomEvent('allNotificationsMarkedAsRead');
                document.dispatchEvent(event);
                
                // Afficher un message de succès
                this.afficherMessageSucces('Toutes les notifications ont été marquées comme lues');
            }
        })
        .catch(error => {
            console.error('Erreur lors du marquage de toutes les notifications:', error);
        });
    },
    
    afficherMessageSucces: function(message) {
        const toast = document.createElement('div');
        toast.className = 'toast position-fixed';
        toast.style.cssText = `
            top: 20px;
            right: 20px;
            z-index: 9999;
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            border-radius: 0.375rem;
            padding: 0.75rem 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        `;
        toast.innerHTML = `
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle me-2"></i>
                <span>${message}</span>
            </div>
        `;
        
        document.body.appendChild(toast);
        
        // Supprimer automatiquement après 3 secondes
        setTimeout(() => {
            if (toast.parentElement) {
                toast.remove();
            }
        }, 3000);
    },
    
    getNotificationIcon: function(type) {
        const icons = {
            'tache_assignee': 'fas fa-user-check text-success',
            'tache_en_revision': 'fas fa-eye text-warning',
            'tache_validee': 'fas fa-check-circle text-success',
            'tache_refusee': 'fas fa-times-circle text-danger',
            'document_ajoute': 'fas fa-file text-info',
            'equipe_ajoutee': 'fas fa-users text-primary',
            'equipe_retiree': 'fas fa-user-minus text-secondary',
            'ressource_demandee': 'fas fa-box text-warning',
            'ressource_reponse': 'fas fa-reply text-info',
            'commentaire_ajoute': 'fas fa-comment text-primary',
        };
        return icons[type] || 'fas fa-bell text-secondary';
    },
    
    timeAgo: function(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diffInSeconds = Math.floor((now - date) / 1000);
        
        if (diffInSeconds < 60) {
            return 'À l\'instant';
        } else if (diffInSeconds < 3600) {
            const minutes = Math.floor(diffInSeconds / 60);
            return `Il y a ${minutes} min`;
        } else if (diffInSeconds < 86400) {
            const hours = Math.floor(diffInSeconds / 3600);
            return `Il y a ${hours}h`;
        } else {
            const days = Math.floor(diffInSeconds / 86400);
            return `Il y a ${days}j`;
        }
    }
};

// Initialiser le dropdown manager quand le DOM est chargé
document.addEventListener('DOMContentLoaded', function() {
    notificationDropdownManager.init();
});

// Fonctions globales pour la compatibilité
function chargerNotifications() {
    notificationDropdownManager.chargerNotifications();
}

function marquerCommeLue(notificationId) {
    notificationDropdownManager.marquerCommeLue(notificationId);
}

function marquerToutesCommeLues() {
    notificationDropdownManager.marquerToutesCommeLues();
}
</script>

<style>
.notification-pulse {
    animation: pulse 1s ease-in-out;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.2); }
    100% { transform: scale(1); }
}

.notification-item:hover {
    background-color: #f8f9fa !important;
}

.notification-item .btn {
    opacity: 0.7;
    transition: opacity 0.2s;
}

.notification-item:hover .btn {
    opacity: 1;
}

.bg-light {
    background-color: #f8f9fa !important;
    border-left: 3px solid #007bff;
}

.dropdown-menu {
    border: 1px solid #dee2e6;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
}

.dropdown-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
    padding: 0.75rem 1rem;
    font-weight: 600;
}

.notification-message {
    line-height: 1.3;
    word-wrap: break-word;
}

.notification-time {
    font-style: italic;
}

/* Responsive */
@media (max-width: 768px) {
    .dropdown-menu {
        width: 300px !important;
    }
    
    .notification-item {
        padding: 0.5rem !important;
    }
    
    .notification-item .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.8rem;
    }
}
</style>