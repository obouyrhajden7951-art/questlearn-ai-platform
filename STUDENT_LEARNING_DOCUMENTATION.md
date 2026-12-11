# DOCUMENTATION DU MODULE D'APPRENTISSAGE ÉTUDIANT (PHASE 10)
## Projet : QuestLearn AI

---

## 1. Vue d'ensemble du module

Le module d'apprentissage étudiant constitue le cœur pédagogique de QuestLearn AI pour les apprenants. Conçu avec les principes d'un LMS moderne et gamifié (style Linear/Stripe EdTech), il offre une navigation intuitive à travers le catalogue de cours, une vision panoramique du parcours d'apprentissage, et un lecteur de leçons interactif favorisant la concentration, l'ancrage mémoriel et la remédiation cognitive sans dépendance bloquante.

---

## 2. Architecture des routes et contrôle d'accès (RBAC)

Toutes les routes du module sont intégrées dans le `StudentLayout` et protégées par le composant `RoleGuard` n'autorisant que le rôle `ETUDIANT`.

| Route | Composant | Rôle & Description |
| :--- | :--- | :--- |
| `/student/learning-path` | `StudentLearningPathPage` | Vision panoramique du parcours, étapes séquentielles, progression globale (48%), cours recommandé et objectifs de session. |
| `/student/courses` | `StudentCoursesCatalogPage` | Catalogue complet des cours avec moteur de recherche instantané, filtres par catégorie, difficulté et état d'avancement. |
| `/student/courses/:id` | `StudentCourseDetailPage` | Présentation détaillée du cours sélectionné : métadonnées, prérequis, objectifs pédagogiques et plan de cours. |
| `/student/courses/:id/chapters/:chapterId` | `StudentChapterDetailPage` | Vue approfondie d'un chapitre spécifique : leçons ordonnées, statut de chaque leçon et bibliothèque de ressources documentaires associées. |
| `/student/lessons/:id` | `LessonLearningPage` | Interface immersive de lecture de leçon : support Markdown purifié, notions clés, ressources téléchargeables, lecteur vidéo, navigation séquentielle et modal d'assistance IA. |

---

## 3. Cours de référence et de démonstration

Le cours mis en avant pour valider l'expérience et les tests est :
**« Architecture des Ordinateurs & Systèmes Numériques »**
- **Code/ID :** `#1`
- **Catégorie :** Architecture & Systèmes
- **Niveau :** INTERMEDIAIRE
- **Progression actuelle :** 65%
- **Structure :**
  1. **Chapitre 1 :** *Le Modèle de Von Neumann & Processeurs Modernes*
     - Leçon 1 : *Introduction au modèle de Von Neumann et composants du CPU* (Terminée)
     - Leçon 2 : *Le Cycle d'Instruction : Fetch, Decode, Execute* (En cours)
     - Leçon 3 : *Hiérarchie Mémoire & Registres Internes* (Non commencée)
  2. **Chapitre 2 :** *Assembleur, Jeu d'Instructions (ISA) & Registres*
  3. **Chapitre 3 :** *Gestion de la Mémoire Virtuelle & Pagination*

---

## 4. Composants développés

### A. `StudentLearningPathPage`
- **Bannière immersive :** Titre, sous-titre pédagogique et jauge de complétion globale.
- **Cours recommandé CTA :** Redirection immédiate vers la leçon en cours.
- **Arbre séquentiel d'apprentissage :** Visualisation des jalons validés, du jalon en cours et des jalons verrouillés.
- **Checklist d'objectifs :** 3 objectifs hebdomadaires clairs avec badges de récompense.

### B. `StudentCoursesCatalogPage`
- **Zone de recherche & filtres multi-critères :** Filtrage par chaîne de caractères (titre/description), niveau de difficulté (`TOUS`, `DEBUTANT`, `INTERMEDIAIRE`, `AVANCE`) et statut d'avancement (`TOUS`, `EN_COURS`, `TERMINE`, `NON_COMMENCE`).
- **Cartes de cours riches :** Affichage de l'illustration, tag de difficulté avec couleurs adaptatives, décompte des chapitres et leçons, durée estimée et barre de progression.

### C. `StudentCourseDetailPage`
- **En-tête de cours :** Fil d'Ariane, badge de niveau, statut de progression, durée totale et bouton dynamique (« Continuer » ou « Commencer »).
- **Objectifs & Prérequis :** Encadrés pédagogiques présentant les compétences visées et les acquis préalables requis.
- **Liste des chapitres :** Accès direct à chaque chapitre et vue résumée des leçons incluses.

### D. `StudentChapterDetailPage`
- **Objectifs du chapitre :** Clarification des notions abordées au sein du chapitre.
- **Liste des leçons avec statuts :** Indicateurs visuels nets (`TERMINE` avec coche verte, `EN_COURS` avec spinner discret, `NON_COMMENCE` en gris neutre).
- **Ressources associées :** Téléchargement de documents PDF, schémas vectoriels et liens vers des supports complémentaires.

### E. `LessonLearningPage`
- **Navigation séquentielle sans perte de contexte :** Boutons « Leçon précédente » et « Leçon suivante » basés sur l'ordonnancement strict des leçons.
- **Rendu Markdown sécurisé :** Titres, listes à puces, blocs de code syntaxiques et citations, sans injection de balises HTML non autorisées.
- **Intégration multimédia :** Support de vidéos explicatives embarquées (IFrame sécurisée) et de fichiers téléchargeables avec métadonnées de taille.
- **Notions pédagogiques abordées :** Badges cliquables résumant les concepts théoriques traités dans la leçon.
- **Action de validation :** Bouton « Marquer comme terminée » qui met à jour en temps réel l'état d'avancement et bascule l'affichage en « Leçon validée ».
- **Compagnon pédagogique IA :** Fenêtre d'assistance contextuelle pour demander un éclaircissement sans quitter la leçon et sans appel bloquant.

---

## 5. Intégration backend et mode hors-ligne

Le service `StudentLearningService` interroge les endpoints Laravel réels identifiés dans `routes/api.php` :
- `GET /api/etudiant/cours` -> Liste des cours disponibles.
- `GET /api/etudiant/cours/{id}` -> Détail d'un cours avec ses chapitres.
- `GET /api/etudiant/chapitres/{id}` -> Détail d'un chapitre avec ses leçons et ressources.
- `GET /api/etudiant/lecons/{id}` -> Contenu complet d'une leçon.
- `GET /api/etudiant/ressources/{id}/fichier` -> Téléchargement de ressource.
- `GET /api/etudiant/mon-parcours` -> Synthèse du parcours de l'étudiant.

En cas d'indisponibilité du serveur PHP ou d'absence de fixtures en base de données locale, `StudentLearningService` bascule automatiquement et de manière transparente sur `MockLearningService`, garantissant une continuité absolue d'utilisation et de test.
