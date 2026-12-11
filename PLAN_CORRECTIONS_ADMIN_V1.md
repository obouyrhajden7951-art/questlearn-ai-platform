# Plan de corrections admin V1 (Phase C) — à valider avant implémentation

Base : `AUDIT_ADMIN_QUESTLEARN_V1.md`. Règles : réutiliser l'existant, ne pas reconstruire,
aucune nouvelle table, migrations **ajoutées uniquement** si le schéma l'exige (additives, gardées par
`hasColumn` comme la 000016), jamais d'écriture sur `questlearn_ai` pendant les tests (SQLite isolée),
aucun fallback mock quand `VITE_USE_MOCK_DATA=false`.

## Décision schéma (une seule migration additive proposée)

Nouvelle migration `2026_01_01_000017_*` (données existantes préservées, défauts sûrs) :

1. `test_positionnement.statutTestPositionnement` enum `BROUILLON/PUBLIE/DESACTIVE` défaut `PUBLIE`
   (comportement actuel inchangé pour les tests existants) — publication/désactivation Phase 3A.
   Le passage étudiant n'expose que les tests `PUBLIE` (les anciens restent donc visibles).
2. `resultat_positionnement` : `statutValidation` enum `EN_ATTENTE/VALIDE/REVISE` défaut `EN_ATTENTE`,
   `commentaireAdmin` (text, nullable), `idAdminValidateur` (nullable, FK utilisateur),
   `dateValidationDiagnostic` (nullable) — validation Phase 3D **sans jamais modifier le score**.
3. `ressource.urlExterne` (varchar 500, nullable) — vidéo externe Phase 5 : `typeRessource=VIDEO`
   avec valeur présente ⇒ pas de fichier requis ; sinon fichier obligatoire comme aujourd'hui.
4. `cours.categorieCours` (varchar 100, nullable) — catégorie Phase 4A (optionnel, rétro-compatible).

> Alternative écartée : coder l'URL vidéo dans `cheminFichier` (casserait téléchargement/suppression physique).

## Phase 2 — Étudiants (frontend uniquement)

- `AdminStudentsView` réécrite sur `GET /admin/etudiants` (+ `courseApi` pattern existant) :
  recherche, filtre statut, pagination ; fiche détail (`GET /{id}`) avec groupe actuel/historique,
  progression (`/admin/statistics/students/{id}`), historique d'activité filtré ;
  actions : activer/désactiver (`PATCH statut`), changer de groupe (`POST changer-groupe`),
  créer un étudiant (formulaire sur `POST /admin/etudiants`).
- Libellés honnêtes : « Compte actif/inactif » (statut booléen réel) ≠ validation pédagogique (Phase 3).

## Phase 3 — Positionnement & diagnostic (prioritaire)

Backend :
- `TestPositionnement` : statut géré via update existant (`UpdateTestPositionnementRequest` étendu du champ,
  validation `in:`) ; `StudentPositionnementController` ne sert que les tests `PUBLIE`.
- Nouvel endpoint admin `PUT /admin/positioning-tests/{id}/results/{studentId}/validation`
  (Form Request dédiée) : `statutValidation ∈ {VALIDE, REVISE}`, `commentaireAdmin` optionnel ;
  enregistre validateur + date ; **interdit si déjà validé** sauf révision explicite (réponse 422 si
  même statut re-soumis — sémantique à confirmer en implémentation : refus du double-validé).
  Écriture `historique_activite` (décision admin).
- Diagnostic : pas de calcul nouveau côté serveur — l'UI affiche score, %, niveau estimé
  (avec mention « estimation indicative »), détail par question (bonne/fausse via `studentResult`),
  et les difficultés/maîtrises existantes (`/admin/ai/students/{id}/difficulties|mastery`) si présentes,
  sinon mention explicite « diagnostic partiel ».

Frontend :
- Admin : nouvelle page `/admin/positioning` (liste tests + statut, création, questions/options/barèmes,
  résultats par test, fiche diagnostic par étudiant avec validation/commentaire, file `EN_ATTENTE/VALIDE/REVISE`).
- Étudiant : nouvelle page `/student/positioning` (test du groupe ou `?id=`, réponses QCM/TEXTE,
  soumission, résultat + niveau ; statut de validation visible si l'admin l'a validé).

## Phase 4 — Cours, PDF, RAG

- Cours : brancher le champ catégorie (migration ci-dessus) dans formulaires existants.
- PDF : backend — `downloadFile` accepte `?inline=1` pour PDF/images
  (`Content-Disposition: inline` + `X-Content-Type-Options: nosniff`), téléchargement inchangé par défaut,
  toujours authentifié ; frontend — aperçu PDF (`<iframe>`/`<embed>` sur blob authentifié) + métadonnées
  existantes (titre, taille via blob, date) déjà affichables depuis l'API ressource.
- RAG : endpoint `POST /admin/cours/{id}/rag-index` → `RagCourseIndexingService::syncCourse` (synchrone,
  erreurs renvoyées au format existant du service) + bouton « Réindexer » dans le détail cours
  avec résumé (indexés/ignorés/supprimés/erreurs). Aucun indexage automatique à l'upload (cohérent avec l'existant).

## Phase 5 — Vidéos externes

- Backend : `StoreRessourceRequest` — si `typeRessource=VIDEO` et `urlExterne` présent : `fichier` nullable,
  URL validée (`url` + domaine dans allowlist configurable `config/pedagogie.php`
  : `youtube.com, youtube-nocookie.com, youtu.be, player.vimeo.com`), normalisation en URL d'intégration
  (`/embed/{id}`) côté serveur ; `RessourceService` n'écrit aucun fichier dans ce cas ; téléchargement
  d'une ressource externe → 422 explicite. `UpdateRessourceRequest` aligné.
- Frontend : formulaire ressource avec bascule « Fichier / URL externe (vidéo) », aperçu `<iframe>`
  sandboxé uniquement pour les domaines autorisés ; jamais d'HTML utilisateur injecté.
- Étudiant : la leçon expose `urlExterne` (ressource étudiante) et le lecteur l'affiche en iframe sandboxé.

## Phase 6 — Groupes

- `AdminGroupsView` réécrite sur l'API : liste (avec cours+parcours associés), création/édition,
  membres (ajout/retrait via `/{id}/etudiants`), étudiants éligibles (sélection depuis `/admin/etudiants`).
  La page `/admin/chapters` décorative est supprimée au profit du détail cours réel.

## Phase 7 — Supervision

- `AdminStatisticsView` branchée sur `/admin/statistics/global|groups|challenges` (fin des valeurs codées en dur).
- « Étudiants à risque » dashboard : calcul backend réel minimal dans `AdminStatisticsService`
  (3 échecs sur un défi / difficultés actives / inactifs > 30 j) exposé via l'endpoint étudiant existant
  ou le dashboard — proposition : nouveau champ `etudiants_a_risque` paginé dans `statistiquesEtudiant` existant
  non suffisant → petit endpoint `GET /admin/statistics/students/at-risk` (réutilise les tables existantes).
- Fiche étudiant (Phase 2) = vue de suivi individuel (cours via groupe, tentatives via `/admin/tentatives`,
  scores/progression via statistics, diagnostic via Phase 3, historique via activity-history).
- Page Notifications admin : liste `GET /admin/notifications`, détail, marquer lu, décision
  (`POST /admin/decisions` existant) ; suppression du concept mocké « soumissions de groupe » de la page validation défis.
- Conditionner à `isMockEnabled()` les fallbacks mock de `ChallengeService`, `ChallengeAttemptService`,
  `aiAnalysisService` (retrait de l'option « forcer mock » en mode réel).

## Phase 8 — Historique administratif

- Ajout d'une méthode générique `actionAdmin(...)` à `HistoriqueActiviteService` (même table, `idAdministrateur` déjà prévu).
- Appels (tolérants aux erreurs, pattern existant) : création/publication d'un cours, ajout/suppression de ressource,
  création d'un test + validation de diagnostic, affectation/changement de groupe, changement de statut étudiant,
  décision administrative (via la méthode `decisionAdmin` existante, enfin appelée depuis le flux de décision).
- Consultation : onglet « Journal d'audit » dans la fiche/page dédiée via `GET /admin/activity-history`
  (déjà filtré par type/dates) — aucun503 de modification : pas d'endpoint d'écriture sur l'historique.

## Hors périmètre V1 (différé explicitement)

- Pages parcours/salles/personnages : différées (backend prêt, montage par API/seed) — à acter.
- Examens UI complète : brancher la liste réelle dans `AdminExamsView` (lecture) ; l'édition fine reste par API.
- Workflow « demandes d'inscription » : inexistant dans le schéma actuel — non créé (décision à valider).

## Validation (Phases 9–10, après implémentation, base isolée uniquement)

1. Nouveaux tests Feature : validation diagnostic (dont double validation refusée, score inchangé),
   test non publié invisible étudiant, vidéo externe (URL autorisée/interdite, pas de fichier),
   aperçu PDF inline vs téléchargement, endpoint RAG (service mocké FastAPI), at-risk, journal d'audit.
2. Suite complète PHPUnit + build + scripts frontend (non-régression 548).
3. E2E navigateur sur SQLite isolée : admin crée groupe→affecte étudiant→crée cours+PDF+vidéo→publie→
   crée test de positionnement→étudiant le passe→admin valide le diagnostic→étudiant voit cours+défis.
4. `RAPPORT_VALIDATION_ADMIN_V1.md`.

## Partie C (production) — après validation admin uniquement

`AUDIT_PRODUCTION_QUESTLEARN_V1.md` (config, env, CORS/Sanctum, HTTPS, secrets, RAG/Ollama, performances),
puis choix d'hébergement documenté **sans inventer de domaine**, et déploiement uniquement sur autorisation explicite.
