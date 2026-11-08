
# ISIPA Attendance : plan de réalisation pour l'agent IA

Version 1.1, 7 novembre 2026. Document de référence unique du projet.

Priorité des sources : ce document > les habitudes de l'agent. Si un point n'est pas couvert, appliquer la valeur par défaut de la section 16, la consigner dans `docs/DECISIONS.md`, puis continuer.

**Changements de la v1.1** (par rapport à la v1.0) :
- Barème : 10/10 jusqu'à 8 h 30 (tolérance de 30 minutes), puis 9 à partir de 8 h 31 (RM-01, RM-02).
- Absence **non justifiée = 0** dans la moyenne ; l'**absence justifiée** est neutre (RM-19).
- Le **CP et le CPA figurent sur la liste** ; leur présence est proposée automatiquement, le titulaire confirme ou non (RM-18).
- Connexion par **adresse e-mail** avec vérification, envoi via **Brevo** (offre gratuite) et non via `mail()` de PHP (RM-20).
- Compatibilité **iOS et Android** : section 11 entièrement réécrite.
- Une séance a désormais trois heures : ouverture des scans, début officiel du cours, fin (RM-09).
- Correction d'une incohérence de la v1.0 : un scan est refusé dès l'heure de fin.

---

## 0. Mode de travail imposé à l'agent

1. Travailler **par phases** (section 15). À la fin de chaque phase : tests verts, commit Git, résumé de 10 lignes maximum (fait / pas fait / hypothèses / questions). **Attendre la validation** avant la phase suivante.
2. **Ne rien ajouter** hors périmètre (section 17).
3. **Langue** :
   - en **français** : commentaires du code, textes d'interface, messages d'erreur, documentation, messages de commit, libellés de statut (« En attente », « Confirmé », « Annulé », « Absent justifié », « Absent non justifié ») ;
   - en **anglais** : identifiants de code (classes, tables, colonnes, variables, routes), selon la convention Laravel ;
   - termes métier **conservés en français** partout dans l'interface : cote, appel nominal, titulaire, CP, CPA, séance, auditoire.
   - Commentaires qui expliquent le *pourquoi*. CSS et JS séparés en plusieurs fichiers.
4. **Toute règle métier vit dans un Service testé unitairement**, jamais dans un contrôleur, une vue Blade ou le JavaScript.
5. **Le serveur est la seule source de vérité** : heure, cote, validité du QR, validation GPS. Le client n'envoie que des données brutes.
6. Avant d'installer un paquet, vérifier sa compatibilité avec **PHP 8.3 et Laravel 13**. S'il est incompatible ou abandonné, choisir une alternative et le noter dans `docs/DECISIONS.md`.
7. Ne jamais supposer l'existence de SSH, `artisan`, `composer` ou `cron` **en production** (section 2.2).
8. Aucun secret dans Git. Tout paramètre sensible passe par `.env`.

---

## 1. Contexte et objectif

Un cours se tient de 8 h à 12 h à l'ISIPA, Chaumba (Kinshasa). Le logiciel gère la **présence des étudiants** et leur **ponctualité** :

- L'étudiant scanne un **QR Code dynamique** affiché par le chef de promotion (CP) ou son adjoint (CPA).
- Le système vérifie par **GPS** que le téléphone est bien à l'ISIPA.
- Le serveur enregistre l'heure d'arrivée et calcule une **cote sur 10** selon le retard.
- Le titulaire du cours **confirme ou annule** chaque présence lors de l'appel nominal.
- Le titulaire peut **justifier** une absence ; une absence non justifiée vaut 0.
- Le titulaire exporte le bilan en **PDF ou Excel**.

Périmètre v1 : **un seul cours**, un seul titulaire, environ 50 étudiants. Le modèle de données doit rester extensible à plusieurs cours, mais aucune interface multi-cours n'est à développer.

---

## 2. Contraintes techniques

### 2.1 Stack imposée

| Élément | Choix |
|---|---|
| Type | Application web **PWA**, responsive complète, utilisable aussi dans un simple onglet de navigateur |
| Backend | **Laravel 13**, **PHP 8.3 ou plus** (exigence minimale de Laravel 13) |
| Base de données | **MySQL**, moteur InnoDB, encodage utf8mb4 |
| Vues | **Blade** |
| Interactivité | **Vue.js 3** en « îlots » montés dans des pages Blade (pas de SPA) |
| Build front | **Vite** (build **en local**, voir 2.2) |
| Style | **Bootstrap 5** + CSS maison (variables de la section 10) |
| Graphiques | **Chart.js** |
| Génération QR | Bibliothèque JS côté client (le serveur fournit le jeton) |
| Lecture QR | `qr-scanner` (utilise le détecteur natif du navigateur s'il existe, sinon un décodeur JavaScript/WASM : nécessaire sur iOS). Plan B : `html5-qrcode`. Vérifier maintenance et licence |
| Géolocalisation | **Geolocation API du navigateur** : gratuite, sans clé, HTTPS obligatoire. Aucune API externe payante |
| Carte (optionnel) | Leaflet + tuiles OpenStreetMap pour choisir la position de l'ISIPA |
| E-mail | **Brevo** : SMTP ou API, offre gratuite (300 e-mails par jour). Aucun usage de `mail()` de PHP (RM-20) |
| Export | PhpSpreadsheet (Excel), dompdf ou équivalent (PDF). Vérifier la compatibilité |
| Tests | PHPUnit ou Pest |
| Versionnement | **Git**, `.env` non versionné, `.env.example` versionné |

**Authentification** : l'écrire **à la main** (Auth, Hash, RateLimiter, FormRequest, vérification d'e-mail et réinitialisation de mot de passe de Laravel). **Ne pas** utiliser les starter kits Laravel (Tailwind, Livewire, Inertia) ni Sanctum.

**API interne** : endpoints JSON sous `/api/...` protégés par la **session web + CSRF** (même origine). Pas de CORS, pas de jetons.

### 2.2 Contraintes de l'hébergement InfinityFree (impératif)

Le déploiement cible est l'hébergement gratuit InfinityFree. Il impose ces règles de conception :

| Limite | Conséquence pour le projet |
|---|---|
| Pas de SSH, pas d'`artisan`, pas de Composer sur le serveur | `composer install --no-dev` et `npm run build` en **local**. Le dossier `vendor/` et `public/build/` sont **téléversés**. Aucune commande serveur |
| Pas de cron | **Aucun Scheduler Laravel.** Le statut d'une séance se **calcule à la demande** (RM-10) |
| Pas de worker de file | `QUEUE_CONNECTION=sync`. Pas de jobs différés |
| Pas de WebSocket (pas de Reverb, pas de Pusher) | Temps réel par **polling** (section 6.6) |
| Pas de lien symbolique | **Pas de `storage:link`.** Photos de profil dans `public/uploads/avatars/` |
| Accès PHP limité au dossier `htdocs` (open_basedir) | Tout le projet doit résider sous `htdocs` (section 14) |
| Racine web non modifiable | Contenu de `public/` à la racine de `htdocs`, cœur Laravel dans un sous-dossier protégé |
| Temps d'exécution PHP court, upload limité | Exports légers, photos limitées à 2 Mo, requêtes rapides, **délai court sur l'envoi d'e-mail** |
| Quota de requêtes par jour | Polling raisonnable (6.6) |
| Pas de migrations sur le serveur | Base générée **en local**, exportée en `.sql`, importée via phpMyAdmin |
| `mail()` de PHP quasi inutilisable | Envoi par un service externe (Brevo). Utiliser **les ports 587 ou 465**, le port 25 est bloqué |
| HTTPS (SSL gratuit) à activer | Indispensable : GPS, caméra et PWA exigent HTTPS |

Vérifier dans le panneau d'InfinityFree que **PHP 8.3** est sélectionnable avant tout déploiement. Si ce n'est pas le cas, **arrêter et prévenir** : Laravel 13 ne fonctionnera pas.

---

## 3. Glossaire et statuts

| Terme métier | Terme dans le code | Définition |
|---|---|---|
| Titulaire / prof | `teacher` | Responsable du cours. Un seul compte |
| Chef de promotion | `cp` | Affiche le QR, ajoute des étudiants (à confirmer). **Figure sur la liste** |
| Chef de promotion adjoint | `cpa` | Mêmes droits que le CP. **Figure sur la liste** |
| Étudiant | `student` | Scanne le QR, consulte ses statistiques |
| Séance | `class_session` | Un cours un jour donné |
| Présence | `attendance` | Enregistrement d'un étudiant pour une séance |
| Cote | `score` | Note de ponctualité sur 10 |
| Appel nominal | | Vérification par le titulaire de chaque présence |
| Liste d'aujourd'hui | | Tableau des présences de la séance du jour |
| Archive | | Listes des séances passées |
| Absence justifiée | `absence_justification` | Absence excusée par le titulaire, neutre dans la moyenne |

**Statut d'une présence** (`attendances.status`) :

| Statut | Signification | Compte dans les statistiques ? |
|---|---|---|
| `pending` | Scan, ouverture de QR par un CP/CPA ou ajout par un CP/CPA, pas encore traité | Non |
| `confirmed` | Confirmé par le titulaire | **Oui** |
| `cancelled` | Annulé par le titulaire | Non |

Transitions : `pending → confirmed`, `pending → cancelled`, `confirmed ↔ cancelled`, de façon **réversible à tout moment** par le titulaire uniquement. Chaque transition est tracée dans `attendance_audits`.

```mermaid
stateDiagram-v2
    [*] --> pending: scan QR, ouverture de QR par CP/CPA, ajout par CP/CPA
    [*] --> confirmed: ajout manuel par le titulaire
    pending --> confirmed: titulaire coche
    pending --> cancelled: titulaire annule
    confirmed --> cancelled: titulaire décoche
    cancelled --> confirmed: titulaire recoche
```

**Origine d'une présence** (`attendances.source`) : `qr`, `teacher_manual`, `cp_manual`, `cp_gate`.

**Situation d'un étudiant pour une séance terminée** : *présent* (présence `confirmed`), *absent justifié* (justification enregistrée) ou *absent non justifié* (tout le reste, y compris présence `pending` ou `cancelled`).

---

## 4. Rôles et fonctionnalités

### 4.1 Titulaire du cours (`teacher`)

Compte créé par un **seeder** (identifiants lus dans `.env`), avec changement de mot de passe obligatoire à la première connexion.

**Tableau de bord** (cartes + graphiques, voir section 10) :
- Présences confirmées du jour, scans en attente, taux de présence moyen, cote moyenne du jour.
- Graphique : évolution du nombre de présents par séance.
- Graphique : répartition des cotes de la séance du jour.
- Diagramme : à l'heure / en retard / absents justifiés / absents non justifiés.
- **Classement des étudiants** : du plus régulier et mieux coté au moins régulier (RM-14).

**Liste d'aujourd'hui** (écran central, temps réel par polling). Tableau avec ces colonnes, dans cet ordre :

| Nom | Postnom | Prénom | Cote obtenue | Date et heure exactes du scan | Origine | Confirmation |
|---|---|---|---|---|---|---|

- La colonne **Confirmation** contient une **case à cocher** : cochée = `confirmed`, décochée = `cancelled`. Un statut `pending` s'affiche avec un badge « En attente » et une case non cochée.
- Le titulaire peut **revenir sur sa décision** à tout moment.
- Boutons : « Tout confirmer » (confirme tous les `pending` visibles) et filtre par statut.
- Un étudiant jamais confirmé auparavant porte un badge « Nouveau ». Le CP et le CPA portent un badge « CP » ou « CPA ».
- Une ligne `cp_manual` affiche le nom du CP/CPA qui l'a ajoutée. Une ligne `cp_gate` indique « Arrivée du CP/CPA (position vérifiée) ».
- Onglet **« Absents »** : les étudiants inscrits sans présence confirmée pour la séance, avec le bouton **« Justifier »** (RM-19).

**Ajout manuel** : saisie de nom, postnom, prénom. Le système **recherche d'abord** une fiche existante (nom normalisé) pour éviter les doublons. La présence est créée avec `source=teacher_manual`, statut `confirmed`, et la cote est calculée selon l'**heure du serveur au moment de l'ajout** (RM-06).

**Justification d'une absence** : motif obligatoire (texte libre), réversible, tracée. L'absence justifiée n'abaisse pas la moyenne (RM-19). Impossible de justifier une absence si une présence `confirmed` existe.

**Autres écrans du titulaire** :
- **Séances** : créer, programmer (date, heure d'ouverture des scans, heure de début du cours, heure de fin), ouvrir maintenant, clôturer, annuler (RM-09 à RM-12).
- **Archive** : liste des séances passées, consultation de chaque liste, modification possible (avec trace).
- **Étudiants** : liste du cours (inscrits, dont le CP et le CPA), fiche détaillée, classement.
- **Comptes CP/CPA** : créer (nom, postnom, prénom, e-mail, mot de passe provisoire), activer/désactiver, réinitialiser le mot de passe. Créer un compte CP/CPA crée aussi sa fiche sur la liste (RM-18).
- **Étudiants inscrits par e-mail** : voir ceux dont l'e-mail n'est pas vérifié, et pouvoir **marquer un e-mail comme vérifié** si l'envoi a échoué (RM-20).
- **Réglages** : position de l'ISIPA, rayon, précision GPS maximale, paramètres du barème (valeurs par défaut en RM-04).
- **Exports** : bilan du cours et fiche d'une séance, en **PDF** et **Excel** (section 4.4).

### 4.2 CP et CPA (`cp`, `cpa`)

Comptes **créés par le titulaire**. Règles identiques pour les deux rôles.

**Première connexion** (une seule fois, drapeau `profile_confirmed_at`) :
1. Écran affichant nom, postnom, prénom. L'utilisateur confirme ou corrige.
2. Changement obligatoire du mot de passe provisoire.
3. Accès au tableau de bord.

**Tableau de bord** :
- **Verrou GPS** : le téléphone doit être localisé **à l'ISIPA** (RM-05). Sinon, aucun QR n'est affiché, avec un message clair (hors zone, précision insuffisante, permission refusée).
- **QR Code dynamique** (élément central) : visible seulement si les scans sont ouverts **et** le verrou GPS est validé. Il change toutes les **15 secondes**, avec un compte à rebours visible.
- **Sa propre présence** : à la première obtention réussie du QR dans une séance, une présence `pending` (`source=cp_gate`) est créée automatiquement pour lui (RM-18). Le titulaire confirme ou non.
- **Liste d'aujourd'hui en lecture seule** : aucune action de confirmation.
- **Ajout manuel d'un étudiant** : crée une présence `cp_manual` au statut `pending`, que le titulaire confirmera ou annulera.
- **Archive** des listes passées, en lecture seule.
- Petits graphiques : nombre de scans du jour, histogramme des arrivées par quart d'heure.

### 4.3 Étudiants (`student`)

**Inscription libre** : nom, postnom, prénom, **adresse e-mail**, mot de passe. Le rôle est **toujours** `student` (jamais fourni par le formulaire). L'adresse e-mail doit être **vérifiée** par un lien envoyé par e-mail avant la première connexion (RM-20).

Un étudiant inscrit n'est **pas encore dans la liste du cours**. Il y entre (`enrolled_at`) lorsque sa **première présence est confirmée** par le titulaire. Les étudiants suivants entrent selon la même logique.

**Tableau de bord** :
- Bouton **Scanner** (écran caméra plein écran).
- Cartes : moyenne /10 (les absences non justifiées comptent pour 0), présences à l'heure, présences en retard, absences justifiées, absences non justifiées.
- Graphique : évolution de ses cotes dans le temps.
- Diagramme : à l'heure / en retard / absent justifié / absent non justifié.
- Historique : séance, heure d'arrivée, cote, statut.
- **Photo de profil** optionnelle. Sans photo : **silhouette générique** (SVG original, pas l'icône d'une marque).
- Après un scan : message « Présence enregistrée, en attente de confirmation par le titulaire ». La cote définitive n'apparaît qu'après confirmation.

Si les scans ne sont pas ouverts, le bouton Scanner est **désactivé** et l'étudiant ne peut que consulter son tableau de bord.

### 4.4 Exports (titulaire)

**Bilan du cours**, PDF et Excel. En-tête : nom du cours, institut, titulaire, année académique, période couverte, date d'édition. Colonnes :

`N° | Nom | Postnom | Prénom | Séances comptabilisées | Présent à l'heure | Présent en retard | Absences justifiées | Absences non justifiées | Somme des cotes | Moyenne /10 | Taux de présence`

La moyenne tient compte des absences non justifiées comme 0 (RM-13).

**Excel uniquement**, deuxième feuille : matrice étudiants × séances avec la cote de chaque séance (0 pour absence non justifiée, « AJ » pour absence justifiée).

**Fiche de séance**, PDF et Excel : la liste d'une journée telle qu'à l'écran, avec les absents et leur justification.

Avant tout export, avertir si des présences `pending` subsistent.

---

## 5. Règles métier (RM)

### Barème

**RM-01. Calcul de la cote.** Tout est calculé côté serveur. On travaille à la **minute entière** : les secondes sont ignorées (8 h 30 min 59 s compte comme 8 h 30).

```
minutes_late = minutes entières entre starts_at et arrived_at (jamais négatif)

si minutes_late <= tolerance_minutes :
    score = 10
sinon :
    N     = ceil((minutes_late - tolerance_minutes) / step_minutes)
    score = max(0, 10 - N x penalty)
```

Valeurs par défaut : `tolerance_minutes = 30`, `step_minutes = 30`, `penalty = 1 point`, maximum 10. Utiliser des **demi-points entiers** en interne (penalty = 2 demi-points) pour éviter les erreurs de flottants.

Résultat avec un cours à 8 h :

| Arrivée | Cote |
|---|---|
| jusqu'à 8 h 30 | 10 |
| 8 h 31 à 9 h 00 | 9 |
| 9 h 01 à 9 h 30 | 8 |
| 9 h 31 à 10 h 00 | 7 |
| 10 h 01 à 10 h 30 | 6 |
| 10 h 31 à 11 h 00 | 5 |
| 11 h 01 à 11 h 30 | 4 |
| 11 h 31 à 11 h 59 | 3 |

**RM-02. Jeu de tests obligatoire** (séance : début officiel 08:00, fin 12:00, tolérance 30, pas 30, pénalité 1) :

| Heure d'arrivée | Cote |
|---|---|
| 07:45:00 | 10 |
| 08:00:00 | 10 |
| 08:30:00 | 10 |
| 08:30:59 | 10 |
| 08:31:00 | 9 |
| 09:00:59 | 9 |
| 09:01:00 | 8 |
| 09:30:00 | 8 |
| 09:31:00 | 7 |
| 10:00:00 | 7 |
| 10:01:00 | 6 |
| 10:30:00 | 6 |
| 10:31:00 | 5 |
| 11:00:00 | 5 |
| 11:01:00 | 4 |
| 11:30:00 | 4 |
| 11:31:00 | 3 |
| 11:59:59 | 3 |
| 12:00:00 | **Refusé** (séance terminée) |

**RM-03. Fin des scans.** Un scan est accepté tant que `now < ends_at`. Un paramètre `absence_threshold_minutes` (nul par défaut) permet au titulaire de refuser les scans au-delà d'un retard donné.

**RM-04. Paramètres modifiables** par le titulaire (table `course_settings`) : tolérance, pas, pénalité, seuil d'absence, position et rayon de l'ISIPA, précision maximale, durée de vie du QR.

**RM-06. Ajout manuel.** La cote se calcule sur l'heure du serveur au moment de l'ajout, ramenée dans l'intervalle [début du cours, fin de séance].

### Géolocalisation

**RM-05. Contrôle de position.** Le client envoie `lat`, `lng`, `accuracy` (en mètres). Le serveur :
1. rejette si l'un des trois est absent ou invalide (`GEO_MISSING`) ;
2. rejette si `accuracy > geo_max_accuracy_m` (`LOW_ACCURACY`) ;
3. calcule la distance avec la **formule de Haversine** (service `GeoService`) ;
4. rejette si distance > `geo_radius_m` (`OUT_OF_ZONE`).

Valeurs par défaut **provisoires** : rayon 100 m, précision max 50 m. **Elles doivent être mesurées sur place** à l'ISIPA, avec un iPhone et un Android, avant la mise en production, puis saisies dans les réglages.

Ce contrôle s'applique à **deux moments** : à l'obtention d'un QR par le CP/CPA, et au scan par l'étudiant.

Limite assumée : le GPS prouve la proximité de l'institut, pas la présence dans l'auditoire, et une position peut être falsifiée. Le serveur traite les coordonnées comme des indices, pas comme des preuves.

### QR Code dynamique

**RM-07. Jeton signé sans état.**
```
slot  = floor(unix_time / qr_ttl_seconds)              // qr_ttl_seconds = 15
mac   = HMAC-SHA256(session.qr_secret, session_id ":" slot)  // tronqué à 16 octets
token = base64url(session_id ":" slot ":" mac)
```
Vérification : comparaison avec `hash_equals`, et `slot` égal au slot courant **ou au précédent** (tolérance de latence réseau, paramètre `qr_grace_slots = 1`). Chaque séance possède son propre `qr_secret` aléatoire. Un jeton d'une autre séance, expiré ou falsifié est refusé (`QR_INVALID`, `QR_EXPIRED`).

**RM-08. Un seul scan par étudiant et par séance**, garanti par un **index unique** `(class_session_id, student_id)` en base, pas seulement dans le code (`ALREADY_SCANNED`).

### Séances

**RM-09. Trois heures par séance** : `opens_at` (le CP/CPA peut afficher le QR et les étudiants peuvent scanner), `starts_at` (début officiel du cours, **référence du barème**), `ends_at` (fin). Par défaut `opens_at = starts_at`. Pour permettre un 10/10 aux étudiants arrivés avant 8 h, le titulaire règle `opens_at` plus tôt (par exemple 7 h 30). Le titulaire peut **programmer** une séance ou l'**ouvrir maintenant** (dans ce cas `opens_at` = maintenant et `starts_at` est saisi, par défaut l'heure actuelle arrondie).

**RM-10. Statut effectif calculé à la demande.** Aucune tâche planifiée. Le statut se déduit de l'heure du serveur à chaque requête :

```
si status = cancelled          -> cancelled
si closed_at non nul           -> closed
si now < opens_at              -> scheduled
si opens_at <= now < ends_at   -> open
si now >= ends_at              -> closed
```

**RM-11.** Une seule séance peut être `open` à la fois. Toute tentative de chevauchement est refusée à la création.

**RM-12.** Séance non ouverte : le CP/CPA ne reçoit **aucun QR**, l'étudiant ne peut **pas scanner** (`SESSION_CLOSED`). Tous consultent seulement leurs tableaux de bord.

### Présences spéciales

**RM-18. CP et CPA sur la liste.**
- Créer un compte CP/CPA crée une fiche `students` liée, avec `enrolled_at` renseigné : leur nom figure sur la liste du cours dès le départ.
- Quand un CP/CPA obtient **pour la première fois** un QR dans une séance (donc position validée à l'ISIPA), le serveur crée **une** présence `pending`, `source = cp_gate`, `arrived_at = heure serveur`, cote calculée selon RM-01. Les appels suivants ne créent rien (index unique).
- Le titulaire confirme ou annule comme pour n'importe quel étudiant. Il peut aussi ajouter manuellement le CP/CPA si besoin.
- Un CP/CPA qui n'ouvre jamais le QR est traité comme absent non justifié, sauf décision du titulaire.

**RM-19. Absences.**
- Absent **non justifié** : cote **0**, compté dans la moyenne.
- Absent **justifié** : le titulaire enregistre un motif (table `absence_justifications`). L'absence est **neutre** : exclue du dénominateur de la moyenne et du taux de présence.
- Une justification est impossible si une présence `confirmed` existe pour ce couple séance/étudiant. Si une présence est confirmée après coup, la justification est supprimée et l'audit le consigne.
- Une absence est comptée seulement pour les séances **terminées** postérieures à l'inscription de l'étudiant (D5).

### Statistiques

**RM-13. Définitions** (séances **terminées**, présences `confirmed`) :
- *À l'heure* : cote = 10.
- *En retard* : présence confirmée avec cote < 10.
- *Séances comptabilisées* = séances terminées depuis l'inscription − absences justifiées.
- *Moyenne /10* = somme des cotes des présences confirmées / séances comptabilisées. Les absences non justifiées pèsent donc 0.
- *Taux de présence* = présences confirmées / séances comptabilisées.

**RM-14. Classement** : tri par taux de présence décroissant, puis moyenne décroissante, puis nom croissant.

**RM-15.** Une présence `pending` ou `cancelled` n'entre dans **aucune** statistique ni export de cotes (l'étudiant est alors considéré absent).

### Comptes et e-mail

**RM-16.** Les comptes CP/CPA sont créés uniquement par le titulaire. Le rôle d'un compte ne peut jamais être modifié via un formulaire public.

**RM-17.** Doublons : à l'ajout manuel, comparer le nom normalisé (minuscules, sans accents, sans espaces multiples) à la table `students` et proposer la fiche existante.

**RM-20. E-mail.**
- L'identifiant de connexion est l'**adresse e-mail** (unique, insensible à la casse).
- Vérification d'e-mail obligatoire pour les étudiants (lien signé de Laravel). Les comptes CP/CPA créés par le titulaire sont considérés vérifiés.
- « Mot de passe oublié » par e-mail, réponse **identique** que l'adresse existe ou non, limitation de débit. Le titulaire peut aussi réinitialiser un mot de passe.
- Envoi par **SMTP Brevo** (port 587) ou API Brevo. **Jamais `mail()`.** Délai de connexion court (5 s). Si l'envoi échoue : consigner l'erreur, afficher « E-mail non envoyé, contactez le titulaire », et permettre au titulaire de marquer l'e-mail comme vérifié.
- Quota : l'offre gratuite de Brevo est d'environ 300 e-mails par jour. Ne jamais envoyer d'e-mail de masse. Limiter les renvois (3 par heure par adresse).
- Les e-mails gratuits de Brevo peuvent porter une mention de bas de page, c'est attendu.

---

## 6. Flux détaillés

### 6.1 Du QR à la présence

```mermaid
sequenceDiagram
    participant CP as CP/CPA (navigateur)
    participant S as Serveur Laravel
    participant E as Étudiant (PWA)
    CP->>S: POST /api/cp/qr-token (lat, lng, accuracy)
    S->>S: scans ouverts ? position dans la zone ?
    S->>S: 1re fois : crée la présence pending du CP (cp_gate)
    S-->>CP: jeton + expires_in (ou erreur)
    CP->>CP: affiche le QR, recommence à expiration
    E->>E: scanne le QR (caméra)
    E->>E: lit sa position GPS
    E->>S: POST /api/student/scan (token, lat, lng, accuracy)
    S->>S: contrôles : rôle, séance, jeton, GPS, doublon
    S->>S: heure serveur, calcul de la cote
    S-->>E: enregistré (statut pending) ou code d'erreur
```

### 6.2 Contrôles du scan, dans cet ordre

1. Utilisateur authentifié de rôle `student` (sinon `FORBIDDEN_ROLE`).
2. Séance effectivement `open` (sinon `SESSION_CLOSED`).
3. Jeton valide et non expiré (`QR_INVALID` ou `QR_EXPIRED`).
4. Position valide, précise, dans la zone (`GEO_MISSING`, `LOW_ACCURACY`, `OUT_OF_ZONE`).
5. Pas de présence existante (`ALREADY_SCANNED`).
6. Seuil d'absence éventuel respecté.
7. Création de la présence : `arrived_at = now()` serveur, cote calculée, `status = pending`, coordonnées et distance conservées.

Tout est exécuté dans **une transaction**. Chaque code d'erreur a un **message français clair** affiché à l'étudiant (par exemple « Vous semblez hors de l'ISIPA. Rapprochez-vous et réessayez »). Les messages de localisation refusée sont **spécifiques à iOS et à Android** (section 11.4).

### 6.3 Appel nominal

Le titulaire parcourt la liste d'aujourd'hui, appelle chaque nom, coche ou décoche. Chaque clic envoie `PATCH /api/teacher/attendances/{id}` ; l'interface se met à jour immédiatement et l'audit est enregistré. À la première confirmation d'un étudiant, `students.enrolled_at` est renseigné s'il était vide.

### 6.4 Ajout manuel par un CP/CPA

Formulaire nom/postnom/prénom avec recherche de doublon. La présence est créée en `pending`, `source = cp_manual`, cote calculée à l'heure d'ajout. Elle apparaît chez le titulaire avec le nom du CP/CPA.

### 6.5 Fin de cours

Le titulaire clôture la séance (ou elle se clôt à l'heure prévue). Un récapitulatif indique le nombre de présences `pending` restantes. Il peut encore les traiter après la clôture, puis **justifier** les absences qui le méritent. L'export est disponible à tout moment.

### 6.6 Temps réel par polling

- Liste d'aujourd'hui du titulaire : requête toutes les **10 secondes**, paramètre `since` pour ne recevoir que les changements.
- QR du CP/CPA : nouveau jeton à chaque expiration (15 s).
- **Mettre le polling en pause** quand l'onglet est masqué (`visibilitychange`).
- Réponses JSON **minimales**. Pas de polling sur le tableau de bord de l'étudiant.

---

## 7. Modèle de données (MySQL, InnoDB, utf8mb4)

**Attention** : la table des séances s'appelle `class_sessions` pour éviter le conflit avec la table `sessions` de Laravel.

| Table | Champs principaux | Contraintes |
|---|---|---|
| `users` | id, role (`teacher`/`cp`/`cpa`/`student`), email (unique), email_verified_at, password, last_name, middle_name, first_name (**titulaire uniquement**), avatar_path, must_change_password, profile_confirmed_at, is_active, last_login_at, timestamps | `email` unique, `role` non modifiable par formulaire public |
| `students` | id, user_id (nullable, unique), last_name, middle_name, first_name, name_key (nom normalisé, indexé), enrolled_at (nullable), created_by_user_id (nullable), timestamps | **Source de vérité de l'identité** de tout étudiant, **CP et CPA compris**. `user_id` nul = fiche sans compte |
| `courses` | id, title, code, teacher_id, institution_name, academic_year, timestamps | Une seule ligne en v1 |
| `course_settings` | course_id, geo_lat, geo_lng, geo_radius_m, geo_max_accuracy_m, grading_tolerance_minutes (30), grading_step_minutes (30), grading_penalty_half_points (2), grading_max (10), absence_threshold_minutes (nullable), qr_ttl_seconds, qr_grace_slots | 1 ligne par cours |
| `class_sessions` | id, course_id, opens_at, starts_at, ends_at, status (`scheduled`/`open`/`closed`/`cancelled`), closed_at, qr_secret (caché), created_by, timestamps | `opens_at <= starts_at < ends_at`. Pas de chevauchement (RM-11) |
| `attendances` | id, class_session_id, student_id, arrived_at, source (`qr`/`teacher_manual`/`cp_manual`/`cp_gate`), added_by_user_id (nullable), status, score (decimal 3,1), minutes_late, lat, lng, accuracy_m, distance_m, validated_by (nullable), validated_at (nullable), note (nullable), timestamps | **UNIQUE (class_session_id, student_id)** |
| `absence_justifications` | id, class_session_id, student_id, reason, created_by, timestamps | UNIQUE (class_session_id, student_id) |
| `attendance_audits` | id, attendance_id (nullable), student_id, class_session_id, user_id, action, old_status, new_status, created_at | Jamais modifiée ni supprimée. Couvre aussi les justifications |
| `geo_checks` | id, user_id, class_session_id, lat, lng, accuracy_m, distance_m, allowed, reason, created_at | Journal des contrôles CP/CPA |

Index utiles : `attendances(class_session_id, status)`, `attendances(student_id)`, `students(name_key)`, `class_sessions(opens_at, ends_at)`.

Fuseau : `APP_TIMEZONE=Africa/Kinshasa` (UTC+1, sans heure d'été). Toutes les comparaisons de dates passent par Carbon, dans ce fuseau.

Seeders : un titulaire, un cours, des réglages par défaut. Seeder de démonstration optionnel (étudiants et séances fictifs), **jamais** exécuté en production.

---

## 8. Routes

### Pages (Blade)

| Rôle | Chemin | Rôle de la page |
|---|---|---|
| Public | `/login`, `/register`, `/forgot-password`, `/reset-password/{token}`, `/offline` | Connexion, inscription étudiant, mot de passe oublié, page hors ligne |
| Authentifié | `/email/verify`, `/first-login`, `/password/change`, `/profile` | Vérification d'e-mail, première connexion, mot de passe, photo |
| `teacher` | `/teacher/dashboard`, `/teacher/today`, `/teacher/sessions`, `/teacher/archive`, `/teacher/students`, `/teacher/cp-accounts`, `/teacher/settings`, `/teacher/exports` | Écrans du titulaire |
| `cp`, `cpa` | `/cp/dashboard`, `/cp/qr`, `/cp/today`, `/cp/archive` | Écrans CP/CPA |
| `student` | `/student/dashboard`, `/student/scan`, `/student/history` | Écrans étudiant |

### API JSON (session + CSRF)

| Méthode et chemin | Rôle autorisé | Rôle |
|---|---|---|
| `POST /api/cp/qr-token` | cp, cpa | Contrôle GPS, présence `cp_gate`, jeton QR |
| `POST /api/student/scan` | student | Enregistre une présence |
| `GET /api/student/stats` | student | Données des graphiques |
| `GET /api/cp/today` | cp, cpa | Liste du jour en lecture seule |
| `POST /api/cp/attendances/manual` | cp, cpa | Ajout en `pending` |
| `GET /api/teacher/today?since=` | teacher | Liste du jour (polling) |
| `PATCH /api/teacher/attendances/{id}` | teacher | Confirme ou annule |
| `POST /api/teacher/attendances/bulk` | teacher | Confirmation groupée |
| `POST /api/teacher/attendances/manual` | teacher | Ajout en `confirmed` |
| `GET /api/teacher/sessions/{id}/absents` | teacher | Liste des absents d'une séance |
| `PUT /api/teacher/sessions/{id}/students/{studentId}/justification` | teacher | Justifier une absence (motif) |
| `DELETE /api/teacher/sessions/{id}/students/{studentId}/justification` | teacher | Retirer la justification |
| `GET /api/teacher/students/search?q=` | teacher, cp, cpa | Recherche anti-doublon |
| `GET /api/teacher/stats` | teacher | Données des graphiques |

Toute route est protégée par un middleware de rôle **et** une Policy pour l'accès aux objets (un étudiant ne lit jamais les données d'un autre).

---

## 9. Sécurité

| Domaine | Exigence |
|---|---|
| Transport | HTTPS forcé en production. Cookies `Secure`, `HttpOnly`, `SameSite=Lax` |
| Authentification | Mots de passe hachés (bcrypt/argon), `session()->regenerate()` à la connexion, limitation à 5 tentatives par minute (login), 10 scans par minute par utilisateur |
| E-mail | Liens de vérification signés, jetons de réinitialisation à durée courte, réponse identique si l'adresse n'existe pas, limitation du renvoi |
| Autorisation | Middleware de rôle + Policies. Tests d'accès pour **chaque route × chaque rôle** |
| Entrées | `FormRequest` partout, `$fillable` stricts, rôle jamais assignable en masse |
| Sorties | Échappement Blade (`{{ }}`), aucune donnée utilisateur dans du HTML brut ou du JS en ligne |
| Base | Eloquent / requêtes préparées uniquement |
| Fichiers | Photos : type MIME et extension vérifiés, nom aléatoire, 2 Mo max, redimensionnement, stockage dans `public/uploads/avatars/` |
| En-têtes | `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy` (géolocalisation et caméra limitées à l'origine), CSP raisonnable (autoriser le worker du lecteur QR) |
| Configuration | `APP_DEBUG=false` en production, `.env` inaccessible depuis le web, dossiers du cœur interdits d'accès. Identifiants Brevo uniquement dans `.env` |
| Anti-fraude | QR de 15 s, signé et lié à la séance, contrôle GPS à deux endroits, heure serveur, index unique anti-doublon, audit complet |
| Vie privée | Position demandée **uniquement** lors d'un scan ou d'une demande de QR, jamais en arrière-plan. Message d'information affiché avant la première demande. Bouton « Purger les coordonnées » dans les réglages du titulaire |

Risque résiduel à documenter dans le mémoire : un étudiant présent dans la salle peut transmettre une capture du QR à un tiers situé à l'ISIPA. La durée de 15 secondes et le contrôle GPS limitent ce risque sans le supprimer.

---

## 10. Interface

### 10.1 Palette (modèle AdminLTE fourni par l'utilisateur)

Définir ces variables dans `resources/css/variables.css` :

| Variable | Valeur | Usage |
|---|---|---|
| `--c-sidebar` | `#343a40` | Menu latéral sombre |
| `--c-body` | `#f4f6f9` | Fond de page |
| `--c-primary` | `#007bff` | Élément actif, boutons principaux |
| `--c-info` | `#17a2b8` | Carte d'information |
| `--c-success` | `#28a745` | Présence confirmée, à l'heure |
| `--c-warning` | `#ffc107` | En attente, en retard |
| `--c-danger` | `#dc3545` | Annulé, absent non justifié, erreur |
| `--c-card` | `#ffffff` | Cartes, ombre légère |

### 10.2 Structure

- Barre latérale sombre repliable à gauche, barre supérieure blanche, en-tête de page avec titre et fil d'Ariane.
- **Cartes de statistiques colorées** en haut (chiffre, libellé, icône), puis cartes blanches avec graphiques.
- Reproduire **l'esprit** de la maquette avec Bootstrap 5 et du CSS maison. Ne pas copier de ressources protégées.
- Fichiers CSS séparés : `variables.css`, `layout.css`, `components.css`, `dashboard.css`, `responsive.css`.

### 10.3 Responsive

- Conçu **mobile d'abord** (l'étudiant et le CP utilisent un téléphone).
- Menu latéral en tiroir sous 992 px.
- Le tableau d'appel du titulaire devient une **liste de cartes** sous 576 px, avec une case à cocher à grande zone de toucher (44 px minimum).
- Tester à 360, 768, 1024 et 1366 px.
- Règles propres à iOS : `viewport-fit=cover` et zones sûres (`env(safe-area-inset-*)`), hauteurs en `dvh` plutôt qu'en `vh`, **police des champs de formulaire de 16 px minimum** (sinon Safari zoome), préfixes `-webkit-` si nécessaire.

### 10.4 Graphiques par rôle

| Rôle | Éléments |
|---|---|
| Titulaire | 4 cartes (présents, en attente, taux moyen, cote moyenne), courbe de présence par séance, barres de répartition des cotes, anneau à l'heure / en retard / absents justifiés / absents non justifiés, top des étudiants réguliers |
| CP/CPA | Cartes (scans du jour, en attente), histogramme des arrivées par quart d'heure |
| Étudiant | 5 cartes (moyenne, à l'heure, retards, absences justifiées, absences non justifiées), courbe de ses cotes, anneau de répartition |

Les graphiques ont un **aspect de repli textuel** (tableau) si Chart.js ne se charge pas.

---

## 11. PWA et compatibilité iOS / Android

**Principe : « navigateur d'abord ».** L'application doit fonctionner **complètement** dans un onglet normal de Safari (iPhone) et de Chrome (Android). L'installation en PWA est un **plus**, jamais une condition. Raison : sur iOS, la caméra et la localisation se comportent parfois différemment (voire mal) quand l'application est installée sur l'écran d'accueil.

### 11.1 PWA

- `manifest.webmanifest` : nom, nom court, `start_url`, `display: standalone`, `theme_color: #343a40`, icônes 192 et 512 px (dont une « maskable »).
- Balises iOS dans le `<head>` : `apple-touch-icon` (180 px), `apple-mobile-web-app-capable`, `apple-mobile-web-app-title`, `apple-mobile-web-app-status-bar-style`.
- Service worker `public/sw.js` à la racine : **cache-first** pour les fichiers statiques versionnés, **network-first** pour les pages. **Ne jamais mettre en cache** les réponses de l'API ni les pages sensibles.
- Page `/offline` simple.
- **Pas de scan hors ligne** : l'heure officielle vient du serveur. Hors connexion, afficher « Connexion requise pour valider votre présence ».
- **Android** : bouton « Installer l'application » (événement `beforeinstallprompt`).
- **iOS** : pas d'événement d'installation. Afficher une aide illustrée : « Appuyez sur Partager, puis Sur l'écran d'accueil ». Détecter iOS et le mode installé (`navigator.standalone`).

### 11.2 Caméra et lecture du QR (le point le plus fragile sur iOS)

- Démarrer la caméra **uniquement après un appui** de l'étudiant sur « Scanner » (geste utilisateur obligatoire).
- Élément vidéo avec `playsinline`, `muted`, `autoplay`. Caméra arrière demandée (`facingMode: environment`).
- `BarcodeDetector` n'existe pas sur Safari : utiliser un lecteur qui **retombe sur un décodeur JavaScript/WASM** (`qr-scanner`), et vérifier la fluidité sur un iPhone ancien.
- Zone de scan visible, bouton **lampe torche** quand le navigateur le permet, message d'aide si l'image est sombre.
- **Plan de secours obligatoire** si la caméra est refusée ou ne démarre pas (cas connu sur certaines versions d'iOS en mode installé) : bouton « Prendre une photo du QR » basé sur un champ fichier avec `capture="environment"`, décodage de l'image côté navigateur, puis même envoi au serveur.
- Si la caméra échoue en mode installé sur iOS, afficher : « Ouvrez ce site dans Safari pour scanner ».
- Libérer la caméra (`stop()`) à la fermeture de l'écran.

### 11.3 Localisation

- Appeler `getCurrentPosition` avec `enableHighAccuracy: true`, `timeout: 15000`, `maximumAge: 0`, **au moment du scan**.
- **Ne pas se fier à `navigator.permissions.query`** : Safari renvoie parfois un état faux. Appeler directement la localisation et **traiter l'erreur**.
- Sur iOS, la permission peut être redemandée à chaque session : l'expliquer avant l'appel (« Autorisez la localisation pour valider votre présence »).
- Messages d'erreur **français, par plateforme**, avec les étapes à suivre :
  - iPhone : Réglages, Confidentialité et sécurité, Service de localisation, Safari (ou le site web), « Lorsque l'app est active », **activer la position précise**.
  - Android : autoriser la localisation du site dans Chrome, activer la **localisation de haute précision**, désactiver l'économiseur de batterie agressif.
- Si la précision reportée dépasse le seuil : message « Signal GPS faible, rendez-vous près d'une fenêtre ou à l'extérieur, puis réessayez » avec bouton « Réessayer ».
- Le CP/CPA qui affiche le QR **sur un ordinateur** obtient une localisation souvent très imprécise : afficher un conseil « Utilisez de préférence votre téléphone pour valider votre position ».

### 11.4 Tests obligatoires sur appareils réels

| Appareil | Navigateur | Mode | À vérifier |
|---|---|---|---|
| iPhone (iOS récent) | Safari | Onglet | Connexion, caméra, scan, GPS, graphiques, tableau d'appel |
| iPhone (iOS récent) | Safari | Installé (écran d'accueil) | Caméra, GPS, repli photo |
| iPhone plus ancien (le plus ancien disponible) | Safari | Onglet | Fluidité du scan |
| Android récent | Chrome | Onglet et installé | Idem |
| Android d'entrée de gamme | Chrome | Onglet | Fluidité, GPS lent |
| Android | Samsung Internet | Onglet | Idem si disponible |

Consigner dans `docs/TESTS_TERRAIN.md` : modèle, version du système, navigateur, résultat, captures. **Définir ensuite les versions minimales prises en charge** et les afficher sur la page de connexion si le navigateur est trop ancien.

---

## 12. Tests

| Type | Contenu minimal |
|---|---|
| **Unitaires** | `GradingService` (tous les cas de RM-02), `GeoService` (distances connues, rayon, précision), `QrTokenService` (valide, expiré, falsifié, autre séance, slot précédent), `SessionStateService` (RM-10 avec `Carbon::setTestNow`), `StatsService` (absences à 0, justifiées neutres), `NameNormalizer` |
| **Intégration** | Inscription étudiant avec vérification d'e-mail (envoi simulé) ; mot de passe oublié ; première connexion CP ; scan réussi ; scan refusé pour chaque code d'erreur ; double scan ; confirmation/annulation/reconfirmation ; ajout manuel titulaire et CP ; présence `cp_gate` créée une seule fois ; CP/CPA présents sur la liste dès la création ; justification et retrait de justification ; entrée dans la liste du cours à la première confirmation ; classement ; exports générés ; séance programmée qui s'ouvre et se ferme seule ; scan avant `starts_at` donne 10 |
| **Sécurité** | Matrice routes × rôles (200/302/403) ; IDOR (un étudiant lit les données d'un autre) ; élévation de rôle à l'inscription ; CSRF ; limitation de débit ; énumération d'e-mails sur « mot de passe oublié » ; XSS dans les noms ; upload de faux fichier image ; absence de fuite de `qr_secret` et de mot de passe dans les réponses JSON ; en-têtes de sécurité |
| **Terrain (manuel)** | Matrice de la section 11.4, mesures GPS à l'ISIPA, connexion lente, caméra faible lumière, installation PWA, réception réelle des e-mails Brevo sur Gmail |

Exécuter la suite complète au moins une fois sur **MySQL** (et pas seulement SQLite).

---

## 13. Git et environnement

- Dépôt Git dès la phase 0. Branches `main` (stable) et `develop`, une branche par fonctionnalité.
- Messages de commit **en français** : `type(portée): description` (`feat`, `fix`, `test`, `docs`, `refactor`).
- `.gitignore` : `.env`, `vendor/`, `node_modules/`, `public/build/`, `public/hot`, `storage/logs`, `public/uploads/`.
- `.env.example` versionné avec **toutes** les variables :

```
APP_NAME="ISIPA Attendance"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://exemple.example
APP_TIMEZONE=Africa/Kinshasa
APP_LOCALE=fr

DB_CONNECTION=mysql
DB_HOST=
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=file
SESSION_SECURE_COOKIE=true
CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_CHANNEL=single

# E-mail via Brevo (jamais mail() de PHP). Valeurs à vérifier dans le compte Brevo.
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME="ISIPA Attendance"
MAIL_TIMEOUT=5

# Valeurs par défaut (modifiables ensuite dans les réglages)
ISIPA_GEO_LAT=
ISIPA_GEO_LNG=
ISIPA_GEO_RADIUS_M=100
ISIPA_GEO_MAX_ACCURACY_M=50
QR_TTL_SECONDS=15
QR_GRACE_SLOTS=1
GRADING_TOLERANCE_MINUTES=30
GRADING_STEP_MINUTES=30
GRADING_PENALTY_HALF_POINTS=2

# Compte titulaire initial (lu par le seeder, en local uniquement)
TEACHER_EMAIL=
TEACHER_INITIAL_PASSWORD=
```

- Un script `scripts/build-release` (shell) : `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, assemblage du dossier à téléverser selon la section 14.

---

## 14. Déploiement sur InfinityFree

1. Créer le compte d'hébergement, **activer le SSL gratuit**, choisir **PHP 8.3** dans le panneau.
2. Créer la base MySQL dans le panneau (noter hôte, nom, utilisateur, mot de passe).
3. Créer le compte **Brevo**, vérifier l'adresse d'expéditeur, noter les identifiants SMTP.
4. **En local** : `composer install --no-dev`, `npm run build`, `php artisan migrate --seed` sur une base locale vide, puis exporter en `.sql` (sans données de démonstration).
5. Importer le `.sql` via phpMyAdmin.
6. Organisation sur le serveur :
   - contenu de `public/` (dont `build/`, `uploads/`, `sw.js`, `manifest.webmanifest`) **à la racine de `htdocs`** ;
   - cœur Laravel (`app`, `bootstrap`, `config`, `routes`, `resources`, `storage`, `vendor`, `.env`…) dans `htdocs/core/` avec un `.htaccess` qui **interdit tout accès web** ;
   - adapter les chemins dans `index.php` vers `core/` ;
   - `.htaccess` racine : redirection HTTPS, réécriture vers `index.php`, interdiction des fichiers cachés.
7. Créer `.env` sur le serveur (via le gestionnaire de fichiers) avec `APP_DEBUG=false`, les identifiants de la base et ceux de Brevo.
8. Vérifier les droits d'écriture de `storage/` et `bootstrap/cache/`.
9. **Ne pas** mettre en cache la configuration (`config:cache`) en local pour le serveur : les chemins diffèrent.
10. Recette : inscription avec vérification d'e-mail réelle, connexion, changement de mot de passe obligatoire pour un CP, ouverture de séance, QR, scan sur iPhone **et** Android, confirmation, justification d'une absence, export.

Points d'attention à tester tôt : protection anti-robot de l'hébergeur sur les requêtes JavaScript, délai d'exécution des exports et de l'envoi d'e-mail, taille des photos, quota de requêtes.

Livrer un `README.md` (installation locale, build, déploiement pas à pas) et `docs/DECISIONS.md`.

---

## 15. Phases et critères de fin

| Phase | Contenu | Terminé quand |
|---|---|---|
| **0. Fondations** | Projet Laravel 13, Git, `.env.example`, fuseau, Vite, Bootstrap, layout avec la palette, structure de dossiers | L'application affiche une page de connexion stylée, responsive, déployable en local |
| **1. Comptes, rôles et e-mail** | Inscription étudiant avec vérification d'e-mail (Brevo), connexion, mot de passe oublié, rôles, seeder titulaire, création CP/CPA (avec fiche sur la liste), première connexion | Tests d'accès par rôle verts, e-mail réellement reçu |
| **2. Cours et séances** | Réglages, séances avec `opens_at`/`starts_at`/`ends_at`, ouvrir, clôturer, statut calculé sans cron | Tests RM-09 à RM-12 verts |
| **3. Services cœur** | `GradingService`, `GeoService`, `QrTokenService`, `AttendanceService`, `StatsService` avec tests unitaires | Tous les cas de RM-02, RM-05, RM-07, RM-13 verts |
| **4. CP/CPA** | Verrou GPS, QR dynamique, compte à rebours, présence `cp_gate`, journal `geo_checks` | QR visible uniquement scans ouverts + zone valide, présence du CP créée une fois |
| **5. Étudiant** | Scanner (avec repli photo), endpoint de scan, messages d'erreur par plateforme, tableau de bord simple | Scan de bout en bout sur **un iPhone et un Android réels** |
| **6. Titulaire** | Liste d'aujourd'hui, cases à cocher réversibles, confirmation groupée, ajout manuel (titulaire et CP), onglet Absents et justification, archive, audit | Appel nominal complet fonctionnel |
| **7. Statistiques** | Cartes, graphiques, classement, tableaux de bord des trois rôles | Chiffres vérifiés contre un jeu de données de test (absences à 0, justifiées neutres) |
| **8. Exports** | Bilan et fiche de séance en PDF et Excel | Fichiers ouverts et vérifiés |
| **9. PWA** | Manifest, service worker, page hors ligne, aide d'installation iOS, bouton d'installation Android | Installation réussie sur Android et sur iPhone, caméra et GPS vérifiés en mode installé |
| **10. Durcissement** | En-têtes, limitation de débit, suites sécurité et intégration, tests terrain de la section 11.4 | Checklist de la section 12 complète |
| **11. Déploiement** | Build de release, import SQL, mise en ligne, recette, README | Recette de la section 14 réussie en ligne |

---

## 16. Décisions

### Tranchées par l'utilisateur
| N° | Décision |
|---|---|
| T1 | Le CP et le CPA figurent sur la liste ; le titulaire confirme ou non leur présence (RM-18) |
| T2 | Absence non justifiée = 0 (RM-19) |
| T3 | Connexion des étudiants par e-mail (RM-20) |
| T4 | Tolérance de 30 minutes : 10/10 jusqu'à 8 h 30, 9 à partir de 8 h 31 (RM-01) |
| T5 | Fonctionnement correct sur iOS et Android (section 11) |
| T6 | Commentaires en français, termes métier en français (section 0) |

### Ouvertes (valeur par défaut appliquée)
| N° | Question | Valeur par défaut |
|---|---|---|
| D1 | Jusqu'à quand un scan est-il accepté ? | Jusqu'à la fin de la séance (cote plancher de 3/10 pour un cours de 4 h) |
| D2 | **Au-delà de 8 h 31, la cote baisse comment ?** | **À valider** : 1 point toutes les 30 minutes (donc 11 h = 5/10). Alternative : baisse par quart d'heure, avec une pénalité à fixer |
| D3 | Absences comptées depuis quand ? | Depuis la première présence confirmée de l'étudiant (le CP/CPA depuis la création du compte) |
| D4 | Rayon GPS et précision maximale | 100 m et 50 m, **à mesurer sur place** avec un iPhone et un Android |
| D5 | Rattacher une fiche manuelle à un compte étudiant créé plus tard | Action manuelle du titulaire, phase 6 si le temps le permet |
| D6 | Un compte lié à un seul téléphone | Hors v1 (pas d'identifiant matériel fiable dans une PWA) |
| D7 | Thème AdminLTE ou CSS maison | CSS maison avec la palette de la section 10 |
| D8 | CP et CPA connectés en même temps | Autorisé, ils voient le même QR |
| D9 | Connexion avec Google en plus de l'e-mail | Hors v1 ; possible ensuite avec Laravel Socialite |
| D10 | Noms de tables et de colonnes en français | Non, anglais (convention Laravel) ; libellés affichés en français |

---

## 17. Hors périmètre v1

Plusieurs cours ou plusieurs titulaires, balise Bluetooth, reconnaissance faciale, notifications push, mode hors ligne pour le scan, application mobile native, paiement, messagerie, e-mails de masse, import massif d'étudiants, connexion Google.

---

## Annexe A. Prompt de démarrage à donner à l'agent

```
Tu es un développeur Laravel senior. Le fichier PLAN_ISIPA_ATTENDANCE.md
(version 1.1) est ta spécification unique et fait foi.

Travaille phase par phase (section 15). Commence par la phase 0 :
- lis tout le plan avant d'écrire du code ;
- liste en 10 lignes maximum ce que tu as compris et les risques que tu
  vois, notamment sur InfinityFree (section 2.2) et sur iOS (section 11) ;
- puis réalise la phase 0 et arrête-toi pour validation.

Règles : ne rien ajouter hors périmètre ; toute règle métier dans un
Service testé ; le serveur décide de l'heure, de la cote et de la
validité du QR ; commentaires, textes d'interface et commits en
français ; identifiants de code en anglais ; un commit Git par étape
cohérente.
```
