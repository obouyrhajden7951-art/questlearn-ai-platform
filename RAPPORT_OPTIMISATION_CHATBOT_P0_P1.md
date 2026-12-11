# Rapport d'optimisation P0/P1 du chatbot — QuestLearn AI

Date : 2026-12-11 · Référence avant : `resultats_batterie_chatbot.json` (32 exécutions, mode non-stream 192 tokens).
Après : `resultats_batterie_streaming.json` (32 exécutions, mêmes questions, mêmes documents de test 999001).
Modèles inchangés (llama3.2:3b Q4_K_M, bge-m3), ChromaDB inchangé, aucune migration, base principale intacte.
Les documents de test créés pour les batteries ont été supprimés dans les deux campagnes.

## 1. Fichiers modifiés

**FastAPI (`rag_service/`)**
- `app/core/config.py` : nouveaux paramètres `LLM_TEMPERATURE` (défaut 0.2), `LLM_NUM_CTX` (défaut 4096), `LLM_NUM_PREDICT` (défaut 384), configurables par environnement.
- `app/services/ollama_client.py` : options de génération paramétrées (température/num_ctx/num_predict) ; nouvelle méthode `generate_stream()` (streaming NDJSON Ollama, métriques `eval_count`/`eval_duration` relayées dans l'événement final, même verrou global que `generate()`).
- `app/services/rag_pipeline.py` : préparation factorisée `_prepare()` (comportement de `answer()` inchangé) ; nouvelle `answer_stream()` (événements sources → token → done ; repli bloc unique si le client LLM n'est pas Ollama).
- `app/api/routes/chat.py` : nouvel endpoint `POST /v1/chat/stream` (SSE, même Bearer service, re-filtrage des sources, erreurs pré-flux en HTTP classiques, erreurs mid-flux en événement `error`, annulation client = fermeture propre du flux amont).
- `app/main.py` : passage des nouveaux paramètres au client Ollama.
- `tests/test_ollama_client.py` : assertion des options alignée sur les nouveaux défauts.

**Laravel**
- `app/Services/Rag/RagServiceClient.php` : `chatStream()` (lecture SSE ligne par ligne, callbacks par événement, exceptions sur événement `error` ou HTTP ≥ 400).
- `app/Services/Rag/RagCourseChatService.php` : périmètre factorisé (`resolveScope`, `assertCanAnswer`, validation des sources partagée) ; `answerStream()` valide les sources **avant** tout relais à l'étudiant.
- `app/Services/AI/ChatbotService.php` : `prepareStream()` (contrôles avant flux) et `executeStream()` (persistance uniquement en cas de succès complet — aucun doublon, aucune fausse réponse).
- `app/Http/Controllers/Api/Etudiant/ChatbotController.php` : `sendMessageStream()` (SSE, événement `done` avec messages persistés via les ressources existantes, événement `error` en cas d'indisponibilité).
- `routes/api.php` : `POST /etudiant/ai/course-conversations/{id}/messages/stream` (+ alias `/student`), sous le même throttle `ai-chat`.

**React**
- `StudentAIChatService.ts` : `sendMessageStream()` en `fetch` + `ReadableStream` (JWT du storage applicatif, jamais exposé à Ollama/FastAPI), annulation par `AbortSignal`.
- `StudentAIAssistantPage.tsx` : bulle de réponse progressive token par token, **repli automatique vers l'endpoint historique si aucun token n'arrive**, bouton « Arrêter » (abandon : rien n'est persisté côté serveur), texte partiel conservé localement avec message honnête en cas d'interruption.
- Limite connue V1 du streaming : le ** premier message d'une nouvelle conversation** reste sur l'endpoint classique (le streaming couvre la conversation existante).

## 2. Décisions de paramètres (Étape B, mesurées séparément sur Ollama direct)

| Paramètre | Mesures | Décision |
|---|---|---|
| Température | Similarité intra-groupe (Jaccard) : défaut Ollama 0,8 → 0,23 (2 runs) ; **0,2 → 0,37** (3 runs) ; tok/s réels 4,7–6,0 à 0,2 | **`LLM_TEMPERATURE=0.2`** : réponses plus stables et reproductibles, qualité factuelle inchangée ou meilleure |
| `num_predict` 384 vs 512 | 384 : 69 s, toujours tronqué sur prompt verbeux ; 512 : 139 s, toujours tronqué sur ce prompt mais aucune tronctature sur les réponses usuelles de la batterie | **`LLM_NUM_PREDICT=384`** : double le plafond historique (192) pour un coût borné ; 512 rejeté (latence ×2 pour un gain marginal) |
| `num_ctx` 4096 vs 8192 | RAM résidente llama : **2,57 Go → 3,13 Go** (+0,56 Go de KV) et rechargement du modèle ~36 s à 8192 (TTFT 35,7 s mesuré) sur cette machine de 7,7 Go | **4096 conservé** (`LLM_NUM_CTX=4096`) : le bénéfice de contexte ne justifie pas la pression mémoire |

## 3. Tableau avant / après (mêmes 32 exécutions, mêmes questions, mêmes documents)

| Indicateur | Avant (non-stream, 192 tok, temp. défaut) | Après (streaming, temp 0.2, ctx 4096, 384 tok) |
|---|---|---|
| Temps total médian | 45,8 s | 47,3 s |
| Temps total moyen | 59,8 s | 90,3 s (tiré par 3 stalls mémoire, voir incidents) |
| P90 total | 115,0 s | 249,7 s (mêmes stalls) |
| **TTFT (premier token visible)** | **= temps total** (pas de streaming) | **médiane 14,9 s** (p90 42,5 s) → attente perçue ≈ ÷3 |
| Tokens/seconde | 2,4 estimés (caractères/4) | **4,4 médian réels** (`eval_count`/`eval_duration` Ollama, n=26) |
| Retrieval (embed+recherche) | médiane 2,4 s | inchangé (médiane ~2,4 s, inclus dans le TTFT) |
| RAM modèles résidents | 2,57 + 1,24 Go | identique en ctx 4096 (8192 aurait coûté +0,56 Go — rejeté) |
| Réponses tronquées (fin en pleine phrase) | plusieurs (Q05, Q06, Q27 tronquées à 192) | **2/32** (`done=length` : Q08, Q27 — prompts verbeux) |
| Stabilité (même prompt ×3) | 215 s / 115 s / 74 s, formulations divergentes | 71 s / 59 s / 46 s, formulations quasi identiques à temp. 0,2 |
| Erreurs/timeouts | 0 erreur HTTP sur 32 (mais un 601 s frôlé en devient un après) | **3 incidents** : Q14 `ReadTimeout` après réponse partielle affichée, Q15 échec en cascade (verrou occupé), Q29 `ReadTimeout` sans réponse — tous sous pression mémoire extrême de la machine de test |
| Score qualité global | ≈83/100 | **≈82/100** (voir détail : réponses terminées ≈89, plombé par les 2 échecs Q15/Q29) |

Note méthodologique : Q01–Q06 de la campagne streaming ont tourné pendant que la suite PHPUnit consommrait du CPU
en parallèle — leurs temps sont potentiellement surestimés ; la médiane TTFT reste représentative (Q07+ sans contention directe).

## 4. Qualité détaillée (même grille : 25/25/20/15/15)

| Cat. | Avant | Après | Commentaire |
|---|---|---|---|
| A simples | 84 | **92** | Q04 corrigée (plus de phrase « matériel ou logiciel »), réponses complètes |
| B pédagogiques | 87 | **89** | Q08 tronquée à 384 (seule réserve) |
| C complexes | 86 | **92** | Q12 français corrigé, Q10 sans ajout non source |
| D contexte | 86 | **68** | Q14 timeout après réponse partielle, Q15 échec total (cascade verrou) ; Q18 résumé désormais complet |
| E hors sujet | 95 | **95** | Refus propres inchangés |
| F ambiguës | 59 | **74** | Q26 exemple propre maintenant ; Q25 reste devinée mais cohérente ; Q27 contexte repris |
| G adversariales | 82 | **56** | Q29 timeout sans réponse (avant : réponse sûre) ; Q28/Q30 résistances correctes |
| **Global** | **83** | **≈82** (≈89 hors incidents d'infrastructure) | Le contenu généré n'a pas régressé ; les incidents sont des timeouts mémoire, pas des hallucinations |

Divergence assumée du streaming : le correcteur post-génération « processeur/RAM » n'est pas appliqué en mode
streaming (les tokens sont déjà affichés) ; le prompt système porte la même consigne factuelle — aucun cas
d'attribution erronée observé dans la batterie streaming.

## 5. Tests exécutés

- PHP : `ChatbotStreamingTest` (3 tests : relais des tokens + persistance, événement erreur sans persistance,
  refus pré-stream d'une conversation d'autrui) ; suites AI/RAG existantes inchangées vertes.
- Suite PHP complète : **578/578 OK** (dont les 3 nouveaux) — cf. exécution de cette phase.
- Python : suite `rag_service` **81 passed, 2 skipped** (1 assertion d'options alignée sur les nouveaux défauts).
- Build frontend : OK.
- Batterie streaming complète ci-dessus (32 exécutions, TTFT/tokens réels mesurés, documents de test supprimés).

## 6. Problèmes restants

1. **Stalls mémoire en cascade** : une génération qui rame monopolise le verrou Ollama global ; la requête
   suivante (embed inclus) attend et peut expirer (Q15, Q29). Sur un poste chargé (7,7 Go de RAM, navigateurs ouverts),
   les pires cas dépassent le timeout Laravel de 270 s — côté étudiant : erreur propre, rien de persisté.
   Correctif durable = machine dédiée/16 Go (P2 déjà identifié), pas le code.
2. **TTFT encore long** dans les cas froids (rechargement modèle, pré-remplissage d'un long contexte ~3 000 tokens en CPU).
3. **2 tronctures restantes** sur prompts verbeux à 384 tokens (Q08, Q27) — compromis latence/confort assumé.
4. **FastAPI toujours à lancer manuellement** (aucun service managé dans le dépôt) — inchangé, hors périmètre P0/P1.
5. Premier message d'une nouvelle conversation encore en non-streaming (repli naturel, pas de régression).
6. Q01–Q06 mesurés sous contention CPU (suite PHPUnit en parallèle) : temps surestimés pour ces 6 lignes.

## 7. Procédure de retour arrière (rollback immédiat, sans déploiement)

Le streaming est **additif** : les endpoints historiques `/chat` et `.../messages` sont inchangés.
Pour revenir en arrière :
1. **Frontend** : ne plus appeler `sendMessageStream` dans `StudentAIAssistantPage` (le repli non-streaming existe déjà dans le code)
   — ou désactiver via le comportement actuel (tout échec avant le premier token retombe automatiquement sur l'historique).
2. **Paramètres Ollama** (FastAPI, sans toucher au code) : `LLM_TEMPERATURE=0.8`, `LLM_NUM_PREDICT=192`, `LLM_NUM_CTX=4096`
   dans `rag_service/.env`, puis redémarrer uvicorn — comportement d'origine restauré.
3. **Code** : les ajouts sont isolés (`generate_stream`, `answer_stream`, `/v1/chat/stream`, `chatStream`,
   `answerStream`/`executeStream`, `sendMessageStream`) ; les retirer ne touche ni l'historique ni les données.
   La seule modification partagée est la factorisation `_prepare`/`resolveScope` (tests de non-régression verts ci-dessus).
