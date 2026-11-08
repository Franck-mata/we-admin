<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#343a40">

    <title>@yield('title', 'Connexion') - {{ config('app.name', 'ISIPA Attendance') }}</title>

    <!-- Assets Vite (Bootstrap 5 + CSS personnalisés) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <div class="auth-box">
        <div class="auth-logo">
            <a href="{{ url('/') }}">
                <b>ISIPA</b> <span>Attendance</span>
            </a>
            <div class="text-muted small mt-1">Gestion de présence et ponctualité</div>
        </div>

        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
            </div>
        @endif

        @yield('content')

        <div class="text-center text-muted small mt-4">
            &copy; {{ date('Y') }} ISIPA Kinshasa - Chaumba. Tous droits réservés.
        </div>
    </div>
</body>
</html>
