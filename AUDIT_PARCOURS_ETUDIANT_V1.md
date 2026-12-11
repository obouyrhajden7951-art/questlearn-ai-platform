# Audit du parcours étudiant V1 — QuestLearn AI (Phase A, lecture seule)

Date : 2026-12-10 · Périmètre : connexion → cours → leçons → défis → soumission → correction →
progression → reprise → résultats. Aucun fichier modifié pendant cet audit (constats vérifiés dans le code).

## 1. Routes étudiant réellement disponibles (`routes/api.php`)

Préfixe `/api/etudiant` (groupe complet) + alias partiel `/api/student` (sans cours/leçons/profil/mon-parcours) :

| Fonction | Route | Contrôleur |
|---|---|---|
| Profil / groupe | `GET /etudiant/profil`, `GET /etudiant/mon-groupe` | `EtudiantEspaceController` |
| Cours | `GET /etudiant/cours`, `GET /etudiant/cours/{id}` | `EtudiantCoursController` |
| Chapitre / leçon | `GET /etudiant/chapitres/{id}`, `GET /etudiant/lecons/{id}` | `EtudiantCoursController` |
| Ressource | `GET /etudiant/ressources/{id}/fichier` | `EtudiantCoursController` |
| Défis | `GET /etudiant/defis`, `GET /etudiant/defis/{id}` | `EtudiantDefiController` |
| Tentatives | `POST /etudiant/defis/{id}/start`, `POST /etudiant/tentatives/{id}/reponses`, `POST /etudiant/tentatives/{id}/submit`, `GET /etudiant/tentatives[/{id}]` | `TentativeController` |
| Progression | `GET /etudiant/progress`, `/progress/rooms[/{id}]`, `GET /etudiant/mon-parcours`, `GET /etudiant/progression` | `ProgressionController`, `EtudiantJeuController`, `StudentDashboardController` |
| Résultats | `GET /etudiant/score-evolution`, `GET /etudiant/dashboard`, `GET /etudiant/statistics`, `GET /etudiant/activity-history` | `StudentDashboardController`, `ActivityHistoryController` |
| Hors V1 | indices, étoiles, gamification/XP/badges, IA, positionnement, examens | contrôleurs dédiés (existants) |

Toutes sont derrière `auth:sanctum` + `active` + `role:ETUDIANT`.

## 2. Chaîne de données et relations

```
Utilisateur (ETUDIANT, actif)
  └─ AppartenanceGroupe (ACTIF, une seule active lue)
       └─ Groupe (ACTIF, idCours, idParcours)
            ├─ Cours (PUBLIE) → Chapitre (ordreChapitre) → Leçon (ordreLecon, contenuLecon) → Ressource
            └─ Parcours (≠ BROUILLON, idCours = groupe.idCours) → EtapeParcours (ordre) → SalleJeu
                                                                                             └─ Defi → QuestionDefi → OptionReponse
```

- **Cohérence d'accès** : `EtudiantGroupeAccesService::getGroupeActifCoherent()` exige groupe actif,
  cours publié, parcours non-brouillon et `parcours.idCours == groupe.idCours`. Sinon aucun contenu.
- **Cours** : `EtudiantCoursService` — liste limitée au cours du groupe actif et `PUBLIE` ;
  détail avec chapitres ordonnés (`withCount lecons`, sans charger les leçons) ; chapitre avec objectifs + leçons ;
  leçon avec ressources ; téléchargement contrôlé.
- **Défis** : `EtudiantDefiService` — uniquement les défis `VALIDE` non retirés des salles du parcours
  dont la progression est `DEBLOQUEE/EN_COURS/TERMINEE`. Progression auto-initialisée à l'accès :
  1ʳᵉ étape `DEBLOQUEE`, autres `VERROUILLEE` (`EtudiantJeuService::initialiserProgressionSiNecessaire`).
  `estCorrecteOptionReponse` est strictement masqué des réponses étudiant (vérifié dans `EtudiantDefiResource`).

## 3. Soumission, correction, progression (backend)

- **Démarrage** (`TentativeService::demarrerTentative`, transactionnel + verrouillage) : défi VALIDE, type QCM,
  salle autorisée et débloquée, pas déjà réussi, max 3 échecs (+3 par décision admin `NOUVELLE_TENTATIVE`) ;
  tentative `EN_COURS` existante = reprise.
- **Réponse** (`enregistrerReponse`) : appartient à l'étudiant, tentative en cours, question du défi,
  option de la question ; correction immédiate **serveur** RG-92 (juste : 10 pts essai 1, 5 pts essai 2, 2 pts ensuite).
- **Soumission** (`soumettreTentative`, transactionnelle, une seule fois) : score = Σpoints / nombre de réponses
  (RG-93, arrondi 2 déc.), succès si ≥ `defi.scoreMinimum`. Échec → débit étoiles + notification admin après 3 échecs.
  Réussite → XP (`DEFI_REUSSI`, bonus première réussite/sans indice), progression (`ProgressionService` :
  salle `TERMINEE` quand tous ses défis validés sont réussis, étape suivante `DEBLOQUEE`), badges.
- **Tables de persistance** : `tentative` (statut, scoreTentative, pointsTotal, nbEssais, dates),
  `reponse_etudiant` (estCorrecte, pointsObtenus, numeroEssai), `progression_etudiant` (statuts, dates),
  `transaction_etoile`, `transaction_xp`, `obtention_badge`, `historique_activite`, `notification_admin`/`decision_admin`.
  **Aucune table de suivi de lecture de leçon** : seul `historique_activite` peut tracer une lecture
  (`HistoriqueActiviteService::lectureLecon` existe mais n'est appelé nulle part).

## 4. Frontend étudiant (écrans du parcours)

| Écran (route) | Service | Branchement réel |
|---|---|---|
| Catalogue cours `/student/courses` | `StudentLearningService.getCourses` | API réelle, **mock si liste vide ou erreur** (masque l'absence de cours) |
| Détail cours `/student/courses/:id` | `getCourseById` | API réelle (chapitres ; leçons non chargées par le backend) |
| Chapitre `/student/courses/:id/chapters/:id` | `getChapterById` | API réelle ; `objectifsPedagogiques` toujours mappés à `[]` |
| Leçon `/student/lessons/:id` | `getLessonById` | **Contenu faux** : lit `l.contenuTexte` alors que l'API renvoie `contenuLecon` → contenu du mock affiché, contexte cours/chapitre mocké |
| Missions `/student/missions` | appel direct `/etudiant/defis` | Réel si non vide ; lit `consigneDefi` (inexistant, champ réel `consigne`) ; navigue vers les défis avec `state.challengeId` |
| Défis `/student/challenges` | `StudentChallengeService` | **Cassé** (voir §5) |
| Résultats `/student/results` | `/etudiant/score-evolution` | Réel ; colonne « étoiles » inventée (`+2 ⭐` si réussite) |
| Dashboard `/student/dashboard` | `StudentDashboardService` | Réel pour indicateurs/XP/badges/activités ; cours/missions = spread du mock |
| Escape game `/student/game/*` | `StudentGameService` | Carte réelle (`mon-parcours`, missions toujours `[]`) ; `getRoomById`/`canAccessRoom` = fonctions mock pures ; bouton « Lancer l'Énigme » = `alert()` Phase 12 |

## 5. Constats (critiques pour la V1)

- **C1 — Soumission impossible via l'UI.** `StudentChallengeService.saveAnswer` et `submitAttempt`
  appellent `/tentatives/{id}/…` **sans préfixe `/etudiant`** → 404. `saveAnswer` avale l'erreur en silence,
  `submitAttempt` retombe sur `MockStudentChallengeService` qui **invente un score**. De plus la vue
  n'appelle jamais `saveAnswer` et envoie `{selectedOptionIds}` alors que le backend exige `{idQuestion, idOption}`
  (`StoreReponseRequest`). Résultat : aucune réponse n'est persistée, la correction affichée est fictive.
- **C2 — Défi codé en dur.** `StudentChallengesView` charge toujours le défi **nº 1** (`getChallenge(1)`, `getHints(1)`)
  et ignore le `challengeId` passé par la page missions.
- **C3 — Contenu de leçon jamais réel** (voir tableau §4) : champ `contenuTexte` ≠ `contenuLecon`, fusion avec le mock.
- **C4 — « Marquer terminé » fictif.** `markLessonCompleted` = mock pur, aucun endpoint/table backend ;
  le feedback « progression enregistrée » est mensonger. La trace de lecture (`lectureLecon`) n'est pas câblée.
- **C5 — Fallbacks mock non conditionnés.** `StudentLearningService` (cours, cours détail, chapitre, leçon, parcours),
  `StudentChallengeService`, `StudentGameService` retombent sur les mocks **même quand `VITE_USE_MOCK_DATA=false`**,
  ce qui masque les erreurs réelles (contrairement à `StudentDashboardService`/`StudentResultsView` déjà conditionnés).
- **C6 — Endpoints disponibles non connectés** : `GET /etudiant/progress*` (aucun consommateur UI),
  `GET /etudiant/tentatives` (liste, non utilisée), objectifs pédagogiques renvoyés par l'API mais jetés par le mapping.
- **C7 — Couverture backend déjà prouvée** : `EtudiantCoursAccessTest`, `EtudiantDefiTest`,
  `TentativeCorrectionTest`, `GamificationProgressionTest` passent (suite 544/544) — les ruptures sont côté client.

## 6. Matrice de couverture (Phase B)

| Fonctionnalité | Backend | Frontend | Persistance | État |
|---|---|---|---|---|
| Connexion | PASS | PASS | PASS (token Sanctum, `historique_activite` connexion) | **PASS** |
| Liste des cours | PASS | PARTIAL (mock si vide/erreur) | — (lecture) | **PARTIAL** |
| Lecture des leçons | PASS | FAIL (contenu mock affiché) | PARTIAL (aucune trace, pas de statut leçon) | **FAIL** |
| Liste des défis | PASS | PARTIAL (missions réel ; défi nº1 imposé ensuite) | — (lecture) | **PARTIAL** |
| Soumission des réponses | PASS | FAIL (URLs fausses, jamais persisté) | PASS backend / aucune via UI | **FAIL** |
| Correction | PASS (RG-92/93 serveur) | FAIL (score mocké affiché) | PASS | **PARTIAL** |
| Progression | PASS (auto-init, déblocage) | PARTIAL (dashboard réel ; jeu mocké/alert) | PASS (`progression_etudiant`, XP, étoiles) | **PARTIAL** |
| Résultats | PASS | PARTIAL (évolution réelle ; étoiles inventées) | PASS (`tentative`, `reponse_etudiant`) | **PARTIAL** |

Conclusion de l'audit : le **backend du parcours V1 est complet et testé** ; la chaîne est rompue
côté frontend sur trois points (soumission C1+C2, contenu de leçon C3, fallbacks C5) et un point
d'honnêteté (C4). Aucune fonctionnalité V2 n'est nécessaire pour fermer ces écarts.
