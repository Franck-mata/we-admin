#!/usr/bin/env bash
# Script de build et préparation de release pour InfinityFree
# Spécification : PLAN_ISIPA_ATTENDANCE.md - Section 13 et 14

set -e

echo "=== Compilation des assets frontend avec Vite ==="
npm run build

echo "=== Préparation du dossier de release ==="
RELEASE_DIR="release"
HTDOCS_DIR="$RELEASE_DIR/htdocs"
CORE_DIR="$HTDOCS_DIR/core"

rm -rf "$RELEASE_DIR"
mkdir -p "$HTDOCS_DIR"
mkdir -p "$CORE_DIR"
mkdir -p "$HTDOCS_DIR/uploads/avatars"

echo "=== Copie des fichiers publics vers htdocs racine ==="
cp -r public/* "$HTDOCS_DIR/"

# Les bibliothèques JS locales (Chart.js, html5-qrcode, qrcode) sont indispensables
# aux tableaux de bord et au scanner. On les copie explicitement.
if [ -d public/vendor ]; then
    cp -r public/vendor "$HTDOCS_DIR/"
fi

cat << 'EOF' > "$HTDOCS_DIR/index.php"
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Chemins adaptés pour l'organisation InfinityFree (cœur dans /core/)
if (file_exists($maintenance = __DIR__.'/core/storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/core/vendor/autoload.php';

$app = require_once __DIR__.'/core/bootstrap/app.php';

$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
EOF

# IMPORTANT : PAS de redirection HTTP->HTTPS ici.
# La redirection HTTPS est gérée par le panneau de contrôle InfinityFree (SSL > Force HTTPS)
# et par Laravel (URL::forceScheme) pour la génération de liens.
# Mettre une redirection ici provoque ERR_TOO_MANY_REDIRECTS à cause du reverse-proxy.
cat << 'EOF' > "$HTDOCS_DIR/.htaccess"
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Handle X-XSRF-Token Header
    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    # Redirect Trailing Slashes If Not A Folder...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller (Laravel)...
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
EOF

echo "=== Copie du cœur Laravel vers core/ ==="
for folder in app bootstrap config database resources routes storage vendor; do
    if [ -d "$folder" ]; then
        cp -r "$folder" "$CORE_DIR/"
    fi
done
cp artisan "$CORE_DIR/"

cat << 'EOF' > "$CORE_DIR/.htaccess"
# Interdiction totale d'accès web au cœur de l'application
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order deny,allow
    Deny from all
</IfModule>
EOF

# Ecriture sans BOM (cat n'en ajoute pas) : un BOM en tête de .htaccess provoque une erreur 500 Apache.

# Ne jamais livrer les caches compilés localement : ils référencent des paquets
# de développement absents en production et provoquent une erreur 500.
find "$CORE_DIR/bootstrap/cache" -maxdepth 1 -type f -name "*.php" -delete

rm -rf "$CORE_DIR/storage/framework/cache/data/*"
rm -rf "$CORE_DIR/storage/framework/views/*"
rm -rf "$CORE_DIR/storage/logs/*"

cp database/schema-mysql.sql "$RELEASE_DIR/schema-mysql.sql"
cp .env.example "$RELEASE_DIR/.env.production"

echo "=== Release générée avec succès dans $RELEASE_DIR/ ==="
echo "1. Importez $RELEASE_DIR/schema-mysql.sql dans phpMyAdmin."
echo "2. Remplissez $RELEASE_DIR/.env.production, renommez-le en .env et placez-le dans htdocs/core/."
echo "3. Téléversez le contenu de $RELEASE_DIR/htdocs/ directement dans le répertoire htdocs/ de votre hébergement."

