# QuestLearn AI — Audit & Revue Critique du Design (Phase 2)

## 1. Introduction & Contexte de l'Audit

Dans le cadre de la **Phase 2 — Premium UI/UX Redesign, Layouts & Navigation**, cet audit examine de manière rigoureuse le socle visuel issu de la Phase 1 afin d'élever l'expérience utilisateur aux standards de produits de référence tels que **Linear** (élégance, précision des espacements, sobriété), **Stripe** (hiérarchie typographique, clarté des données), **Notion** (simplicité d'usage, navigation fluide) et **Duolingo** (gamification bienveillante et stimulante).

---

## 2. Constats & Faiblesses Identifiées sur la Phase 1

### 2.1. Palette & Effets Visuels
- **Surutilisation des effets "Glow" néon** : Des classes comme `.glow-primary` et `.glow-accent` donnaient un aspect "gaming brut" peu adapté à une présentation académique ou investisseurs.
- **Contraste des surfaces sombres** : Le fond `#101426` et la surface `#191F35` présentaient une dominante bleue un peu lourde. Un passage vers des teintes sombres plus neutres et profondes (Dark slate / Obsidian) renforce le positionnement SaaS haut de gamme.
- **Gradients trop vifs** : Certains dégradés de cartes saturaient l'interface au détriment de la lisibilité des données pédagogiques.

### 2.2. Architecture des Layouts & Navigation
- **Absence de séparation nette entre les rôles** : Un layout unique (`MainLayout`) partageait une sidebar commune, ce qui atténuait la distinction entre la supervision administrative (SaaS analytique) et l'expérience étudiante (parcours d'apprentissage immersif).
- **Sidebar statique** : Impossibilité de replier la barre latérale pour maximiser l'espace de travail sur les tables de données et les parcours 3D.
- **Top navigation sous-exploitée** : Absence de recherche globale instantanée (raccourci `Ctrl+K`), absence de centre de notifications interactif et menu utilisateur basique.
- **Absence de layout dédié à l'Escape Game** : L'univers du jeu ne doit pas afficher la sidebar administrative classique, mais un véritable HUD (Heads-Up Display) de mission.

### 2.3. Hiérarchie Typographique & Densité de l'Information
- **Espacements variables** : Des variations de padding (p-4 vs p-6) créaient de légers décrochages visuels d'une carte à l'autre.
- **Cartes trop génériques** : Certaines cartes manquaient d'indicateurs de statut explicites et d'actions directes claires ("Que dois-je faire ensuite ?").

---

## 3. Plan de Transformation & Décisions de Design (Phase 2)

### 3.1. Raffinement des Tokens & Direction Artistique
- **Motto** : *QUESTLEARN AI — LEARN. EXPLORE. ACHIEVE.*
- **Palette rééquilibrée** :
  - Primary Indigo : `#6366F1` (élégant, moderne, universel).
  - Secondary Violet : `#8B5CF6` (accentuation gamification).
  - Accent Cyan : `#06B6D4` / `#22D3EE` (touches technologiques et IA).
  - Dark Mode : Fond `#0B0F19`, Surface `#111827`, Bordures `#1F2937` (haute précision, sobriété Linear).
  - Light Mode : Fond `#F8FAFC`, Surface `#FFFFFF`, Bordures `#E2E8F0` (clarté Stripe).
  - Suppression de l'excès de glassmorphism au profit de surfaces nettes, ombres d'élévation douces et bordures fines de 1px.

### 3.2. Trois Expériences Visuelles Distinctes
1. **Admin Experience (SaaS B2B)** :
   - Sidebar rétractable (w-64 étendue, w-20 réduite avec infobulles contextuelles).
   - Header avec recherche rapide, popover de notifications dynamiques avec pastille non-lue, fil d'Ariane dynamique et dropdown de profil.
   - Vues spécialisées pour les 11 routes administratives.
2. **Student Experience (EdTech Gamifié & Bienveillant)** :
   - Header enrichi : Solde d'étoiles interactif, progression XP, badge de niveau, avatar avec statut en direct.
   - Vues immersives : Tableau de bord orienté action ("Prochaine Étape"), vue du parcours, missions actives et résultats.
3. **Game Experience (Escape Game Pédagogique HUD)** :
   - Layout plein écran débarrassé des barres d'outils administratives.
   - En-tête de mission avec chrono, barre de complétion de la salle, avatar d'Ada IA et bouton de retour sécurisé.

### 3.3. Routage Rigoureux & Contrôles d'Accès
- Séparation stricte des routes `/admin/*` et `/student/*` protégées par `AuthGuard` et `RoleGuard`.
- Pages de secours soignées `/403` (Accès Refusé) et `/404` (Non Trouvé) au design poli.
- Pages publiques dédiées `/login` et `/forgot-password`.

---

## 4. Matrice de Revue des Composants

| Composant | Statut Audit | Action Phase 2 |
|---|---|---|
| **Layouts** | Unifié et basique | Création de 3 layouts indépendants (`AdminLayout`, `StudentLayout`, `GameLayout`) |
| **Sidebar** | Fixe, non rétractable | Refonte avec état collapsible (expand/collapse) et support responsive mobile |
| **Header** | Simple barre | Ajout de la recherche globale (`Ctrl+K`), centre de notifications et popover profil |
| **Tokens CSS** | Teintes légèrement criardes | Harmonisation aux standards Linear/Stripe (Slate/Neutral + accents précis) |
| **Cartes & Badges** | Corrects mais hétérogènes | Standardisation des paddings, bordures fines, typographie hiérarchisée |
| **Routage** | Préliminaire | Routage complet imbriqué (11 routes Admin + 8 routes Student + Guards) |
