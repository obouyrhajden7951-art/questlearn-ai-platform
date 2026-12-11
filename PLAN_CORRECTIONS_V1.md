# Plan de corrections V1 — Parcours étudiant (Phase C)

Principe : réutiliser les services/endpoints existants (backend déjà vert), corriger uniquement
les ruptures client C1–C5 de l'audit, sans nouvelle fonctionnalité V2, sans migration,
sans modification des règles métier. Base principale `questlearn_ai` : **aucune écriture** (E2E sur base isolée).

## F1 — Rendre la soumission réelle (`StudentChallengeService.ts`) — corrige C1

- URLs : `/tentatives/…` → `/etudiant/tentatives/…` pour `saveAnswer` et `submitAttempt`.
- `saveAnswer` : mapper le payload UI vers le contrat backend vérifié (`StoreReponseRequest`) :
  `{ idQuestion, idOption: selectedOptionIds[0] ?? null, contenuReponseEtudiant: texteLibre }`
  (le backend ne corrige que le QCM à option unique ; la vue borne déjà à un choix en mode unique).
- `submitAttempt(answers)` : enregistrer **chaque réponse** (`POST …/reponses`) puis `POST …/submit`
  (le backend recalcule le score depuis les réponses persistées, corps ignoré).
- Supprimer les fallbacks mock quand `VITE_USE_MOCK_DATA=false` : propager les erreurs
  (les erreurs métier blocage/échec restent propagées comme aujourd'hui). Mock conservé si activé.

## F2 — Charger le défi demandé (`StudentChallengesView.tsx`) — corrige C2

- Lire `location.state.challengeId` (envoyé par la page missions) ; à défaut, récupérer la liste
  `GET /etudiant/defis` (endpoint existant, nouveau méthode `listChallenges` dans le service)
  et prendre le premier défi accessible ; à défaut, message « aucun défi » (pas de mock si désactivé).
- `getHints` sur le même `idDefi` résolu. Ne plus jamais appeler `getChallenge(1)`.

## F3 — Afficher le vrai contenu de leçon — corrige C3

- Backend (additif, rétro-compatible) : `EtudiantLeconResource` expose `chapitre` chargé
  (`idChapitre`, `titreChapitre`, `idCours`) + `cours` minimal quand chargés (le service charge déjà
  `chapitre.cours`).
- Frontend `StudentLearningService.getLessonById` : lire `contenuLecon` (→ `contenuTexte`),
  construire leçon/cours/chapitre depuis la réponse API (ressources incluses), sans fusion mock.
  Fallback mock uniquement si `isMockEnabled()`.

## F4 — Honnêteté des fallbacks et mappings (`StudentLearningService.ts`) — corrige C5/C6

- `getCourses` / `getCourseById` / `getChapterById` / `getLearningPath` : si API répond vide ou échoue
  et mock désactivé → résultat vide/`null` (état vide affiché, jamais de faux cours).
- Mapper `objectifsPedagogiques` réels quand l'API les renvoie (chapitre) au lieu de `[]` systématique.
- `StudentMissionsView` : lire le champ réel `consigne` (au lieu de `consigneDefi`/`descriptionDefi`).

## F5 — Lecture de leçon tracée, fin du faux « terminé » — corrige C4

- Backend : `EtudiantCoursController::showLecon` enregistre la lecture via le service existant
  `HistoriqueActiviteService::lectureLecon` (tolérant aux erreurs, comme les tentatives).
  Aucune table nouvelle : la persistance V1 = trace `historique_activite` visible étudiant + admin.
- Frontend : `markLessonCompleted` ne prétend plus persister un statut inexistant (appel mock supprimé,
  état local conservé) ; le feedback dit la vérité (« lecture enregistrée dans ton historique »).

## F6 — Résultats sans étoiles inventées (`StudentResultsView.tsx`)

- La colonne gain d'étoiles n'est pas fournie par `/score-evolution` : afficher `—` plutôt qu'un montant fictif.

## F7 — Jeu : ne pas promettre ce qui n'existe pas (minimal)

- `GameMissionPage` : si la mission porte `idDefiAssocie`, le bouton navigue vers
  `/student/challenges` avec ce défi ; sinon bouton désactivé explicite. Suppression de l'`alert()` Phase 12.
  (Le reste du mock jeu est hors parcours V1 minimal missions→défis et documenté comme tel.)

## Hors périmètre V1 (ne pas toucher)

Examens, IA/RAG, gamification fine, positionnement, nouvelles tables (statut de leçon persistant),
refonte des vues mockées admin, endpoints `/progress*` (déjà couverts par dashboard/mon-parcours).

## Validation (Phase D)

1. **E2E backend isolé** (nouveau test Feature sur SQLite mémoire, données contrôlées) :
   cours pilote → leçon réelle → défis corrects/incorrects → **3 échecs = blocage** →
   reprise après relogin → scores en base → progression salle suivante débloquée →
   cohérence admin (`/admin/tentatives`) → accès non autorisés (autre groupe, autre tentative, mauvais rôle, sans token).
2. **E2E HTTP réel sur base isolée** : fichier SQLite temporaire + `artisan serve` dédié + Vite dédié,
   parcours navigateur complet (missions → défi → réponses fausses puis justes → soumission → résultats →
   déconnexion/reconnexion). Aucune écriture sur `questlearn_ai`.
3. Non-régression : suite PHPUnit complète + `npm run build` + scripts de test frontend.
