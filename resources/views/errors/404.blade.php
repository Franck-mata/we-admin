<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page non trouvée (404) - WeAdmin</title>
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
            max-width: 600px;
            width: 100%;
            text-align: center;
            padding: 3rem 2rem;
            border: 1px solid #e2e8f0;
        }
        .error-img {
            max-width: 320px;
            width: 100%;
            height: auto;
            margin: 0 auto 2rem auto;
            display: block;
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
        <a href="{{ auth()->check() ? (auth()->user()->isTeacher() ? route('teacher.dashboard') : (auth()->user()->isCpOrCpa() ? route('cp.dashboard') : route('student.dashboard'))) : route('login') }}" class="d-inline-block mb-3">
            <img src="{{ asset('images/logo.png') }}" alt="WeAdmin" style="height: 48px;">
        </a>

        <div>
            <img src="{{ asset('images/404-search.png') }}" alt="404 introuvable" class="error-img">
        </div>

        <h1 class="h3 fw-bold mb-2">Page introuvable</h1>
        <p class="text-muted mb-4 small">
            Oups ! La ressource ou la page que vous recherchez semble introuvable ou n'est plus accessible.
        </p>

        @php
            $destinationUrl = route('login');
            $buttonLabel = "Retour à l'accueil";
            if (auth()->check()) {
                if (auth()->user()->isTeacher()) {
                    $destinationUrl = route('teacher.dashboard');
                    $buttonLabel = "Retour au tableau de bord titulaire";
                } elseif (auth()->user()->isCpOrCpa()) {
                    $destinationUrl = route('cp.dashboard');
                    $buttonLabel = "Retour au tableau de bord CP";
                } else {
                    $destinationUrl = route('student.dashboard');
                    $buttonLabel = "Retour à mon espace étudiant";
                }
            }
        @endphp

        <a href="{{ $destinationUrl }}" class="btn-home">
            <i class="bi bi-arrow-left"></i> {{ $buttonLabel }}
        </a>

        <div class="mt-4 pt-3 border-top text-muted small" style="font-size: 0.8rem;">
            &copy; {{ date('Y') }} WeAdmin &bull; ISIPA Shaumba
        </div>
    </div>
</body>
</html>

