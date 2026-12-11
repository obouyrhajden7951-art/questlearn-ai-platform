# Documentation du Prompt Pédagogique & Schéma JSON — QuestLearn AI

## 1. Objectif du Prompt

Le prompt système construit dans `App\Services\AI\Analysis\AIAnalysisService` transforme les métriques brutes d'un étudiant en un diagnostic structuré, actionnable et éthique à destination de l'équipe pédagogique.

## 2. Données Transmises (Instantané Anonymisé)

Avant l'envoi au fournisseur IA, le service agrège uniquement les données pédagogiques utiles :
- **Profil académique** : groupe(s), date d'inscription (les données nominatives sensibles comme le mot de passe ou l'adresse IP sont exclues).
- **Progression** : étapes validées / total, pourcentage global.
- **Évaluations & Tentatives** : total des tentatives, réussites, échecs, score moyen, temps moyen passé par défi, historique récent.
- **Difficultés détectées** : notions bloquantes signalées, nombre d'occurrences, niveau de gravité.
- **Maîtrise des notions** : score moyen par notion évaluée.

## 3. Contrat de Sortie JSON Strict

Le fournisseur IA est contraint de retourner exclusivement un objet JSON valide respectant le schéma suivant :

```json
{
  "summary": "Synthèse claire et nuancée de la situation pédagogique de l'étudiant.",
  "performance_level": "AVANCE | BON | MOYEN | EN_DIFFICULTE | CRITIQUE | NON_EVALUABLE",
  "mastered_concepts": ["Notion 1", "Notion 2"],
  "weak_concepts": ["Notion fragile 1"],
  "recurring_errors": ["Description d'un pattern d'erreur observé"],
  "learning_difficulties": ["Frein cognitif ou méthodologique identifié"],
  "recommendations": [
    "Recommandation actionnable prioritaire 1",
    "Recommandation actionnable 2"
  ],
  "chapters_to_review": ["Chapitre à réassigner"],
  "suggested_difficulty": "FACILE | MOYENNE | DIFFICILE",
  "confidence": 0.85,
  "data_limitations": [
    "Précision sur le volume de données disponibles et rappel de supervision humaine."
  ]
}
```

## 4. Garde-fous & Éthique

- **Anti-hallucination** : le prompt impose au modèle de se limiter strictement aux observations fournies dans le JSON d'entrée et d'utiliser le niveau `NON_EVALUABLE` si les tentatives sont insuffisantes.
- **Limitation explicite** : chaque rapport inclut un champ `data_limitations` affiché dans l'interface (`AIAnalysisDetailPanel.tsx`) rappelant que le diagnostic assiste l'enseignant sans se substituer à son jugement pédagogique.
