# Documentation du Module de Gestion des Défis Pédagogiques (Phase 8)

## 1. Vue d'ensemble du module

Le module de **Gestion des Défis Pédagogiques** permet à l'équipe pédagogique et aux administrateurs de concevoir, paramétrer, tester et superviser l'ensemble des défis proposés aux apprenants sur la plateforme **QuestLearn AI**.

Il intègre :
- Le cycle de vie complet des défis (Brouillon, À valider, Publié, Refusé, Archivé).
- L'association pédagogique (Cours, Chapitre, Notions ciblées).
- Un éditeur de QCM interactif avec aperçu sécurisé pour l'étudiant.
- Un gestionnaire centralisé des indices respectant la **règle des 3 indices gradués**.
- Une interface de suivi des tentatives en lecture seule avec diagnostic d'erreurs.
- Une console de validation des soumissions collectives pour les défis de groupe.

---

## 2. Routes Administrateur

Toutes les routes sont protégées par `AuthGuard` et `RoleGuard(['ADMIN'])` :

| Route | Composant | Description |
| :--- | :--- | :--- |
| `/admin/challenges` | `ChallengesListPage` | Catalogue des défis avec KPIs, filtres (type, cours, statut), tri et actions. |
| `/admin/challenges/new` | `ChallengeFormPage` | Formulaire en 3 sections de création d'un défi. |
| `/admin/challenges/:id` | `ChallengeDetailPage` | Fiche détaillée avec onglets Aperçu, Éditeur QCM et Gestionnaire d'indices. |
| `/admin/challenges/:id/edit` | `ChallengeFormPage` | Modification des métadonnées, barèmes et consignes du défi. |
| `/admin/challenges/attempts` | `ChallengeAttemptsPage` | Consultation en lecture seule des tentatives, scores et réponses des étudiants. |
| `/admin/challenges/validation` | `ChallengeValidationPage` | Validation, refus ou demande de correction des soumissions de défis de groupe. |

---

## 3. Types de défis supportés

1. **QCM** (`QCM`) : questions à choix unique ou choix multiples avec barème individuel.
2. **Question à réponse courte** (`TEXTE_COURT`) : questions ouvertes avec saisie textuelle.
3. **Vidéo interactive** (`VIDEO_INTERACTIVE`) : vidéos pédagogiques chapitrées avec questions de palier.
4. **Exercice pratique** (`EXERCICE_PRATIQUE`) : défis appliqués de code ou de manipulation.
5. **Défi de groupe** (`DEFI_GROUPE`) : projets collectifs avec livrables soumis à validation administrative.

---

## 4. Règles Métier Centralisées (`challengeRules.ts`)

### Règle des 3 Indices
- Un défi peut contenir au maximum **3 indices** (ordres `1`, `2`, `3`).
- Chaque ordre est unique et doit être compris entre 1 et 3.
- Les indices sont verrouillés pour l'étudiant après **3 échecs consécutifs** sur un défi afin d'éviter le découragement et d'encourager la remédiation assistée par l'enseignant ou l'IA.

### Barème et Score
- Échelle officielle sur 10 (`scoreMinimum` compris entre `0.00` et `10.00`).
- Chaque question possède son propre barème positif.

### Sécurisation de l'Aperçu Étudiant
La fonction `sanitizeQuestionsForStudentPreview()` filtre toute mention de `estCorrecteOptionReponse` et masque `explicationPedagogique` avant la correction réelle, garantissant qu'aucune fuite de solution n'ait lieu côté client.
