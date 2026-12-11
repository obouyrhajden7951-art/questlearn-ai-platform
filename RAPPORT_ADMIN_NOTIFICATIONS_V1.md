# Rapport Admin V1 — Notifications administratives (Phase 3)

Date : 2026-12-11 · Base : `PLAN_CORRECTIONS_ADMIN_V1.md` (Phase 7, volet notifications).

## Backend (existant, aucune modification)
- Liste paginée `GET /api/admin/notifications` (`NotificationAdminController::index` → `NotificationService::getNotifications`), détail `GET /{id}`, marquage lu `PATCH /{id}/read`, décision `POST /api/admin/decisions` (`StoreDecisionRequest` : `idNotification`, `typeDecision ∈ {NOUVELLE_TENTATIVE, DEBLOCAGE}`, `justification` ≥ 5 car.).
- Sérialisation réelle (`NotificationAdminResource`) : étudiant concerné, défi lié, statut, décision éventuelle (type, justification, date) — aucune notification fabriquée côté frontend.

## Frontend — nouvelle page `/admin/notifications`
- `features/admin/notifications/` : `services/notificationsApi.ts` (listes paginées avec parsing défensif de l'enveloppe Laravel, détail, marquage lu, décision) et `pages/AdminNotificationsPage.tsx` (route + lien sidebar « Notifications » avec icône `Bell`, fil d'Ariane associé).
- Interface : liste (étudiant, message, défi, date, badge de statut), **précédent/suivant** sur la pagination serveur, panneau de détail, bouton « Marquer comme lue », formulaire de décision (type + justification) visible uniquement tant qu'aucune décision n'existe — après décision, l'écran affiche la décision enregistrée (type traduit, justification, date).

## Tests
- Backend notifications/décisions : déjà couverts par la suite historique (verte dans les 575 tests, builds inclus).
- Frontend : pas de framework de test composant installé ; validation par `tsc -b` + build Vite (verts) et revue du contrat (enveloppe paginée, champs de la ressource relus dans le code).

## Limites
- Pas de temps réel/polling : la liste se recharge après chaque action (marquage/décision) et par pagination manuelle.
- Les filtres avancés du service backend ne sont pas exposés dans l'UI V1 (pagination simple) — extension possible sans changement backend.
