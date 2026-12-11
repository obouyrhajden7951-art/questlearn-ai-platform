# Guide de démarrage local complet — QuestLearn AI (Windows / XAMPP)

Date : 2026-12-11 · Inspection réalisée en lecture seule (aucun service démarré/arrêté, aucune base touchée pendant la rédaction).
Versions constatées sur la machine : PHP CLI 8.6.0 (PATH `C:\php-8.6.0`), PHP XAMPP présent en parallèle,
Node v26.13.1 / npm 11.20, Composer 2.11, Python 3.15.2 (via le lanceur `py`), Docker (Chroma), Ollama (app Windows).

> Règle d'or : chaque service se lance dans **son propre terminal**, depuis **son propre dossier**.
> Un mauvais dossier de départ = erreur 500 trompeuse (déjà observé avec `artisan serve`).

## 1. Vue d'ensemble des services

| # | Service | Rôle | Port | Dossier / point d'entrée |
|---|---|---|---|---|
| 1 | MySQL (XAMPP) | Base `questlearn_ai` (données locales) | 3306 | Panneau XAMPP → MySQL Start |
| 2 | Apache (XAMPP) | **Mode A** : sert Laravel via `http://localhost/projet_document/public/api` | 80 / 443 | XAMPP Control Panel → Apache Start |
| 3 | ChromaDB (Docker) | Base vectorielle du RAG | 8000 (lié à 127.0.0.1 uniquement) | Conteneur `questlearn-chroma` (`chromadb/chroma:1.5.9`) |
| 4 | Ollama | LLM `llama3.2:3b` + embeddings `bge-m3` | 11434 | Application Ollama (démarrage auto Windows) |
| 5 | FastAPI | Service RAG (`/v1/chat`, `/v1/chat/stream`, `/v1/search`, `/v1/documents`, `/v1/health`) | 8010 | `rag_service/` → `uvicorn app.main:app` |
| 6 | Laravel | API REST (`/api/...`) | 8080 **(mode B)** ou via Apache **(mode A)** | Racine du projet |
| 7 | Vite/React | Frontend | 5173 | `frontend/` → `npm run dev` |

**Deux modes backend possibles — choisissez-en UN et alignez `frontend/.env` dessus :**
- **Mode A (actuel sur cette machine)** : Apache XAMPP sert Laravel ; `frontend/.env` contient
  `VITE_API_URL=http://localhost/projet_document/public/api`. Aucune commande `artisan serve` requise.
- **Mode B** : `php artisan serve --port=8080` + `VITE_API_URL=http://127.0.0.1:8080/api` dans `frontend/.env`, puis redémarrer Vite.

## 2. Prérequis (une seule fois, déjà faits sur cette machine)

```powershell
# Dépendances PHP (depuis la racine du projet) — vendor/ déjà présent, à refaire seulement après clone/nettoyage
composer install

# Dépendances frontend (depuis frontend/) — node_modules/ déjà présent
npm install
```

Modèles Ollama (déjà téléchargés sur cette machine — ne relancez que si `/api/tags` ne les liste pas) :

```powershell
ollama pull llama3.2:3b
ollama pull bge-m3
```

## 3. Variables d'environnement à connaître (noms uniquement — ne jamais afficher les valeurs)

**Laravel (`.env` racine)** : `APP_ENV`, `APP_DEBUG`, `APP_KEY`, `APP_URL`, `DB_CONNECTION/HOST/PORT/DATABASE/USERNAME/PASSWORD`,
`SANCTUM_EXPIRATION` (minutes), `CORS_ALLOWED_ORIGINS` (développement local : les origines Vite par défaut suffisent),
`CORS_SUPPORTS_CREDENTIALS=false`, `TRUSTED_PROXIES` (vide en local),
`RAG_SERVICE_URL=http://127.0.0.1:8010`, `RAG_API_TOKEN` (**doit correspondre** à celui de `rag_service/.env`),
`RAG_SERVICE_TIMEOUT=270`, `SESSION_DRIVER=file`, `CACHE_STORE=file`.

**FastAPI (`rag_service/.env`)** : `RAG_API_TOKEN` (même valeur que Laravel), `OLLAMA_BASE_URL=http://127.0.0.1:11434`,
`OLLAMA_LLM_MODEL=llama3.2:3b`, `OLLAMA_EMBED_MODEL=bge-m3`, `CHROMA_HOST=127.0.0.1`, `CHROMA_PORT=8000`,
`CHROMA_COLLECTION=questlearn_course_documents`, `LLM_PROVIDER=ollama`, `OLLAMA_TIMEOUT_SECONDS=240`.

**Frontend (`frontend/.env`)** : `VITE_API_URL` (mode A ou B ci-dessus), `VITE_USE_MOCK_DATA=false` (données réelles).

## 4. Ordre de démarrage (5 à 10 minutes, modèle froid inclus)

### Étape 1 — XAMPP : MySQL (+ Apache en mode A)
Panneau de contrôle XAMPP → **MySQL → Start** (vert). En mode A : **Apache → Start** aussi.

### Étape 2 — ChromaDB (Docker)
```powershell
docker ps                                    # vérifier : questlearn-chroma doit être "Up"
docker start questlearn-chroma               # seulement s'il est arrêté
docker logs --tail 20 questlearn-chroma      # en cas de doute
```

### Étape 3 — Ollama
L'application Ollama démarre normalement avec Windows (icône dans la barre des tâches).
Si absent : lancez « Ollama » depuis le menu Démarrer, ou dans un terminal :
```powershell
ollama serve
```
Le premier appel au LLM charge le modèle (~35 s la première fois) ; `keep_alive=30m` le garde ensuite en mémoire.

### Étape 4 — FastAPI (terminal dédié, dossier `rag_service`)
```powershell
cd C:\xampp\htdocs\projet_document\rag_service
py -3.15 -m uvicorn app.main:app --host 127.0.0.1 --port 8010
```
Attendre `Application startup complete`. (Équivalent explicite :
`C:\Users\ASUS\AppData\Local\Python\pythoncore-3.15-64\python.exe -m uvicorn ...`)

### Étape 5 — Laravel
- **Mode A** : rien à lancer (Apache). Vérifiez seulement que XAMPP Apache est vert.
- **Mode B** (terminal dédié, racine du projet, **avec limites d'upload alignées** car le PHP du PATH est plafonné à 2 Mo) :
```powershell
cd C:\xampp\htdocs\projet_document
php -d upload_max_filesize=20M -d post_max_size=21M artisan serve --host=127.0.0.1 --port=8080
```
(pourquoi ces `-d` : voir §7 Dépannage · Uploads)

### Étape 6 — Frontend (terminal dédié, dossier `frontend`)
```powershell
cd C:\xampp\htdocs\projet_document\frontend
npm run dev
```
Ouvrir **http://localhost:5173** (utilisez exactement cette adresse : l'origine `localhost` est celle autorisée par CORS).

## 5. Vérifications de santé (dans l'ordre)

```powershell
# MySQL (processus XAMPP) — port en écoute
Get-NetTCPConnection -LocalPort 3306 -State Listen

# Ollama : modèles présents + modèles actuellement chargés
curl.exe -s http://127.0.0.1:11434/api/tags
curl.exe -s http://127.0.0.1:11434/api/ps

# ChromaDB : heartbeat
curl.exe -s http://127.0.0.1:8000/api/v2/heartbeat

# FastAPI : santé complète (remplacez par la valeur de RAG_API_TOKEN de rag_service/.env, ne la partagez pas)
curl.exe -s http://127.0.0.1:8010/v1/health -H "Authorization: Bearer <RAG_API_TOKEN>"
# → {"status":"ok", ...} avec llm/embedding/chromadb disponibles ; un simple "degraded" en dit long (voir le détail renvoyé).

# Laravel : page de santé + API (401 = normal sans token)
curl.exe -s -o NUL -w "up:%{http_code}\n" http://127.0.0.1:8080/up                 # mode B
curl.exe -s -o NUL -w "up:%{http_code}\n" http://localhost/projet_document/public/up   # mode A
curl.exe -s -o NUL -w "api:%{http_code}\n" http://127.0.0.1:8080/api/etudiant/cours    # 401 attendu

# Frontend
curl.exe -s -o NUL -w "vite:%{http_code}\n" http://localhost:5173/login           # 200 attendu
```

Connexion de test (comptes démo locaux, déjà vérifiés) :
- Admin : `admin.demo@questlearn.example` / mot de passe du seeder démo local
- Étudiant : `etudiant.demo@questlearn.example` / mot de passe du seeder démo local

## 6. Procédures d'arrêt (ordre inverse)

1. **Vite / Laravel / FastAPI** : `Ctrl+C` dans leur terminal (uvicorn et artisan serve s'arrêtent proprement).
2. **Ollama** : quitter par l'icône de la barre des tâches (les modèles se déchargent ; `keep_alive` les libère aussi après 30 min d'inactivité). Éviter de tuer le processus brutalement.
3. **Chroma** : `docker stop questlearn-chroma` (les données du volume sont conservées ; `docker start questlearn-chroma` au prochain démarrage).
4. **XAMPP** : MySQL puis Apache → Stop dans le panneau de contrôle.

## 7. Dépannage

| Symptôme | Cause probable | Action |
|---|---|---|
| API en 500 vide sur tout (`artisan serve`) | Serveur lancé **depuis le mauvais dossier** | Arrêter, relancer depuis `C:\xampp\htdocs\projet_document` |
| Upload PDF refusé / « fichier trop volumineux » alors que < 20 Mo | PHP du PATH plafonné à `upload_max_filesize=2M` | Relancer le mode B avec `-d upload_max_filesize=20M -d post_max_size=21M`, ou utiliser le PHP XAMPP (`C:\xampp\php\php.exe artisan serve ...`, déjà à 40M) |
| Chatbot : « tuteur temporairement indisponible » (503) | FastAPI arrêté, ou token RAG discordant entre les deux `.env` | Vérifier les étapes 4–5 et la correspondance des tokens (sans les afficher) |
| Réponse IA très lente la 1ʳᵉ fois (~1 min) | Chargement du modèle en RAM (2,6 Go) | Normal à froid ; ensuite `keep_alive=30m` évite les rechargements |
| Vite refuse de démarrer (« another Vite process ») | Une instance Vite (5173) tourne déjà | L'utiliser telle quelle ; `--bypass-lock` uniquement pour une 2ᵉ instance de test (5174) |
| Page blanche / erreurs CORS dans la console | Origine navigateur ≠ origine autorisée (ex. `127.0.0.1:5173` au lieu de `localhost:5173`) | Ouvrir exactement http://localhost:5173 ; vérifier `CORS_ALLOWED_ORIGINS` |
| `401` partout | Token expiré (24 h) ou session nettoyée | Se reconnecter ; le frontend déconnecte proprement au 401 |
| Port déjà utilisé (3306/8080/8010…) | Ancien service non arrêté | `Get-NetTCPConnection -LocalPort <port>` pour identifier le PID, puis arrêter ce terminal/processus |

## 8. ⚠️ Problème connu signalé — création d'un `CHATBOT_COURS` avec `idChapitre` NULL

**Symptôme confirmé en production locale** (erreur SQLSTATE 45000 remontée par un étudiant) :
démarrer le tuteur de cours **sans chapitre sélectionné** échoue.

**Cause racine réelle (vérifiée dans le schéma importé `questlearn_ai_final_v3.sql`)** :
des triggers `trg_before_insert/update_conversation_ia` imposent la cohérence métier —
`CHATBOT_COURS` exige `idChapitre NOT NULL` et `idPersonnage NULL` ;
`COMPAGNON_JEU` exige l'inverse — sous peine de `SIGNAL SQLSTATE 45000`.
Ces triggers n'existent que dans la base importée (pas dans les migrations SQLite des tests),
ce qui explique pourquoi la suite automatisée ne le détectait pas.
Point secondaire réel mais distinct : `ConversationIAResource` déréférençait aussi la relation
`chapitre` chargée à `null` sans contrôle — les conversations `COMPAGNON_JEU` (chapitre nul par conception)
pouvaient planter à la sérialisation selon le chemin.

**Correction appliquée (côté application,sans toucher à la base)** :
- `StartCourseChatRequest` : `idChapitre` désormais **requis** (message français clair) → erreur **422 propre**
  au lieu du 500 SQLSTATE 45000 ; garde équivalente dans `ChatbotService::startConversation`.
- Frontend : sans conversation active et sans chapitre sélectionné, l'envoi est bloqué avec le message
  « Sélectionne d'abord un chapitre ci-dessus pour démarrer le tuteur de cours. »
- `ConversationIAResource` : closures `chapitre`/`personnage` rendues null-safe.
- Tests : démarrage sans chapitre → 422 sans création en base ; ressource avec relations nulles → sérialisation OK.
  Suite complète 591/591 verte après correction.

**Contournement si vous revenez à l'ancien comportement** : toujours sélectionner un chapitre dans
l'assistant IA avant le premier message (le sélecteur existe dans la page).
