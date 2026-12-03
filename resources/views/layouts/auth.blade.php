<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="auth-html">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#194bfb">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="WeAdmin">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

    <title>@yield('title', 'Connexion') - {{ config('app.name', 'WeAdmin') }}</title>

    <!-- Assets Vite (Bootstrap 5 + Styles Gin-Vue-Admin) -->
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
</head>
<body class="p-0 m-0 bg-white auth-body">
    <div class="gva-auth-wrapper">
        <div class="gva-auth-layout">
            <!-- Côté gauche : Formulaire d'authentification -->
            <div class="gva-auth-left">
                <!-- Découpe oblique Gin-Vue-Admin sur grand écran -->
                <div class="gva-oblique"></div>

                <div class="w-100"></div>

                <div class="gva-form-box">
                    <!-- En-tête de marque avec le logo officiel -->
                    <div class="gva-brand-header">
                        <div class="gva-brand-logo">
                            <img src="{{ asset('images/logo.png') }}" alt="Logo WeAdmin" class="gva-logo-img" style="width: 76px; height: 76px; object-fit: contain;">
                        </div>
                        <h1 class="gva-brand-title">WeAdmin</h1>
                        <p class="gva-brand-subtitle">ISIPA Shaumba &bull; Présence & Ponctualité</p>
                    </div>

                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                            <i class="bi bi-check-circle me-1"></i> {{ session('status') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                            <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                            <ul class="mb-0 ps-3 small">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                        </div>
                    @endif

                    <!-- Contenu du formulaire sans barre bleue au dessus -->
                    @yield('content')
                </div>

                <!-- Bas de page sans liens externes -->
                <div class="gva-bottom-info">
                    &copy; {{ date('Y') }} ISIPA Shaumba &bull; WeAdmin. Tous droits réservés.
                </div>
            </div>

            <!-- Côté droit : Illustration bannière Gin-Vue-Admin -->
            <div class="gva-auth-right">
                <img src="{{ asset('images/auth/login_right_banner.jpg') }}" alt="WeAdmin - ISIPA Shaumba" class="gva-right-banner-img">
            </div>
        </div>
    </div>
</body>
</html>
