# Matrice de tests sécurité V1 — QuestLearn AI

Exécutée le 2026-12-11 sur base isolée (SQLite mémoire, `RefreshDatabase`). La base principale
`questlearn_ai` n'a été ni lue en écriture ni migrée pendant ces tests.
Référence antérieure : 549/549. Suite actuelle : **558/558 (2008 assertions)**.

| # | Contrôle | Type | Résultat | Preuve |
|---|---|---|---|---|
| T1 | CORS origine autorisée (préflight) | Feature `SecurityV1Test` | PASS | `Access-Control-Allow-Origin: http://localhost:5173` |
| T2 | CORS origine inconnue refusée | Feature | PASS | Valeur renvoyée ≠ origine inconnue (navigateur bloque) |
| T3 | Jamais `*` + credentials | Config testée via T1/T2 + revue | PASS | `supports_credentials=false` en Bearer ; `*` retiré si credentials activés |
| T4 | En-têtes nosniff / Referrer / Frame / Permissions / CSP | Feature | PASS | En-têtes présents sur réponse API 401 |
| T5 | HSTS absent en HTTP, présent seulement en HTTPS | Feature | PASS | `assertHeaderMissing` sur requête http |
| T6 | Token Sanctum expiré rejeté | Feature | PASS | 401 avec token expiré d'1 minute |
| T7 | Token révoqué après logout rejeté | Feature | PASS | 200 avant, 401 après logout avec le même token |
| T8 | Accès non autorisé (rôles) | Suite existante (548) | PASS | 401 sans token, 403 mauvais rôle (inchangé) |
| T9 | Throttle IA : 31ᵉ requête chat/min → 429 | Feature | PASS | Statut 429 sur le 31ᵉ appel |
| T10 | Limiteurs nommés enregistrés (`ai-chat`, `ai-admin`, `upload`) | Feature | PASS | `RateLimiter::limiter()` non nul ×3 |
| T11 | Throttle login (existant 10/min) | Suite existante | PASS (inchangé) | Routes `throttle:10,1` conservées |
| T12 | Reset MDP : flux complet + révocation des tokens | Feature | PASS | Nouveau MDP accepté, ancien refusé, ancien token 401 |
| T13 | Reset MDP : token invalide → 422 ; e-mail inconnu → réponse générique identique | Feature | PASS | Anti-énumération vérifiée (même message) |
| T14 | Upload PDF réel (MIME, 20 Mo cfg, stockage privé) | E2E navigateur isolé (phase précédente) + `AdminRessourceTest` | PASS | Ressource créée et téléchargeable, stockage `app/private` |
| T15 | Upload trop volumineux (> ini PHP) → message explicite | E2E navigateur isolé | PASS | « dépasse la limite du serveur PHP (upload_max_filesize)… » dans le formulaire |
| T16 | IDOR / accès croisés étudiant↔étudiant, cours non autorisé | Suite existante (E2E V1) | PASS | 403/404 vérifiés (inchangés) |
| T17 | Seeder démo refusé en production | Feature | PASS | Aucun compte démo créé en env production simulé |
| T18 | Commande `questlearn:create-admin` (env, doublon refusé) | Feature | PASS | Admin créé, hash vérifié, doublon → échec |
| T19 | `composer audit` | Audit dépendances | PASS | **0 advisory** (pdfparser 2.14.0 → 2.15.0) |
| T20 | `npm audit` | Audit dépendances | PASS | **0 vulnérabilité** |
| T21 | Build frontend de production | Build | PASS | OK (warning taille de chunk préexistant) |
| T22 | Suite PHPUnit complète | Régression | PASS | **558/558 OK** |
| T23 | Parcours étudiant V1 E2E (dont upload PDF) | E2E isolé antérieur | PASS (inchangé) | Aucun changement métier dans cette phase |

## Non couverts par cette campagne (restent ouverts, voir rapports)

- Throttle effectif sur les routes d'upload elles-mêmes (limiteur enregistré et testé unitairement T10 ;
  un test fonctionnel 429 sur upload exigerait 11 uploads réels — comportement du middleware `throttle:` standard Laravel, déjà prouvé sur T9).
- Envoi e-mail réel du lien de reset (driver SMTP de production non configuré ici ; flux prouvé avec notifications interceptées).
- Tests de charge/DoS : non exécutés (interdits sur cible publique ; à faire en staging dédié).
- Scan de ports/proxies réels : sans objet en local (à valider au déploiement, voir plan Cloudflare).
