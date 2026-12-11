# Rapport Admin V1 — Tests de positionnement (Phase 1)

Date : 2026-12-11 · Base : `PLAN_CORRECTIONS_ADMIN_V1.md` (Phase 3), `AUDIT_ADMIN_QUESTLEARN_V1.md` §2.

## Backend (existant réutilisé + ajout de statut)

- **Migration additive `2026_01_01_000018`** (gardée par `hasTable`/`hasColumn`, jamais jouée sur `questlearn_ai`) :
  colonne `test_positionnement.statutTestPositionnement` enum `BROUILLON/PUBLIE/DESACTIVE`, défaut `PUBLIE` (comportement historique inchangé).
- `TestPositionnement` : constantes de statut + `isPublie()`, champ fillable ajouté.
- `StoreTestPositionnementRequest` / `UpdateTestPositionnementRequest` : `statutTestPositionnement` en `in:BROUILLON,PUBLIE,DESACTIVE`.
- **Publication étudiant** (`StudentPositionnementController`) : `currentGroupTest` ne sert que les tests `PUBLIE` ; `show` et `submit` renvoient 404 sur un test non publié (invisible, sans fuite d'existence). Garde défensive `Schema::hasColumn` : tant que la migration n'est pas appliquée sur une base, le comportement historique est conservé.

## Frontend admin — nouvelle page `/admin/positioning`

- `features/admin/positioning/` : `types/positioning.types.ts`, `services/positioningApi.ts`, `pages/AdminPositioningPage.tsx` (route + lien sidebar « Tests de positionnement » + fil d'Ariane).
- Fonctionnalités : création/édition (titre, description, durée, cours via `courseApi.listCourses()`, groupe filtré par cours via `GET /admin/groupes`, statut), boutons Publier/Désactiver/Repasser en brouillon, suppression (refusée par le serveur si résultats), gestion complète des questions (QCM/TEXTE/AUTRE, barèmes, options avec bonne réponse marquée côté admin).
- Consultation des résultats par test et détail étudiant : voir `RAPPORT_ADMIN_DIAGNOSTIC_V1.md`.

## Frontend étudiant — nouvelle page `/student/positioning`

- `modules/student/positioning/` : `types/studentPositioning.types.ts`, `services/studentPositioningApi.ts`, `pages/StudentPositioningPage.tsx` (lien sidebar « Test de positionnement »).
- Passage du test du groupe (QCM par boutons radio, TEXTE/AUTRE en zone de texte, progression x/y, soumission seulement quand tout est répondu), résultat après soumission (score/barème/%, niveau estimé présenté comme indicatif, badge de validation admin + commentaire éventuel), liste des résultats précédents avec détail des réponses. Les options ne montrent jamais la bonne réponse (le backend la masque déjà aux étudiants, `OptionTestResource`).

## Tests

- `tests/Feature/Etudiant/StudentPositionnementPublicationTest.php` (2 tests) : brouillon invisible (consultation + soumission 404), visible et soumissible après publication.
- Suite complète : **575/575 OK** (voir rapport final). Build frontend : **OK**.

## Limites
- La migration 000018 doit être appliquée par le propriétaire sur les bases réelles avant usage du statut (garde défensive présente).
- Aucun minuteur bloquant côté étudiant (durée indicative uniquement, comme le backend existant).
- Pas de test navigateur automatisé (aucun framework de test composant installé) : validation par PHPUnit + build + revue de code.
