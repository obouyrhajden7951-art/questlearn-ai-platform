# QuestLearn AI RAG Service

Service FastAPI indépendant qui fournit l'indexation vectorielle et les réponses RAG pour QuestLearn AI. Laravel reste le seul point d'entrée utilisé par React : FastAPI, ChromaDB et Ollama ne doivent pas être exposés au navigateur.

## Environnement vérifié

L'interpréteur présent dans l'environnement de développement est Python 3.15.2. FastAPI 0.165.0 déclare Python `>=3.11` et publie le classificateur Python 3.15. Le paquet complet ChromaDB 1.5.9 a été essayé, mais sa dépendance `onnxruntime` n'a pas de distribution installable pour l'interpréteur Python 3.15 de cet environnement. Le service communique donc avec le serveur ChromaDB distinct via son API REST v2, à l'aide de HTTPX ; le processus FastAPI n'importe ni ChromaDB complet ni ses extensions natives. Le client Ollama utilise également HTTPX et l'API REST Ollama.

Le prototype `app_questlern.py` n'était pas présent dans les fichiers livrés à cette phase ; cette implémentation suit le brief validé et l'architecture QuestLearn auditée.

## Installation sous Windows (PowerShell)

Depuis `rag_service` :

```powershell
& 'C:\Users\ASUS\AppData\Local\Python\bin\python3.exe' -m venv .venv
.\.venv\Scripts\python.exe -m pip install --upgrade pip
.\.venv\Scripts\python.exe -m pip install -r requirements-dev.txt
Copy-Item .env.example .env
```

Générer un secret aléatoire distinct pour Laravel et ce service. Remplacer la valeur d'exemple par le même secret dans `RAG_API_TOKEN` côté service et dans l'environnement serveur Laravel. Ne jamais envoyer ce secret au navigateur.

```powershell
\.venv\Scripts\python.exe -c "import secrets; print(secrets.token_urlsafe(48))"
```

Les modèles Ollama sont installés explicitement, jamais au démarrage de FastAPI :

```powershell
ollama pull llama3.2:3b
ollama pull bge-m3
```

## Lancement

Démarrer Ollama, vérifier les deux modèles, puis depuis `rag_service` :

```powershell
\.venv\Scripts\python.exe -m uvicorn app.main:app --host 127.0.0.1 --port 8010
```

FastAPI se connecte au serveur ChromaDB sur `CHROMA_HOST:CHROMA_PORT`. En développement, démarrer le serveur séparément (Docker doit être installé) :

```powershell
New-Item -ItemType Directory -Force .\data\chroma | Out-Null
docker run --name questlearn-chroma -p 127.0.0.1:8000:8000 -v "${PWD}\data\chroma:/data" -e CHROMA_PERSIST_PATH=/data chromadb/chroma:1.5.9
```

Le serveur persiste ses données sous `./data/chroma`. FastAPI ouvre ou crée uniquement la collection configurée ; il ne vide pas la collection au démarrage. Docker n'est pas installé dans l'environnement où cette phase a été développée, donc le démarrage du serveur Chroma n'a pas pu y être vérifié.

## Endpoints

Tous les endpoints exigent `Authorization: Bearer <RAG_API_TOKEN>`, y compris le healthcheck.

| Méthode | Route | Fonction |
|---|---|---|
| `GET` | `/v1/health` | Vérifie FastAPI, Ollama, les deux modèles et ChromaDB ; retourne `503` si une dépendance requise n'est pas prête. |
| `POST` | `/v1/chat` | Embed la question avec `bge-m3`, recherche Chroma filtrée par `allowed_course_ids`, construit le prompt et génère avec `llama3.2:3b`. Un périmètre vide est refusé. |
| `PUT` | `/v1/documents/{document_id}` | Normalise, calcule l'empreinte, découpe, embed et fait un upsert ciblé. Un contenu identique est idempotent. |
| `DELETE` | `/v1/documents/{document_id}` | Supprime uniquement les chunks de cet identifiant. Aucune route de purge globale n'existe. |

### Exemple d'indexation

```json
{
  "text": "Une boucle répète un bloc d'instructions tant qu'une condition reste vraie.",
  "metadata": {
    "course_id": 12,
    "group_ids": [31],
    "chapter_id": 73,
    "lesson_id": 204,
    "title": "Les boucles",
    "document_type": "LECON",
    "language": "fr"
  }
}
```

`content_hash` est facultatif ; s'il est fourni, il doit correspondre à l'empreinte SHA-256 du texte normalisé. L'identifiant doit être stable, par exemple `lesson:204` ou `transcription:88`.

### Exemple de chat

```json
{
  "request_id": "req-opaque-123",
  "student_id": 482,
  "allowed_course_ids": [12],
  "chapter_id": 73,
  "question": "Peux-tu expliquer cette notion avec un exemple ?",
  "history": [
    { "role": "user", "content": "Je révise les boucles." },
    { "role": "assistant", "content": "Une boucle répète des instructions." }
  ]
}
```

Laravel doit dériver `allowed_course_ids` depuis `EtudiantCoursService`, vérifier l'accès avant l'appel et revalider les sources. FastAPI applique ce filtre en défense en profondeur ; les identifiants reçus de React ne constituent pas une autorisation.

La réponse comporte `answer`, `sources`, `model`, `embedding_model` et `request_id`. Chaque source contient `document_id`, `course_id`, `chapter_id`, `lesson_id`, `title`, `document_type`, `chunk_id`, `excerpt` et `score`. Le score sert au classement ; ce n'est pas une probabilité de véracité.

## Paramètres

Les valeurs initiales suivent le brief : chunks de 700 caractères, chevauchement de 100, maximum de 5 sources et contexte limité à 9000 caractères. Les limites de question, historique, document, délai Ollama et seuil de similarité sont configurables dans `.env.example`.

## Tests

```powershell
\.venv\Scripts\python.exe -m pytest -q
```

Les tests unitaires remplacent Ollama et ChromaDB par des doubles en mémoire. Le test d'intégration détecte Ollama automatiquement et est ignoré si Ollama ou un modèle requis manque.

```powershell
\.venv\Scripts\python.exe -m pytest -q -m integration
```

## Correctifs de latence (diagnostic chatbot, décembre 2026)

- `OLLAMA_KEEP_ALIVE=30m` (défaut) : avant, `keep_alive: 0` déchargeait `bge-m3` et `llama3.2:3b` après chaque appel ; chaque question rechargeait les deux modèles (plusieurs minutes à froid sur CPU).
- `num_predict` est passé de 256 à 192 dans le client Ollama : sur cette machine, la génération CPU mesurée est de ~1 à 2 tokens/s, un plafond de 256 pouvait donc coûter ~160 s par réponse.
- Chaîne complète mesurée après correctifs : ~57 s à chaud via FastAPI, ~33 s via Laravel (réponse courte), ~157 s à la première requête à froid. Prévoir GPU ou modèle plus petit pour un usage confortable.

## Limites de cette phase

- Laravel n'est pas raccordé et aucun contenu MySQL réel n'est indexé dans cette phase.
- L'extraction des PDF, médias et images reste à implémenter selon les formats et outils réellement disponibles. Les textes des leçons et transcriptions terminées seront alimentés par l'indexeur Laravel à la phase suivante.
- `group_ids` est conservé dans les métadonnées Chroma (tableaux d'entiers pris en charge par Chroma 1.5+), mais la recherche de cette phase filtre obligatoirement par cours. Laravel devra déterminer les cours accessibles pour chaque requête, selon les relations groupe → cours existantes ; la phase d'autorisation ultérieure pourra ajouter un filtre groupe si les contenus diffèrent réellement par distribution.
- Le Bearer Token protège les appels interservices. Le déploiement devra aussi limiter le service au réseau privé/loopback et utiliser TLS si les services traversent un réseau.
- Les sources ne sont pas persistées en MySQL ici ; leur association aux messages relève de l'intégration Laravel et de la décision de schéma ultérieure.
