# Script de build et preparation de release pour InfinityFree
# Specification : PLAN_ISIPA_ATTENDANCE.md - Section 13 et 14

$ErrorActionPreference = "Stop"

Write-Host "=== Compilation des assets frontend avec Vite ===" -ForegroundColor Cyan
npm run build

Write-Host "=== Preparation du dossier de release ===" -ForegroundColor Cyan
$releaseDir = "release"
$htdocsDir = "$releaseDir/htdocs"
$coreDir = "$htdocsDir/core"

if (Test-Path $releaseDir) {
    Remove-Item -Recurse -Force $releaseDir
}

New-Item -ItemType Directory -Force -Path $htdocsDir | Out-Null
New-Item -ItemType Directory -Force -Path $coreDir | Out-Null
New-Item -ItemType Directory -Force -Path "$htdocsDir/uploads/avatars" | Out-Null

Write-Host "=== Copie des fichiers publics vers htdocs racine ===" -ForegroundColor Cyan
Copy-Item -Recurse -Force "public/*" $htdocsDir
# Les bibliotheques JS locales (Chart.js, html5-qrcode, qrcode) sont indispensables
# aux tableaux de bord et au scanner. On les copie explicitement.
if (Test-Path "public/vendor") {
    Copy-Item -Recurse -Force "public/vendor" "$htdocsDir/vendor"
}

# Adaptation de htdocs/index.php pour pointer vers core/
$indexPhp = @"
<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists(`$maintenance = __DIR__.'/core/storage/framework/maintenance.php')) {
    require `$maintenance;
}

require __DIR__.'/core/vendor/autoload.php';

`$app = require_once __DIR__.'/core/bootstrap/app.php';

`$app->usePublicPath(__DIR__);

`$app->handleRequest(Request::capture());
"@
# Ecriture sans BOM : un BOM en tete de .htaccess/index.php provoque une erreur 500 sur Apache.
$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText((Join-Path $htdocsDir "index.php"), $indexPhp, $utf8NoBom)

# Creation du .htaccess racine compatible InfinityFree
# IMPORTANT : PAS de redirection HTTP->HTTPS ici.
# La redirection HTTPS est geree par le panneau de controle InfinityFree (SSL > Force HTTPS)
# et par Laravel (URL::forceScheme) pour la generation de liens.
# Mettre une redirection ici provoque ERR_TOO_MANY_REDIRECTS a cause du reverse-proxy.
$rootHtaccess = @"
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
"@
[System.IO.File]::WriteAllText((Join-Path $htdocsDir ".htaccess"), $rootHtaccess, $utf8NoBom)

Write-Host "=== Copie du coeur Laravel vers core/ ===" -ForegroundColor Cyan
$coreFolders = @("app", "bootstrap", "config", "database", "resources", "routes", "storage", "vendor")
foreach ($folder in $coreFolders) {
    if (Test-Path $folder) {
        Copy-Item -Recurse -Force $folder "$coreDir/$folder"
    }
}
Copy-Item "artisan" $coreDir
Copy-Item "composer.json" $coreDir
if (Test-Path "composer.lock") {
    Copy-Item "composer.lock" $coreDir
}

# Creation du .htaccess dans core/ pour bloquer tout acces web
$denyHtaccess = @"
# Interdiction totale acces web au coeur de application
Require all denied
"@
[System.IO.File]::WriteAllText((Join-Path $coreDir ".htaccess"), $denyHtaccess, $utf8NoBom)

Write-Host "=== Nettoyage du cache de developpement ===" -ForegroundColor Cyan
# Ne jamais livrer les caches compiles localement : ils referencent des paquets
# de developpement absents en production et provoquent une erreur 500.
if (Test-Path "$coreDir/bootstrap/cache") {
    Get-ChildItem "$coreDir/bootstrap/cache" -Filter *.php -File -ErrorAction SilentlyContinue | Remove-Item -Force
}
if (Test-Path "$coreDir/storage/framework/cache/data") {
    Remove-Item -Recurse -Force "$coreDir/storage/framework/cache/data/*" -ErrorAction SilentlyContinue
}
if (Test-Path "$coreDir/storage/framework/views") {
    Remove-Item -Recurse -Force "$coreDir/storage/framework/views/*" -ErrorAction SilentlyContinue
}
if (Test-Path "$coreDir/storage/logs") {
    Remove-Item -Recurse -Force "$coreDir/storage/logs/*" -ErrorAction SilentlyContinue
}

if (Test-Path "database/Weadmin_db.sql") {
    Copy-Item "database/Weadmin_db.sql" "$releaseDir/schema-mysql.sql"
} elseif (Test-Path "database/schema-mysql.sql") {
    Copy-Item "database/schema-mysql.sql" "$releaseDir/schema-mysql.sql"
}
Copy-Item ".env.example" "$releaseDir/.env.production"

Write-Host "=== Generation terminee avec succes dans le dossier $releaseDir/ ===" -ForegroundColor Green
Write-Host "1. Importez $releaseDir/schema-mysql.sql dans phpMyAdmin." -ForegroundColor Yellow
Write-Host "2. Remplissez $releaseDir/.env.production, renommez-le en .env et placez-le dans htdocs/core/." -ForegroundColor Yellow
Write-Host "3. Televersez le contenu de $releaseDir/htdocs/ directement dans le repertoire htdocs/ de votre hebergement." -ForegroundColor Yellow
