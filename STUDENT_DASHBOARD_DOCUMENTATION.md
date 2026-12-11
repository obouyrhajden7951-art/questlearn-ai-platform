# Documentation du Dashboard Étudiant (Phase 9)

## 1. Vue d'ensemble du module

Le **Dashboard Étudiant** de **QuestLearn AI** propose une expérience d'apprentissage gamifiée, immersive et motivante, inspirée des meilleures pratiques EdTech (Duolingo, Khan Academy, jeux de rôle d'évasion pédagogique).

L'espace étudiant possède sa propre identité visuelle distincte du dashboard administrateur :
- Immersion dans l'univers de l'Escape Game pédagogique.
- Valorisation immédiate des réussites (XP, badges, série active, solde d'étoiles).
- Accompagnement bienveillant via le compagnon IA.
- Clarté des prochaines étapes d'apprentissage.

---

## 2. Route et Contrôle d'Accès

- **Route** : `/student/dashboard`
- **Protection** : `AuthGuard` et `RoleGuard(['ETUDIANT'])`.
- Un administrateur ne peut pas accéder à cet espace sous rôle étudiant sans mécanisme explicite.
- Tout utilisateur non authentifié est immédiatement redirigé vers `/login`.

---

## 3. Composants Clés Développés

1. **`StudentHeroBanner`** :
   - Salutation personnalisée avec prénom dynamique (issu du profil ou de la session).
   - Date du jour formatée en français.
   - Citation motivante non répétitive (générée via `gamificationRules.ts`).
   - Rappel du parcours actif et boutons d'action rapide vers *Mon Parcours* et *Escape Game*.
2. **`GamificationSection`** :
   - **Niveau d'Explorateur** : calcul dynamique du palier (`calculateLevelFromXP`), XP actuels, XP nécessaires et jauge de progression.
   - **Solde d'étoiles** : capital d'indices disponible pour l'Escape Game.
   - **Défis relevés** : compteur d'énigmes et épreuves résolues.
   - **Série active (Streak)** : suivi des jours consécutifs d'apprentissage.
   - **Galerie de badges récents** : aperçu des distinctions obtenues.
3. **`LearningPathSection`** :
   - Carte mise en avant pour le **cours en cours** avec progression globale, chapitre actif, dernière leçon consultée (avec durée estimée) et bouton de reprise directe.
   - Grille des autres cours (terminés, en cours ou disponibles).
4. **`ChallengesSection`** :
   - Missions et défis classés par état (recommandés, en cours, disponibles).
   - Recommandations pédagogiques contextualisées avec raison explicite.
   - Affichage des récompenses en XP et étoiles et badges de difficulté.
5. **`RecentActivitySection`** :
   - Chronologie visuelle des dernières actions (défis réussis, leçons validées, badges obtenus, gains d'XP).
6. **`AICompanionWidget`** :
   - Présentation du compagnon IA sélectionné (nom, rôle et avatar).
   - Conseil pédagogique contextualisé.
   - Bouton de consultation du chatbot via modale.
   - **Garantie éthique** : aucun appel d'API IA n'est déclenché automatiquement depuis le dashboard.
7. **`WeeklyGoalsSection`** :
   - Objectifs de la semaine (leçons, défis, temps d'étude) avec progression chiffrée en pourcentage et récompenses.

---

## 4. Intégration Backend & Fallback Mock

Le service `StudentDashboardService` interroge `GET /api/etudiant/dashboard` (ou `/api/student/dashboard`) :
- Si l'API backend Laravel est active, les indicateurs réels (`solde_etoiles`, `defis_reussis`, `score_moyen`) sont fusionnés.
- Si le backend est indisponible ou hors-ligne, le service bascule de manière transparente sur `MockStudentDashboardService`.
