# Intégration API & État des Endpoints — Défis Pédagogiques (Phase 8)

## 1. Endpoints Backend Vérifiés et Connectés

Les endpoints suivants sont déclarés dans `routes/api.php` et consommés par `ChallengeService.ts`, `ChallengeAttemptService.ts` et `ChallengeValidationService.ts` :

| Méthode | Endpoint Backend | Contrôleur | Rôle & Statut |
| :--- | :--- | :--- | :--- |
| `GET` | `/api/admin/defis` | `DefiController@index` | Récupère la liste paginée des défis avec filtres (`idSalle`, `typeDefi`, `statutValidation`, `recherche`). |
| `POST` | `/api/admin/defis` | `DefiController@store` | Crée un défi lié à une salle de jeu avec `contenuConfiguration` et `scoreMinimum`. |
| `GET` | `/api/admin/defis/{id}` | `DefiController@show` | Charge les détails complets d'un défi avec questions et indices. |
| `PUT` | `/api/admin/defis/{id}` | `DefiController@update` | Modifie le titre, la consigne, le type ou le score d'un défi. |
| `DELETE` | `/api/admin/defis/{id}` | `DefiController@destroy` | Supprime un défi existant. |
| `POST` | `/api/admin/defis/{id}/valider` | `DefiController@valider` | Valide la définition d'un défi (`statutValidation = VALIDE`). |
| `POST` | `/api/admin/defis/{id}/refuser` | `DefiController@refuser` | Refuse la définition d'un défi (`statutValidation = REFUSE`). |
| `POST` | `/api/admin/defis/{defiId}/questions` | `QuestionDefiController@store` | Ajoute une question avec énoncé, barème et ordre. |
| `POST` | `/api/admin/defis/{defiId}/indices` | `IndiceController@store` | Ajoute un indice (vérification stricte de l'ordre `1,2,3` et du max 3). |
| `GET` | `/api/admin/tentatives` | `AdminTentativeController@index` | Consultation en lecture seule de l'historique des tentatives étudiantes. |
| `GET` | `/api/admin/tentatives/{id}` | `AdminTentativeController@show` | Consultation du détail des réponses d'une tentative. |

---

## 2. Fonctionnalités Conservées en Mock (Absence d'Endpoint Dédié)

Conformément à la consigne « *Ne crée pas d'endpoint fictif. Ne modifie pas le backend ou la base de données sans autorisation explicite.* » :

### Validation des Soumissions Collectives (Challenges de groupe)
- **Constat** : Le backend Laravel dispose d'une route `POST /api/admin/defis/{id}/valider` pour valider la **fiche défi** elle-même. En revanche, il n'existe pas encore de table SQL ni de route dédiée à la validation des livrables de groupe des étudiants (ex: `/api/admin/group-submissions/{id}/decide`).
- **Solution appliquée** : L'interface `/admin/challenges/validation` utilise `MockChallengeService` pour la gestion des livrables et décisions de groupe, tout en indiquant clairement par un badge et un bandeau d'information que cette fonctionnalité fonctionne actuellement en mode simulé.
