# Rapport de mise à jour pré-publication V1 — QuestLearn AI

Date : 2026-12-11 · Audit en lecture seule + rejeu de la suite sur base isolée.
Aucun code, aucune configuration et aucune base (notamment `questlearn_ai`) modifiés pendant cette passe.

## 1. Résultats vérifiés (preuves)

| Contrôle | Résultat |
|---|---|
| Suite PHPUnit complète (SQLite mémoire) | **549/549 OK** — 1967 assertions (baseline 548 + 1 test filtre groupe ajouté) |
| `composer audit` | **1 advisory HIGH toujours présent** : `smalot/pdfparser` ≤2.14.0 (GHSA-2fjp-6r8q-fg35, DoS par récursion sur PDF piégé) |
| `npm audit` | **0 vulnérabilité** |
| Build frontend | OK (déjà validé ; chunk unique ≈1,5 Mo, aucun sourcemap, aucun secret dans le bundle) |
| E2E navigateur isolé (sessions précédentes, SQLite fichier + API:8081 + Vite:5174) | Parcours étudiant complet PASS ; admin : création étudiant + groupe + cohorte + **upload PDF réel** + chapitre + groupe vérifiés UI |
| Dépôt Git | **Toujours aucun commit** (branche `virsion2`), 57 entrées non suivies — le premier commit reste à faire après nettoyage `.gitignore` |

## 2. Limites d'upload (mesurées le 2026-12-11)

| Couche | Valeur | Plafond effectif |
|---|---|---|
| PHP CLI autonome (`C:\php-8.6.0`, `php artisan serve`) | `upload_max_filesize=2M`, `post_max_size=8M`, `max_file_uploads=20`, mémoire 128M | **2 Mo** |
| PHP XAMPP (`C:\xampp\php`) | `upload_max_filesize=40M`, `post_max_size=40M`, mémoire 512M | 40 Mo |
| Laravel (`config/pedagogie.php`, `RESSOURCE_MAX_FILE_SIZE_KB`) | 20480 Ko | **20 Mo** |
| Interface admin (annonce) | 20 Mo (constantes frontend) | cohérente avec Laravel, **pas** avec le PHP CLI autonome |
| Serveur web prod (à configurer) | nginx `client_max_body_size` (défaut 1m) / Apache `LimitRequestBody` | doit être ≥ 21 Mio |
| Cloudflare (plan à retenir) | plan gratuit documenté à 100 Mo (à reconfirmer) | non bloquant au-dessus de 20 Mo |

**Verdict** : en dev XAMPP, le plafond réel est 20 Mo (cohérent). Avec le PHP CLI autonome, le plafond réel
est 2 Mo — l'application affiche désormais le diagnostic explicite (« dépasse la limite du serveur PHP
(upload_max_filesize)… ») au lieu d'un échec silencieux. **Décision production recommandée** : aligner
PHP à 20M/21M, serveur web ≥21m, Laravel inchangé à 20 Mo ; ne pas relever au-delà sans analyse
(les PDF uploadés alimentent l'extraction RAG : surface DoS, voir F-B2).

## 3. Sécurité des PDF

| Contrôle | État | Preuve / remarque |
|---|---|---|
| Stockage privé | PASS | Disque `local` → `storage/app/private`, aucun lien `public/storage` (vérifié), noms hachés par Laravel |
| Téléchargement authentifié | PASS | Admin : rôle ADMIN requis ; Étudiant : `verifyCourseAccess` (groupe actif cohérent + cours publié) testé |
| Aperçu authentifié | PARTIAL | Pas d'endpoint inline : l'admin/student téléchargent via blob authentifié (disposition `attachment` toujours) — fonctionnel, pas d'aperçu intégré |
| Contrôle d'accès cours/groupe | PASS | Tests d'accès cours/défis (403/404 croisés) verts ; téléchargement étudiant scopé au cours du groupe |
| MIME réel | PASS | Règle `mimes:pdf` (détection par le contenu, pas l'extension) |
| Extensions trompeuses | PASS | Le nom d'origine n'est jamais utilisé comme chemin ; seul le hash Laravel sert de nom stocké |
| Chemins arbitraires | PASS | Aucun paramètre chemin client accepté ; suppression physique uniquement après suppression de la ligne DB |
| En-têtes HTTP | PARTIAL | `Content-Disposition: attachment` + nom assaini ; pas de `X-Content-Type-Options` dédié (plan S4) |
| Accès public direct | PASS | Aucun fichier servi statiquement depuis le disque privé ; tout passe par les endpoints authentifiés |
| Risque résiduel PDF | **ÉLEVÉ ouvert** | Parseur `smalot/pdfparser` vulnérable (DoS récursif) — corrigé par mise à jour de dépendance (plan S2), pas encore fait |

## 4. Administration V1 — état réel par fonctionnalité

| Fonctionnalité | Backend | Frontend | État |
|---|---|---|---|
| Étudiants (liste, recherche, filtres, création, édition, statut, fiche, changement de groupe) | PASS | PASS (vue réelle branchée + E2E UI) | **PASS** |
| Groupes (CRUD, cours/parcours associés) | PASS | PASS (vue réelle + création vérifiée UI) | **PASS** |
| Cohortes (affecter/retirer) | PASS | PASS (vérifié UI, refus si déjà membre ailleurs via erreur serveur) | **PASS** |
| Cours (CRUD, publier/archiver) | PASS | PASS (`courseApi`) | **PASS** |
| Chapitres / Leçons / Objectifs | PASS | PASS (via détail cours ; page `/admin/chapters` décorative à retirer) | **PASS** |
| Upload PDF (fichier → leçon) | PASS (MIME réel, 20 Mo cfg, privé) | PASS (formulaire guidé + médiathèque ; limite effective selon ini PHP du serveur) | **PASS** |
| Vidéos externes (URL YouTube/Vimeo) | **Absent** (fichier vidéo hébergé uniquement) | Absent | **FAIL** |
| Tests de positionnement (gestion admin) | PASS (CRUD complet + tests) | **Absent** (aucune page admin) | **PARTIAL** |
| Passage étudiant du test | PASS | **Absent** (aucune page étudiant) | **PARTIAL** |
| Diagnostic (score/%/niveau/détail) | PASS (calcul serveur) | Absent | **PARTIAL** |
| Validation admin du diagnostic | **Absent** (aucun champ validation/commentaire) | Absent | **FAIL** |
| Notifications (3 échecs) + décisions | PASS | **Absent** (aucune page) | **PARTIAL** |
| Supervision (dashboard) | PASS | PASS (réel) | **PASS** |
| Page Statistiques admin | PASS (endpoints) | **Codée en dur** (84.6 %…) | **PARTIAL** |
| « Étudiants à risque » | Non calculé | Toujours vide | **FAIL** |
| Examens (UI) | PASS (Phase 11 API) | Codée en dur | **PARTIAL** |
| Parcours / Salles / Personnages (UI) | PASS | Absent | **PARTIAL** (différé acté au plan admin) |

## 5. Vulnérabilités corrigées depuis l'audit initial

- Messages d'erreur d'upload explicites et **dans le formulaire** (diagnostic `upload_max_filesize` en français) — corrige l'incompréhension « le PDF ne s'ajoute pas ».
- Erreur « fichier obligatoire » spurieuse supprimée (en-tête multipart restauré après régression détectée en test : sans lui, `apiClient` envoie du JSON par défaut et PHP ne reçoit aucun fichier).
- Fallbacks mock conditionnés à `VITE_USE_MOCK_DATA` sur les parcours étudiant/défis (plus de faux résultats silencieux), vues admin étudiants/groupes réelles.

## 6. Risques restants (ouverts, inchangés)

| # | Risque | Sévérité |
|---|---|---|
| R1 | CORS wildcard + credentials (`config/cors.php`) | ÉLEVÉ |
| R2 | `smalot/pdfparser` DoS (advisory revérifié présent) | ÉLEVÉ |
| R3 | Token Sanctum en localStorage, 7 jours | ÉLEVÉ |
| R4 | Pas de throttle IA/upload/agent (login seul est limité) | ÉLEVÉ |
| R5 | Hygiène dépôt : aucun commit, `laravel.log` 17,3 Mo non ignoré, dump SQL non ignoré | ÉLEVÉ (processus) |
| R6 | Pas d'en-têtes de sécurité ; pas de `trustProxies` Cloudflare | MOYEN |
| R7 | Pas de récupération de mot de passe (page démo « simulation ») | MOYEN |
| R8 | Tokens accumulés (50 en base principale, comptés en lecture seule), pas de purge | MOYEN |
| R9 | Comptes démo du seed dans la base locale (à désactiver en prod) | MOYEN |
| R10 | Services IA non packagés (pas de Dockerfile/compose) : reproduction prod non garantie | MOYEN |
| R11 | Aucune procédure de sauvegarde planifiée/testée dans le code | MOYEN (bloquant release) |

## 7. Éléments bloquants pour la publication

Bloquants **sécurité/config** (plan sécurité S1–S9) : R1, R2, R4, configuration production
(`APP_ENV/APP_DEBUG/APP_URL`, CORS restreint, limites PHP/web alignées §2).
Bloquants **fonctionnels admin V1** : vidéos externes (FAIL), validation de diagnostic (FAIL),
UI positionnement étudiant+admin et notifications (PARTIAL), page Statistiques codée en dur,
historique des actions admin non tracé, sauvegarde/restauration non prouvée (R11).
Bloquant **processus** : dépôt sans commit initial propre (R5) ; aucun domaine/hébergeur choisi (décision propriétaire).

## 8. Décision

**NOT READY FOR PRODUCTION — corrections obligatoires** (R1/R2/R4 + gates config ci-dessus, et les FAIL admin si l'objectif « admin complet V1 » est maintenu).
Le socle est sain : 549/549 tests, parcours étudiant et cœur admin (étudiants/groupes/cours/PDF) réellement fonctionnels en E2E isolé, base principale intacte.
**READY FOR STAGING envisageable** après S1 (CORS), S2 (pdfparser) et les gates de configuration production, sur un domaine réel fourni par le propriétaire — aucune URL publique n'est déclarée ni vérifiée à ce stade.
