<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#343a40">

    <title>@yield('title', 'Tableau de bord') - {{ config('app.name', 'ISIPA Attendance') }}</title>

    <!-- Assets Vite (Bootstrap 5 + CSS personnalisés) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <div class="sidebar-backdrop"></div>

    <div class="app-wrapper">
        <!-- Barre de navigation supérieure -->
        <nav class="navbar navbar-expand navbar-light app-navbar px-3">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <button class="btn btn-link nav-link px-2 text-dark" data-widget="pushmenu" role="button" aria-label="Menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                </li>
                <li class="nav-item d-none d-sm-inline-block">
                    <span class="nav-link text-secondary fw-semibold">ISIPA Kinshasa</span>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto align-items-center">
                @auth
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="d-none d-md-inline me-2">{{ Auth::user()->email }}</span>
                            <i class="bi bi-person-circle fs-5"></i>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ url('/profile') }}"><i class="bi bi-person me-2"></i>Mon profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="bi bi-box-arrow-right me-2"></i>Se déconnecter
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                @else
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('login') }}"><i class="bi bi-box-arrow-in-right me-1"></i>Connexion</a>
                    </li>
                @endauth
            </ul>
        </nav>

        <div class="d-flex flex-grow-1">
            <!-- Barre latérale sombre -->
            <aside class="main-sidebar">
                <a href="{{ url('/') }}" class="brand-link">
                    <i class="bi bi-qr-code-scan me-2 text-primary"></i>
                    <span>ISIPA Attendance</span>
                </a>

                <div class="p-3 border-bottom border-secondary d-flex align-items-center">
                    <div class="me-2">
                        <i class="bi bi-person-badge fs-3 text-light"></i>
                    </div>
                    <div class="text-truncate">
                        <div class="fw-semibold text-light small text-truncate">
                            {{ Auth::user()->last_name ?? 'Utilisateur' }} {{ Auth::user()->first_name ?? '' }}
                        </div>
                        <span class="badge bg-secondary small text-uppercase">
                            {{ Auth::user()->role ?? 'Visiteur' }}
                        </span>
                    </div>
                </div>

                <nav class="mt-2">
                    <ul class="sidebar-nav">
                        @yield('sidebar-menu')
                    </ul>
                </nav>
            </aside>

            <!-- Contenu principal -->
            <main class="app-main flex-grow-1 px-3 px-md-4">
                <div class="content-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <h1 class="m-0">@yield('page-title', 'Tableau de bord')</h1>
                        <div>
                            @yield('breadcrumb')
                        </div>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                    </div>
                @endif

                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>

        <!-- Pied de page -->
        <footer class="app-footer text-center text-md-start">
            <div class="d-flex justify-content-between flex-wrap">
                <div>
                    <strong>&copy; {{ date('Y') }} ISIPA Attendance.</strong> Tous droits réservés.
                </div>
                <div class="text-muted small">
                    Kinshasa - Chaumba | Version 1.1
                </div>
            </div>
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
