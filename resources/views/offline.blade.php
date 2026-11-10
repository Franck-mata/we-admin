<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Hors ligne - WeAdmin</title>
    <link rel="icon" type="image/png" href="/images/logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f9;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0;
            padding: 20px;
        }
        .card {
            max-width: 440px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            border: none;
            text-align: center;
            padding: 30px 20px;
        }
        .logo {
            max-width: 80px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="card bg-white">
        <img src="/images/logo.png" alt="WeAdmin Logo" class="logo mx-auto">
        <h4 class="fw-bold mb-2">Vous êtes actuellement hors ligne</h4>
        <p class="text-muted small mb-4">
            <strong>Connexion requise pour valider votre présence.</strong><br>
            L'heure officielle et la validité du QR code dynamique proviennent exclusivement du serveur (RM-10).
        </p>
        <div>
            <button onclick="window.location.reload()" class="btn btn-primary px-4">
                Réessayer la connexion
            </button>
        </div>
    </div>
</body>
</html>

