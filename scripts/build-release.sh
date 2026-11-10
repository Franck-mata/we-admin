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

$app->handleRequest(Request::capture());
EOF

cat << 'EOF' > "$HTDOCS_DIR/.htaccess"
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Forcer HTTPS si supporté
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    # Interdire l'accès aux fichiers cachés
    RewriteRule (^|/)\.(?!well-known) - [F]

    # Redirection vers index.php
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

rm -rf "$CORE_DIR/storage/framework/cache/data/*"
rm -rf "$CORE_DIR/storage/framework/views/*"
rm -rf "$CORE_DIR/storage/logs/*"

cp database/schema-mysql.sql "$RELEASE_DIR/schema-mysql.sql"
cp .env.example "$RELEASE_DIR/.env.production"

echo "=== Release générée avec succès dans $RELEASE_DIR/ ==="
echo "1. Importez $RELEASE_DIR/schema-mysql.sql dans phpMyAdmin."
echo "2. Remplissez $RELEASE_DIR/.env.production, renommez-le en .env et placez-le dans htdocs/core/."
echo "3. Téléversez le contenu de $RELEASE_DIR/htdocs/ directement dans le répertoire htdocs/ de votre hébergement."

