<div class="dropdown">
    <button class="btn btn-outline-primary position-relative" type="button" id="notificationDropdown" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="fas fa-bell"></i>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notificationCount" style="display: none; font-size: 0.7rem; min-width: 18px; height: 18px; line-height: 18px; padding: 0;">
            0
        </span>
    </button>
    
    <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="width: 350px; max-height: 400px; overflow-y: auto;">
        <li>
            <div class="dropdown-header d-flex justify-content-between align-items-center">
                <span>Notifications</span>
                <div>
                    <button class="btn btn-sm btn-outline-primary" onclick="marquerToutesCommeLues()" title="Marquer toutes comme lues">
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
            <li>
                <div class="dropdown-item-text text-center text-muted p-3">
                    <i class="fas fa-spinner fa-spin"></i><br>
                    Chargement...
                </div>
            </li>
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
// Gestionnaire unifié des notifications
window.NotificationManager = {
    notificationCount: 0,
    initialized: false,
    
    // Configuration
    config: {
        updateInterval: 30000, // 30 secondes
        maxNotificationsInDropdown: 5,
        maxNotificationsInDashboard: 3
    },
    
    init: function() {
        if (this.initialized) {
            console.log('🔔 Gestionnaire déjà initialisé');
            return;
        }
        
        console.log('🔔 Initialisation du gestionnaire unifié de notifications');
        
        // Vérifier la présence du token CSRF
        if (!this.getCsrfToken()) {
            console.error('❌ Token CSRF introuvable - ajoutez <meta name="csrf-token" content="{{ csrf_token() }}"> dans votre layout');
            return;
        }
        
        this.initialized = true;
        this.chargerNotifications();
        this.demarrerVerificationPeriodique();
        this.configurerEvenements();
    },
    
    getCsrfToken: function() {
        const tokenElement = document.querySelector('meta[name="csrf-token"]');
        return tokenElement ? tokenElement.getAttribute('content') : null;
    },
    
    chargerNotifications: function() {
        console.log('📡 Chargement des notifications...');
        
        const token = this.getCsrfToken();
        if (!token) {
            console.error('❌ Token CSRF non disponible');
            this.afficherErreurDropdown();
            return;
        }
        
        fetch('{{ route('notifications.non-lues') }}', {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(response => {
            console.log('📡 Réponse reçue:', response.status);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            console.log('📊 Données reçues:', data);
            this.mettreAJourBadge(data.count);
            this.mettreAJourDropdown(data.notifications);
            this.mettreAJourDashboard(data.notifications, data.count);
            this.synchroniserCompteurs();
        })
        .catch(error => {
            console.error('❌ Erreur lors du chargement des notifications:', error);
            this.chargerNotificationsAlternative();
        });
    },
    
    chargerNotificationsAlternative: function() {
        console.log('🔄 Tentative de chargement alternatif...');
        
        const token = this.getCsrfToken();
        if (!token) {
            this.afficherErreurDropdown();
            return;
        }
        
        fetch('/notifications/non-lues', {
            method: 'GET',
            headers: {
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            console.log('📊 Données alternatives reçues:', data);
            this.mettreAJourBadge(data.count);
            this.mettreAJourDropdown(data.notifications);
            this.mettreAJourDashboard(data.notifications, data.count);
        })
        .catch(error => {
            console.error('❌ Erreur alternative:', error);
            this.afficherErreurDropdown();
        });
    },
    
    mettreAJourBadge: function(count) {
        console.log('🔔 Mise à jour du badge:', count);
        
        const badge = document.getElementById('notificationCount');
        if (!badge) {
            console.warn('⚠️ Badge dropdown introuvable');
            return;
        }
        
        this.notificationCount = count;
        
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : count.toString();
            badge.style.display = 'inline-block';
            
            // Animation si nouvelles notifications
            if (count > (this.lastCount || 0)) {
                this.animerBadge(badge);
            }
        } else {
            badge.style.display = 'none';
        }
        
        this.lastCount = count;
    },
    
    mettreAJourDropdown: function(notifications) {
        const container = document.getElementById('notificationsList');
        if (!container) {
            console.warn('⚠️ Container dropdown introuvable');
            return;
        }
        
        container.innerHTML = '';
        
        if (notifications && notifications.length > 0) {
            notifications.slice(0, this.config.maxNotificationsInDropdown).forEach(notification => {
                const item = document.createElement('li');
                item.innerHTML = `
                    <div class="dropdown-item-text notification-item p-3 border-bottom ${!notification.lu ? 'bg-light' : ''}">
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
                                ${notification.url ? `<a href="${notification.url}" class="btn btn-sm btn-outline-primary" onclick="NotificationManager.marquerCommeLue(${notification.id})"><i class="fas fa-eye"></i></a>` : ''}
                                ${!notification.lu ? `<button class="btn btn-sm btn-outline-secondary" onclick="NotificationManager.marquerCommeLue(${notification.id})" title="Marquer comme lu"><i class="fas fa-check"></i></button>` : ''}
                            </div>
                        </div>
                    </div>
                `;
                container.appendChild(item);
            });
        } else {
            container.innerHTML = `
                <li>
                    <div class="dropdown-item-text text-center text-muted p-3">
                        <i class="fas fa-bell-slash"></i><br>
                        Aucune nouvelle notification
                    </div>
                </li>
            `;
        }
    },
    
    mettreAJourDashboard: function(notifications, count) {
        // Mettre à jour le badge du dashboard
        const dashboardBadge = document.getElementById('notificationsBadge');
        if (dashboardBadge) {
            if (count > 0) {
                dashboardBadge.textContent = count > 99 ? '99+' : count.toString();
                dashboardBadge.style.display = 'inline-block';
            } else {
                dashboardBadge.style.display = 'none';
            }
        }
        
        // Mettre à jour la section notifications récentes
        const container = document.getElementById('notificationsRecentes');
        if (container && notifications) {
            if (notifications.length > 0) {
                container.innerHTML = notifications.slice(0, this.config.maxNotificationsInDashboard).map(notification => `
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <i class="${this.getNotificationIcon(notification.type)} me-2"></i>
                        ${notification.message}
                        <small class="text-muted ms-2">${this.timeAgo(notification.created_at)}</small>
                        ${notification.url ? `<a href="${notification.url}" class="btn btn-sm btn-outline-primary ms-2" onclick="NotificationManager.marquerCommeLue(${notification.id})">Voir</a>` : ''}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `).join('');
            } else {
                container.innerHTML = '<p class="text-muted mb-0">Aucune nouvelle notification</p>';
            }
        }
    },
    
    synchroniserCompteurs: function() {
        // Synchroniser tous les compteurs
        const dropdownBadge = document.getElementById('notificationCount');
        const dashboardBadge = document.getElementById('notificationsBadge');
        
        if (dropdownBadge && dashboardBadge) {
            const count = this.notificationCount;
            const displayText = count > 99 ? '99+' : count.toString();
            
            if (count > 0) {
                dropdownBadge.textContent = displayText;
                dropdownBadge.style.display = 'inline-block';
                dashboardBadge.textContent = displayText;
                dashboardBadge.style.display = 'inline-block';
            } else {
                dropdownBadge.style.display = 'none';
                dashboardBadge.style.display = 'none';
            }
        }
    },
    
    animerBadge: function(badge) {
        // Animation de pulsation
        badge.style.animation = 'none';
        badge.offsetHeight; // Force reflow
        badge.style.animation = 'badgePulse 1s ease-in-out';
        
        // Animation de l'icône
        const icon = document.querySelector('#notificationDropdown .fa-bell');
        if (icon) {
            icon.style.animation = 'bellShake 0.5s ease-in-out';
            setTimeout(() => {
                icon.style.animation = '';
            }, 500);
        }
    },
    
    afficherErreurDropdown: function() {
        const container = document.getElementById('notificationsList');
        if (container) {
            container.innerHTML = `
                <li>
                    <div class="dropdown-item-text text-center text-danger p-3">
                        <i class="fas fa-exclamation-triangle"></i><br>
                        Erreur de chargement
                        <br>
                        <button class="btn btn-sm btn-outline-danger mt-2" onclick="NotificationManager.chargerNotifications()">
                            <i class="fas fa-redo"></i> Réessayer
                        </button>
                    </div>
                </li>
            `;
        }
    },
    
    demarrerVerificationPeriodique: function() {
        setInterval(() => {
            this.chargerNotifications();
        }, this.config.updateInterval);
    },
    
    configurerEvenements: function() {
        // Recharger quand le dropdown s'ouvre
        const dropdownButton = document.getElementById('notificationDropdown');
        if (dropdownButton) {
            dropdownButton.addEventListener('show.bs.dropdown', () => {
                this.chargerNotifications();
            });
        }
        
        // Recharger quand la page redevient visible
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                this.chargerNotifications();
            }
        });
    },
    
    marquerCommeLue: function(notificationId) {
        const token = this.getCsrfToken();
        if (!token) {
            console.error('❌ Token CSRF non disponible pour marquer comme lu');
            return;
        }
        
        fetch(`/notifications/${notificationId}/lue`, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': token,
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                setTimeout(() => {
                    this.chargerNotifications();
                }, 500);
            }
        })
        .catch(error => {
            console.error('❌ Erreur lors du marquage comme lu:', error);
        });
    },
    
    marquerToutesCommeLues: function() {
        const token = this.getCsrfToken();
        if (!token) {
            console.error('❌ Token CSRF non disponible pour marquer toutes comme lues');
            return;
        }
        
        fetch('/notifications/toutes-lues', {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': token,
                'Content-Type': 'application/json',
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                setTimeout(() => {
                    this.chargerNotifications();
                }, 500);
            }
        })
        .catch(error => {
            console.error('❌ Erreur lors du marquage de toutes les notifications:', error);
        });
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

// Fonctions globales pour la compatibilité
function chargerNotifications() {
    if (window.NotificationManager) {
        window.NotificationManager.chargerNotifications();
    }
}

function marquerCommeLue(notificationId) {
    if (window.NotificationManager) {
        window.NotificationManager.marquerCommeLue(notificationId);
    }
}

function marquerToutesCommeLues() {
    if (window.NotificationManager) {
        window.NotificationManager.marquerToutesCommeLues();
    }
}

// Initialisation automatique
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 DOM chargé, initialisation du gestionnaire unifié...');
    
    // Petit délai pour s'assurer que tout est bien chargé
    setTimeout(() => {
        if (window.NotificationManager) {
            window.NotificationManager.init();
        }
    }, 100);
});

// Compatibilité avec l'ancien système
window.notificationManager = window.NotificationManager;
</script>

<style>
/* Styles pour les badges de notification */
#notificationCount, #notificationsBadge {
    font-size: 0.7rem !important;
    min-width: 18px !important;
    height: 18px !important;
    line-height: 18px !important;
    padding: 0 !important;
    border-radius: 50% !important;
    font-weight: 700 !important;
    color: white !important;
    background-color: #dc3545 !important;
    border: 2px solid white !important;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    z-index: 10 !important;
}

/* Animations */
@keyframes badgePulse {
    0% { 
        transform: scale(1); 
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7);
    }
    50% { 
        transform: scale(1.2); 
        box-shadow: 0 0 0 5px rgba(220, 53, 69, 0.3);
    }
    100% { 
        transform: scale(1); 
        box-shadow: 0 0 0 0 rgba(220, 53, 69, 0);
    }
}

@keyframes bellShake {
    0%, 100% { transform: rotate(0deg); }
    25% { transform: rotate(-15deg); }
    75% { transform: rotate(15deg); }
}

/* Style pour le bouton notification */
#notificationDropdown {
    position: relative;
    padding: 0.5rem 0.75rem;
}

#notificationDropdown:hover .fa-bell {
    color: #0d6efd;
    transform: scale(1.1);
    transition: all 0.2s ease;
}

/* Style pour les items du dropdown */
.notification-item:hover {
    background-color: #f8f9fa !important;
    cursor: pointer;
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
    border-left: 3px solid #007bff !important;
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
        width: 280px !important;
    }
    
    #notificationCount, #notificationsBadge {
        font-size: 0.6rem !important;
        min-width: 16px !important;
        height: 16px !important;
        line-height: 16px !important;
    }
}
</style>