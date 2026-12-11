# DOCUMENTATION DE L'UNIVERS ESCAPE GAME ÉTUDIANT (PHASE 11)
## Projet : QuestLearn AI

---

## 1. Vue d'ensemble de la Phase 11

La **Phase 11** introduit l'univers **Escape Game immersif** côté étudiant au sein de QuestLearn AI. L'objectif est de transposer l'apprentissage académique dans un univers narratif interactif, futuriste et gamifié où chaque étape correspond à un secteur ou laboratoire du complexe technologique de QuestLearn.

Le joueur n'est plus face à une liste administrative de cours, mais face à une **carte stratégique de 5 secteurs (salles)** interconnectés, gardés par des protocoles de sécurité, guidés par un tuteur IA compagnon (**Ada**), et peuplés de missions didactiques prêtes à accueillir les défis interactifs de la Phase 12.

---

## 2. Architecture des Routes et Contrôle d'Accès (RBAC)

Toutes les routes du jeu sont intégrées sous le `GameLayout` (mode HUD plein écran, barre d'état cybernétique, chronomètre et gestion audio) et protégées par `RoleGuard(['ETUDIANT'])` :

| Route | Composant | Rôle & Description |
| :--- | :--- | :--- |
| `/student/game` | `GameWorldPage` | **Univers et Carte du Complexe :** En-tête narratif, statistiques de jeu (Niveau 3, XP, 8 étoiles), barre de complétion globale, grille des 5 salles avec statuts, et guide IA contextuel. |
| `/student/game/rooms/:roomId` | `GameRoomPage` | **Exploration intérieure d'une Salle :** Sas d'entrée, visuel immersif, narrative d'ambiance, objectifs didactiques d'évasion, liste des missions et navigation séquentielle entre secteurs. |
| `/student/game/mission/:missionId` | `GameMissionPage` | **Sas de Mission (Préparation Phase 12) :** Présentation du défi pédagogique, compétence ciblée, difficulté, récompense XP / Étoiles et point d'ancrage pour le moteur d'énigmes. |

---

## 3. Système des 5 Salles du Complexe

| ID | Nom du Secteur | Ambiance | Statut Initial | Cours / Chapitre Lié | Condition de Déblocage |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **01** | *Le Hub d'Initiation — Le Sanctuaire Binaire* | `MAINFRAME` | `COMPLETED` | Architecture des Ordinateurs (Ch. 1 - Von Neumann) | Accès initial ouvert |
| **02** | *Laboratoire Informatique — L'Atelier Assembleur* | `CYBER` | `IN_PROGRESS` | Architecture des Ordinateurs (Ch. 2 - Assembleur & ISA) | Terminer la Salle 01 |
| **03** | *Réseau & Communication — Le Labyrinthe des Protocoles* | `QUANTUM` | `AVAILABLE` | Réseaux Informatiques & Télécommunications | Terminer la Mission Delta de la Salle 02 |
| **04** | *Intelligence Artificielle — Le Cœur Synaptique* | `AI_LAB` | `LOCKED` | IA & Réseaux de Neurones | Valider l'ensemble des missions de la Salle 03 |
| **05** | *Laboratoire Avancé — La Chambre Quantique* | `ARCHIVE` | `LOCKED` | Algorithmique Quantique Avancée | Terminer la Salle 04 avec au moins 12 étoiles |

---

## 4. Statuts des Salles et Règles d'Interaction

Chaque salle arbore un cycle de vie d'évasion strict :
1. **`LOCKED` (Verrouillée) :** Représentée avec cadenas et opacité atténuée. Un clic ouvre la modale explicitant les prérequis manquants. Tout accès direct par URL `/student/game/rooms/:id` est strictement intercepté avec écran de refus d'accès sécurisé.
2. **`AVAILABLE` (Disponible) :** La salle a été déverrouillée par l'accomplissement des étapes antérieures. L'apprenant peut y pénétrer.
3. **`IN_PROGRESS` (En cours) :** Le joueur a commencé les missions de la salle. Encadré en halo cyan luminescent avec mention « Actuelle ».
4. **`COMPLETED` (Terminée) :** Toutes les missions du secteur ont été réussies. Jauge à 100%, badge émeraude. Le joueur peut revisiter la salle pour réviser.

---

## 5. Guide Compagnon IA Ada

- Réutilisation de l'identité visuelle de la compagne tuteur **Ada** (`AIAvatar`).
- **Analyse contextuelle passive :** Ada fournit un message narratif et des conseils méthodologiques adaptés à la salle explorée (sans déclencher d'appel API automatique coûteux ou bloquant).
- Mode rétractable/flottant en bas à droite pour préserver le confort visuel sur tous les écrans.

---

## 6. Intégration Backend et Mode Secours

Le service `StudentGameService` tente d'interroger la route Laravel `GET /api/etudiant/mon-parcours`.
Si le serveur PHP n'est pas démarré ou si les données ne sont pas seedées, le service bascule de manière transparente sur `MockGameService`.

---

## 7. Préparation et Frontières avec la Phase 12

- **Périmètre Phase 11 :** Cartographie du jeu, gestion des salles, conditions de déblocage, parcours d'immersion, guide narratif, sas de missions et structure de données.
- **Périmètre réservé Phase 12 :** Moteur d'exécution des QCM/défis interactifs, validation en direct des soumissions, consommation d'indices avec pénalités, chronomètre dégressif et attribution définitive des étoiles.
