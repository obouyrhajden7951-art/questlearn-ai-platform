# Rapport E2E — Parcours étudiant V1 (Phase D)

Date : 2026-12-10 · Audit : `AUDIT_PARCOURS_ETUDIANT_V1.md` · Plan : `PLAN_CORRECTIONS_V1.md`

## Règles respectées

- **Aucune écriture sur la base principale `questlearn_ai`** : vérifié en fin de mission
  (compteurs inchangés : 3 utilisateurs, 2 tentatives démo).
- Deux niveaux de test isolés : (1) PHPUnit sur SQLite `:memory:` avec données contrôlées ;
  (2) pile HTTP réelle sur SQLite fichier temporaire (`e2e_v1.sqlite`, API `:8081`, Vite `:5174`),
  parcours navigateur complet. Aucune donnée fictive présentée comme un succès :
  chaque score ci-dessous provient des réponses serveur (correction RG-92/93).

## Corrections appliquées (Phase C)

| # | Fichier | Correction |
|---|---|---|
| F1 | `frontend/.../StudentChallengeService.ts` | URLs `/etudiant/tentatives/…` (étaient sans préfixe → 404) ; `saveAnswer` mappe `{idQuestion, idOption, contenuReponseEtudiant}` ; `submitAttempt` persiste chaque réponse puis soumet ; fallbacks mock uniquement si `VITE_USE_MOCK_DATA=true`, sinon erreur propagée ; ajout `listChallenges()` |
| F2 | `StudentChallengesView.tsx` | Défi résolu par `state.challengeId` → `?defiId=` → premier défi accessible (fin du `getChallenge(1)` codé en dur) |
| F3 | `EtudiantLeconResource.php` + `StudentLearningService.ts` | Ressource enrichie (`chapitre` + `cours` chargés) ; frontend lit le vrai champ `contenuLecon`, contexte réel, ressources mappées |
| F4 | `StudentLearningService.ts`, `StudentMissionsView.tsx` | Listes vides/erreurs honnêtes si mock désactivé ; objectifs pédagogiques réels mappés ; champ `consigne` lu correctement |
| F5 | `EtudiantCoursController.php`, `LessonLearningPage.tsx` | Lecture tracée via `HistoriqueActiviteService::lectureLecon` (existant, tolérant aux erreurs) ; suppression de la fausse persistance « leçon terminée » |
| F6 | `StudentResultsView.tsx` | Gain d'étoiles inventé retiré (`—`) |
| F7 | `GameMissionPage.tsx` | Bouton mission → navigation vers le vrai défi (`idDefiAssocie`) au lieu d'un `alert()` |

Aucune migration modifiée/ajoutée, aucune règle métier touchée.

## E2E 1 — PHPUnit isolé (`ParcoursEtudiantV1E2ETest`, 4 tests / 109 assertions)

Données contrôlées : admin, étudiant (mot de passe réel `Secret12345`), groupe/parcours cohérents,
cours `PUBLIE`, leçon au contenu marqueur, 2 salles (1 `DEBLOQUEE`, 1 `VERROUILLEE`),
défi QCM `VALIDE` (seuil 6/10, 2 questions), règles XP seedées dans le test.

| Scénario | Résultat vérifié |
|---|---|
| Login réel → cours → chapitre → **leçon (contenu exact + contexte) + trace `lecture_lecon`** | PASS |
| Défi : corrigés masqués (`estCorrecteOptionReponse` absent) | PASS |
| Réponses correctes → submit → `REUSSIE` **10/10**, 2 réponses persistées, salle 1 `TERMINEE`, salle 2 `DEBLOQUEE`, XP en base | PASS |
| Résultats : `score-evolution` (titre + 10), progression 50 %, dashboard après **logout/relogin** identique | PASS |
| Cohérence admin : `/admin/tentatives/{id}` 200, stats étudiant `defis_realises=1`, `score_moyen=10` | PASS |
| Réponses incorrectes ×3 → `ECHOUEE` 0/10, notification admin `NON_LUE`, 3 pertes d'étoiles, salle non terminée | PASS |
| 4ᵉ démarrage après 3 échecs → **403**, toujours 3 tentatives | PASS |
| Reprise : réponse partielle → logout/relogin → même tentative `EN_COURS` reprise avec sa réponse, puis réussite 10/10, 1 seule tentative en base | PASS |
| Non autorisés : autre étudiant (cours `[]`, cours/leçon/défi/start 403, tentative d'autrui 404) ; sans token 401 ; admin sur routes étudiant 403 ; étudiant sur dashboard admin 403 | PASS |
| Erreurs métier : option d'une autre question → 422 ; double soumission → 422 | PASS |

## E2E 2 — Navigateur réel sur pile isolée (SQLite fichier, API :8081, Vite :5174, mock désactivé)

Parcours exécuté dans le navigateur avec l'étudiant de test seedé dans la base isolée :

1. Connexion UI → dashboard étudiant (données réelles, 5 étoiles).
2. `/student/courses` → « Cours Pilote V1 » réel → détail → chapitre → leçon :
   **contenu réel `CONTENU_PILOTE_LECON_V1 : les boucles…` affiché** (avant correction : contenu mocké).
3. `/student/missions` → quête « Défi Pilote V1 » → clic → page défis sur **ce** défi.
4. Démarrer → réponses fausses (« 5 », « La condition ») → Soumettre → **« Score insuffisant — Score obtenu : 0 / 10 »** (réel, persisté).
5. Nouvelle tentative → réponses justes (« 4 », « La boucle ») → Soumettre → **« Bravo ! Défi validé — Score obtenu : 10 / 10 »**.
6. Résultats : relevé avec les 2 tentatives (0/10 ECHEC, 10/10 VALIDE), moyenne 5.0, impact étoiles `—` honnête.
7. Déconnexion → reconnexion → résultats identiques (persistance prouvée).
8. Aucune erreur console pendant le parcours.

État final de la base isolée (lecture seule) : `tentative` = 2 (ECHOUEE 0, REUSSIE 10) ;
`reponse_etudiant` = 4 ; salle 1 `TERMINEE`, salle 2 `DEBLOQUEE` ; `historique_activite` =
connexions + lectures + débuts/fins de défi ; `transaction_xp` = 4 ; `transaction_etoile` = 2 (dotation + perte d'échec).

## Non-régression

- PHPUnit complète : **548/548 OK** (544 antérieurs + 4 nouveaux E2E, 1961 assertions).
- `npm run build` : OK. Scripts frontend (auth/cours/défis/dashboard/apprentissage/escape-game) : OK.
- Lint : aucun nouveau warning bloquant (une dépendance d'effet de la vue défis a été corrigée).

## Matrice après corrections

| Fonctionnalité | Backend | Frontend | Persistance | État |
|---|---|---|---|---|
| Connexion | PASS | PASS | PASS | **PASS** |
| Liste des cours | PASS | PASS (vide honnête si aucun cours) | — | **PASS** |
| Lecture des leçons | PASS | PASS (vrai contenu) | PARTIAL (trace de lecture ; pas de statut « terminée » persistant — hors schéma V1) | **PARTIAL** |
| Liste des défis | PASS | PASS | — | **PASS** |
| Soumission des réponses | PASS | PASS (réponses persistées puis soumises) | PASS | **PASS** |
| Correction | PASS | PASS (score serveur affiché) | PASS | **PASS** |
| Progression | PASS | PARTIAL (dashboard réel ; escape-game : carte réelle, salles détail mockées) | PASS | **PARTIAL** |
| Résultats | PASS | PASS (étoiles `—` honnête) | PASS | **PASS** |

## Restes connus (hors V1 minimal, inchangés)

Sections cours/missions du dashboard étudiant encore issues du template mock (indicateurs réels) ;
détail de salle escape-game (`getRoomById`/`canAccessRoom`) mocké ; leçons non listées sur la page
détail du cours (« 0 leçon » : le backend ne charge pas les leçons dans le détail cours) ;
endpoints `/etudiant/progress*` sans consommateur UI (couverts par dashboard/mon-parcours).
