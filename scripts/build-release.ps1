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

`$app->handleRequest(Request::capture());
"@
Set-Content -Path "$htdocsDir/index.php" -Value $indexPhp -Encoding UTF8

# Creation du .htaccess racine
$rootHtaccess = @"
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Forcer HTTPS si supporte
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    # Interdire acces aux fichiers caches
    RewriteRule (^|/)\.(?!well-known) - [F]

    # Redirection vers index.php
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
"@
Set-Content -Path "$htdocsDir/.htaccess" -Value $rootHtaccess -Encoding UTF8

Write-Host "=== Copie du coeur Laravel vers core/ ===" -ForegroundColor Cyan
$coreFolders = @("app", "bootstrap", "config", "database", "resources", "routes", "storage", "vendor")
foreach ($folder in $coreFolders) {
    if (Test-Path $folder) {
        Copy-Item -Recurse -Force $folder "$coreDir/$folder"
    }
}
Copy-Item "artisan" $coreDir

# Creation du .htaccess dans core/ pour bloquer tout acces web
$denyHtaccess = @"
# Interdiction totale acces web au coeur de application
<IfModule mod_authz_core.c>
    Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
    Order deny,allow
    Deny from all
</IfModule>
"@
Set-Content -Path "$coreDir/.htaccess" -Value $denyHtaccess -Encoding UTF8

Write-Host "=== Nettoyage du cache de developpement ===" -ForegroundColor Cyan
if (Test-Path "$coreDir/storage/framework/cache/data") {
    Remove-Item -Recurse -Force "$coreDir/storage/framework/cache/data/*" -ErrorAction SilentlyContinue
}
if (Test-Path "$coreDir/storage/framework/views") {
    Remove-Item -Recurse -Force "$coreDir/storage/framework/views/*" -ErrorAction SilentlyContinue
}
if (Test-Path "$coreDir/storage/logs") {
    Remove-Item -Recurse -Force "$coreDir/storage/logs/*" -ErrorAction SilentlyContinue
}

Copy-Item "database/schema-mysql.sql" "$releaseDir/schema-mysql.sql"
Copy-Item ".env.example" "$releaseDir/.env.production"

Write-Host "=== Generation terminee avec succes dans le dossier $releaseDir/ ===" -ForegroundColor Green
Write-Host "1. Importez $releaseDir/schema-mysql.sql dans phpMyAdmin." -ForegroundColor Yellow
Write-Host "2. Remplissez $releaseDir/.env.production, renommez-le en .env et placez-le dans htdocs/core/." -ForegroundColor Yellow
Write-Host "3. Televersez le contenu de $releaseDir/htdocs/ directement dans le repertoire htdocs/ de votre hebergement." -ForegroundColor Yellow
