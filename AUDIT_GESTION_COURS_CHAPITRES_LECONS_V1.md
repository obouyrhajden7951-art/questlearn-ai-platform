# Audit Phase 1 — Gestion des cours, chapitres, leçons et fichiers (lecture seule)

Date : 2026-12-11 · Aucun code modifié pendant cette phase. Tests ciblés backend relancés en lecture :
`AdminCoursImageCouvertureTest + AdminCoursTest + AdminChapitreTest + AdminLeconTest + AdminRessourceTest + AdminObjectifTest`
= **38/38 verts**. Note baseline : le périmètre cite 575/575 ; l'arbre actuel compte **578 tests**
(dernière suite complète verte de la session streaming) — à reconfirmer au lancement des corrections.

## 1. Matrice des causes (composant → fonction TS → endpoint → contrôleur → constat)

| Fonctionnalité | Composant frontend | Fonction TS / endpoint | Contrôleur backend | Problème constaté |
|---|---|---|---|---|
| **Image de couverture — ajout/remplacement** | **Aucun** (`CourseFormPage` = titre + description seulement) | Aucune méthode dans `courseApi` | `POST /admin/cours/{id}/image-couverture` → `CoursController@updateImageCouverture` (complet, testé) | **FAIL UI** : le backend existe (migration `cheminImageCouverture`, service avec suppression de l'ancien fichier après remplacement réussi, MIME réel JPEG/PNG/WebP, max 5 Mo via `COURS_IMAGE_MAX_SIZE_KB`, disque privé) mais **aucun bouton, aucun input fichier** ne l'expose. L'utilisateur ne peut pas ajouter d'image depuis l'interface |
| **Image de couverture — suppression** | Aucun | Aucune | `DELETE /admin/cours/{id}/image-couverture` (existe) | **FAIL UI** (même cause) |
| **Image de couverture — affichage** | `AdminCourseCard` + `CourseCoverImage` ; côté étudiant via `imageCouvertureUrl` mappé | `GET /api/cours/{id}/image-couverture` (authentifié, scopé : admin tout cours, étudiant = cours publié de son groupe) | `ImageCouvertureController` | **PASS** — l'affichage fonctionne dès qu'une image existe en base ; c'est la seule voie d'alimentation actuelle = l'API directe |
| **Upload PDF** | `LessonManager` (formulaire ancré par leçon) + `ResourcesPage` (panneau d'import) | `courseApi.uploadResource` → `POST /admin/lecons/{id}/ressources` (multipart) | `RessourceController@store` + `StoreRessourceRequest` (`mimes:pdf`, max 20 Mo cfg) | **PARTIAL** : fonctionne (prouvé E2E PDF réel en session streaming), mais la limite **effective** dépend du php.ini du serveur lancé : 2 Mo avec le PHP CLI autonome (`php artisan serve` du PATH) contre 20 Mo annoncés — d'où « le PDF ne s'ajoute pas » pour les fichiers >2 Mo sur ce serveur-là ; messages d'erreur désormais explicites |
| **Upload vidéo hébergée** | Idem (type VIDEO, accept mp4/mov/avi/webm/mkv) | Idem | Idem (`mimes` vidéo) | **PARTIAL** : fonctionnel en petit fichier, même limite ini ; aucun test vidéo navigateur à ce jour |
| **Upload image (ressource)** | Idem (type IMAGE) | Idem | Idem (`mimes` jpg/png/webp/gif/svg) | **PARTIAL** : comme PDF ci-dessus |
| **Vidéo externe (URL YouTube/Vimeo)** | Aucun champ URL nulle part | — | **Aucun endpoint/colonne** (`ressource` n'a pas de colonne URL ; VIDEO = fichier obligatoire) | **FAIL** : fonctionnalité absente des deux côtés — nécessite une décision (colonne `urlExterne`, plan admin Phase 5 déjà rédigé, migration additive en attente d'autorisation) |
| **Créer un cours** | `CourseFormPage` | `courseApi.createCourse` → `POST /admin/cours` | `CoursController@store` (BROUILLON) | **PASS** |
| **Modifier un cours** | `CourseFormPage` (édition) | `PUT /admin/cours/{id}` | `CoursController@update` | **PASS** (titre/description uniquement — pas de catégorie en base) |
| **Supprimer un cours** | Bouton « Archiver » (`CourseDetailPage`) | `PATCH .../archiver` | `CoursController@archiver` | **PARTIAL par conception** : aucun `DELETE` backend ; l'archivage est la seule voie (cohérent avec les FK groupe/parcours) — à expliquer dans l'UI |
| **Afficher les cours avec images** | `CoursesListPage`/`AdminCourseCard`, catalogue étudiant | `GET /admin/cours`, `GET /etudiant/cours` (`imageCouvertureUrl` présente des deux côtés) | `CoursResource`, `EtudiantCoursResource` | **PASS** (si image présente en base) |
| **Ajouter un chapitre** | `ChapterManager` (modal titre+description) | `courseApi.createChapter` → `POST /admin/cours/{id}/chapitres` (ordre = max+1 calculé côté client) | `ChapitreController@store` | **PASS** (création vérifiée en E2E navigateur session précédente) |
| **Modifier titre/description chapitre** | `ChapterManager` (même modal) | `PUT /admin/chapitres/{id}` | `ChapitreController@update` | **PASS** |
| **Modifier l'ordre des chapitres** | Boutons ↑↓ `ChapterManager` | `courseApi.reorderChapters` (2 phases : ordres temporaires élevés puis 1..n — évite la contrainte unique) | `PUT /admin/chapitres/{id}` répétés | **PASS** (mécanisme correct face à `UNIQUE(idCours, ordreChapitre)`) |
| **Illustration de chapitre** | Aucun champ | — | Aucune colonne | **FAIL** : non implémenté (ni schéma ni UI) |
| **Durée estimée de chapitre** | Champ présent dans des types frontend (`dureeEstimeeMinutes`) mais **jamais envoyé/affiché** en admin | — | Aucune colonne | **FAIL** : cosmétique frontend non persistée |
| **Statut brouillon/publié du chapitre** | Aucun | — | Aucune colonne statut sur `chapitre` | **FAIL** : la visibilité suit celle du cours (publié/archivé) uniquement |
| **Supprimer un chapitre** | Bouton poubelle + confirmation | `DELETE /admin/chapitres/{id}` | `ChapitreService::deleteChapitre` (transaction : objectifs, leçons, ressources + fichiers physiques, `assertCanDelete`) | **PASS** — le message frontend « selon les règles du serveur » est vague mais le comportement est complet |
| **Afficher les chapitres** | `ChapterManager` dans le détail cours ; page `/admin/chapters` **décorative codée en dur** | `GET /admin/cours/{id}` (chapitres + leçons) | `CoursDetailResource` | **PARTIAL** : détail cours réel ; la page Chapitres autonome affiche des données inventées |
| **Objectifs pédagogiques (CRUD)** | Affichage en lecture seule dans `ChapterManager` | Aucun appel d'écriture | `POST/GET/PUT/DELETE /admin/chapitres/{id}/objectifs` + `/admin/objectifs/{id}` (complets, testés) | **PARTIAL** : backend complet, **aucune UI d'édition** |
| **Ajouter une leçon** | `LessonManager` (modal titre+contenu) | `courseApi.createLesson` (ordre = max+1 calculé côté client) → `POST /admin/chapitres/{id}/lecons` | `LeconController@store` | **PASS** |
| **Modifier une leçon** | `LessonManager` (même modal) | `PUT /admin/lecons/{id}` | `LeconController@update` | **PASS** (titre + contenu uniquement ; pas de durée/type en base) |
| **Modifier l'ordre des leçons** | Aucun bouton ↑↓ pour les leçons (contrairement aux chapitres) | — | `PUT /admin/lecons/{id}` accepte `ordreLecon` | **PARTIAL** : backend capable, UI absente |
| **Supprimer une leçon** | Bouton poubelle + confirmation | `DELETE /admin/lecons/{id}` | `LeconController@destroy` (cascade ressources/fichiers) | **PASS** |
| **Plusieurs ressources par leçon** | Liste sous chaque leçon (`LessonManager`) | `GET /admin/lecons/{id}/ressources` | `RessourceController@index` | **PASS** |
| **Remplacer un fichier de ressource** | Aucun bouton « Remplacer » | Aucune méthode `updateResource` dans `courseApi` | `PUT /admin/ressources/{id}` multipart **existe** (mêmes validations + diagnostic ini) | **PARTIAL** : backend prêt, UI absente |
| **Prévisualiser PDF/image/vidéo** | Bouton « Télécharger » seulement (blob authentifié) | `GET /admin/ressources/{id}/fichier` | `RessourceService::downloadFile` = `response()->download` (**attachment forcé**, pas d'inline) | **PARTIAL** : pas d'aperçu intégré ; aucun endpoint inline n'existe (la couverture, elle, est servie en inline — modèle à copier) |
| **Persistance après actualisation** | — | Rechargement via `onUpdate()` → `getCourse` | Base + disque privé | **PASS** (chemins relatifs stockés, jamais les chemins physiques exposés aux clients) |
| **Autorisations étudiant** | Routes étudiant en lecture/téléchargement scopés | 403/404 vérifiés en E2E (cours, leçon, défi, tentative d'autrui) | Middleware rôle + `verifyCourseAccess` | **PASS** — un étudiant ne peut ni modifier ni téléverser |

## 2. Causes exactes des dysfonctionnements signalés

1. **« L'image de couverture ne s'ajoute pas »** : il n'y a tout simplement **aucun sélecteur d'image** dans
   `CourseFormPage` ni dans le détail cours — le backend est complet et testé, l'UI est absente (constat n°1 du tableau).
2. **« Le PDF ne s'ajoute pas depuis le PC »** : sur le serveur de développement autonome (`php artisan serve` avec
   `C:\php-8.6.0\php.exe`), `upload_max_filesize=2M` : tout PDF >2 Mo est rejeté par PHP avant Laravel.
   L'interface annonce 20 Mo (plafond Laravel) — d'où le sentiment de panne. Corrigé côté messages (erreur explicite
   dans le formulaire), mais la limite effective reste 2 Mo tant que le serveur n'est pas relancé avec
   `php -d upload_max_filesize=20M -d post_max_size=21M` (ou le PHP XAMPP, déjà à 40 Mo).
3. **« La gestion des chapitres semble incomplète »** : création/édition/réordonnancement/suppression fonctionnent ;
   ce qui manque visible à l'écran : illustration, durée estimée, statut propre au chapitre (colonnes inexistantes),
   édition des objectifs, et la page `/admin/chapters` autonome affiche des données codées en dur qui donnent
   l'impression d'un module cassé alors que le vrai gestionnaire est dans le détail du cours.

## 3. Limites d'upload relevées (cohérence annonce ↔ effectif)

| Couche | Valeur | Plafond effectif |
|---|---|---|
| PHP CLI autonome (`php` du PATH) | `upload_max_filesize=2M`, `post_max_size=8M` | **2 Mo** |
| PHP XAMPP | 40 Mo / 40 Mo | 40 Mo |
| Laravel ressources | `RESSOURCE_MAX_FILE_SIZE_KB=20480` (20 Mo) | 20 Mo |
| Laravel couverture | `COURS_IMAGE_MAX_SIZE_KB=5120` (5 Mo) | 5 Mo |
| Frontend (annonce) | 20 Mo (ressources) ; couverture : aucun champ | incohérent avec le CLI autonome uniquement |
| Cloudflare (prod, plan gratuit documenté) | 100 Mo (à reconfirmer au plan retenu) | non bloquant à 20 Mo |

## 4. Plan de correction proposé (Phases 2–5, en attente de validation)

- **Phase 2 (images/fichiers)** : brancher la couverture dans `CourseFormPage` + `CourseDetailPage`
  (`courseApi.uploadCoverImage/removeCoverImage` vers les endpoints existants, aperçu authentifié via l'URL
  publique scopée déjà exposée par les ressources) ; aperçu inline authentifié des PDF/images
  (nouveau paramètre `inline` sur le téléchargement, modèle = endpoint couverture) ; bouton « Remplacer »
  par ressource (endpoint PUT existant) ; harmoniser l'annonce de taille avec la limite effective
  (message déjà explicite conservé).
- **Phase 3 (cours)** : création/édition inchangées ; ajouter le champ couverture ci-dessus ;
  expliciter « Archiver » comme seule suppression possible (libellé existant correct).
- **Phase 4 (chapitres)** : ajouter l'édition des objectifs dans `ChapterManager` (API existante) ;
  boutons ↑↓ pour les leçons (API existante) ; retirer/rediriger la page `/admin/chapters` décorative.
  Illustration/durée/statut de chapitre : **colonnes absentes** — ne pas les simuler ; décision requise
  (migration additive ou abandon assumé).
- **Phase 5 (leçons/richesse)** : aperçus inline ci-dessus ; **vidéos externes YouTube/Vimeo** : nécessite
  la colonne `urlExterne` déjà proposée au plan admin (migration additive + allowlist domaines) —
  **en attente de votre autorisation explicite** avant tout schéma.
- **Phase 6 (tests)** : E2E navigateur isolé complet (couverture, PDF, remplacement, chapitre, leçon,
  ordre, vidéo hébergée, refus étudiant), suite ciblée puis complète, build.

Aucune correction n'est appliquée avant votre validation de ce diagnostic et du périmètre ci-dessus.
