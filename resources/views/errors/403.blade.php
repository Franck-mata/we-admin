<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accès non autorisé (403) - WeAdmin</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 1.5rem;
            color: #1e293b;
        }
        .error-card {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.06);
            max-width: 580px;
            width: 100%;
            text-align: center;
            padding: 3rem 2rem;
            border: 1px solid #e2e8f0;
        }
        .error-icon-wrapper {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem auto;
            border-radius: 50%;
            background: #fef2f2;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }
        .btn-home {
            background-color: #1e56a0;
            color: #ffffff;
            border-radius: 12px;
            padding: 0.8rem 2rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s ease-in-out;
            box-shadow: 0 4px 12px rgba(30, 86, 160, 0.25);
        }
        .btn-home:hover {
            background-color: #163e75;
            color: #ffffff;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(30, 86, 160, 0.35);
        }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="error-icon-wrapper">
            <i class="bi bi-shield-x"></i>
        </div>

        <h1 class="h3 fw-bold mb-2">Accès non autorisé</h1>
        <p class="text-muted mb-4">
            {{ $exception->getMessage() ?: "Vous n'avez pas l'autorisation d'accéder à cette page avec votre profil actuel." }}
        </p>

        <div class="d-flex flex-wrap justify-content-center gap-3">
            @auth
                @if(auth()->user()->isTeacher())
                    <a href="{{ route('teacher.dashboard') }}" class="btn-home">
                        <i class="bi bi-speedometer2"></i> Mon tableau de bord
                    </a>
                @elseif(auth()->user()->isCpOrCpa())
                    <a href="{{ route('cp.dashboard') }}" class="btn-home">
                        <i class="bi bi-speedometer2"></i> Mon tableau de bord
                    </a>
                @else
                    <a href="{{ route('student.dashboard') }}" class="btn-home">
                        <i class="bi bi-speedometer2"></i> Mon tableau de bord
                    </a>
                @endif
                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary px-4 py-2" style="border-radius: 12px; min-height: 48px;">
                        <i class="bi bi-box-arrow-right me-1"></i> Se déconnecter
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn-home">
                    <i class="bi bi-box-arrow-in-right"></i> Aller à la connexion
                </a>
            @endauth
        </div>
    </div>
</body>
</html>
