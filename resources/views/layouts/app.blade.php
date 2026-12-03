<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#343a40">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="WeAdmin">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

    <title>@yield('title', 'Tableau de bord') - {{ config('app.name', 'WeAdmin') }}</title>

    <!-- Assets Vite (Bootstrap 5 + CSS personnalisés) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script>
        // Nettoyage automatique des anciens Service Workers et caches résiduels
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(function(registrations) {
                for (var registration of registrations) {
                    registration.unregister();
                }
            }).catch(function() {});
        }
        if ('caches' in window) {
            caches.keys().then(function(names) {
                for (var name of names) {
                    caches.delete(name);
                }
            }).catch(function() {});
        }
    </script>
    @stack('styles')
</head>
<body>
    @php
        $homeUrl = auth()->check()
            ? (auth()->user()->isTeacher() ? route('teacher.dashboard') : (auth()->user()->isCpOrCpa() ? route('cp.dashboard') : route('student.dashboard')))
            : route('login');
    @endphp

    <div class="sidebar-backdrop"></div>

    <div class="app-wrapper">
        <!-- Barre de navigation supérieure -->
        <nav class="navbar navbar-expand navbar-light app-navbar px-3">
            <ul class="navbar-nav me-auto align-items-center">
                <li class="nav-item">
                    <button class="btn btn-link nav-link px-2 text-dark" id="sidebarToggle" data-widget="pushmenu" role="button" aria-label="Menu">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                </li>
                <li class="nav-item">
                    <a href="{{ $homeUrl }}" class="navbar-brand d-flex align-items-center ms-1 me-3 text-dark text-decoration-none">
                        <img src="{{ asset('images/logo.png') }}" alt="WeAdmin" style="width: 30px; height: 30px; object-fit: contain;" class="me-2">
                        <span class="fw-bold fs-6 d-none d-sm-inline"><span class="text-primary">We</span>Admin</span>
                    </a>
                </li>
                <li class="nav-item d-none d-md-inline-block d-flex align-items-center">
                    @php
                        $navUser = auth()->user();
                        $navAuditoire = $navUser?->auditoire;
                        $navCache = app(\App\Services\WeAdminCacheService::class);
                        $navCourse = $navAuditoire
                            ? $navCache->mainCourseForAuditoire($navAuditoire->id, $navUser?->isTeacher() ?? false)
                            : ((! $navUser || $navUser->isTeacher()) ? $navCache->mainCourseForAuditoire(null, true) : null);
                        $navPromo = $navAuditoire?->code ?? $navCourse?->promotion;
                    @endphp
                    @if($navCourse)
                        <span class="badge bg-light text-dark border me-2">
                            <i class="bi bi-book text-primary me-1"></i> {{ $navCourse->title }}
                        </span>
                    @endif
                    @if($navPromo)
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle d-none d-lg-inline-block">
                            <i class="bi bi-mortarboard me-1"></i> {{ $navPromo }}
                        </span>
                    @endif
                </li>
            </ul>

            <ul class="navbar-nav ms-auto align-items-center">
                @auth
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <span class="d-none d-md-inline me-2 fw-semibold">{{ Auth::user()->full_name }}</span>
                            @if(Auth::user()->avatar_path && file_exists(public_path(Auth::user()->avatar_path)))
                                <img src="{{ asset(Auth::user()->avatar_path) }}" alt="{{ Auth::user()->full_name }}" class="rounded-circle" style="width: 28px; height: 28px; object-fit: cover;">
                            @else
                                <i class="bi bi-person-circle fs-5"></i>
                            @endif
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>Mon profil</a></li>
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

        <div class="d-flex flex-grow-1 app-body-wrapper">
            <!-- Barre latérale sombre -->
            <aside class="main-sidebar">
                <div class="p-3 border-bottom border-secondary d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center text-truncate">
                        <div class="me-2 user-panel-icon">
                            <i class="bi bi-person-badge fs-3 text-light"></i>
                        </div>
                        <div class="text-truncate user-panel-info">
                            <div class="fw-semibold text-light small text-truncate">
                                {{ Auth::user()->last_name ?? 'Utilisateur' }} {{ Auth::user()->first_name ?? '' }}
                            </div>
                            <span class="badge bg-secondary small text-uppercase">
                                {{ Auth::user()->role ?? 'Visiteur' }}
                            </span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-link text-light d-lg-none p-1 ms-2" id="sidebarCloseBtn" aria-label="Fermer le menu">
                        <i class="bi bi-x-lg fs-5"></i>
                    </button>
                </div>

                <nav class="mt-2">
                    <x-sidebar />
                </nav>
            </aside>

            <!-- Contenu principal -->
            <main class="app-main flex-grow-1 px-2 px-sm-3 px-md-4">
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
                    <strong>&copy; {{ date('Y') }} WeAdmin.</strong> Tous droits réservés.
                </div>
                <div class="text-muted small">
                    ISIPA Shaumba - Kinshasa
                </div>
            </div>
        </footer>
    </div>

    @stack('scripts')
</body>
</html>
