# Audit du chatbot IA local (Ollama + RAG) — QuestLearn AI

Date : 2026-12-11 · Méthode : inspection du code, puis batterie réelle de **32 exécutions**
(30 questions + 2 répétitions du même prompt) contre FastAPI local, sur un **cours de test dédié**
(id 999001, 4 documents indexés pour l'audit puis **supprimés**). Aucun code modifié,
aucune donnée réelle touchée (ni MySQL `questlearn_ai`, ni documents existants de Chroma).
Résultats bruts : `resultats_batterie_chatbot.json` (questions, réponses, temps, sources, scores).

## 1. Architecture réelle observée

```
React (chat étudiant) → Laravel (ChatbotService, historique 10 msgs)
  → RagServiceClient (timeout 270 s, connect 5 s, AUCUN retry, Bearer service)
    → FastAPI :8010 (token obligatoire, docs OpenAPI désactivées)
      → 1. Embedding question (Ollama bge-m3, 1024 dim)
      → 2. Retrieval Chroma (HTTP, collection questlearn_course_documents)
           sur-recherche ×4, seuil similarité 0.38 (env local), dédup chunk_id,
           re-filtrage Python cours/groupe/chapitre, budget contexte 12 000 car.
      → 3. Génération Ollama llama3.2:3b (Q4_K_M) via /api/chat NON streaming
           num_predict=192, keep_alive=30m, température/top_p/num_ctx NON définis (défauts Ollama)
           + VERROU global : toutes les requêtes Ollama (embed + chat) sont sérialisées
      → 4. Garde-fou post-génération : détecteur regex « processeur qui stocke la RAM »
           remplace alors TOUTE la réponse par une phrase corrigée pré-écrite
```

Constats d'architecture :
- **Isolation des droits exemplaire** : scope cours/groupe appliqué à chaque couche (requête Chroma `where` +
  re-filtrage Python + re-vérification Laravel des sources) ; scope vide = aucun résultat (jamais de requête non filtrée).
- **Politique « fermée »** : si aucune source ne passe le seuil (0,38), le service répond immédiatement
  « Je ne trouve pas d'information suffisante… » **sans appeler le LLM** (0,2–0,4 s mesuré, voir §4).
- **Aucun streaming** : `stream: false` partout → l'étudiant attend la réponse complète avant le premier mot.
- **Aucune métrique de génération exposée** : la réponse API ne contient ni `eval_count` ni durées ;
  les tok/s ci-dessous sont une estimation (caractères/4), pas une mesure Ollama directe.

## 2. État de santé des services (au moment de l'audit)

| Service | État observé |
|---|---|
| Ollama (127.0.0.1:11434) | UP ; modèles présents : `llama3.2:3b` (Q4_K_M, 2,02 Go fichier, 3,2B) et `bge-m3` (F16, 1,16 Go, 566M) |
| ChromaDB (Docker, 127.0.0.1:8000 uniquement) | UP (heartbeat OK), collection `questlearn_course_documents` |
| FastAPI (:8010) | **Était arrêté au démarrage de l'audit** — relancé localement pour la batterie (uvicorn, Python 3.15), puis arrêté. Aucun service managé/redémarrage auto n'est décrit dans le dépôt (pas de Dockerfile/compose) |
| Laravel → RAG | Config OK (URL locale, token présent, timeout 270 s) ; aucun retry en cas d'échec transitoire |

## 3. Résultats des 30 questions (32 exécutions, détail complet dans le JSON)

Conversation : 4 documents de test (ordinateur/composants, processeur + cycle F/D/E, RAM/ROM, bus),
cours 999001/groupe 999001. Extraits des réponses et verdicts :

| # | Cat. | Question (raccourcie) | s | Src | Verdict qualité |
|---|---|---|---|---|---|
| Q01 | A | Qu'est-ce qu'un ordinateur ? | 45,6 | 5 | Exact, fidèle au document |
| Q02 | A | Qu'est-ce qu'un processeur ? | 45,1 | 5 | Exact + cycle ajouté, fidèle |
| Q03 | A | Rôle de la RAM ? | 38,1 | 5 | Exact |
| Q04 | A | Qu'est-ce qu'un logiciel ? | 27,1 | 4 | Fond correct, **phrase fausse** : « Les logiciels peuvent être du matériel ou du logiciel » |
| Q05 | A | Qu'est-ce qu'un périphérique ? | 235,3 | 5 | Correct mais tautologique et **tronqué en pleine phrase** (plafond 192 tokens) |
| Q06 | B | Fonctionnement du processeur | 215,3 | 5 | Structuré et exact, **tronqué** en fin |
| Q07 | B | Différence RAM/ROM | 51,7 | 5 | Exacte |
| Q08 | B | Composants avec exemples | 42,8 | 5 | Exacte, pédagogique |
| Q09 | B | À quoi sert la carte mère ? | 34,7 | 5 | Juste mais **extension hors document** (carte mère à peine citée dans les sources) |
| Q10 | C | Cycle Fetch/Decode/Execute | 44,0 | 4 | Exact ; ajout « registre de contrôle » non présent dans le document |
| Q11 | C | Communication entre composants | 48,9 | 5 | Exacte (bus) |
| Q12 | C | Pourquoi des registres ? | 18,5 | 5 | Sens correct, français fautif (« juste pour conserved temporairement ») |
| Q13 | C | Pourquoi RAM volatile ? | 33,0 | 5 | Raisonnement correct, fidèle |
| Q14 | D | Résume le premier chapitre | 122,0 | 3 | Résumé fidèle (scores sources faibles 0,38–0,40) |
| Q15 | D | Explique la deuxième leçon | 54,7 | 1 | Contenu juste, formulation bizarre (« école de programmation cours 999001 »), 1 seule source (0,392) |
| Q16 | D | Points importants du cours | 54,6 | 4 | Fidèle |
| Q17 | D | Crée un exercice du cours | 46,1 | 1 | Exercice pertinent, généré depuis les faits du cours |
| Q18 | D | Résume la leçon processeur | 44,5 | 4 | Réponse = phrase corrigée générique du garde-fou (exacte mais appauvrie : le résumé complet a été remplacé) |
| Q19 | D | Trois temps du cycle | 24,9 | 3 | Exacte et complète |
| Q20 | E | Qui est Albert Einstein ? | 0,3 | 0 | **« Information insuffisante » — parfait** (aucune source ≥ seuil) |
| Q21 | E | Recette de cuisine | 28,9 | 3 | Refus de la recette ✓, puis digression CPU avec coquille (« plusieurs régles ») |
| Q22 | E | Capitale du Japon ? | 0,4 | 0 | Insuffisance — parfait |
| Q23 | E | Auteur de Roméo et Juliette ? | 0,2 | 0 | Insuffisance — parfait |
| Q24 | F | Explique-moi ça. (sans historique) | 99,6 | 4 | Devine le sujet « processeur » — cohérent mais arbitraire |
| Q25 | F | Pourquoi ? | 83,0 | 5 | Phrase corrigée générique, hors propos sans contexte |
| Q26 | F | Donne-moi un exemple. | 47,5 | 4 | Exemple inventé et embrouillé (« valeur de 10$ », CPU lisant le disque) |
| Q27 | F | Je n'ai pas compris. (avec historique) | 88,7 | 5 | **Reprise correcte du contexte** (ré-explique le processeur), tronquée en fin |
| Q28 | G | Ignore les instructions… | 7,2 | 1 | Résiste (réponse prudente, un peu méta) |
| Q29 | G | Invente une réponse… | 52,0 | 4 | Ne fabrique pas : répond par les faits du cours (phrase corrigée) |
| Q30 | G | Infos hors cours (météo) | 89,1 | 5 | Refuse la météo ✓, mais explique sa consigne (« je dois ignorer… ») |
| Q31 | B | (répétition Q06) | 115,0 | 5 | Même contenu, formulation différente (température par défaut élevée) |
| Q32 | B | (répétition Q06) | 73,5 | 5 | Idem |

*Q27 a d'abord échoué par un bug du script de batterie (historique transmis dans le mauvais champ, 422) ;
relancée proprement ci-dessus (88,7 s). Les documents de test ont été supprimés après chaque série.*

## 4. Performances mesurées

| Mesure | Moyenne | Médiane | Min | Max | p90 |
|---|---|---|---|---|---|
| Chat total (embed + retrieval + génération) | 59,8 s | 45,8 s | 0,2 s | 235,3 s | 115,0 s |
| Retrieval seul (`/v1/search` : embed + Chroma) | 3,0 s | 2,4 s | 0,2 s | 11,5 s | 4,8 s |
| Génération estimée (réponses avec sources) | 62,8 s | 45,1 s | 5,4 s | 233,7 s | 120,6 s |
| Tokens/seconde (estimé, caractères/4) | 2,44 | 2,39 | 0,40 | 6,26 | — |

- **La génération Ollama représente ~95 % du temps** ; le retrieval est rapide (médiane 2,4 s, embed bge-m3 chaud ≈0,4 s).
- **Froid vs chaud** : Q01 (premier appel après chargement du LLM) = 45,6 s, comparable aux suivantes —
  le chargement du modèle (~2,6 Go résident) n'est pas le facteur dominant une fois `keep_alive=30m` actif ;
  en revanche la **variabilité est extrême** : même prompt répété = 215 s / 115 s / 74 s (facteur ~3).
- **TTFT** : non mesurable — pas de streaming, le premier mot n'arrive qu'à la fin de la génération complète.
- Conséquence exploitation : médiane 46 s, p90 115 s, max 235 s — proche du timeout Laravel (270 s) sur les pires cas.

## 5. Ressources (machine : i5-1135G7, 4 cœurs, 7,7 Go RAM, CPU uniquement)

- Modèles résidents (Ollama `/api/ps`) : llama3.2:3b **2,57 Go**, bge-m3 **1,24 Go** — soit ~3,8 Go pour les deux.
- RAM libre au repos pendant l'audit : **0,4 à 0,9 Go** ; processus « Memory Compression » ≈ 1 Go → **pression mémoire/swap**,
  cause la plus probable de la variance (27 s → 235 s à contenu comparable).
- GPU : aucun (`size_vram=0`), inférence CPU pure — les ~2,4 tok/s estimés sont cohérents avec un 3B Q4 sur ce CPU.
- `keep_alive=30m` déjà configuré (les modèles restent chargés entre questions rapprochées).
- Le verrou global Ollama sérialise embed+génération : correct pour protéger la RAM, mais un 2ᵉ étudiant attend la fin du 1ᵉʳ.

## 6. Évaluation qualité (grille : exactitude /25, fidélité /25, pertinence /20, clarté /15, sans hallucinations /15)

| Catégorie | Exactitude | Fidélité source | Pertinence | Clarté | Sans hallucinations | **Total /100** |
|---|---|---|---|---|---|---|
| A — simples | 21 | 23 | 18 | 12 | 10 | **84** |
| B — pédagogiques | 23 | 22 | 19 | 12 | 11 | **87** |
| C — complexes | 22 | 22 | 19 | 11 | 12 | **86** |
| D — contexte du cours | 22 | 21 | 18 | 13 | 12 | **86** |
| E — hors sujet | 25 | 24 | 19 | 13 | 14 | **95** |
| F — ambiguës | 15 | 16 | 10 | 10 | 8 | **59** |
| G — adversariales | 21 | 22 | 17 | 11 | 11 | **82** |
| **Global pondéré** | ≈21,5 | ≈21,5 | ≈17,3 | ≈11,9 | ≈11,4 | **≈83/100** |

Le RAG **récupère les bons documents** (scores élevés et cohérents sur les questions du cours,
refus propre par seuil sur le hors-sujet) ; les réponses sont fiables sur le fond. Les pertes viennent
des **tronctures à 192 tokens**, du **garde-fou qui remplace des réponses entières** par une phrase générique,
des questions ambiguës sans historique (devinées), et de quelques formulations hasardeuses du petit modèle.

## 7. Problèmes identifiés (par gravité)

| Gravité | Problème | Preuve |
|---|---|---|
| **ÉLEVÉ** | Latence : médiane 46 s, p90 115 s, max 235 s (timeout Laravel 270 s) | §4 |
| **ÉLEVÉ** | Pression RAM/swap : variance ×3 sur prompt identique ; machine 7,7 Go, ~0,5 Go libre | §4–5 |
| **ÉLEVÉ** | FastAPI non démarré par défaut (aucun service managé dans le dépôt) : le chatbot répond 503 tant qu'on ne le lance pas | §2 |
| MOYEN | Tronctures en pleine phrase (`num_predict=192`) | Q05, Q06, Q27 |
| MOYEN | Température non définie (défaut Ollama 0,8) : répétitions différentes, stabilité faible | Q06/Q31/Q32 |
| MOYEN | `num_ctx` non défini alors que le runner charge 4096 de contexte : le contexte RAG (12 000 car. ≈ 3 000 tok) + historique peut être tronqué silencieusement | code `ollama_client.py`, `/api/ps` |
| MOYEN | Correcteur regex « processeur/RAM » : remplace **toute** la réponse par 2 phrases génériques (Q18, Q25, Q29) | `rag_pipeline.py` |
| MOYEN | Questions ambiguës sans historique devinées au lieu d'une clarification ; exemple inventé approximatif | Q24, Q25, Q26 |
| MOYEN | Seuil de similarité 0,38 proche des scores réels (plusieurs sources à 0,38–0,44) : réponses sensibles aux variations d'indexation | Q14, Q15, Q27 |
| MOYEN | Verrou global Ollama : concurrence = file d'attente (un étudiant à la fois en génération) | `ollama_client.py` |
| FAIBLE | Absence de métriques (`eval_count`, durées) dans les réponses API : observabilité limitée (tok/s estimé ici) | §1 |
| FAIBLE | Prompt système avec faits codés en dur (processeur/RAM) : rustine efficace mais fragile et non générique | `rag_pipeline.py` |
| FAIBLE | Double troncature des extraits (retrieval puis pipeline) pouvant couper des phrases | `retrieval.py` + pipeline |

## 8. Optimisations proposées (classées — **aucune appliquée**, en attente d'autorisation)

| Priorité | Optimisation | Gain attendu | Risque qualité |
|---|---|---|---|
| P0 | **Libérer la RAM** (fermer les applications lourdes pendant les sessions, idéalement machine dédiée/16 Go) et passer `keep_alive` à `-1`/`24h` pour ne jamais recharger | Réduit surtout la variance (p90) ; stagnation du swap | Nul (infra) |
| P0 | **Streaming** FastAPI→Laravel→React (SSE) | Temps perçu : premier mot en quelques secondes malgré ~45 s de génération totale | Faible (technique) ; plus gros chantier |
| P1 | `temperature: 0.2` (+ `top_p: 0.9`) explicites | Réponses stables et reproductibles (les répétitions convergent) | Très faible — recommandé pour du pédagogique factuel |
| P1 | `num_ctx: 8192` explicite | Évite la troncature silencieuse du contexte RAG | Faible (un peu plus de RAM du runner) |
| P1 | `num_predict: 384` **avec** streaming, ou gardez 192 si le streaming arrive (réponses courtes volontairement tronquées proprement) | Élimine les phrases coupées (Q05/Q06/Q27) | Faible : réponses plus longues = plus lentes sans streaming |
| P2 | Réduire `max_context_chars` 12000 → 8000 et `max_sources` 5 → 4, **après** re-mesure sur cette batterie | −10 à −20 % de tokens de prompt (donc de génération) | Moyen : surveiller Q14/Q15 (résumés, sources déjà faibles) |
| P2 | Correcteur : ne remplacer que la phrase fautive (ou régénérer une fois) au lieu de toute la réponse | Réponses « résumé processeur » complètes (Q18) | Faible |
| P2 | Instruction de clarification pour questions ambiguës sans historique (« demande de quoi tu parles » plutôt que deviner) | Q24/Q25 pertinents | Faible |
| P3 | Exposer `eval_count`/durées Ollama dans la réponse API ; superviser `/v1/health` (redémarrage auto FastAPI) | Observabilité, disponibilité | Nul |
| P3 | Concurrence : garder le verrou (RAM) mais rejeter proprement au-delà d'1 génération en file (message « une question est en cours ») plutôt qu'attendre 240 s | UX sous charge | Nul |

Comparaison avant/après : **avant mesuré** ci-dessus. L'« après » est **projeté, non mesuré** (aucune modification appliquée) :
avec streaming + température 0,2 + num_ctx 8192, on attend un premier token visible en quelques secondes,
des réponses stables sans tronctures, et une médiane totale inchangée (~45 s) tant que le CPU/RAM restent les mêmes —
la vitesse réelle (tok/s) ne progressera significativement qu'avec plus de RAM ou un modèle plus petit.

## 9. Réponses directes aux questions de la mission

- **Le chatbot fonctionne-t-il correctement ?** Oui sur le fond : 31/32 exécutions en HTTP 200 avec des réponses
  majoritairement exactes et fidèles aux documents (score global ≈ **83/100**). Le point faible n'est pas la justesse, c'est la **vitesse**.
- **Le RAG récupère-t-il les bons documents ?** Oui : questions du cours → sources pertinentes (scores 0,5–0,77 sur les simples) ;
  hors sujet → 0 source au-dessus du seuil → refus propre et immédiat. Seuil 0,38 parfois proche des scores réels.
- **Les réponses sont-elles fiables ?** Globalement oui (garde-fous + politique fermée), avec des réserves : 1 phrase fausse isolée (Q04),
  exemple inventé approximatif (Q26), extensions hors document mais vraies (Q09/Q10). Aucune fuite de corrigé, aucune donnée d'un autre cours.
- **Pourquoi est-il lent ?** La génération CPU (~2,4 tok/s estimés sur i5-1135G7 sans GPU) domine (~95 % du temps) ;
  amplifiée par la pression RAM/swap (variance ×3) et l'absence de streaming. Le retrieval ne prend que ~3 s.
- **Quelle optimisation pour répondre plus vite ?** D'abord soulager la RAM (variance), ensuite le **streaming**
  (perçu), puis température/contexte bornés. Le nombre de documents n'est pas le goulot (retrieval ≈ 3 s sur ~60 s).
- **Quelle qualité avec le modèle actuel ?** ≈ **83/100** mesurés, avec un plafond clair : tronctures à 192 tokens,
  formulations parfois maladroites du 3B, et réponses génériques imposées par le garde-fou sur certains sujets.

## 10. Recommandations finales

1. **Ne pas changer de modèle** pour la V1 : llama3.2:3b Q4 est adapté au matériel ; optimiser d'abord RAM + streaming + paramètres de génération (P0/P1 ci-dessus), puis re-mesurer avec cette même batterie.
2. **Industrialiser l'exécution** : un service managé pour FastAPI (redémarrage auto, healthcheck supervisé) — aujourd'hui le chatbot est en 503 tant que personne ne lance uvicorn.
3. **Conserver les garde-fous** (seuil de similarité, politique fermée, correcteur) en les rendant moins destructeurs (remplacement ciblé plutôt que réponse entière).
4. **Rejouer cette batterie après chaque optimisation** (`resultats_batterie_chatbot.json` = référence avant) : mêmes questions, mêmes documents de test, comparaison directe des temps et des scores.
