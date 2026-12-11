# Plan de gestion des dépendances V1 — QuestLearn AI

Date : 2026-12-11 · État : `composer audit` **0 advisory**, `npm audit` **0 vulnérabilité**.

## Cas traité : smalot/pdfparser (S2)

| Élément | Valeur |
|---|---|
| Version initiale | v2.14.0 (contrainte `*` dans `composer.json`) |
| Advisory | GHSA-2fjp-6r8q-fg35 / PKSA-ktsg-5w3y-mfc6 — DoS par récursion infinie (`Form::getText()`) sur PDF piégé, sévérité HIGH |
| Version corrigée | **v2.15.0**, mise à jour contrôlée (`composer update smalot/pdfparser --with-all-dependencies`) : 1 seul paquet déplacé, `composer.lock` audité |
| Compatibilité | PHP/Laravel inchangés ; API publique du parseur stable en 2.x ; extraction PDF du RAG retestée (suites RAG + ressources vertes, upload PDF réel E2E inchangé) |
| Résultat | `composer audit` : **0 advisory** |

## Politique permanente (à appliquer à chaque release)

1. **À chaque lot de changements** : `composer audit` + `npm audit` dans la checklist de validation ;
   tout advisory HIGH/CRITICAL bloquant la release tant qu'il n'est pas corrigé ou documenté avec contournement.
2. **Mises à jour de sécurité uniquement** : `composer update <paquet> --with-all-dependencies` ciblé
   (jamais de mise à jour globale silencieuse) ; relire le diff de `composer.lock` (versions avant/après).
3. **Correctifs et mineures** : autorisées après suite complète verte sur base isolée.
   **Majeures** : plan séparé (lecture du changelog, tests ciblés du périmètre touché, validation explicite).
4. **Verrouillage** : commiter `composer.lock` **et** `package-lock.json` au premier commit
   (reproductibilité) ; les sauvegardes `composer.json.bak-v12*` / `composer.lock.bak-v12*`
   présentes dans le dépôt sont ignorées par Git (`.gitignore`) et à supprimer manuellement par le propriétaire si souhaité.
5. **Cadence** : audit mensuel ou à chaque dépendance ajoutée ; surveiller en priorité
   `smalot/pdfparser` (surface d'entrée : PDF uploadés, parsés par le RAG), le framework Laravel,
   Sanctum et la chaîne Vite/React.
6. **Contournement documenté (défense en profondeur PDF)** : même à jour, l'extraction reste une surface
   de risque — limites existantes à conserver : taille max 20 Mo, MIME réel, timeouts des appels RAG,
   erreurs d'indexation collectées sans corruption. Si un nouvel advisoryHIGH paraît sans correctif :
   désactiver temporairement l'indexation automatique des PDF non fiables et documenter le risque dans le rapport de release.
