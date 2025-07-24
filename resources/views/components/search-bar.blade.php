<!-- Composant de barre de recherche pour dashboard -->
<div class="search-component">
    <div class="position-relative">
        <div class="input-group">
            <span class="input-group-text bg-light border-end-0">
                <i class="fas fa-search text-muted"></i>
            </span>
            <input 
                type="text" 
                class="form-control border-start-0 ps-0" 
                id="searchInput"
                placeholder="Rechercher tâches, documents, ressources, membres..."
                autocomplete="off"
                style="box-shadow: none; border-color: #dee2e6;"
            >
        </div>
        
        <!-- Dropdown des suggestions -->
        <div class="dropdown-menu w-100 shadow-lg border-0" id="suggestionsDropdown" style="top: 100%; z-index: 1000;">
            <div class="dropdown-header d-flex align-items-center">
                <i class="fas fa-lightbulb text-warning me-2"></i>
                <span>Suggestions</span>
            </div>
            <div id="suggestionsList">
                <!-- Les suggestions seront chargées ici -->
            </div>
            <div class="dropdown-divider"></div>
            <a class="dropdown-item text-center text-primary fw-bold" href="#" id="viewAllResults">
                <i class="fas fa-search me-2"></i>
                Voir tous les résultats
            </a>
        </div>
    </div>
</div>

<style>
.search-component {
    min-width: 400px;
}

.search-component .input-group {
    border-radius: 25px;
    overflow: hidden;
    border: 1px solid #dee2e6;
    transition: all 0.3s ease;
}

.search-component .input-group:focus-within {
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
    border-color: #80bdff;
}

.search-component .input-group-text {
    border: none;
    background: transparent;
    padding-left: 15px;
}

.search-component .form-control {
    border: none;
    background: transparent;
    padding-right: 15px;
}

.search-component .form-control:focus {
    box-shadow: none;
    border-color: transparent;
}

.search-component .dropdown-menu {
    border-radius: 15px;
    padding: 0;
    margin-top: 5px;
    max-height: 400px;
    overflow-y: auto;
}

.search-component .dropdown-item {
    padding: 12px 20px;
    transition: all 0.2s ease;
    border-bottom: 1px solid #f8f9fa;
}

.search-component .dropdown-item:hover {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    transform: translateX(5px);
}

.search-component .dropdown-item:last-child {
    border-bottom: none;
}

.search-component .dropdown-header {
    padding: 12px 20px;
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    font-size: 0.9rem;
    font-weight: 600;
    color: #495057;
}

.suggestion-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.suggestion-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 12px;
    font-size: 0.8rem;
}

.suggestion-content {
    flex: 1;
}

.suggestion-title {
    font-weight: 600;
    margin-bottom: 2px;
}

.suggestion-meta {
    font-size: 0.8rem;
    color: #6c757d;
}

.suggestion-badge {
    font-size: 0.7rem;
    padding: 2px 8px;
    border-radius: 12px;
}

/* Styles pour les différents types */
.type-tache .suggestion-icon {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
}

.type-document .suggestion-icon {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
}

.type-ressource .suggestion-icon {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
}

.type-membre .suggestion-icon {
    background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
    color: white;
}

/* Animation d'apparition */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.search-component .dropdown-menu.show {
    animation: fadeInUp 0.3s ease;
}

/* Responsive */
@media (max-width: 768px) {
    .search-component {
        min-width: 100%;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const suggestionsDropdown = document.getElementById('suggestionsDropdown');
    const suggestionsList = document.getElementById('suggestionsList');
    const viewAllResults = document.getElementById('viewAllResults');

    let searchTimeout;
    let isDropdownVisible = false;

    // Événement de saisie
    searchInput.addEventListener('input', function() {
        const query = this.value.trim();
        
        clearTimeout(searchTimeout);
        
        if (query.length >= 2) {
            // Délai pour éviter trop de requêtes
            searchTimeout = setTimeout(() => {
                chargerSuggestions(query);
            }, 300);
        } else {
            masquerSuggestions();
        }
    });

    // Gestion du focus et blur
    searchInput.addEventListener('focus', function() {
        const query = this.value.trim();
        if (query.length >= 2 && suggestionsList.children.length > 0) {
            afficherSuggestions();
        }
    });

    // Masquer les suggestions en cliquant ailleurs
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.search-component')) {
            masquerSuggestions();
        }
    });

    // Gestion des touches
    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const query = this.value.trim();
            if (query.length >= 2) {
                window.location.href = `{{ url('recherche') }}?q=${encodeURIComponent(query)}`;
            }
        }
    });

    // Mettre à jour le lien "Voir tous les résultats"
    viewAllResults.addEventListener('click', function(e) {
        e.preventDefault();
        const query = searchInput.value.trim();
        if (query.length >= 2) {
            window.location.href = `{{ route('recherche.index') }}?q=${encodeURIComponent(query)}`;

        }
    });

    function chargerSuggestions(query) {
        // Afficher un loader
        suggestionsList.innerHTML = `
            <div class="dropdown-item text-center">
                <div class="spinner-border spinner-border-sm text-primary" role="status">
                    <span class="visually-hidden">Chargement...</span>
                </div>
                <span class="ms-2">Recherche en cours...</span>
            </div>
        `;
        afficherSuggestions();

        // Vérifier si le token CSRF existe
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (!csrfToken) {
            console.error('Token CSRF manquant');
            suggestionsList.innerHTML = `
                <div class="dropdown-item text-center text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Configuration manquante
                </div>
            `;
            return;
        }

        // Requête AJAX avec gestion d'erreur améliorée
        fetch('{{route('recherche.suggestions')}}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken.getAttribute('content')
            },
            credentials: 'same-origin',
            body: JSON.stringify({ q: query })
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const contentType = response.headers.get('content-type');
            if (!contentType || !contentType.includes('application/json')) {
                throw new Error('La réponse n\'est pas du JSON valide');
            }
            return response.json();
        })
        .then(data => {
            afficherResultatsSuggestions(data, query);
        })
        .catch(error => {
            console.error('Erreur lors de la recherche:', error);
            suggestionsList.innerHTML = `
                <div class="dropdown-item text-center text-danger">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Erreur lors de la recherche
                </div>
            `;
        });
    }

    function afficherResultatsSuggestions(suggestions, query) {
        if (!suggestions || suggestions.length === 0) {
            suggestionsList.innerHTML = `
                <div class="dropdown-item text-center text-muted">
                    <i class="fas fa-search me-2"></i>
                    Aucun résultat trouvé
                </div>
            `;
            return;
        }

        let html = '';
        suggestions.forEach(suggestion => {
            const icon = getTypeIcon(suggestion.type);
            const badge = suggestion.statut ? `<span class="suggestion-badge bg-${getStatusColor(suggestion.statut)} text-white">${suggestion.statut}</span>` : '';
            
            html += `
                <a href="${suggestion.url}" class="dropdown-item type-${suggestion.type}">
                    <div class="suggestion-item">
                        <div class="suggestion-icon">
                            <i class="${icon}"></i>
                        </div>
                        <div class="suggestion-content">
                            <div class="suggestion-title">${highlightText(suggestion.text, query)}</div>
                            <div class="suggestion-meta">${capitalizeFirst(suggestion.type)}</div>
                        </div>
                        ${badge}
                    </div>
                </a>
            `;
        });

        suggestionsList.innerHTML = html;
        afficherSuggestions();
    }

    function getTypeIcon(type) {
        const icons = {
            'tache': 'fas fa-tasks',
            'document': 'fas fa-file-alt',
            'ressource': 'fas fa-cogs',
            'membre': 'fas fa-user'
        };
        return icons[type] || 'fas fa-circle';
    }

    function getStatusColor(statut) {
        const colors = {
            'A faire': 'secondary',
            'En cours': 'warning',
            'En revision': 'info',
            'Final': 'success'
        };
        return colors[statut] || 'secondary';
    }

    function highlightText(text, query) {
        if (!text || !query) return text;
        const regex = new RegExp(`(${escapeRegExp(query)})`, 'gi');
        return text.replace(regex, '<mark>$1</mark>');
    }

    function escapeRegExp(string) {
        return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function capitalizeFirst(str) {
        if (!str) return '';
        return str.charAt(0).toUpperCase() + str.slice(1);
    }

    function afficherSuggestions() {
        suggestionsDropdown.classList.add('show');
        isDropdownVisible = true;
    }

    function masquerSuggestions() {
        suggestionsDropdown.classList.remove('show');
        isDropdownVisible = false;
    }
});
</script>