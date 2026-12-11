# Rapport de test complet — QuestLearn AI (étudiant + admin + liaison)

Date : 2026-12-10 · PHP 8.6 / Laravel 13 · MariaDB 10.11 (`questlearn_ai`) · React 19 / Vite 8

## Méthode

1. Suite automatisée backend complète (`vendor/bin/phpunit`) comme utilisateur des deux rôles.
2. Audit statique des services/dashboards croisé avec le schéma SQL réel (`questlearn_ai_final_v3.sql` + migrations).
3. Test E2E en conditions réelles : API démarrée sur la base de démonstration, parcours HTTP complets
   (inscription, mauvais mot de passe, logins étudiant/admin, dashboards, accès croisés interdits).
4. Test navigateur (UI réelle sur `localhost:5173`) : connexion étudiant → dashboard, connexion admin → dashboard.

## État initial

| Suite | Résultat |
|---|---|
| Unit (38 tests) | OK |
| Feature (506 tests) | **50 erreurs + 8 échecs** |
| Frontend `npm run build` | OK (warning bundle > 500 kB) |

## Bugs de production corrigés

1. **Dashboard étudiant/admin en HTTP 500** — `StudentStatisticsService:170` et `AdminStatisticsService`
   (analyse des défis) sélectionnaient la colonne inexistante `defi.nomDefi` (le schéma réel est `titreDefi`).
   Corrigé en `d.titreDefi as titreDefi` + clé de sortie `titreDefi` (frontend `StudentResultsView` aligné).
2. **Contexte pédagogique IA cassé** — `PedagogicalContextService:28` chargeait la relation inexistante
   `Chapitre::objectifs` (réelle : `objectifsPedagogiques`) → exception à chaque construction de contexte chatbot.
3. **Historique d'activité jamais alimenté** — `HistoriqueActiviteService` n'avait **aucun appelant** :
   les écrans « historique » admin/étudiant étaient toujours vides en production.
   - `connexionEtudiant(int, ?string $email = null)` : e-mail devenu optionnel.
   - `AuthController@login` trace désormais la connexion étudiante (échec d'écriture non bloquant, loggé).
   - `TentativeController` trace le début et la fin de chaque tentative de défi.
4. **Score moyen global admin absent** — ajout de `score_moyen_global` à `AdminStatisticsService::statistiquesGlobales()`.
5. **Scores JSON entiers** — `10.0` encodé `10` par PHP : `JSON_PRESERVE_ZERO_FRACTION` ajouté aux réponses
   positionnement (submit/résultats) et examens (questions/corrections).
6. **Factories manquantes** — `UtilisateurFactory`, `CoursFactory`, `ChapitreFactory` créées
   (+ mapping PSR-4 `Database\Factories\`/`Seeders\` absent de `composer.json`, sans Faker qui n'est pas installé).
7. **Migration XP incompatible MariaDB** — `2026_01_01_000013` : le CHECK multi-colonnes
   `chk_transaction_xp_une_source` est rejeté par MariaDB (SQLSTATE 1901).
   Remplacé par des triggers `SIGNAL` idempotents + CHECK montant gardé idempotent.

## Tests corrigés (fixtures/contrats, pas le comportement)

Les fichiers `AdminDashboardTest`, `StudentDashboardTest`, `AdminExamTest`, `AdminPositionnementTest`
étaient écrits sur un schéma fictif (`idAdministrateur`, `nomDefi`, `motifTransaction`, enveloppe
`statut/donnees` inexistante…). Ils ont été alignés sur le contrat réel (`data`/`meta`, clés snake_case
des services, colonnes des migrations) sans changer leur intention. Idem `AIChatbotCompanionTest`
(mock du client RAG au lieu de `Http::fake` masqué par celui du `setUp`, casse d'une chaîne attendue).

## Liaison admin ↔ étudiant réalisée

- **Backend** : les écritures étudiant alimentent désormais l'historique visible par l'admin
  (connexion, début/fin de défi). Preuve E2E : la connexion de l'étudiant démo a créé la ligne
  `historique_activite #1` retrouvée dans `GET /admin/activity-history` **et** `GET /etudiant/activity-history`.
- **Frontend admin** : `AdminDashboardPage` était 100 % mockée. Nouveau `AdminDashboardService`
  branché sur `/admin/dashboard` + `/admin/statistics/groups` + `/admin/activity-history`
  (fallback mock uniquement si `VITE_USE_MOCK_DATA=true`, déjà à `false` dans `frontend/.env`).
  Bannière « DONNÉES RÉELLES », en-tête de bienvenue branché sur les vraies stats (fin du « 189 étudiants » codé en dur).
- **Frontend étudiant** : fin du fallback mock silencieux qui masquait le crash 500 du dashboard
  (erreur propagée si mock désactivé, page avec état d'erreur propre).

## Base de démonstration migrée

La base `questlearn_ai` (import SQL v3) n'avait ni table `migrations`, ni les tables phases 10–13
(`examen…`, `historique_activite`, `regle_xp`, `transaction_xp`, `badge…`). Sauvegarde préalable
(`questlearn_backup_pre_migrate.sql`, dossier temp), puis `php artisan migrate` : 17 migrations,
données démo intactes (3 utilisateurs, 2 cours, 3 défis, 2 tentatives).

## Résultats après corrections

| Contrôle | Résultat |
|---|---|
| `vendor/bin/phpunit` (Unit + Feature) | **544/544 OK** (1852 assertions) |
| `npm run build` | OK (warning bundle 1,56 MB > 500 kB préexistant) |
| Tests scripts frontend (auth, cours, défis, dashboard étu., apprentissage, escape game) | OK (6/6, 18/18, 20/20, 13/13, 14/14, 15/15) |
| `npm run lint` | OK, warnings préexistants uniquement (imports inutilisés) |
| E2E API réel (base démo) | Logins 200 / mauvais MDP 401 / dashboards étu+admin 200 / accès croisés 403 / sans token 401 / inscription 201 |
| E2E navigateur | Dashboard étudiant : 5 étoiles, 2 missions (valeurs réelles DB) · Dashboard admin : 1 étudiant, 1 groupe, 1 cours, 3 défis, 100 % réussite, 0 erreur console |

## Ce qui reste à ajouter / améliorer

1. **Vues admin encore mockées** : `AdminStudentsView` (liste mockée), analyse IA admin
   (`MockAIAnalysisService`) — à brancher sur `/admin/etudiants`, `/admin/ai/students…` (endpoints prêts et testés).
2. **Dashboard étudiant** : les sections cours/missions restent remplies par le mock
   (`StudentDashboardService` ne remplace que gamification + activités) — mapper `/etudiant/cours` et `/etudiant/defis`.
3. **Métriques admin manquantes côté backend** : période précédente pour les deltas,
   étudiants à risque (difficultés/échecs), série quotidienne — le graphique actuel est reconstruit
   depuis l'historique d'activité côté frontend.
4. **Historique** : brancher aussi lecture de leçon, utilisation d'indice, messages IA, passage de salle,
   décisions admin (méthodes prêtes dans `HistoriqueActiviteService`, aujourd'hui seuls login + tentatives sont câblés).
5. **Données démo** : aucun test de positionnement pour le groupe démo (`GET /etudiant/positioning-test` → 404,
   comportement correct mais à seeder) ; 1 seul étudiant démo actif.
6. **Services IA externes non vérifiés en réel** : RAG FastAPI (`:8010`) et Ollama/Cloudflare non démarrés ici —
   le chatbot répond proprement 503 quand le RAG estdown ; faire un test avec le service lancé + clés réelles.
7. **Outillage** : `php artisan test` n'existe pas (package collision absent) → documenter `vendor/bin/phpunit`
   ou l'installer ; warnings lint (~90 imports/variables inutilisés) ; code-splitting du bundle JS.
8. **Hygiène repo** : le dépôt Git n'a **aucun commit** (tout est non suivi) — premier commit à faire ;
   mots de passe démo publics (`Admin12345!`…) — réservés au dev, à forcer via variables d'environnement en prod.
