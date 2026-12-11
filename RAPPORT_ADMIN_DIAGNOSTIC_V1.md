# Rapport Admin V1 — Diagnostics étudiants (Phase 2)

Date : 2026-12-11 · Base : `PLAN_CORRECTIONS_ADMIN_V1.md` (Phase 3D).

## Schéma (migration additive 000018, jamais jouée sur `questlearn_ai`)
`resultat_positionnement` reçoit : `statutValidation` enum `EN_ATTENTE/VALIDE/REVISE` (défaut `EN_ATTENTE`), `commentaireAdmin` (text, nullable), `idAdminValidateur` (nullable, indexé), `dateValidationDiagnostic` (nullable). **Aucun champ existant modifié** : `scoreResultatPositionnement` et `niveauEstime` restent calculés uniquement par `PositionnementCorrectionService` à la soumission.

## Backend — nouvel endpoint de validation
`PUT /api/admin/positioning-tests/{id}/results/{studentId}/validation` (groupe admin Sanctum existant) :
- Form Request dédiée : `statutValidation ∈ {VALIDE, REVISE}` requis, `commentaireAdmin` optionnel ≤2000 ; tout autre champ (dont un score) est ignoré car seuls les champs validés sont lus.
- Règles métier : test/résultat introuvables → 404 ; **re-soumission du même statut → 422** ; transitions `EN_ATTENTE → VALIDE/REVISE` et `VALIDE ↔ REVISE` autorisées ; validateur + date enregistrés ; écriture d'un événement `validation_diagnostic` dans `historique_activite` (service existant étendu) ; réponse = résultat complet avec validateur chargé.
- Sérialisation étendue (`ResultatPositionnementResource`) : statut, commentaire, validateur, date — visibles aussi côté étudiant (`myResults`/`showResult` utilisent la même ressource).

## Frontend admin — fiche diagnostic (dans `/admin/positioning`)
Sélection d'un résultat → détail complet : score/barème/%/niveau (mention « estimation indicative »), réponses question par question avec badge Correcte/Incorrecte quand le backend les fournit, validation actuelle (statut, validateur, date, commentaire), formulaire de validation/révision avec commentaire optionnel et mention explicite que le score n'est jamais modifié. Si le détail par question est absent des données, l'UI affiche « diagnostic partiel » plutôt que d'inventer une ventilation par notion (aucun lien question→notion dans le schéma).

## Frontend étudiant (dans `/student/positioning`)
Après soumission ou en consultation d'un résultat passé : badge de statut de validation visible dès que l'admin a validé/révisé, commentaire admin affiché le cas échéant. L'étudiant ne peut rien modifier.

## Tests — `tests/Feature/Admin/AdminPositionnementDiagnosticTest.php` (6 tests, verts)
Validation nominale (commentaire, validateur, date, historique tracé, **score inchangé malgré un champ `score…=999` injecté dans le payload**), double validation du même statut refusée (422), révision `VALIDE → REVISE` acceptée, statut invalide rejeté, étudiant refusé (403), test/résultat inconnus (404).

## Limites
- Endpoint inactif sur une base non migrée (colonnes absentes) : appliquer la migration 000018 en staging puis en production par le propriétaire.
- Historique consultable via l'endpoint d'activité admin existant ; aucun nouvel écran d'audit dans cette phase.
