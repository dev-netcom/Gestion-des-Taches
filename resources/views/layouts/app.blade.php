<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Système de gestion des tâches professionnel">
    <meta name="author" content="Votre équipe de développement">

    <title>@yield('title', 'Gestion des Tâches') | TaskManager </title>

    <!-- Preload critical resources -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <!-- Google Fonts - Inter pour la modernité -->
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet"
        integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">

    <!-- Font Awesome Pro -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"
        integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw=="
        crossorigin="anonymous">

    <!-- Animate.css pour les animations -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

    <style>
        /* ==========================================================================
           VARIABLES CSS PROFESSIONNELLES
           ========================================================================== */
        :root {
            /* Palette de couleurs moderne et professionnelle */
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --primary-color: #667eea;
            --primary-dark: #5a67d8;
            --secondary-color: #764ba2;
            --accent-color: #f093fb;

            /* Couleurs sémantiques */
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --error-color: #ef4444;
            --info-color: #3b82f6;

            /* Couleurs neutres */
            --gray-50: #f9fafb;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-300: #d1d5db;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-600: #4b5563;
            --gray-700: #374151;
            --gray-800: #1f2937;
            --gray-900: #111827;

            /* Typographie */
            --font-family-primary: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            --font-family-mono: 'JetBrains Mono', 'Monaco', 'Consolas', monospace;

            /* Espacement */
            --spacing-xs: 0.25rem;
            --spacing-sm: 0.5rem;
            --spacing-md: 1rem;
            --spacing-lg: 1.5rem;
            --spacing-xl: 2rem;
            --spacing-2xl: 3rem;

            /* Ombres */
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);

            /* Bordures */
            --border-radius-sm: 0.375rem;
            --border-radius-md: 0.5rem;
            --border-radius-lg: 0.75rem;
            --border-radius-xl: 1rem;

            /* Transitions */
            --transition-fast: 150ms ease-in-out;
            --transition-normal: 250ms ease-in-out;
            --transition-slow: 350ms ease-in-out;
        }

        /* ==========================================================================
           STYLES DE BASE
           ========================================================================== */
        * {
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            font-size: 16px;
        }

        body {
            font-family: var(--font-family-primary);
            font-weight: 400;
            line-height: 1.6;
            color: var(--gray-800);
            background: linear-gradient(135deg, var(--gray-50) 0%, var(--gray-100) 100%);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        /* ==========================================================================
           NAVIGATION MODERNE
           ========================================================================== */
        .navbar {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--gray-200);
            box-shadow: var(--shadow-sm);
            transition: var(--transition-normal);
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
            color: var(--primary-color) !important;
            text-decoration: none;
            transition: var(--transition-fast);
        }

        .navbar-brand:hover {
            color: var(--primary-dark) !important;
            transform: translateY(-1px);
        }

        .navbar-brand i {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-right: var(--spacing-sm);
        }

        .navbar-nav .nav-link {
            color: var(--gray-700) !important;
            font-weight: 500;
            padding: var(--spacing-sm) var(--spacing-md) !important;
            border-radius: var(--border-radius-md);
            transition: var(--transition-fast);
            position: relative;
        }

        .navbar-nav .nav-link:hover {
            color: var(--primary-color) !important;
            background-color: var(--gray-100);
            transform: translateY(-1px);
        }

        .dropdown-menu {
            border: none;
            box-shadow: var(--shadow-xl);
            border-radius: var(--border-radius-lg);
            padding: var(--spacing-sm);
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            animation: fadeInUp 0.3s ease-out;
        }

        .dropdown-item {
            border-radius: var(--border-radius-md);
            padding: var(--spacing-sm) var(--spacing-md);
            font-weight: 500;
            transition: var(--transition-fast);
            color: var(--gray-700);
        }

        .dropdown-item:hover {
            background: var(--primary-gradient);
            color: white !important;
            transform: translateX(4px);
        }

        .dropdown-item i {
            width: 20px;
            margin-right: var(--spacing-sm);
        }

        /* ==========================================================================
           CARDS MODERNES ET ÉLÉGANTES
           ========================================================================== */
        .card {
            border: none;
            border-radius: var(--border-radius-xl);
            box-shadow: var(--shadow-md);
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            transition: var(--transition-normal);
            overflow: hidden;
        }

        .card:hover {
            box-shadow: var(--shadow-xl);
            transform: translateY(-2px);
        }

        .card-header {
            background: var(--primary-gradient);
            color: white;
            border-bottom: none;
            padding: var(--spacing-lg);
            font-weight: 600;
            font-size: 1.1rem;
        }

        .card-header h4,
        .card-header h5,
        .card-header h6 {
            margin: 0;
            color: white;
        }

        .card-body {
            padding: var(--spacing-xl);
        }

        .card-footer {
            background: var(--gray-50);
            border-top: 1px solid var(--gray-200);
            padding: var(--spacing-lg);
        }

        /* ==========================================================================
           BOUTONS PROFESSIONNELS
           ========================================================================== */
        .btn {
            font-weight: 500;
            border-radius: var(--border-radius-md);
            padding: var(--spacing-sm) var(--spacing-lg);
            transition: var(--transition-fast);
            border: none;
            position: relative;
            overflow: hidden;
        }

        .btn-primary {
            background: var(--primary-gradient);
            color: white;
            box-shadow: var(--shadow-md);
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--secondary-color) 100%);
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success-color) 0%, #059669 100%);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, var(--warning-color) 0%, #d97706 100%);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, var(--error-color) 0%, #dc2626 100%);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, var(--gray-600) 0%, var(--gray-700) 100%);
            color: white;
        }

        .btn-outline-primary {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background: transparent;
        }

        .btn-outline-primary:hover {
            background: var(--primary-gradient);
            color: white;
            transform: translateY(-2px);
        }

        /* Effet ripple sur les boutons */
        .btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.3s, height 0.3s;
        }

        .btn:active::before {
            width: 300px;
            height: 300px;
        }

        /* ==========================================================================
           FORMULAIRES ÉLÉGANTS
           ========================================================================== */
        .form-control,
        .form-select {
            border: 2px solid var(--gray-200);
            border-radius: var(--border-radius-md);
            padding: var(--spacing-sm) var(--spacing-md);
            font-weight: 500;
            transition: var(--transition-fast);
            background: rgba(255, 255, 255, 0.9);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .form-label {
            font-weight: 600;
            color: var(--gray-700);
            margin-bottom: var(--spacing-sm);
        }

        .invalid-feedback {
            font-weight: 500;
            color: var(--error-color);
        }

        .form-text {
            color: var(--gray-500);
            font-size: 0.875rem;
        }

        /* ==========================================================================
           ALERTES MODERNES
           ========================================================================== */
        .alert {
            border: none;
            border-radius: var(--border-radius-lg);
            padding: var(--spacing-lg);
            font-weight: 500;
            border-left: 4px solid;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            animation: slideInRight 0.3s ease-out;
        }

        .alert-success {
            border-left-color: var(--success-color);
            color: var(--success-color);
        }

        .alert-danger {
            border-left-color: var(--error-color);
            color: var(--error-color);
        }

        .alert-warning {
            border-left-color: var(--warning-color);
            color: var(--warning-color);
        }

        .alert-info {
            border-left-color: var(--info-color);
            color: var(--info-color);
        }

        /* ==========================================================================
           BADGES ET STATUTS
           ========================================================================== */
        .badge {
            font-weight: 600;
            padding: var(--spacing-xs) var(--spacing-sm);
            border-radius: var(--border-radius-sm);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .task-status {
            font-size: 0.85rem;
            padding: var(--spacing-xs) var(--spacing-md);
            border-radius: var(--border-radius-xl);
            font-weight: 600;
            text-transform: capitalize;
            letter-spacing: 0.3px;
        }

        /* ==========================================================================
           ANIMATIONS PROFESSIONNELLES
           ========================================================================== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }
        }

        /* Animation d'entrée pour les cartes */
        .card {
            animation: fadeInUp 0.6s ease-out;
        }

        /* ==========================================================================
           UTILITAIRES AVANCÉS
           ========================================================================== */
        .glass-effect {
            background: rgba(255, 255, 255, 0.25);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.18);
        }

        .gradient-text {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .hover-lift {
            transition: var(--transition-normal);
        }

        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }

        /* ==========================================================================
           RESPONSIVE DESIGN
           ========================================================================== */
        @media (max-width: 768px) {
            .card-body {
                padding: var(--spacing-lg);
            }

            .btn {
                padding: var(--spacing-sm) var(--spacing-md);
                font-size: 0.9rem;
            }

            .navbar-brand {
                font-size: 1.25rem;
            }
        }

        /* ==========================================================================
           DARK MODE SUPPORT
           ========================================================================== */
        [data-bs-theme="dark"] {
            --gray-50: #1f2937;
            --gray-100: #374151;
            --gray-200: #4b5563;

            body {
                background: linear-gradient(135deg, #1f2937 0%, #111827 100%);
                color: #f9fafb;
            }

            .navbar {
                background: rgba(31, 41, 55, 0.95) !important;
                border-bottom-color: #374151;
            }

            .card {
                background: rgba(31, 41, 55, 0.9);
                color: #f9fafb;
            }
        }

        /* ==========================================================================
           LOADING STATES
           ========================================================================== */
        .loading {
            opacity: 0.7;
            pointer-events: none;
            position: relative;
        }

        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid var(--primary-color);
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* ==========================================================================
           PRINT STYLES
           ========================================================================== */
        @media print {

            .navbar,
            .btn,
            .dropdown {
                display: none !important;
            }

            .card {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            body {
                background: white !important;
                color: black !important;
            }
        }
    </style>
</head>

<body>
    <!-- Navigation professionnelle -->
    <nav class="navbar navbar-expand-lg">
        <div class="container-fluid">
            <a class="navbar-brand animate__animated animate__fadeInLeft" href="{{ route('dashboard') }}">
                <i class="fas fa-tasks"></i>
                TaskManager
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <div class="navbar-nav ms-auto">
                    @auth
                        <!-- Indicateur de statut en ligne -->
                        <div class="nav-item d-flex align-items-center me-3">
                            <div class="d-flex align-items-center">
                                <div class="bg-success rounded-circle me-2"
                                    style="width: 8px; height: 8px; animation: pulse 2s infinite;"></div>
                                <small class="text-muted">En ligne</small>
                            </div>
                        </div>

                        <div class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="navbarDropdown"
                                role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2"
                                    style="width: 32px; height: 32px;">
                                    <i class="fas fa-user text-white" style="font-size: 0.8rem;"></i>
                                </div>
                                {{ Auth::user()->nom }}
                            </a>
                            {{-- Modification de la section dropdown de navigation dans app.blade.php --}}

                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <h6 class="dropdown-header">
                                        <i class="fas fa-user-circle"></i> Mon compte
                                    </h6>
                                </li>
                                <li><a class="dropdown-item" href="{{ route('dashboard') }}">
                                        <i class="fas fa-tachometer-alt"></i> Dashboard
                                    </a></li>

                                {{-- Lien Dashboard Admin (visible uniquement pour les admins) --}}
                                @if(Auth::user()->isAdmin())
                                    <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">
                                            <i class="fas fa-user-shield"></i> Dashboard Admin
                                        </a></li>
                                @endif

                                <li><a class="dropdown-item" href="{{ route('index') }}">
                                        <i class="fas fa-user-circle"></i> Mon Profil
                                    </a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <h6 class="dropdown-header">
                                        <i class="fas fa-tasks"></i> Tâches
                                    </h6>
                                </li>
                                <li><a class="dropdown-item" href="{{ route('taches.create') }}">
                                        <i class="fas fa-plus"></i> Nouvelle Tâche
                                    </a></li>
                                <li><a class="dropdown-item" href="{{ route('notifications.index') }}">
                                        <i class="fas fa-bell"></i> Notifications
                                        <span class="badge bg-danger ms-2">3</span>
                                    </a></li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger">
                                            <i class="fas fa-sign-out-alt"></i> Déconnexion
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    @else
                        <a class="nav-link" href="{{ route('show') }}">
                            <i class="fas fa-sign-in-alt"></i> Connexion
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Contenu principal avec système d'alertes avancé -->
    <main class="container-fluid py-4">
        <!-- Alerts avec animations -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show animate__animated animate__slideInRight"
                role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-3 fs-5"></i>
                    <div>
                        <strong>Succès!</strong>
                        <div>{{ session('success') }}</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show animate__animated animate__slideInRight"
                role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle me-3 fs-5"></i>
                    <div>
                        <strong>Erreur!</strong>
                        <div>{{ session('error') }}</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show animate__animated animate__slideInRight"
                role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-exclamation-circle me-3 fs-5"></i>
                    <div>
                        <strong>Attention!</strong>
                        <div>{{ session('warning') }}</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('info'))
            <div class="alert alert-info alert-dismissible fade show animate__animated animate__slideInRight" role="alert">
                <div class="d-flex align-items-center">
                    <i class="fas fa-info-circle me-3 fs-5"></i>
                    <div>
                        <strong>Information</strong>
                        <div>{{ session('info') }}</div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Zone de contenu principal -->
        <div class="animate__animated animate__fadeIn">
            @yield('content')
        </div>
    </main>

    <!-- Footer professionnel (optionnel) -->
    <footer class="bg-white border-top mt-5 py-4">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="d-flex align-items-center text-muted">
                        <i class="fas fa-code me-2"></i>
                        <span>TaskManager © {{ date('Y') }}</span>
                    </div>
                </div>
                <div class="col-md-6 text-end">
                    <div class="text-muted">
                        <i class="fas fa-code me-2"></i>
                        Développé par U.D NetCom
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL"
        crossorigin="anonymous"></script>

    <!-- Script d'amélioration UX -->
    <script>
        // Auto-dismiss des alertes après 5 secondes
        document.addEventListener('DOMContentLoaded', function () {
            const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });

            // Effet ripple sur les boutons
            document.querySelectorAll('.btn').forEach(button => {
                button.addEventListener('click', function (e) {
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;

                    ripple.style.width = ripple.style.height = size + 'px';
                    ripple.style.left = x + 'px';
                    ripple.style.top = y + 'px';
                    ripple.classList.add('ripple');

                    this.appendChild(ripple);

                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });
        });

        // Gestion du thème sombre
        function toggleTheme() {
            const html = document.documentElement;
            const currentTheme = html.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
        }

        // Restaurer le thème sauvegardé
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme) {
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        }
    </script>

    @yield('scripts')
</body>

</html>