# QuestLearn AI — Spécification du Design System

## 1. Identité & Direction Artistique

### « QUESTLEARN AI — FUTURE OF LEARNING »
Le Design System de **QuestLearn AI** combine l'élégance minimaliste d'un SaaS moderne, la rigueur de l'EdTech universitaire, le dynamisme immersif de la gamification et la réactivité d'un compagnon propulsé par l'intelligence artificielle.

Il garantit une cohérence visuelle parfaite entre les différents espaces :
1. **Espace Administrateur** (Supervision, gestion des étudiants, des cours et des alertes).
2. **Espace Étudiant** (Dashboard personnel, suivi des cours et missions).
3. **Interfaces de Gamification** (Étoiles, badges XP, trophées, niveaux).
4. **Univers de l'Escape Game 3D** (Salles déverrouillées/verrouillées, indices gradués, chrono).
5. **Composants IA** (Avatar Ada, dialogue conversationnel, diagnostics cognitifs).

---

## 2. Palette de Couleurs & Tokens Centralisés

Les variables CSS sont définies dans `frontend/src/styles/tokens.css` et supportent nativement deux thèmes complets (**Light Mode** et **Dark Mode**).

| Token | Rôle / Usage | Valeur Hex Light | Valeur Hex Dark |
|---|---|---|---|
| `--color-primary` | Identité principale, actions prioritaires | `#6C63FF` | `#6C63FF` (Hover: `#5B52F2`) |
| `--color-secondary` | Actions secondaires, badges d'accentuation | `#8B5CF6` | `#8B5CF6` |
| `--color-accent` | Univers Cyber / Escape Game / IA | `#22D3EE` | `#22D3EE` |
| `--color-bg` | Fond de page global | `#F6F7FB` | `#101426` |
| `--color-surface` | Fond des cartes, modales, tiroirs | `#FFFFFF` | `#191F35` |
| `--color-surface-alt` | Fond secondaire ou éléments imbriqués | `#EDEFF6` | `#151A2E` |
| `--color-border` | Bordures standards et séparateurs | `#E2E6F0` | `#252D4A` |
| `--color-text-primary` | Titres et textes principaux | `#20243A` | `#F1F3F9` |
| `--color-text-secondary` | Paragraphes et sous-titres | `#7A8198` | `#9AA2BE` |
| `--color-text-muted` | Textes d'aide et placeholders | `#9DA6BF` | `#656E8A` |
| `--color-success` | Validations, succès, défis réussis | `#22C55E` | `#22C55E` |
| `--color-warning` | Étoiles de dotation, alertes modérées | `#F59E0B` | `#F59E0B` |
| `--color-danger` | Alertes critiques, pénalités, erreurs | `#EF4444` | `#EF4444` |

---

## 3. Typographie

- **Famille** : `Inter`, sans-serif (chargée via Google Fonts dans `index.html`).
- **Hiérarchie** :
  - `H1` : `text-4xl sm:text-5xl font-black tracking-tight` (Titres de pages majeures).
  - `H2` : `text-2xl sm:text-3xl font-bold tracking-tight` (Titres de sections).
  - `H3` : `text-lg font-bold tracking-tight` (Titres de cartes et modales).
  - `Body` : `text-sm text-text-secondary leading-relaxed` (Corps de texte standard).
  - `Caption / Labels` : `text-xs font-semibold uppercase tracking-wider` (Labels formulaires, métadonnées).

---

## 4. Bibliothèque des Composants UI

### 4.1. Boutons (`frontend/src/components/ui/Button.tsx`)
- **Variantes** : `primary`, `secondary`, `outline`, `ghost`, `danger`, `accent`, `warning`.
- **Tailles** : `sm` (compact), `md` (standard), `lg` (hero/CTA).
- **Fonctionnalités** :
  - Support `isLoading` avec spinner `Loader2` fluide.
  - Support `leftIcon` et `rightIcon`.
  - Mode carré `isIconOnly` pour les actions tabulaires ou de barre d'outils.

### 4.2. Formulaires & Saisie
- **`Input`** : Champ texte typé avec icônes gauche/droite, états focus et validation.
- **`PasswordInput`** : Champ mot de passe avec bouton d'affichage/masquage oculaire interactif.
- **`Textarea`** : Zone multiligne redimensionnable avec gestion d'erreurs.
- **`Select`** : Menu déroulant natif stylisé avec chevron personnalisé et options thématiques.
- **`SearchInput`** : Barre de recherche avec icône loupe et bouton de nettoyage direct `onClear`.
- **`Checkbox`** : Case à cocher accessible avec coche SVG animée.
- **`Radio`** : Bouton radio personnalisé avec indicateur centré.
- **`Switch`** : Interrupteur à bascule ergonomique (transitions douces).
- **`FormLabel`** & **`ValidationMessage`** : Éléments typographiques de cadrage des champs.

### 4.3. Navigation
- **`Tabs`** : Onglets horizontaux supportant les styles `underline` ou `pills` avec badges optionnels.
- **`Breadcrumb`** : Fil d'Ariane avec icône accueil et séparateurs chevron.
- **`Dropdown`** : Menu d'actions contextuelles avec fermeture automatique au clic extérieur.
- **`Pagination`** : Contrôle de pagination avec boutons précédent/suivant et numérotation.
- **`NavigationItem`** : Lien de barre latérale avec état actif en surbrillance.

### 4.4. Affichage & Indicateurs
- **`Card`** : Conteneur de surface avec sous-composants `Header`, `Title`, `Description`, `Content`, `Footer`, effets `glow` (`primary`, `accent`, `warning`) et option `hoverEffect`.
- **`StatCard`** : Carte d'indicateur KPI avec icône dédiée et indicateur de tendance (`trend`).
- **`Badge`** : Étiquette arrondie typée (`primary`, `secondary`, `accent`, `success`, `warning`, `danger`, `default`).
- **`Avatar`** : Représentation utilisateur avec initiales calculées ou photo, plus statut de présence (`online`, `offline`, `busy`).
- **`Tooltip`** : Infobulle contextuelle positionnable (`top`, `bottom`, `left`, `right`).
- **`ProgressBar`** : Barre de chargement horizontale avec pourcentage textuel optionnel.
- **`CircularProgress`** : Jauge circulaire animée en SVG.
- **`Divider`** : Séparateur horizontal avec texte centré optionnel.
- **`Skeleton`** : Placeholder animé (`rectangular`, `circular`, `text`) pour les états de chargement.
- **`EmptyState`** : Illustration d'état vide avec icône, titre, description et bouton d'action.
- **`Alert`** : Bandeau d'information contextuelle (`info`, `success`, `warning`, `error`).
- **`Toast`** : Notification flottante temporaire avec bouton de fermeture.

### 4.5. Fenêtres & Overlays
- **`Modal`** : Fenêtre modale avec React Portal, backdrop flouté, fermeture `Escape` et tailles `sm`, `md`, `lg`, `xl`.
- **`ConfirmationDialog`** : Modale préconfigurée pour les actions critiques (suppression, validation finale).
- **`Drawer`** : Tiroir latéral contextuel rétractable (gauche ou droite).

### 4.6. Tableaux (`DataTable.tsx`)
- Tableau de données générique typé en TypeScript (`TableColumn<T>`).
- En-têtes alignables, survol des lignes, état vide intégré et barre d'actions `TableActions`.

---

## 5. Composants Spécifiques QuestLearn AI

### 5.1. Gamification (`frontend/src/components/gamification/`)
- **`XPBadge`** : Badge affichant les points d'expérience gagnés (`+250 XP`).
- **`StarRating`** : Système de notation par étoiles (0 à 5), supportant un mode interactif pour l'évaluation ou le choix de difficulté.
- **`LevelBadge`** : Badge de niveau étudiant (`Niveau 3 - Hacker Apprenti`).
- **`AchievementBadge`** : Vignette de trophée débloqué ou verrouillé avec date de complétion.
- **`MissionCard`** : Carte synthétique d'une quête avec barre de progression, gains en étoiles et XP.
- **`ChallengeCard`** : Carte de défi pédagogique (QCM, Association, Debug, Code) avec score minimum et bouton d'entrée.
- **`LockedCard`** : Carte de salle 3D verrouillée explicitant les prérequis de niveau ou de défi antérieur.
- **`UnlockedCard`** : Carte de salle 3D accessible incitant à l'exploration.
- **`RewardCard`** : Carte de récompense de fin d'étape avec action de récupération du gain.

### 5.2. Apprentissage & Pédagogie (`frontend/src/components/learning/`)
- **`CourseCard`** : Carte de cours affichant le statut (`PUBLIE`, `BROUILLON`, `ARCHIVE`), le volume de chapitres/leçons et la progression.
- **`ChapterCard`** : Conteneur structurant un chapitre avec son numéro d'ordre et ses objectifs pédagogiques.
- **`LessonCard`** : Élément de leçon listant les ressources associées et son état de validation.
- **`LearningProgress`** : Vue d'ensemble récapitulative des chapitres et leçons terminés.
- **`SkillProgress`** : Jauge d'acquisition d'une compétence ciblée (ex. Cryptographie, OWASP).
- **`ResourceCard`** : Téléchargement sécurisé de fichiers (PDF, Vidéos, Schémas) avec badge de type et taille.

### 5.3. Intelligence Artificielle (`frontend/src/components/ai/`)
- **`AIAvatar`** : Avatar du compagnon Ada avec anneau cyberpunk et halo de réflexion (`isThinking`).
- **`AIMessage`** : Bulle de discussion conversationnelle adaptative (différenciation tuteur IA vs étudiant).
- **`AISuggestionCard`** : Carte de remédiation adaptative générée par l'IA en fonction des erreurs détectées.
- **`AIAnalysisIndicator`** : Indicateur de diagnostic sur la charge cognitive et la difficulté estimée (`FACILE`, `MOYENNE`, `ELEVEE`, `CRITIQUE`).
- **`AILoadingAnimation`** : Animation de calcul neuronal à trois pulsations colorées.

---

## 6. Système de Thèmes (Light / Dark)

La gestion du thème est centralisée par le store Zustand `frontend/src/stores/useThemeStore.ts` :
- Persistance dans le `localStorage` sous la clé `questlearn_theme`.
- Détection automatique de la préférence système (`prefers-color-scheme`).
- Application dynamique de la classe `.dark` sur la racine `<html>`.
- Bouton de bascule instantané accessible directement dans la barre de navigation supérieure (`Navbar`) et sur la page de vitrine.

---

## 7. Vitrine Interactive (`/design-system`)

La route `/design-system` permet de visualiser, manipuler et tester l'ensemble des composants dans les deux modes (Clair et Sombre) :
- Visualisation interactive de la palette et des contrastes.
- Démonstrations des états de boutons (actifs, désactivés, chargement).
- Formulaire interactif complet avec saisie en direct.
- Déclenchement réel des modales, alertes toast, tiroirs et dialogues de confirmation.
- Évaluation interactive par étoiles et récupération simulée de récompenses.
- Exemple de dialogue pédagogique avec Ada IA.
