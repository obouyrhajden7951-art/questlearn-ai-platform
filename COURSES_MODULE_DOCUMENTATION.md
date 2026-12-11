# Module Gestion Pédagogique — Documentation Technique
## QuestLearn AI — Phase 6 : Cours, Chapitres, Leçons & Ressources

---

## 1. Vue d'ensemble

Le module de gestion pédagogique de QuestLearn AI permet aux administrateurs et enseignants de concevoir, structurer et administrer l'ensemble de l'offre éducative.
Il assure une cohérence hiérarchique stricte à 4 niveaux :
1. **Cours (Programme global)** : Métadonnées, catégorie, niveau, durée estimée, statut, prérequis, objectifs pédagogiques globaux.
2. **Chapitres (Jalons thématiques)** : Titre, description, ordre séquentiel, objectifs spécifiques, durée.
3. **Leçons (Unités d'apprentissage)** : Titre, type de contenu (Texte, Vidéo, Interactif, Document, Image), durée, statut (Publié/Brouillon), contenu rédigé en Markdown avec prévisualisation dynamique.
4. **Ressources (Médiathèque)** : Fichiers PDF, vidéos, schémas, infographies et liens externes attachés aux leçons ou aux cours.

---

## 2. Architecture des Fichiers & Composants

```
frontend/src/features/admin/courses/
├── types/
│   └── courses.types.ts                # Types étendus, énumérations, labels français et contrats de données
├── services/
│   └── MockCourseService.ts            # Moteur de simulation CRUD en mémoire avec persistance réactive
├── components/
│   ├── AdminCourseCard.tsx             # Carte admin avec métriques (étudiants, leçons, progression) & actions
│   ├── ChapterManager.tsx              # Gestionnaire de chapitres ordonnable (boutons monter/descendre), accordéon
│   └── LessonManager.tsx               # Gestionnaire de leçons avec éditeur Markdown et aperçu en direct
└── pages/
    ├── CoursesListPage.tsx             # Page catalogue admin avec KPI, recherche, filtres avancés & tri
    ├── CourseFormPage.tsx              # Formulaire unifié création/édition de cours avec validation
    ├── CourseDetailPage.tsx            # Fiche détaillée du cours, métriques, objectifs, prérequis et chapitres
    └── ResourcesPage.tsx               # Médiathèque globale de ressources pédagogiques (PDF, vidéo, doc, etc.)
```

---

## 3. Routes & Accès Protégés

Toutes les routes sont encapsulées dans `AuthGuard` et `RoleGuard(['ADMIN'])` au sein de `AdminLayout` :

| Route | Composant | Description |
|---|---|---|
| `/admin/courses` | `CoursesListPage` | Catalogue complet des cours, filtres par catégorie, statut et recherche |
| `/admin/courses/new` | `CourseFormPage` | Création d'un nouveau cours (mode création) |
| `/admin/courses/:id` | `CourseDetailPage` | Détail du cours, statistiques, liste des chapitres et leçons |
| `/admin/courses/:id/edit` | `CourseFormPage` | Édition des métadonnées du cours existant |
| `/admin/resources` | `ResourcesPage` | Bibliothèque transversale de toutes les ressources pédagogiques |

---

## 4. Contrats de Données & Types TypeScript

Les types sont définis dans `courses.types.ts` et enrichissent les interfaces fondamentales du projet :

```typescript
export type CourseCategory =
  | 'INFORMATIQUE'
  | 'CYBERSECURITE'
  | 'RESEAUX'
  | 'IA_ML'
  | 'DEVOPS'
  | 'MATHEMATIQUES'
  | 'ELECTRONIQUE'
  | 'GENERAL'

export type DifficultyLevel = 'DEBUTANT' | 'INTERMEDIAIRE' | 'AVANCE' | 'EXPERT'
export type ContentType = 'TEXTE' | 'VIDEO' | 'DOCUMENT' | 'IMAGE' | 'INTERACTIF'
export type ChapterStatus = 'BROUILLON' | 'PUBLIE'
export type LessonStatus = 'BROUILLON' | 'PUBLIE'

export interface CourseExtended {
  idCours: number
  idUtilisateurCreateur: number
  titreCours: string
  descriptionCours: string
  statutCours: 'BROUILLON' | 'PUBLIE' | 'ARCHIVE'
  dateCreationCours: string
  dateModification: string
  categorie: CourseCategory
  imageCouverture?: string
  objectifsPedagogiques: string[]
  niveauDifficulte: DifficultyLevel
  dureeEstimee: string
  prerequis: string[]
  nbEtudiantsInscrits: number
  progressionMoyenne: number
  chapitres?: ChapterExtended[]
  totalChapitres: number
  totalLecons: number
}
```

---

## 5. Données de Simulation & MockCourseService

- **Isolation stricte** : Le service simule une base de données relationnelle en mémoire avec latence asynchrone (300 à 500 ms) et mutation réactive de l'état.
- **Jeux de données initiaux réalistes** :
  - **7 cours complets** couvrant l'informatique fondamentale, la sécurité OWASP, la cryptographie, l'IA, les réseaux, le DevOps et l'algorithmique.
  - **13 chapitres** hiérarchisés et ordonnés.
  - **20 leçons** avec contenu textuel rédigé en Markdown structuré.
  - **10 ressources** multimédias (PDF, vidéo, infographies, schémas techniques, guides).
- **Opérations CRUD couvertes** :
  - `getCourses()`, `getCourse(id)`, `createCourse(data)`, `updateCourse(id, data)`, `archiveCourse(id)`
  - `getChapters(courseId)`, `createChapter(courseId, data)`, `updateChapter(id, data)`, `deleteChapter(id)`, `reorderChapters(courseId, orderedIds)`
  - `getLessons(chapterId)`, `createLesson(chapterId, data)`, `updateLesson(id, data)`, `deleteLesson(id)`
  - `getResources()`, `deleteResource(id)`

---

## 6. Interactions UI & Fonctionnalités Clés

1. **Recherche et filtres multi-critères** : Recherche en temps réel par mot-clé, filtre par catégorie thématique, filtre par statut (Publié, Brouillon, Archivé) et tri dynamique (date, titre, nombre de chapitres).
2. **Éditeur Markdown & Aperçu** : Onglets "Éditeur" et "Aperçu" permettant la rédaction et le rendu immédiat des titres, listes et mises en forme sans dépendance logicielle lourde.
3. **Réordonnancement de chapitres** : Boutons "Monter" et "Descendre" recalculant immédiatement l'ordre séquentiel sans nécessiter de bibliothèque drag-and-drop.
4. **Sécurisation des actions critiques** : Fenêtres modales de confirmation (`ConfirmationDialog`) pour les suppressions de leçons, chapitres, ressources et archivages de cours.
5. **Prévention des pertes de saisie** : Détection des modifications en cours dans les formulaires et avertissement avant abandon.

---

## 7. Feuille de Route d'Intégration Backend (Laravel / PHP)

Lorsque l'API PHP sera prête, la transition s'effectuera simplement en remplaçant les méthodes de `MockCourseService.ts` par des appels `axiosInstance` :

1. `GET /api/admin/courses` ➔ `getCourses()`
2. `POST /api/admin/courses` ➔ `createCourse(data)`
3. `GET /api/admin/courses/{id}` ➔ `getCourse(id)`
4. `PUT /api/admin/courses/{id}` ➔ `updateCourse(id, data)`
5. `DELETE /api/admin/courses/{id}` ➔ `archiveCourse(id)`
6. `POST /api/admin/courses/{id}/chapters` ➔ `createChapter(courseId, data)`
7. `PUT /api/admin/chapters/{id}/reorder` ➔ `reorderChapters(courseId, orderedIds)`
8. `POST /api/admin/chapters/{id}/lessons` ➔ `createLesson(chapterId, data)`
9. `GET /api/admin/resources` ➔ `getResources()`
