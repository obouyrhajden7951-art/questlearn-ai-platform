# Rapport des tests IA et RAG — QuestLearn AI

**Date :** 17 décembre 2026  
**Périmètre :** service FastAPI RAG, intégration Laravel ↔ FastAPI, chatbot cours, compagnon IA, streaming, analyse IA admin, agent IA, configuration des fournisseurs et tests live isolés Ollama/Chroma.  
**Mode :** lecture du code + pytest + audit live sur services temporaires isolés ; aucune modification du code, aucune écriture sur la base MySQL principale, aucune écriture Supabase.

---

## 1. Architecture observée

### 1.1 Service RAG FastAPI

- **Endpoints** (tous protégés par `Authorization: Bearer <RAG_API_TOKEN>` via `require_service_token`, comparaison constant-time, fail-closed si token vide) :
  - `GET /v1/health`
  - `POST /v1/chat`
  - `POST /v1/search`
  - `PUT /v1/documents/{document_id}`
  - `DELETE /v1/documents/{document_id}`
- **Stockage vectoriel** : serveur ChromaDB séparé (API REST v2 via HTTPX), **une seule collection** (`questlearn_course_documents` par défaut), filtrage par métadonnées (`course_id`, `group_ids`, `chapter_id`, etc.).
- **Modèles** : Ollama local, embeddings `bge-m3`, génération `llama3.2:3b` (ou client xAI si `LLM_PROVIDER=xai`, non testé en réel).
- **Pipeline** : normalisation, hash SHA-256, chunking, embedding, prompt avec contexte documentaire, génération non-streaming (`stream: False` dans le client Ollama), retour de sources avec scores.
- **Sécurité** : jeton service obligatoire sur tous les endpoints ; côté Laravel, `RagCourseChatService` revalide chaque source (cours, groupes, identifiant/document_type, chapitre/leçon) et échoue si une source ne peut pas être autorisée.

### 1.2 Intégration Laravel

- `RagAutoIndexingService` : indexation best-effort après upload/mise à jour/suppression de ressource ou leçon, **uniquement si le cours est publié et possède un groupe actif cohérent** ; désactivable via `RAG_AUTO_INDEX=false`.
- `RagCourseIndexingService` + commande `questlearn:rag-index --course=...` : synchronisation ciblée d'un cours.
- `ChatbotService` : conversation `CHATBOT_COURS` liée à un chapitre, historique privé, messages, clôture.
- `CompanionService` : conversation `COMPAGNON_JEU` liée au personnage choisi et éventuellement à une salle.
- `RagServiceClient` : client HTTP Laravel → FastAPI.
- Frontend : `StudentAIChatService` appelle `POST /api/etudiant/ai/course-chat`, `.../messages`, `.../close` ; pas de streaming/SSE ni d'annulation.

---

## 2. Tests pytest du service RAG

### 2.1 Exécution

- Interpréteur : `C:\Users\ASUS\AppData\Local\Python\bin\python3.exe` (Python 3.15.2, pytest 9.2.0, FastAPI 0.165.0).
- 10 fichiers de tests dans `rag_service/tests` : `test_chroma_integration.py`, `test_chroma_repository.py`, `test_config_and_chunker.py`, `test_indexing.py`, `test_ollama_client.py`, `test_ollama_integration.py`, `test_retrieval_and_pipeline.py`, `test_search_route.py`, `test_security_and_api.py`, `test_xai_client.py`.

### 2.2 Résultat

```text
81 passed, 2 skipped in 124.12s
```

- **0 échec**.
- **2 tests ignorés (skipped)** : tests d'intégration live conditionnels (accès ChromaDB/Ollama et garde mémoire dans `test_ollama_integration.py` / `test_chroma_integration.py`). Ils ne constituent pas des échecs, mais ne prouvent pas à eux seuls le live ; c'est pourquoi un audit live dédié a été exécuté séparément.

### 2.3 Couverture

Les tests couvrent notamment :
- configuration/validation (chunk overlap, provider LLM, token vide) et chunking ;
- repository Chroma en HTTP simulé, indexation/upsert idempotent, suppression ciblée ;
- client Ollama (embeddings, génération, erreurs) et client xAI simulé ;
- retrieval + pipeline RAG (sources, prompt, seuil de similarité, nombre max de sources) ;
- routes `/v1/search`, `/v1/chat`, `/v1/documents`, `/v1/health` et sécurité Bearer ;
- gestion d'erreurs et validation des payloads.

---

## 3. Audit live RAG isolé (Ollama + Chroma réels)

### 3.1 Dispositif

- Conteneur Chroma temporaire `questlearn-chroma-audit` (`chromadb/chroma:1.5.9`) sur `127.0.0.1:8001`, supprimé après le test.
- FastAPI temporaire sur `127.0.0.1:8011`, jeton temporaire dédié (non secret, non réutilisé), collection temporaire `questlearn_audit_tmp`, arrêté après le test.
- Ollama existant sur `11434` avec `llama3.2:3b` et `bge-m3` ; aucun autre service n'a été modifié.
- Script : `%TEMP%\opencode\rag_live_audit.py` ; journaux Uvicorn : `%TEMP%\opencode\rag-audit.out.log` / `rag-audit.err.log`.

### 3.2 Résultats observés

| Étape | Requête | Résultat observé |
|---|---|---|
| Santé | `GET /v1/health` | **HTTP 200**, Chroma et Ollama disponibles. |
| Upsert #1 | `PUT /v1/documents/audit-doc:1` (document Python sur les boucles `while`) | **HTTP 200**, document indexé. |
| Upsert #2 (idempotence) | Même document | **HTTP 200**, statut `unchanged` (aucun re-embedding inutile). |
| Recherche autorisée | `POST /v1/search` (cours 101, groupe 201) | **HTTP 200**, source retrouvée, score **0,7621**. |
| Chat autorisé | `POST /v1/chat` (cours 101, groupe 201, chapitre 301) | **HTTP 200**, réponse correcte expliquant la boucle `while` et la condition de sortie ; modèle `llama3.2:3b`, embedding `bge-m3`. |
| Isolation autre groupe | `allowed_group_ids=[999]` | Aucune source du groupe 201 retournée (pas de fuite). |
| Isolation autre cours | `allowed_course_ids=[999]` | Aucune source du cours 101 retournée. |
| Isolation autre chapitre | `chapter_id=999` | Aucune source du chapitre 301 retournée. |
| Jeton invalide | `POST /v1/chat` sans bon Bearer | **HTTP 401 Unauthorized**. |
| Streaming | `POST /v1/chat/stream` | **HTTP 404 Not Found** (endpoint inexistant). |
| Suppression | `DELETE /v1/documents/audit-doc:1` | **HTTP 200**. |
| Recherche après suppression | `POST /v1/search` | **HTTP 200**, plus aucune source du document supprimé. |

Les journaux Uvicorn confirment la séquence exacte : health 200 (x2), PUT 200 (x2), search 200, chat 200 (x4 : autorisé + 3 isolations), chat 401 (auth invalide), `/v1/chat/stream` 404, DELETE 200, search 200 après suppression.

### 3.3 Interprétation

- Le couple **FastAPI + Ollama + Chroma** fonctionne réellement en local pour l'indexation, la recherche, le chat non-streaming, l'idempotence, la suppression et l'authentification.
- L'isolation des sources par filtres `course_id`/`group_ids`/`chapter_id` a été vérifiée sur les trois axes ; Laravel applique en plus une revalidation fail-closed.
- **Le streaming n'existe pas** dans le service, ce qui confirme l'échec de `ChatbotStreamingTest` et l'absence de fonctionnalité côté produit.
- La latence de génération dépend fortement de l'infrastructure Ollama locale ; le service sérialise les appels Ollama avec un verrou global `asyncio.Lock`, ce qui limite la concurrence.

---

## 4. Fonctionnalités IA côté Laravel

### 4.1 Chatbot cours (non-streaming)

| Aspect | Statut | Preuve |
|---|---|---|
| Démarrage conversation liée à un chapitre/cours autorisé | FONCTIONNELLE | `AIChatbotCompanionTest` (14 verts), `ChatbotRagIntegrationTest`, `StudentAccessSecurityTest` ; étape 21 : 201. |
| Envoi de message + appel RAG + persistance | FONCTIONNELLE | Même tests + étape 21 : 200 avec 1 source ; RAG live 200. |
| Historique privé, liste/détail, clôture | FONCTIONNELLE | `AIChatbotCompanionTest`, route `POST .../close` existante. |
| Revalidation des sources et refus d'une source hors périmètre | FONCTIONNELLE | `ChatbotRagIntegrationTest`, `RagCourseChatService::sourceIsAuthorized`. |
| Gestion panne FastAPI sans fausse réponse | FONCTIONNELLE | `AIChatbotCompanionTest` tests 10/11. |
| Streaming tokens/SSE | ABSENTE | `ChatbotStreamingTest` 2 échecs, routes absentes, live `/v1/chat/stream` 404, aucun SSE côté React. |
| Bouton stop/annulation côté frontend | ABSENTE | Aucun `AbortController`/`EventSource` dans le frontend ; appel POST bloquant jusqu'à 180 s. |

### 4.2 Compagnon IA de jeu

| Aspect | Statut | Preuve / limite |
|---|---|---|
| Démarrage avec personnage choisi et salle accessible | PARTIELLE | `AIChatbotCompanionTest` vert en SQLite ; étape 21 : 201 + 200 avec IA simulée ; contrôle personnage/salle/propriétaire présent. |
| Personnalité + historique | PARTIELLE | Prompt système construit ; rôles d'historique bruts (`ETUDIANT`/`IA`) non normalisés au format attendu par le fournisseur. |
| Contexte de salle / mission dans le prompt | ABSENTE (branchement) | `PedagogicalContextService::buildCompanionContext` accepte un `idSalle` mais `CompanionService` ne le lui transmet jamais. |
| Règle « ne pas donner la solution finale » | PARTIELLE | Uniquement dans le prompt système, aucun garde-fou de sortie. |
| Route de clôture compagnon | ABSENTE | `CompanionController` n'a pas de méthode `close` ; aucune route `.../close` pour `companion-conversations`. |
| Appel IA hors transaction | DÉFAILLANTE (robustesse) | `CompanionService::sendMessage` appelle `$this->aiService->generateResponse()` à l'intérieur de `DB::transaction`, gardant la transaction ouverte pendant l'appel réseau. |
| Cohérence avec les triggers MySQL `conversation_ia` | DÉFAILLANTE | Voir ci-dessous. |

#### Incohérence critique triggers MySQL `conversation_ia`

Le schéma SQL `questlearn_ai_final_v3.sql` définit les triggers `trg_before_insert_conversation_ia` et `trg_before_update_conversation_ia` :

- `CHATBOT_COURS` exige `idChapitre IS NOT NULL` **et** `idPersonnage IS NULL` ;
- `COMPAGNON_JEU` exige `idChapitre IS NULL` **et** `idPersonnage IS NOT NULL`.

Or :
- `CompanionService::startConversation` renseigne `idChapitre = $salle->idChapitre` lorsqu'un `idSalle` est fourni, pour une conversation `COMPAGNON_JEU` → **rejet MySQL attendu** (le trigger exige `idChapitre IS NULL`). L'étape 21 du scénario passe uniquement parce que SQLite n'exécute pas ces triggers et que `idSalle` y est fourni ; c'est un faux positif SQLite.
- `ChatbotService` accepte `idChapitre = null` dans certains flux `CHATBOT_COURS` → le trigger MySQL exige `idChapitre IS NOT NULL`.

**Impact :** en base MySQL réelle, la création de conversation compagnon avec salle peut échouer, et certains flux chatbot sans chapitre peuvent être rejetés. À corriger avant pilote et à couvrir par un test MySQL réel.

### 4.3 Indexation RAG

| Aspect | Statut | Preuve |
|---|---|---|
| Upsert/suppression ciblés FastAPI | FONCTIONNELLE | pytest + live audit 200. |
| Auto-indexation ressource/leçon d'un cours publié avec groupe actif | FONCTIONNELLE | `RagAutoIndexingTest`, `RagCourseIndexingTest`. |
| Indexation d'un cours brouillon | ABSENTE (par conception) | `RagAutoIndexingService` retourne sans appel ; étape 5 du scénario : aucun appel `/v1/documents`. |
| Réindexation automatique à la publication du cours | ABSENTE | Aucun appel `RagAutoIndexingService`/`RagCourseIndexingService` dans `CoursService::publierCours` ou contrôleur ; seule la commande `questlearn:rag-index --course=...` permet une synchro ciblée. |
| Synchronisation d'un cours via commande | FONCTIONNELLE | `RagCourseIndexingTest`, commande `questlearn:rag-index`. |

### 4.4 Analyse IA admin, agent IA, génération de contenu

| Aspect | Statut | Preuve / limite |
|---|---|---|
| Analyse pédagogique étudiant admin (`/api/admin/ai/...`) | PARTIELLE | `AIAnalysisTest`, `CloudflareAnalysisAdapterTest` verts avec HTTP simulé ; frontend `aiAnalysisService` retombe silencieusement sur un mock en cas d'erreur. |
| Agent IA admin avec outils et recherche RAG encadrée | PARTIELLE | `AgentApiTest`, `AgentOrchestratorTest`, `AgentSearchIntegrationTest`, `SearchCourseContentToolTest` verts avec fakes ; fournisseur Cloudflare réel non vérifié. |
| Génération IA chapitres/leçons/défis/positionnement | PARTIELLE | Tests avec réponses simulées (`ChapterLessonGenerationTest`, `CourseChapterGenerationTest`, `SalleDefiGenerationTest`, `PositionnementAiGenerationTest`) ; pas de fallback ; 5 routes sans throttle admin. |
| Détection difficultés/maîtrise | PARTIELLE | Endpoints et calculs présents/testés ; `DifficultyTrackingService` non consommé par la génération de défis. |

---

## 5. Configuration IA : incohérences relevées

| Élément | Constat | Impact |
|---|---|---|
| `.env.example` Laravel | `AI_PROVIDER=cloudflare`, `AI_MODEL=gemini-3.5-flash`, `AI_BASE_URL` Google Gemini | Contradiction fournisseur/modèle/URL dès la copie du template. |
| `config/services.php` | Défaut `AI_PROVIDER` = `gemini`, modèle `gemini-3.5-flash` | Défaut différent du template et du fournisseur effectivement visé. |
| `SalleDefiGenerationService` | Ignore `AI_PROVIDER` et exige la configuration agent Cloudflare | La génération de défis ne suit pas le fournisseur IA global. |
| Embeddings Cloudflare | `CloudflareEmbeddingClient` présent mais orphelin/non branché | Code mort, confusion sur le fournisseur d'embeddings réellement utilisé. |
| Timeouts / seuils | Valeurs par défaut divergentes entre `.env.example`, `config/services.php`, `rag_service/.env.example` et défauts Python | Risque de timeouts inattendus ou de comportements différents selon l'environnement. |
| `chat.py` garde 403 | `allowed_course_ids` a `min_length=1` dans Pydantic | Un périmètre vide renvoie 422 avant d'atteindre le test `if not payload.allowed_course_ids: raise 403` ; garde 403 inatteignable. |
| Chroma | Aucune authentification native configurée ; exposé sur loopback | Acceptable en local, à revoir si exposé réseau. |
| `RAG_MIN_SIMILARITY` | Défaut config Python `0.25` ; à vérifier par rapport aux valeurs déployées | Risque de bruit ou de sources manquantes selon environnement. |

---

## 6. Conclusion IA/RAG

### Ce qui est démontré

- Le **service RAG FastAPI est fonctionnel** : 81 tests verts, audit live réel Ollama/Chroma réussi (indexation, idempotence, recherche, chat, isolation, auth, suppression).
- Le **chatbot cours non-streaming Laravel** est correctement intégré, avec contrôle d'accès et revalidation des sources.
- Les **outils IA admin** (analyse, agent, génération) disposent d'une bonne couverture de logique avec fournisseurs simulés.

### Ce qui manque ou est défaillant

1. **Streaming totalement absent** (FastAPI, Laravel, React) → tests en échec et mauvaise UX (attente bloquante jusqu'à 180 s, pas d'annulation).
2. **Compagnon IA partiel** : pas de clôture, contexte de salle non injecté, règle anti-solution prompt-only, appel IA en transaction, rôles d'historique non normalisés.
3. **Incohérence trigger MySQL `conversation_ia`** : rejet probable en MySQL réel pour compagnon avec salle / chatbot sans chapitre.
4. **Indexation non déclenchée à la publication** d'un cours brouillon ; dépendance à la commande manuelle.
5. **Configuration IA incohérente** et fournisseurs Cloudflare/xAI non validés en réel.
6. **Fallback mock silencieux** dans l'analyse IA frontend.

### Recommandation

Conserver le socle RAG/FastAPI et le chatbot non-streaming. Traiter en priorité le streaming (si retenu au périmètre V1), l'alignement triggers/services `conversation_ia`, la configuration IA unifiée et l'indexation à la publication ; ajouter un test d'intégration MySQL réel pour les triggers et un test live Cloudflare xAI encadré avant mise en production.
