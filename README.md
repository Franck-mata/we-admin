# WeAdmin — Système de Présence et Ponctualité par QR Code Dynamique
**Institut Supérieur d'Informatique, Programmation et Analyse (ISIPA Shaumba)**

Application web et PWA conçue pour la gestion en temps réel des présences étudiantes lors des cours magistraux, développée avec **Laravel 13**, **Bootstrap 5**, **Chart.js**, et le design system **Gin-Vue-Admin**.

---

## 🚀 Fonctionnalités Clés

1. **Serveur, source unique de vérité :**
   - Heure officielle, calcul de la cote de ponctualité, validation GPS et signature des jetons QR déterminés exclusivement côté serveur.
2. **Barème de ponctualité (Règles RM-01, RM-02) :**
   - Calcul à la minute entière. 10/10 jusqu'à la fin de la tolérance (ex: 8h30), puis pénalité par palier de retard (ex: 1 point toutes les 30 minutes).
3. **QR Code dynamique sans état (Règle RM-07) :**
   - Jeton HMAC-SHA256 tronqué à 16 octets, encodé en base64url, renouvelé toutes les 15 secondes avec compte à rebours visible.
4. **Double contrôle GPS (Règle RM-05) :**
   - Formule de Haversine, vérification de précision (max 50 m) et de rayon (100 m) appliquée à l'affichage du QR (CP) et au scan (étudiant).
5. **Appel nominal interactif pour le titulaire (Section 4.1) :**
   - Tableau en direct avec polling de 10s (pause sur onglet masqué), cases à cocher réversibles (`confirmed` / `cancelled`), confirmation groupée, ajout manuel anti-doublon.
   - Onglet **Absents** avec justification (Règle RM-19 : motif obligatoire, absence neutre qui n'abaisse pas la moyenne).
   - Classement officiel des étudiants (Règle RM-14).
6. **Exports conformes (Section 4.4) :**
   - Bilan du cours en Excel (2 feuilles : bilan récapitulatif + matrice étudiants × séances) et PDF imprimable officiel.
   - Fiche d'émargement d'une séance en Excel et PDF.
7. **PWA et compatibilité iOS / Android (Section 11) :**
   - Navigateur d'abord : fonctionne sous Safari iOS et Chrome Android.
   - Scanner caméra avec `html5-qrcode` + plan de secours par téléversement de photo du QR.
   - `sw.js` cache-first pour assets statiques, network-first pour pages, aucune mise en cache des requêtes API/dynamiques.
   - Page `/offline`.

---

## 🛠️ Installation et Démarrage Local

### Prérequis
- PHP 8.3 ou supérieur (avec extensions `pdo_sqlite`, `pdo_mysql`, `mbstring`, `openssl`)
- Composer
- Node.js & npm

### Installation
```bash
# 1. Cloner et installer les dépendances
composer install
npm install

# 2. Configuration d'environnement
cp .env.example .env
php artisan key:generate

# 3. Base de données et Seeders
php artisan migrate --seed

# 4. Compilation des assets Vite
npm run build
# ou en développement : npm run dev

# 5. Démarrer le serveur local
php artisan serve
```

---

## 🧪 Tests Automatisés

L'application dispose d'une suite complète de tests unitaires et d'intégration couvrant 100% des règles métier :
```bash
php artisan test --compact
```
- `GradingServiceTest` : validation exacte des 19 cas limites du tableau RM-02.
- `GeoServiceTest` : Haversine, rejet de faible précision, exclusion hors zone.
- `QrTokenServiceTest` : génération, expiration, altération, jeton d'une autre séance, tolérance de grâce.
- `SessionStateServiceTest` : calcul dynamique des statuts sans cron (RM-10) et anti-chevauchement (RM-11).
- `StatsServiceTest` : calcul des moyennes, absences non justifiées pesant 0, absences justifiées neutres, classement RM-14.
- `TeacherCallNominalTest`, `StudentScanTest`, `CpQrTest`, `SecurityTest`, `TeacherExportTest`.

---

## 📦 Déploiement sur InfinityFree (Production)

L'application a été conçue pour respecter strictement les contraintes techniques d'InfinityFree (absence de cron, pas de process persistant, PHP 8.3, hébergement mutualisé Apache/MySQL).

### 1. Génération de la Release
Exécutez le script de release :
- **Sous Windows (PowerShell) :**
  ```powershell
  .\scripts\build-release.ps1
  ```
- **Sous Linux / macOS (Bash) :**
  ```bash
  ./scripts/build-release.sh
  ```

Ce script génère un dossier prêt à l'emploi `release/htdocs/` structuré ainsi :
- Le contenu web public (`build/`, `vendor/`, `images/`, `manifest.webmanifest`, `sw.js`, `.htaccess`, `index.php`) est placé directement à la racine de `htdocs/`.
- Le cœur Laravel sécurisé (`app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `storage`, `vendor`, `artisan`) est isolé dans `htdocs/core/` protégé par un `.htaccess` interdisant tout accès web (`Require all denied`).

### 2. Base de Données MySQL
1. Créez votre base de données MySQL dans le panneau InfinityFree.
2. Ouvrez **phpMyAdmin**.
3. Importez le fichier prêt à l'emploi : `database/schema-mysql.sql`.
4. Exécutez le seeder initial si nécessaire pour créer le compte titulaire :
   ```bash
   php artisan db:seed --class=TeacherSeeder
   php artisan db:seed --class=CourseSeeder
   ```

### 3. Fichier `.env` en Production
Créez le fichier `.env` dans `htdocs/core/.env` sur le serveur avec :
```ini
APP_NAME="WeAdmin"
APP_ENV=production
APP_KEY=base64:...
APP_DEBUG=false
APP_URL=https://votre-domaine.infinityfreeapp.com
APP_TIMEZONE=Africa/Kinshasa
APP_LOCALE=fr

DB_CONNECTION=mysql
DB_HOST=sqlxxx.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_xxxx_weadmin
DB_USERNAME=if0_xxxx
DB_PASSWORD=votre_mot_de_passe

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync

MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=votre-email-brevo@domaine.com
MAIL_PASSWORD=votre-cle-smtp-brevo
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=weadmin@isipa.cd
MAIL_FROM_NAME="WeAdmin - ISIPA Shaumba"
```
