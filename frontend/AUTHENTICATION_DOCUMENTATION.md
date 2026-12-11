# ARCHITECTURE D'AUTHENTIFICATION & GESTION DE SESSION — QUESTLEARN AI

> **Statut :** Phase 3 validée  
> **Dernière mise à jour :** 28 Novembre 2026  
> **Auteurs :** Équipe Frontend QuestLearn AI (Lead Architect, Senior React & UI/UX Specialist)

---

## 1. VUE D'ENSEMBLE DE L'ARCHITECTURE

L'architecture d'authentification du frontend QuestLearn AI repose sur le principe de **séparation des responsabilités (Clean Architecture)** et sur le patron de conception **Strategy / Interface Segregation**.

L'ensemble de la logique d'authentification est découplée de l'interface utilisateur grâce à un contrat strict (`IAuthService`). L'implémentation active (`MockAuthService`) simule fidèlement les échanges HTTP asynchrones (latence réseau, génération de token JWT fictif, codes d'état 200/401/422).

```
┌────────────────────────────────────────────────────────┐
│                      UI / PAGES                        │
│   /login (LoginForm)  ·  /forgot-password  ·  /403     │
└───────────────────────────┬────────────────────────────┘
                            │ Dispatche actions
                            ▼
┌────────────────────────────────────────────────────────┐
│             STORE ZUSTAND (useAuthStore)               │
│   État : user, token, isAuthenticated, isLoading, error │
│   Actions : login(), logout(), restoreSession()        │
└─────────────┬────────────────────────────┬─────────────┘
              │ Utilise                    │ Persiste
              ▼                            ▼
┌───────────────────────────┐  ┌─────────────────────────┐
│     CONTRAT D'INTERFACE   │  │     STORAGE SERVICE     │
│        IAuthService       │  │ (localStorage/session)  │
└─────────────┬─────────────┘  └─────────────────────────┘
              │ Implémente
    ┌─────────┴─────────┐
    ▼                   ▼
┌───────────────┐ ┌─────────────────────────┐
│MockAuthService│ │ SanctumAuthService (futur)
│(Mode actuel)  │ │ (Raccordement Phase PHP)│
└───────────────┘ └─────────────────────────┘
```

---

## 2. MODÈLE UTILISATEUR & GESTION DES RÔLES

### 2.1 Types TypeScript stricts (`src/types/auth.types.ts`)

```typescript
export type UserRole = 'ADMIN' | 'ETUDIANT'

export interface User {
  id: string
  nom: string
  prenom: string
  email: string
  role: UserRole
  avatar?: string
  classe?: string
  niveau?: number
  points?: number
  badges?: string[]
}

export interface AuthResponse {
  utilisateur: User
  token: string
}
```

### 2.2 Rôles disponibles

1. **`ADMIN`** : Accès exclusif à la suite d'administration (`/admin/*`) : Dashboard général, Gestion des cours, Banque de questions, Gestion des utilisateurs, Paramètres du système, etc.
2. **`ETUDIANT`** : Accès exclusif à l'espace d'apprentissage gamifié (`/student/*`) : Dashboard étudiant, Parcours de cours, Escape Games (`/student/game`), Missions & Quêtes, Compagnon IA, Profil & Trophées.

---

## 3. COMPTES DE DÉMONSTRATION ET IDENTIFIANTS MOCK

Afin de faciliter l'évaluation par le jury et les développeurs, le service d'authentification intègre des comptes de référence immédiatement disponibles. De plus, la page de connexion dispose de boutons de pré-remplissage en un clic.

| Rôle | Email | Mot de passe | Permissions & Redirection |
| :--- | :--- | :--- | :--- |
| **Administrateur** | `admin@questlearn.test` | `AdminPass123!` | Redirigé vers `/admin/dashboard` |
| **Étudiant** | `student@questlearn.test` | `StudentPass123!` | Redirigé vers `/student/dashboard` |
| *Alias Admin* | `admin@questlearn.ai` | `AdminPass123!` | Compatibilité rétroactive |
| *Alias Étudiant* | `alex.dupont@etudiant.questlearn.ai` | `StudentPass123!` | Compatibilité rétroactive |

> [!NOTE]
> Tout autre identifiant génère une erreur d'authentification HTTP `401 Unauthorized` simulée avec affichage contextuel de l'erreur dans le formulaire.

---

## 4. GESTION DES SESSIONS & RÈGLES DE STOCKAGE

### 4.1 Stratégie de persistance
La persistance est gérée via `src/services/storage.service.ts` :
- **Si "Se souvenir de moi" est coché (`rememberMe: true`)** : Le token de session et le profil utilisateur sont persistés dans `localStorage` (maintien de session après fermeture de l'onglet).
- **Si "Se souvenir de moi" est décoché (`rememberMe: false`)** : Les données sont stockées dans `sessionStorage` (expiration automatique à la fermeture de la session de navigation).

### 4.2 Règles strictes de sécurité
- **Aucun mot de passe n'est jamais persisté** ni dans `localStorage`, ni dans `sessionStorage`, ni dans le store d'état.
- Les données sensibles en session se limitent au Bearer Token et aux métadonnées publiques de profil (`nom`, `prenom`, `email`, `role`).
- Le service intègre une mémoire de secours en Map mémoire pour les environnements hors-navigateur (tests automatisés Node.js).

---

## 5. RÈGLES DE ROUTAGE & GUARDS DE PROTECTION

Le routeur de l'application (`src/routes/AppRoutes.tsx`) applique une hiérarchie stricte de protection :

1. **`PublicOnlyRoute`** :
   - Protège `/login`, `/register` et `/forgot-password`.
   - Si un utilisateur est déjà authentifié, il est automatiquement redirigé vers son espace dédié (`/admin/dashboard` pour un `ADMIN`, `/student/dashboard` pour un `ETUDIANT`).

2. **`AuthGuard`** :
   - Vérifie si l'utilisateur est authentifié (`isAuthenticated === true`).
   - S'il n'est pas connecté, il est redirigé vers `/login` en mémorisant l'URL d'origine (`location.pathname`) pour redirection post-connexion.

3. **`RoleGuard`** :
   - Vérifie la conformité du rôle (`requiredRole`).
   - Si un étudiant tente d'accéder à `/admin/*`, ou si un admin tente d'accéder à `/student/*`, l'accès est bloqué et l'utilisateur est redirigé vers la page d'interdiction `/403` (Accès Refusé), qui lui offre un bouton pour revenir à son propre tableau de bord.

4. **Page 404 (`NotFoundPage`)** :
   - Capture toute route non définie et propose un retour sécurisé.

---

## 6. VALIDATION DES FORMULAIRES (ZOD & REACT HOOK FORM)

Les schémas de validation sont centralisés dans `src/features/auth/validation/auth.schema.ts` :

- **`loginSchema`** :
  - `email` : Obligatoire, syntaxe RFC conforme (`z.string().email("Adresse email invalide")`).
  - `motDePasse` : Obligatoire, longueur minimale de 6 caractères (`z.string().min(6, "Le mot de passe doit comporter au moins 6 caractères")`).
  - `rememberMe` : Booléen optionnel (par défaut `true`).

- **`forgotPasswordSchema`** :
  - `email` : Validation stricte de l'adresse email.

---

## 7. SIMULATION DE RÉCUPÉRATION DE MOT DE PASSE

Sur la route `/forgot-password`, la procédure de récupération est simulée avec une clarté totale pour l'utilisateur :
- La soumission déclenche un état de chargement élégant.
- Un message de confirmation s'affiche explicitement :  
  *« Mode Simulation : Aucune requête sortante réelle n'a été émise. Dans l'environnement de production relié à l'API PHP, un lien de réinitialisation sécurisé sera expédié. »*
- Aucune fausse affirmation d'envoi d'email réel n'est présentée.

---

## 8. FEUILLE DE ROUTE D'INTÉGRATION BACKEND (LARAVEL SANCTUM)

Le raccordement avec le backend PHP nécessitera uniquement la création d'un service concret implémentant `IAuthService` :

```typescript
// src/features/auth/services/SanctumAuthService.ts
import axios from '@/lib/axios'
import { IAuthService } from './IAuthService'
import { LoginCredentials, AuthResponse, User } from '@/types/auth.types'

export class SanctumAuthService implements IAuthService {
  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    await axios.get('/sanctum/csrf-cookie')
    const response = await axios.post('/api/auth/login', {
      email: credentials.email,
      password: credentials.motDePasse
    })
    return response.data
  }
  // ...
}
```

Dans `src/features/auth/services/authService.ts`, il suffira de basculer l'export :
```typescript
import { APP_CONFIG } from '@/lib/constants'
import { MockAuthService } from './MockAuthService'
import { SanctumAuthService } from './SanctumAuthService'

export const authService = APP_CONFIG.USE_MOCK_DATA 
  ? new MockAuthService() 
  : new SanctumAuthService()
```

Aucun composant de formulaire (`LoginForm`), aucun store (`useAuthStore`) et aucun guard de routage ne nécessitera de réécriture.
