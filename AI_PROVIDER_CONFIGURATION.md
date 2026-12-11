# Configuration du Fournisseur IA — QuestLearn AI

## 1. Principe de Fonctionnement

Le backend PHP sélectionne dynamiquement l'adaptateur IA approprié via `App\Services\AI\Analysis\AIAnalysisService` en fonction des variables d'environnement définies dans le fichier `.env` à la racine du projet Laravel :

1. **Google Gemini** (`GeminiAnalysisAdapter`) — recommandé par défaut (`gemini-1.5-flash`).
2. **OpenAI** (`OpenAIAnalysisAdapter`) — alternative compatible (`gpt-4o-mini`, `gpt-4o`).
3. **Simulateur Déterministe** (`MockAnalysisProvider`) — activé automatiquement si aucune clé API valide n'est configurée ou si `forceMock: true` est demandé.

## 2. Variables d'Environnement (`.env`)

Ajoutez ou modifiez les variables suivantes dans votre fichier `.env` backend :

```env
# Fournisseur actif : 'gemini' | 'openai' | 'mock'
AI_PROVIDER=gemini

# Clé API secrète (Ne JAMAIS exposer côté frontend / VITE_)
AI_API_KEY=votre_cle_api_secrete_ici

# Modèle utilisé
AI_MODEL=gemini-1.5-flash
```

### Exemples de configuration

**Pour Google Gemini :**
```env
AI_PROVIDER=gemini
AI_API_KEY=AIzaSy...
AI_MODEL=gemini-1.5-flash
```

**Pour OpenAI :**
```env
AI_PROVIDER=openai
AI_API_KEY=sk-proj-...
AI_MODEL=gpt-4o-mini
```

**Pour le mode hors-ligne / test déterministe :**
```env
AI_PROVIDER=mock
AI_API_KEY=
```

## 3. Vérification de l'État du Fournisseur

L'interface d'administration (`/admin/ai-analysis`) affiche en temps réel l'état du moteur IA dans la 4ème carte KPI :
- Badge **CONNECTÉ** : une clé API valide est configurée côté serveur pour Gemini ou OpenAI.
- Badge **DÉTERMINISTE** : aucune clé API externe n'est active ; les analyses sont calculées localement de façon déterministe à partir des données réelles de l'étudiant sans jamais simuler un appel externe comme réel.

## 4. Bonnes Pratiques & Dépannage

- **Ne jamais préfixer par `VITE_`** : les variables `VITE_*` sont compilées dans le bundle JavaScript public. Gardez les secrets exclusivement dans `.env` Laravel (`config/services.php` / `env()`).
- **Erreur JSON ou Timeout** : `GeminiAnalysisAdapter` et `OpenAIAnalysisAdapter` forcent les réponses en mode JSON (`responseMimeType: application/json` pour Gemini, `response_format: json_object` pour OpenAI) avec un timeout HTTP de 30 secondes.
