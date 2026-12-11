# DOCUMENTATION TECHNIQUE — ADMIN DASHBOARD
## QuestLearn AI — Phase 4

> **Statut :** Phase 4 — VALIDÉE  
> **Date :** 28 Novembre 2026  
> **Route :** `/admin/dashboard`

---

## 1. ARCHITECTURE DU MODULE

Le dashboard admin est organisé en module autonome :

```
src/features/admin/dashboard/
├── pages/
│   └── AdminDashboardPage.tsx       ← Page principale (état, loading, fetch)
├── components/
│   ├── WelcomeHeader.tsx             ← Accueil personnalisé + actions en-tête
│   ├── StatsOverview.tsx             ← 6 cartes KPI avec indicateurs d'évolution
│   ├── ActivityChart.tsx             ← Graphique Recharts (connexions/cours/défis)
│   ├── StudentProgress.tsx           ← Donut chart + niveaux de progression
│   ├── RecentActivities.tsx          ← Timeline des activités récentes
│   ├── StudentsAtRisk.tsx            ← Tableau avec recherche et filtres
│   └── QuickActions.tsx              ← Grille de 6 raccourcis admin
├── services/
│   └── MockDashboardService.ts       ← Service de données simulées
└── types/
    └── dashboard.types.ts            ← Types TypeScript stricts
```

---

## 2. COMPOSANTS RÉALISÉS

### A. `WelcomeHeader`
- Message de bienvenue avec le nom de l'admin connecté (extrait du store Zustand `useAuthStore`)
- Date du jour formatée en français (Intl.DateTimeFormat)
- Salutation contextuelle (matin / après-midi / soir)
- Bouton **Notifications** avec badge rouge (compte de notifications non lues)
- Bouton **Ajouter un étudiant** (redirige vers `/admin/students`)

### B. `StatsOverview`
6 cartes KPI disposées en grille responsive (2 → 3 → 6 colonnes) :

| Métrique | Icône | Valeur mock |
|---|---|---|
| Total Étudiants | Users | 247 |
| Groupes | Layers | 12 |
| Cours | BookOpen | 18 |
| Défis | Swords | 94 |
| Étudiants Actifs | Activity | 189 |
| Progression Moyenne | TrendingUp | 64% |

Chaque carte affiche : valeur principale, indicateur `↑/↓ X% vs mois précédent` en couleur.

### C. `ActivityChart`
- Composant Recharts `AreaChart` avec 3 séries : Connexions (violet), Cours consultés (cyan), Défis terminés (vert)
- **Sélecteur de période fonctionnel** : 7 jours / 30 jours
- Tooltip personnalisé avec détail des 3 valeurs
- Légende lisible, gridlines discrètes, gradients doux

### D. `StudentProgress`
- 4 mini-cartes résumé (progression moyenne, en difficulté, terminé, total)
- **Donut chart Recharts** (PieChart + Pie) avec 5 niveaux colorés
- Barres de progression horizontales avec pourcentages pour chaque niveau

### E. `RecentActivities`
- 8 activités chronologiques simulées
- 6 types d'activités avec icônes et couleurs distinctes :
  - `student_registered` (violet) · `course_completed` (vert) · `challenge_completed` (orange)
  - `ai_analysis` (cyan) · `group_created` (violet clair) · `student_inactive` (rouge)
- Timestamps relatifs en français (« il y a X min / h / j »)
- Méta-données contextuelles (groupe, score, indices)

### F. `StudentsAtRisk`
- **Recherche en temps réel** (nom, email, groupe)
- **Filtres rapides** par statut : Tous / En progression / Inactif / En difficulté / Excellent
- Vue desktop : tableau structuré (6 colonnes avec Avatar, barre de progression, badge de statut)
- **Vue mobile responsive** : cartes empilées (sans tableau)
- 8 étudiants mock avec données réalistes
- Lien vers `/admin/students?id=X` pour chaque étudiant

### G. `QuickActions`
- 6 raccourcis en grille (2 → 3 → 6 colonnes selon l'écran) :
  - Ajouter un étudiant → `/admin/students`
  - Créer un groupe → `/admin/groups`
  - Ajouter un cours → `/admin/courses`
  - Créer un défi → `/admin/challenges`
  - Analyses IA → `/admin/ai-analysis`
  - Statistiques → `/admin/statistics`
- Toutes les routes existent déjà (Phase 2) — aucune fausse route créée

---

## 3. DONNÉES SIMULÉES

> ⚠️ **Toutes les données sont simulées.** Le `MockDashboardService` sera remplacé par des appels API réels vers le backend PHP/Laravel après validation des endpoints.

Le service simule une latence réseau réaliste (400–700ms) et fournit :

```typescript
interface DashboardData {
  stats: DashboardStats              // 6 métriques KPI + période précédente
  activityChart7d: ActivityChartData // 7 points de données
  activityChart30d: ActivityChartData // 30 points générés dynamiquement
  studentProgression: StudentProgressionData // 5 niveaux + résumé
  recentActivities: RecentActivity[] // 8 activités récentes
  studentsAtRisk: StudentAtRisk[]    // 8 étudiants à surveiller
  lastUpdated: Date
}
```

---

## 4. ÉTATS UI GÉRÉS

| État | Comportement |
|---|---|
| **Chargement initial** | `DashboardSkeleton` : wireframe animé complet de la mise en page |
| **Données chargées** | Rendu complet de tous les composants |
| **Erreur réseau** | Alerte rouge avec message d'erreur et bouton de fermeture |
| **Rafraîchissement** | Bouton spinner en temps réel, timestamp de dernière mise à jour |
| **Tableau vide** | Illustration avec icône `CheckCircle2` (aucun résultat de filtre) |
| **Notice de démo** | Bandeau orange permanent rappelant que les données sont simulées |

---

## 5. INTERACTIONS FONCTIONNELLES

| Interaction | Résultat |
|---|---|
| Bouton **Rafraîchir** (spinner) | Re-fetch des données, timestamp actualisé |
| Bouton **7 jours / 30 jours** | Bascule du dataset du graphique d'activité |
| Champ **Recherche** dans le tableau | Filtrage temps réel sur nom / email / groupe |
| Boutons **filtres de statut** | Filtrage combiné avec la recherche |
| Icônes **Voir** dans le tableau | Navigation vers `/admin/students?id=X` |
| **Quick Actions** | Navigation vers les routes admin correspondantes |
| **Bouton Ajouter un étudiant** | `/admin/students` |

---

## 6. ROUTES ET PROTECTION D'ACCÈS

| Route | Protection | Accès |
|---|---|---|
| `/admin/dashboard` | `AuthGuard` + `RoleGuard(ADMIN)` | ADMIN uniquement |
| Toutes routes admin | `AuthGuard` + `RoleGuard(ADMIN)` | ADMIN uniquement |

Un compte `ETUDIANT` tentant d'accéder à `/admin/dashboard` est redirigé vers `/403`.

---

## 7. FEUILLE DE ROUTE D'INTÉGRATION API

Lorsque les endpoints PHP seront validés, remplacer dans `AppRoutes.tsx` ou créer un `DashboardService.ts` concret implémentant les mêmes signatures asynchrones que `mockDashboardService` :

```typescript
// À créer : src/features/admin/dashboard/services/DashboardService.ts
import axios from '@/lib/axios'
export const dashboardService = {
  async getDashboardData() {
    const { data } = await axios.get('/api/admin/dashboard')
    return data
  }
  // ...
}
```

Aucun composant UI ne devra changer — seul le service sera swappé.
