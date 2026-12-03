# PROMPT POUR L'AGENT IA — Révision de la logique métier, GPS, responsive et multi-auditoires

## 0. Comment travailler (à lire en premier)

Tu interviens sur une application web existante de gestion de présence (QR code + géolocalisation) utilisée par des étudiants, des professeurs et des CP/CPA (délégués de promotion).

Règles de travail :
1. **Explore d'abord le code** (routes, modèles/schéma de base de données, middlewares d'auth, composants de layout/sidebar, page de scan QR, styles). Ne suppose rien : base-toi sur ce qui existe.
2. **Avant de coder, écris un court plan** (fichiers touchés, migrations nécessaires, risques). Si une ambiguïté bloque réellement, pose la question ; sinon, prends l'hypothèse la plus raisonnable et signale-la clairement.
3. **Travaille point par point**, dans l'ordre ci-dessous (1 → 5). Après chaque point : liste des fichiers modifiés, ce qui a changé, comment tester.
4. **Ne casse pas l'existant** : les données actuelles (auditoire AP2A) doivent continuer à fonctionner après migration.
5. **La sécurité et l'isolation des données se font côté serveur** (requêtes filtrées, vérifications d'autorisation), jamais seulement en masquant des éléments dans l'interface.
6. Écris du code propre, sans duplication, avec des noms clairs. Ajoute des tests pour la logique critique (permissions, isolation par auditoire).

---

## 1. Rôles et séparation des responsabilités (présences)

### Contexte
Il n'y a que **deux types de responsables** dans l'application :

- **Professeur** : prend en charge **un seul cours**. Il gère les séances de présence de ce cours et ses listes de présence, et peut effectuer toutes les actions qui lui sont accordées.
- **CP / CPA** : en plus de leurs droits, ils ouvrent **d'autres activités** (liste de département, autres cours, etc.).

### Problème actuel
La logique est mélangée entre le professeur et le CP/CPA, surtout autour des séances de présence.

### Règle métier à implémenter
**Chaque séance appartient à celui qui l'a déclenchée, et seulement à lui.**

- Une séance ouverte par un CP/CPA (pour n'importe quelle activité autre que le cours du prof) :
  - sa liste de présence est visible **uniquement dans l'espace du CP/CPA** ;
  - elle a **ses propres coordonnées géographiques** (celles définies par le CP/CPA), totalement indépendantes de celles du prof ;
  - le professeur **ne la voit pas, ne sait même pas qu'elle existe**.
- Une séance ouverte par le professeur : sa liste de présence est visible **uniquement pour lui** (et ce qui est prévu pour les étudiants qui scannent).
- Les activités du CP/CPA ne doivent jamais influencer celles du prof (statut « séance active », coordonnées, listes, statistiques, exports, notifications).

### À faire
- Ajouter/vérifier sur chaque séance : `owner_id` (créateur), `owner_role` (prof | cp | cpa), `activity_type`/`course_id`, `auditoire_id`, coordonnées GPS + rayon propres à la séance.
- Toutes les requêtes de séances et de listes de présence doivent être filtrées par propriétaire (`owner_id = utilisateur courant`) et par auditoire, **côté serveur**.
- Vérifier aussi l'accès direct par URL/ID (empêcher l'IDOR : un prof ne doit pas pouvoir ouvrir la liste d'un CP en devinant l'ID, et inversement).
- Vérifier que l'état « séance active » est calculé **par propriétaire**, pas globalement.
- Auditer tous les endroits où ces données remontent : tableaux de bord, exports (PDF/Excel), compteurs, temps réel (websocket/polling).

### Critères d'acceptation
- Un CP/CPA active une séance → le professeur ne voit aucune trace (ni liste, ni statut, ni coordonnées, ni compteur).
- Un professeur active une séance → ses coordonnées et sa liste ne sont visibles que dans son espace.
- Les deux peuvent avoir une séance active en même temps avec des coordonnées différentes, sans interférence.
- Appel API direct avec l'ID d'une séance d'un autre propriétaire → refus (403/404).

---

## 2. Sidebar cohérente sur toutes les interfaces

### Problème
Selon l'onglet ouvert, la sidebar perd des onglets ou change de style.

### Règle métier
La sidebar doit **garder tous ses onglets et le même style sur toutes les pages**, quelle que soit la page ouverte.

### À faire
- Utiliser **un seul composant Sidebar dans un layout partagé** (pas une sidebar recopiée dans chaque page).
- Définir les éléments du menu **dans une seule configuration centralisée par rôle** (prof, cp, cpa, étudiant), et non page par page.
- L'onglet actif est seulement mis en surbrillance ; il ne change jamais la liste des onglets.
- Même style, mêmes tailles, mêmes icônes partout ; version mobile (tiroir/drawer ou barre) cohérente avec la version bureau.
- Les onglets affichés dépendent **uniquement du rôle** (et des permissions), jamais de la page courante.

### Critères d'acceptation
- En naviguant sur tous les onglets d'un rôle, la liste des onglets reste identique.
- Aucun doublon de code de sidebar dans le projet.

---

## 3. Géolocalisation fiable (priorité haute, surtout iPhone)

### Problème
Souvent, pour que le scan QR fonctionne, l'utilisateur doit actualiser la page plusieurs fois avant que la position soit acceptée. Le problème touche surtout **iPhone (Safari et Chrome iOS, toutes versions récentes et anciennes)** et certains téléphones Android. Le GPS ne doit **jamais** être un fardeau.

### Objectif
Dès que l'utilisateur clique sur **« Scanner »**, le navigateur demande **immédiatement** l'autorisation de géolocalisation, et le scan se fait sans défaut ni rechargement de page. Une **solution unique, robuste et identique pour tous les navigateurs**.

### Pistes techniques à appliquer (vérifie chacune dans le code)
1. **Déclencher la permission dans le geste utilisateur** : appeler `navigator.geolocation.getCurrentPosition(...)` **directement dans le handler du clic « Scanner »**, de façon synchrone, **avant** (ou en même temps que) l'ouverture de la caméra. Sur iOS Safari, un appel fait après un `await` long, un `setTimeout` ou en dehors du geste peut ne jamais afficher la demande ou échouer silencieusement. Lancer les deux demandes (caméra + position) dans le même tick du clic.
2. **HTTPS obligatoire** (la géolocalisation ne marche pas en HTTP, sauf localhost). Vérifier le certificat et l'absence de contenu mixte.
3. **En-têtes** : vérifier que `Permissions-Policy` n'interdit pas `geolocation` et `camera` pour le site (`geolocation=(self), camera=(self)`), et qu'aucun iframe ne bloque la permission.
4. **Pas de dépendance à l'API Permissions seule** : `navigator.permissions.query({name:'geolocation'})` n'est pas fiable sur les anciens Safari. L'utiliser seulement comme amélioration progressive (try/catch), jamais comme condition bloquante.
5. **Stratégie d'acquisition en deux temps** :
   - première tentative `enableHighAccuracy: true`, timeout raisonnable (ex. 8–10 s) ;
   - si timeout/POSITION_UNAVAILABLE → seconde tentative `enableHighAccuracy: false`, `maximumAge` tolérant (ex. 30–60 s) ;
   - éventuellement `watchPosition` court pour « réchauffer » le GPS pendant que la caméra s'initialise, puis `clearWatch` ;
   - réutiliser une position récente en cache (`maximumAge`) pour éviter de redemander.
6. **Gestion explicite des erreurs** (`error.code` 1/2/3) avec messages clairs en français et boutons d'action :
   - permission refusée → expliquer **comment réactiver** (instructions spécifiques iPhone : Réglages › Confidentialité › Service de localisation › Safari ; Android : paramètres du site) + bouton « Réessayer » **sans recharger la page** ;
   - position indisponible / timeout → bouton « Réessayer » ;
   - service de localisation désactivé sur l'appareil → message dédié.
7. **Ne jamais exiger un rechargement** : l'écran de scan doit pouvoir être relancé (retry) par un simple clic, avec un état de chargement visible (« Recherche de votre position… »).
8. **Le scan QR ne démarre la validation qu'une fois la position obtenue** (ou propose de réessayer), pour éviter les scans rejetés faute de coordonnées.
9. **Compatibilité** : tester/prévoir Safari iOS (anciennes versions incluses), Chrome iOS (WebKit), Chrome/Firefox/Samsung Internet Android, navigateurs intégrés (WebView WhatsApp/Facebook/Instagram) — dans ces WebViews, détecter le cas et inviter l'utilisateur à ouvrir le lien dans Safari/Chrome.
10. **Côté serveur** : tolérance raisonnable sur la précision (`coords.accuracy`) et sur l'âge de la position (`timestamp`) ; ne pas rejeter une présence valide à cause d'une précision GPS moyenne si l'utilisateur est dans le rayon avec marge d'erreur justifiée. Journaliser la précision pour pouvoir diagnostiquer.
11. Regrouper toute cette logique dans **un seul module/hook réutilisable** (ex. `useGeolocation` / `geoService`) utilisé par toutes les pages de scan.

### Critères d'acceptation
- Un clic sur « Scanner » → la demande de permission apparaît immédiatement au premier usage, puis le scan fonctionne sans actualiser.
- Après un refus, l'utilisateur voit comment corriger et peut réessayer sans recharger.
- Même comportement sur Safari iPhone, Chrome iPhone, et Android (anciens et récents).

---

## 4. Responsive complet (tous écrans, anciens et récents)

### Objectif
Le site doit être parfaitement utilisable sur tout écran : petits téléphones (≈320 px), Android anciens et récents, iPhone (différentes versions d'iOS), tablettes, laptops, grands écrans.

### Approches à appliquer
- **Mobile-first** : styles de base pour mobile, puis `min-width` pour tablette/bureau. Breakpoints cohérents (ex. 480 / 768 / 1024 / 1280).
- Balise `<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">`.
- **Hauteurs** : éviter `100vh` seul (bug barre d'adresse iOS/Android) ; utiliser `100dvh` avec repli `100vh` (et `-webkit-fill-available` pour anciens iOS).
- **Safe areas iPhone** (encoche, barre d'accueil) : `env(safe-area-inset-*)`.
- **Champs de formulaire** : `font-size ≥ 16px` pour éviter le zoom automatique d'iOS ; cibles tactiles ≥ 44×44 px.
- **Layouts** : Flexbox/Grid avec repli pour anciens navigateurs ; `gap` à vérifier sur anciens Safari (< 14.1) ; éviter les largeurs fixes en px, préférer `%`, `rem`, `clamp()`, `minmax()`.
- **Tableaux de présence** : défilement horizontal contrôlé ou affichage en cartes sur mobile ; pas de débordement de page.
- **Sidebar** : tiroir/drawer sur mobile, fixe sur grand écran (cohérent avec le point 2).
- **Images/QR** : `max-width: 100%`, `height: auto`, QR redimensionné selon l'écran en gardant sa lisibilité.
- **Compatibilité navigateurs** : configurer `browserslist` + Autoprefixer (préfixes `-webkit-`), polyfills nécessaires, tester sans dépendre de fonctionnalités CSS trop récentes sans repli.
- **Textes** : tailles fluides (`clamp`), pas de coupure de texte ni de boutons qui débordent ; supporter l'orientation portrait et paysage.
- Parcourir **chaque page/composant** et corriger ; ne pas se limiter à quelques écrans.

### Critères d'acceptation
- Aucune barre de défilement horizontale involontaire de 320 px à 1920 px.
- Tous les boutons et formulaires utilisables au doigt.
- Vérification documentée sur au moins : 320, 375, 414, 768, 1024, 1440 px.

---

## 5. Nouvelle fonctionnalité : gestion par auditoire (multi-promotions)

### Contexte
Aujourd'hui il n'existe qu'**un seul auditoire : AP2A**. Il faut ajouter d'autres auditoires : **P1A, P1C, AP2B, P2A, P2B, P1D, …** et pouvoir en ajouter d'autres plus tard (la liste doit être extensible **sans modifier le code**).

### Règles métier
1. **Indépendance totale** : chaque auditoire fonctionne indépendamment des autres dans **toutes** les activités et données (étudiants, séances, listes de présence, activités CP/CPA, statistiques, exports, coordonnées GPS, etc.). Aucune fuite de données entre auditoires.
2. **Nouvel auditoire = vide** au départ, jusqu'à ce que des étudiants s'inscrivent en le choisissant.
3. **Inscription** : ajouter un champ **« Auditoire »** (liste déroulante alimentée par la base de données) obligatoire dans le formulaire d'inscription. Après inscription/connexion, l'étudiant est **redirigé vers l'espace de son propre auditoire**.
4. **CP/CPA de chaque auditoire** : ils sont **créés par le professeur**. La logique de connexion des CP/CPA **reste exactement la même qu'aujourd'hui**.
5. **Le professeur reste le « monteur » de l'ensemble** : lorsqu'il crée un CP ou CPA pour un auditoire, il **identifie aussi le cours principal** qui sera donné dans cet auditoire (association auditoire ↔ cours principal ↔ CP/CPA).
6. Un CP/CPA ne voit et ne gère **que son auditoire**.

### À faire
- Créer l'entité **Auditoire** (id, code, nom, actif, date de création…) et ajouter `auditoire_id` (clé étrangère) sur toutes les tables concernées : étudiants, CP/CPA, cours/activités, séances, présences, etc.
- **Migration** : rattacher toutes les données existantes à **AP2A** ; créer les nouveaux auditoires (P1A, P1C, AP2B, P2A, P2B, P1D) **vides**.
- Interface prof : gérer les auditoires (créer/lister), créer un CP/CPA **avec** son auditoire et le **cours principal** associé.
- **Scoping systématique côté serveur** : un middleware/mécanisme central qui injecte `auditoire_id` de l'utilisateur dans toutes les requêtes (pas de requête sans filtre d'auditoire pour étudiants et CP/CPA).
- Vérifier la cohérence avec le point 1 (propriété des séances) : une séance appartient à un propriétaire **et** à un auditoire.
- Vérifier la sidebar (point 2) : mêmes onglets, contenu filtré par auditoire.
- Tests : un étudiant/CP de P1A ne peut accéder à aucune donnée de AP2A (et inversement), y compris par appel API direct.

### Hypothèses à confirmer / signaler (ne pas bloquer, mais l'écrire dans le plan)
- Le professeur voit-il tous les auditoires qu'il a montés (vue globale) tout en gardant la règle du point 1 sur les séances des CP/CPA ? Par défaut : il gère la configuration (auditoires, CP/CPA, cours principal) mais **ne voit pas les listes de présence des activités CP/CPA**.
- Un étudiant peut-il changer d'auditoire après inscription ? Par défaut : non (modification par le professeur uniquement).

---

## 6. Livrable final attendu
1. Résumé de ce qui a été fait pour chacun des 5 points.
2. Liste des migrations de base de données et comment les exécuter.
3. Liste des hypothèses prises.
4. Comment tester chaque critère d'acceptation (étapes concrètes, y compris sur iPhone).
5. Risques restants éventuels.
