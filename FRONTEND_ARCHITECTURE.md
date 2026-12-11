# QuestLearn AI — Architecture Frontend & Routage (Phase 2)

## 1. Vue d'Ensemble & Principes Directeurs

L'architecture frontend de **QuestLearn AI** repose sur une séparation stricte des responsabilités, une modularité élevée et une indépendance absolue vis-à-vis de l'état direct de la base de données backend :

1. **Isolation Backend** : Le client frontend interagit exclusivement via une couche de services (`api.ts`, `auth.service.ts`) capable de basculer instantanément entre données simulées (`MOCK_DATA`) et API REST Laravel Sanctum en direct.
2. **Expériences Découplées** : Trois environnements visuels et fonctionnels distincts répondant aux exigences du cahier des charges :
   - **Admin Experience** : Console SaaS type Linear/Stripe orientée pilotage, statistiques, gestion des cohortes et alertes de remédiation.
   - **Student Experience** : Plateforme d'apprentissage personnalisée type Duolingo/Notion orientée motivation, progression séquentielle (RG-59), dotation d'étoiles et missions.
   - **Game Experience (Escape Game HUD)** : Interface immersive de jeu plein écran épurée des menus d'administration, focalisée sur la résolution d'énigmes 3D, le chronomètre et l'assistance du personnage IA Ada.

---

## 2. Organisation de l'Arborescence

```
frontend/src/
├── app/                  # Configuration globale et bootstrap
├── components/           # Bibliothèque UI réutilisable
│   ├── ai/               # Composants d'assistance cognitive (AIAvatar, AIMessage, AISuggestionCard, etc.)
│   ├── gamification/     # Mécaniques ludiques (StarRating, XPBadge, MissionCard, ChallengeCard, etc.)
│   ├── learning/         # Pédagogie (CourseCard, ChapterCard, LessonCard, LearningProgress, ResourceCard)
│   ├── layout/           # Structure et navigation
│   │   ├── AdminHeader.tsx
│   │   ├── AdminSidebar.tsx
│   │   ├── AdminLayout.tsx
│   │   ├── StudentHeader.tsx
│   │   ├── StudentLayout.tsx
│   │   ├── GameLayout.tsx
│   │   ├── MainLayout.tsx
│   │   ├── SearchModal.tsx
│   │   ├── NotificationPopover.tsx
│   │   ├── UserProfileDropdown.tsx
│   │   └── Footer.tsx
│   └── ui/               # Design System atomique (Button, Card, Input, Modal, DataTable, etc.)
├── features/             # Vues organisées par domaines
│   ├── admin/views/      # 11 vues d'administration
│   │   ├── AdminDashboardView.tsx
│   │   ├── AdminStudentsView.tsx
│   │   ├── AdminGroupsView.tsx
│   │   ├── AdminCoursesView.tsx
│   │   ├── AdminChaptersView.tsx
│   │   ├── AdminResourcesView.tsx
│   │   ├── AdminAiAnalysisView.tsx
│   │   ├── AdminChallengesView.tsx
│   │   ├── AdminExamsView.tsx
│   │   ├── AdminStatisticsView.tsx
│   │   └── AdminSettingsView.tsx
│   ├── student/views/    # 8 vues apprenant
│   │   ├── StudentDashboardView.tsx
│   │   ├── StudentLearningPathView.tsx
│   │   ├── StudentCoursesView.tsx
│   │   ├── StudentMissionsView.tsx
│   │   ├── StudentGameView.tsx
│   │   ├── StudentChallengesView.tsx
│   │   ├── StudentResultsView.tsx
│   │   └── StudentProfileView.tsx
│   ├── auth/             # Authentification (LoginPage, RegisterPage, ForgotPasswordPage)
│   ├── common/           # Pages système (ForbiddenPage /403, NotFoundPage /404)
│   ├── home/             # Vitrine d'accueil
│   └── design-system/    # Vitrine interactive du Design System
├── routes/               # Routage et gardes
│   ├── AppRoutes.tsx     # Déclaration hiérarchique de l'ensemble des routes
│   ├── AuthGuard.tsx     # Vérification de l'authentification avec mémorisation de l'URL
│   └── RoleGuard.tsx     # Contrôle d'accès basé sur les rôles (RBAC) vers /403
├── services/             # Client HTTP Axios et adaptateurs
├── stores/               # Gestion d'état Zustand (useAuthStore, useThemeStore)
├── styles/               # Tokens CSS (tokens.css, index.css)
└── types/                # Déclarations TypeScript strictes
```

---

## 3. Matrice de Routage & Contrôle d'Accès

### 3.1. Routes Publiques & Communes (`MainLayout`)
| Chemin | Vue Associée | Description |
|---|---|---|
| `/` | `HomePage` | Présentation officielle de QuestLearn AI |
| `/login` | `LoginPage` | Connexion avec raccourcis simulation (Admin / Étudiant) |
| `/register` | `RegisterPage` | Inscription apprenant (dotation de 5 étoiles) |
| `/forgot-password` | `ForgotPasswordPage` | Récupération de mot de passe |
| `/design-system` | `DesignSystemPage` | Vitrine exhaustive des composants UI, gamification et IA |

### 3.2. Routes Administrateur (`AdminLayout`, `AuthGuard` + `RoleGuard['ADMIN']`)
| Chemin | Vue Associée | Rôle Pédagogique / Opérationnel |
|---|---|---|
| `/admin/dashboard` | `AdminDashboardView` | KPI clés, taux de complétion, alertes en cours |
| `/admin/students` | `AdminStudentsView` | Table filtrable des apprenants, affectation de groupe, étoiles |
| `/admin/groups` | `AdminGroupsView` | Gestion des promotions et affectations de cours |
| `/admin/courses` | `AdminCoursesView` | Catalogue des cours (brouillon, publié, archivé) |
| `/admin/chapters` | `AdminChaptersView` | Arborescence ordonnée des chapitres et contrainte d'unicité |
| `/admin/resources` | `AdminResourcesView` | Médiathèque de fichiers sécurisés (PDF, vidéo, schémas) |
| `/admin/ai-analysis` | `AdminAiAnalysisView` | Diagnostic de charge cognitive et alertes après 3 échecs |
| `/admin/challenges` | `AdminChallengesView` | Configuration des énigmes, barèmes sur 10 et indices |
| `/admin/exams` | `AdminExamsView` | Planification des examens surveillés et relevés |
| `/admin/statistics` | `AdminStatisticsView` | Métriques de réussite et progression par salle |
| `/admin/settings` | `AdminSettingsView` | Paramètres généraux, seuils d'alerte et toggle Mock/API |

### 3.3. Routes Étudiant (`StudentLayout`, `AuthGuard` + `RoleGuard['ETUDIANT']`)
| Chemin | Vue Associée | Rôle Pédagogique / Expérience Utilisateur |
|---|---|---|
| `/student/dashboard` | `StudentDashboardView` | Accueil motivant, CTA direct vers la salle active, solde d'étoiles |
| `/student/learning-path` | `StudentLearningPathView` | Feuille de route séquentielle des salles déverrouillées (RG-59) |
| `/student/courses` | `StudentCoursesView` | Programmes de cours suivis et leçons en cours |
| `/student/missions` | `StudentMissionsView` | Quêtes actives, objectifs d'apprentissage et gains d'XP |
| `/student/challenges` | `StudentChallengesView` | Épreuves disponibles, scores requis (min 7/10) |
| `/student/results` | `StudentResultsView` | Relevé des tentatives passées et historique des étoiles |
| `/student/profile` | `StudentProfileView` | Identité, groupe, statistiques et mur de trophées |

### 3.4. Layout Immersif Escape Game (`GameLayout`)
| Chemin | Vue Associée | Rôle Pédagogique / Immersion |
|---|---|---|
| `/student/game` | `StudentGameView` | HUD de mission 3D, chrono, inspection d'indices, dialogue Ada et validation |

### 3.5. Routes Système
| Chemin | Vue Associée | Rôle |
|---|---|---|
| `/403` | `ForbiddenPage` | Accès refusé poli avec redirection automatique vers le bon espace |
| `/404` | `NotFoundPage` | Salle ou étape introuvable avec retour vers l'accueil |

---

## 4. Gestion d'État & Persistance

- **`useAuthStore`** :
  - Stocke l'utilisateur courant (`User`) et le token d'authentification (`token`).
  - Gère la méthode `setAuth(user, token)` et `logout()`.
  - Persiste via `storageService` dans `localStorage`.
- **`useThemeStore`** :
  - Supporte `light` et `dark`.
  - Bascule transparente en temps réel avec injection de la classe `.dark` sur `<html>`.
  - Persiste sous `questlearn_theme`.

---

## 5. Interactions Avancées & Accessibilité

- **Palette de commande instantanée (`SearchModal`)** : Ouverture via le raccourci global `Ctrl + K` (ou `Cmd + K`), recherche instantanée filtrant cours, défis et parcours, fermeture avec touche `Échap`.
- **Centre de notifications (`NotificationPopover`)** : Badge d'alertes non-lues, distinction visuelle par type (alerte 3 échecs, gain d'étoiles, diagnostic IA), action "Tout marquer lu".
- **Sidebar rétractable (`AdminSidebar`)** : Bascule fluide entre largeur complète (w-64) et mode compact (w-20) pour optimiser l'espace d'affichage des grilles et tableaux.
- **Support mobile complet** : Menus latéraux transformés en tiroirs modaux avec overlay et déclencheur hamburger, absence totale de débordement horizontal.
