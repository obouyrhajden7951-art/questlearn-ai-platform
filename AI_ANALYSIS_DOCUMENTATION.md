# Documentation Technique — Module d'Analyse Pédagogique IA (Phase 7)

## 1. Architecture Globale

Le module d'analyse pédagogique IA de **QuestLearn AI** repose sur une architecture stricte en couches garantissant la sécurité des clés API, l'intégrité des données et la résilience :

```
┌────────────────────┐      HTTP/JSON (Bearer JWT)      ┌──────────────────────────────┐
│  React Frontend    │ ───────────────────────────────► │  Laravel API Controller      │
│  AdminAiAnalysis   │ ◄─────────────────────────────── │  AIAnalysisController        │
└────────────────────┘                                  └──────────────┬───────────────┘
         │                                                             │
         │ (Fallback si offline)                                       ▼
         ▼                                              ┌──────────────────────────────┐
┌────────────────────┐                                  │  AIAnalysisService           │
│ MockAIAnalysis     │                                  │  - Agrégation SQL réelle     │
│ Service (Frontend) │                                  │  - Anonymisation & Prompt    │
└────────────────────┘                                  │  - Validation JSON stricte   │
                                                        └──────┬───────────────┬───────┘
                                                               │               │
                                                               ▼               ▼
                                                ┌───────────────────┐  ┌──────────────────────┐
                                                │ AIAnalysisRepo    │  │ AIProviderInterface  │
                                                │ (Persistance JSON)│  │ - GeminiAdapter      │
                                                └───────────────────┘  │ - OpenAIAdapter      │
                                                                       │ - MockProvider       │
                                                                       └──────────────────────┘
```

## 2. Endpoints API Backend (`routes/api.php`)

Toutes les routes sont préfixées par `/api/admin/ai` et protégées par les middlewares `auth:sanctum` (ou auth API) et `role:ADMIN`.

| Méthode | Route | Description |
| :--- | :--- | :--- |
| `GET` | `/api/admin/ai/stats` | Retourne les KPIs globaux (total analyses, étudiants analysés, à risque, état du fournisseur IA). |
| `GET` | `/api/admin/ai/students` | Liste les étudiants avec leurs métriques pédagogiques agrégées. Supporte `?q=`, `?status=`, `?groupe_id=`. |
| `GET` | `/api/admin/ai/students/{id}/preview` | Retourne l'instantané exact des données pédagogiques qui seront transmises au prompt pour validation transparente par l'administrateur. |
| `POST` | `/api/admin/ai/students/{id}/analyze` | Lance l'analyse pédagogique via le fournisseur configuré (`forceMock` optionnel), valide le schéma JSON retourné et archive le résultat. |
| `GET` | `/api/admin/ai/students/{id}/history` | Retourne l'historique des analyses IA archivées pour un étudiant donné. |
| `GET` | `/api/admin/ai/analyses/{id}` | Retourne le rapport complet d'une analyse archivée par son identifiant. |

## 3. Persistance des Données

Conformément aux règles d'intégrité du schéma de base de données (la table SQL `analyse_ia` étant liée à `idRessource` pour l'analyse de ressources de cours), aucune migration destructive ou altération de table n'a été exécutée sans autorisation.

Les rapports d'analyse pédagogique des étudiants sont persistés de manière atomique dans `storage/app/ai_analyses/analyses_history.json` via `App\Services\AI\Analysis\AIAnalysisRepository`.

## 4. Sécurité & Transparence

- **Zéro exposition côté client** : aucune clé API (`GEMINI_API_KEY`, `OPENAI_API_KEY`, `AI_API_KEY`) n'est présente dans le code React, ni dans `VITE_*`, ni dans les réponses JSON de l'API.
- **Contrôle d'accès** : l'accès aux endpoints par un compte `ETUDIANT` retourne systématiquement `403 Forbidden` (vérifié par tests PHPUnit).
- **Transparence avant exécution** : l'administrateur visualise l'aperçu exact des données agrégées via `AIConfirmationModal` avant de déclencher l'appel IA.
- **Validation stricte** : toute réponse IA malformée ou incomplète est rejetée ou nettoyée avant sauvegarde.
