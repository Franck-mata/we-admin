# Journal des Décisions — WeAdmin

Ce document consigne les choix d'architecture, les arbitrages techniques et les décisions prises lors de la conception et du développement de l'application WeAdmin pour l'ISIPA Shaumba.

---

## 1. Décisions tranchées par la spécification (Section 16 - T1 à T6)

| N° | Décision | Justification & Impact |
|---|---|---|
| **T1** | Le CP et le CPA figurent sur la liste du cours | Fiche `students` créée à l'initialisation du compte CP/CPA. Leur présence est proposée automatiquement (`source = cp_gate`) lors de la première génération de QR de la séance. Le titulaire confirme ou non. |
| **T2** | Absence non justifiée = 0 dans la moyenne | Incitation stricte à l'assiduité. L'absence justifiée est neutre (exclue du dénominateur). |
| **T3** | Authentification par adresse e-mail unique | Les étudiants s'inscrivent avec leur e-mail (vérification requise via Brevo). Pas d'utilisation de starter kits ni de Sanctum. |
| **T4** | Barème de ponctualité : 30 minutes de tolérance | Arrivée jusqu'à 8 h 30 = 10/10. À partir de 8 h 31 = 9/10, puis pénalité de 1 point par palier de 30 minutes. |
| **T5** | Compatibilité totale iOS et Android | Approche « navigateur d'abord » (Safari et Chrome). Fallback photo obligatoire si la caméra échoue. Gestion fine des autorisations GPS. |
| **T6** | Conventions de langue strictes | Français pour les textes d'interface, commentaires, statuts et commits. Anglais pour les identifiants techniques (tables, colonnes, classes, routes). Termes métier conservés en français. |

---

## 2. Décisions ouvertes avec valeur par défaut appliquée (Section 16 - D1 à D10)

| N° | Sujet | Valeur retenue |
|---|---|---|
| **D1** | Heure limite d'acceptation des scans | Accepté jusqu'à la fin de la séance (`now < ends_at`). Cote plancher de 3/10 pour un cours de 4 h. |
| **D2** | Décroissance de la cote après 8 h 31 | 1 point par palier de 30 minutes entières (8h31-9h00: 9, 9h01-9h30: 8, 9h31-10h00: 7, etc.). |
| **D3** | Point de départ du calcul des absences | À partir de la première présence confirmée de l'étudiant (pour le CP/CPA : dès la création du compte). |
| **D4** | Paramètres GPS initiaux | Rayon de 100 m et précision maximale de 50 m (à ajuster après mesures réelles sur le site de l'ISIPA Shaumba). |
| **D5** | Fiche manuelle créée avant inscription de l'étudiant | Rattachement manuel par le titulaire en phase 6. |
| **D6** | Verrouillage du compte sur un matériel unique | Hors v1 (non garanti de manière fiable dans une PWA mobile sans stockage persistant natif). |
| **D7** | Thème graphique | Bootstrap 5 + CSS modulaire basé sur la palette AdminLTE de la section 10. Pas de framework lourd ou starter kit. |
| **D8** | Connexion simultanée CP et CPA | Autorisée, ils partagent la même séance et affichent le même QR dynamique. |
| **D9** | Authentification tierce (Google OAuth) | Hors v1. Réservé pour une version ultérieure via Laravel Socialite. |
| **D10**| Nommage des tables et colonnes | Anglais selon les standards Laravel (`users`, `students`, `class_sessions`, `attendances`, etc.). |

---

## 3. Choix techniques d'infrastructure & hébergement

- **InfinityFree** :
  - Calcul dynamique du statut des séances à chaque requête (aucun Cron).
  - Traitement synchrone des tâches (`QUEUE_CONNECTION=sync`).
  - Stockage direct des avatars dans `public/uploads/avatars/` (aucun lien symbolique `storage:link`).
  - E-mails routés exclusivement par SMTP Brevo (port 587) avec timeout court de 5 secondes.
- **Frontend** :
  - Bootstrap 5 et CSS personnalisé segmenté (`variables.css`, `layout.css`, `components.css`, `dashboard.css`, `responsive.css`).
  - Vue.js 3 en îlots légers pour les composants dynamiques (QR scanner, compte à rebours, tableau d'appel en polling).

