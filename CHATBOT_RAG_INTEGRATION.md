# Chatbot RAG — diagnostic, correctifs et intégration bouton flottant

**Date du diagnostic :** 2026-12-09 · **Périmètre réel testé :** React (`frontend/`) → Laravel (`app/`) → FastAPI (`rag_service/`, port 8010) → Ollama local (`llama3.2:3b` + `bge-m3`) → ChromaDB (port 8000) → MySQL (`questlearn_ai`).

> Le dossier `questlearn_backend` (Express) présent dans `Documents\Projet par défaut` est un backend séparé : son chatbot n'est qu'un CRUD de messages (`conversation_ia`/`message_ia`), sans aucun RAG. L'intégration fonctionnelle ci-dessous concerne la plateforme Laravel/React, seul point d'entrée prévu par `rag_service/README.md`.

## Résultat en une phrase

Le pipeline RAG existant était **correct mais jamais raccordé ni démarré** ; après correctifs d'environnement et de latence, le chatbot répond de bout en bout avec des sources (test Laravel automatisé : 6/6 PASS, réponse en ~33 s à chaud).

## Problèmes trouvés (par ordre de blocage)

| # | Problème | Preuve mesurée | Correctif appliqué |
|---|---|---|---|
| P0-1 | FastAPI RAG éteint (port 8010 fermé) | `curl /v1/health` → HTTP 000 ; aucun process | Service démarré (`uvicorn app.main:app`) ; health → 200, Ollama/Chroma OK |
| P0-2 | Collection Chroma vide | `questlearn_course_documents` : **count = 0** alors que la collection existe (1024 dims, cosine) | Indexation réelle via `php artisan questlearn:rag-index --course=1` → 6 documents, **9 chunks** |
| P0-3 | Base Laravel `questlearn_ai` (port 3306) **vide** (0 cours/leçon/groupe) ; les données démo vivaient dans un conteneur Docker éphémère (3307, disparu pendant le diagnostic) | `SELECT COUNT(*)` = 0 partout sur 3306 | Import de `questlearn_ai_test_data.sql` sur 3306 + contenus de leçons enrichis (voir P1-4) |
| P0-4 | `SESSION_DRIVER`/`CACHE_STORE` absents du `.env` → défauts Laravel 12 = `database`, mais les tables `cache`/`sessions` n'existent pas dans le schéma importé → **login HTTP 500** | `SQLSTATE[42S02] Table 'questlearn_ai.cache' doesn't exist` | Ajout explicite `SESSION_DRIVER=file` + `CACHE_STORE=file` dans `.env` (commenté) |
| P0-5 | Table Sanctum `personal_access_tokens` manquante → login HTTP 500 à la création du token | `Table 'questlearn_ai.personal_access_tokens' doesn't exist` | Import de `database/personal_access_tokens.sql` (fourni par le projet, jamais importé) |
| P0-6 | Apache XAMPP tourne en **PHP 8.3.37**, Composer exige **>= 8.4.1** → tout le site via Apache est en fatal | `Composer detected issues... You are running 8.3.37` sur `/projet_document/public/api/auth/login` | Contournement validé : servir Laravel avec **PHP 8.5.13** (`C:\php-8.5.13\php.exe artisan serve --port=8080`). À terme : aligner le PHP d'Apache sur >= 8.4.1 |
| P0-7 | PHP CLI 8.6 par défaut : déprécations Laravel 12 transformées en exceptions (ex. `DatabaseSessionHandler::create_sid`) | `local.ERROR ... missing the create_sid() method` au login | Même contournement PHP 8.5.13 ; le driver session `file` (P0-4) évite aussi la classe fautive |
| P0-8 | `max_execution_time = 30` (php.ini PHP 8.5) tuait l'appel RAG (~54 s) avant le timeout HTTP Laravel (270 s) | `Fatal error: Maximum execution time of 30 seconds exceeded` dans CurlFactory | Relevé à **300** dans `C:\php-8.5.13\php.ini` et `C:\xampp\php\php.ini` (commentaire ajouté). En production : même réglage ou file d'attente |
| P1-1 | `keep_alive: 0` dans le client Ollama : les deux modèles étaient déchargés après **chaque** embed/generate → rechargement complet à chaque question | `ollama ps` vide après chaque appel ; 1ère réponse ~157 s | `OLLAMA_KEEP_ALIVE=30m` (config + client + `main.py` câblés) |
| P1-2 | `num_predict: 256` avec une génération CPU mesurée à ~1–2 tok/s → jusqu'à ~160 s/réponse | Chat direct : 157 s à froid, 161 s, puis 57 s à chaud | Plafond ramené à **192** tokens (réponse pédagogique concise) |
| P1-3 | Timeout frontend de 60 s dans `StudentAIChatService` (page + widget) alors qu'une réponse à froid dépasse 120 s | Lecture du code : `timeout: 60000` vs Laravel 270 s | Relevé à **180000 ms** (start + send) |
| P1-4 | Contenus démo factices de 37 caractères (« Contenu pédagogique de démonstration. ») : retrieval sans matière | `CHAR_LENGTH(contenuLecon)` = 37 | Leçons 1–2, descriptions de chapitres et transcription remplacés par de vrais paragraphes FR (variables, conditions, `=` vs `==`) — **données de démo uniquement** |
| P1-5 | Aucun bouton chatbot sur la plateforme : seul un widget du tableau de bord menait à la page `/student/ai-assistant` | Recherche frontend : pas de composant flottant | **Nouveau `ChatbotWidget`** (bouton flottant + panneau) monté dans `StudentLayout`, visible sur toutes les pages étudiant |
| P1-6 | `frontend/.env` : `VITE_USE_MOCK_DATA=true` → login mock (`mock_token_student_…`) rejeté par Sanctum (401) ; `VITE_API_URL` pointe sur Apache (cassé, P0-6) | `MockAuthService` + test Apache ci-dessus | Non modifié (choix dev de l'équipe) : pour tester le bouton en réel, voir « Lancer le test » ci-dessous |
| P2-1 | `questlearn_ai_test_data.sql` : `Duplicate entry '1' for key 'PRIMARY'` sur `transaction_etoile` (ligne 218) → import interrompu à partir de cette table | Erreur 1062 à l'import sur base neuve détenant déjà la ligne | Signalé ; les tables nécessaires au chatbot (cours…appartenance) sont avant cette ligne et s'importent |
| P2-2 | Ressources démo ignorées par l'extracteur (chemins `/demo/...` hors stockage) | Indexation : « Ressource 1/2 : chemin de stockage invalide » | Comportement sain (garde-fou) ; les leçons/transcription restent indexées |
| P2-3 | `RAG_MIN_SIMILARITY=0.38` dans `rag_service/.env` (exemple : 0.25) | Scores réels mesurés : 0.53–0.75 sur le contenu enrichi → **non bloquant** | Conservé en connaissance de cause |
| P2-4 | Pas d'indexation automatique à la publication d'un cours (commande artisan manuelle uniquement) ; les sources ne sont pas persistées en MySQL | `IndexRagCourses` seul déclencheur ; README rag_service | Hors scope correctif ; piste : observer `Cours`/`Lecon` ou job planifié `questlearn:rag-index` |

## Ce qui a été ajouté / modifié

**Nouveaux fichiers**

- `frontend/src/modules/student/ai/components/ChatbotWidget.tsx` — bouton flottant (bas-droite, dégradé indigo→cyan, icône `MessageCircle`) + panneau de chat (historique repris à l'ouverture, nouvelle conversation, questions rapides, affichage des sources, erreurs explicites). Réutilise `studentAIChatService` existant ; masqué sur `/student/ai-assistant` (page complète). Monté dans `frontend/src/components/layout/StudentLayout.tsx`.
- `database/seeders/ChatbotDemoSeeder.php` + `scripts/seed-chatbot-demo.php` — comptes démo à mot de passe réel (admin `admin.demo@questlearn.example` / `Admin12345!`, étudiant `etudiant.demo@questlearn.example` / `Etudiant123!` ; surchargeables par env, **dev uniquement**). Le script wrapper contourne l'absence d'autoload `Database\Seeders` dans le `composer.json` du projet (`php artisan db:seed --class=…` échoue avec « Target class does not exist »).
- `scripts/test-chatbot-rag.mjs` — diagnostic couche FastAPI (lit le token depuis `rag_service/.env`, mesure la latence, affiche réponse + sources).
- `scripts/test-chatbot-laravel.mjs` — test E2E Laravel (login démo → POST `/course-chat` → vérifie sources, persistance des 2 messages, clôture).
- Le présent document.

**Correctifs ciblés**

- `rag_service/app/services/ollama_client.py` : `keep_alive` configurable (défaut `"30m"`, fini le `0`) ; `num_predict` 256 → 192.
- `rag_service/app/core/config.py` + `app/main.py` + `.env.example` : réglage `OLLAMA_KEEP_ALIVE`.
- `rag_service/tests/test_ollama_client.py` : attentes mises à jour (`keep_alive == "30m"`, `num_predict == 192`).
- `frontend/src/modules/student/ai/services/StudentAIChatService.ts` : timeouts 60 s → 180 s.
- `.env` (locale) : `SESSION_DRIVER=file`, `CACHE_STORE=file` ajoutés en fin de fichier avec commentaire.
- `php.ini` (PHP 8.5.13 et XAMPP) : `max_execution_time` → 300.
- Base MySQL locale : import `personal_access_tokens.sql`, import des données démo, enrichissement des contenus démo, comptes démo seedés.

## Tests effectués (preuves)

| Test | Résultat |
|---|---|
| `pytest -q` (rag_service), avant correctifs | 47 passed, 2 skipped (122 s) |
| `pytest -q` (rag_service), après correctifs `keep_alive`/`num_predict` | **47 passed, 2 skipped** (122 s) |
| `GET /v1/health` (token) | 200 — Ollama LLM+embed OK, Chroma OK, `indexed_chunks: 9` après indexation (401 sans token, conforme) |
| `php artisan questlearn:rag-index --course=1` | 6 documents indexés (1 cours, 2 chapitres, 2 leçons, 1 transcription), 0 erreur |
| Chat direct FastAPI (`scripts/test-chatbot-rag.mjs`) | HTTP 200 ; réponse sourcée sur `lesson:1` (score 0.7543) ; **157 s à froid → 57 s à chaud** |
| E2E Laravel (`scripts/test-chatbot-laravel.mjs`) | **6/6 PASS** : login 200, `POST /course-chat` 201 en 33,4 s, 3 sources, conversation persistée (`ETUDIANT,IA`), clôture 200 |
| `npm run build` (frontend) | OK (3100+ modules, warning chunk-size préexistant) ; le widget est présent dans le bundle |
| Login via Apache XAMPP | **500** — PHP 8.3.37 < 8.4.1 exigé par Composer (P0-6, préexistant, hors chatbot) |

## Lancer le test du bouton en réel

Prérequis déjà démarrés lors du diagnostic : Chroma (Docker, port 8000), Ollama (11434, modèles présents), FastAPI (8010), Laravel PHP 8.5 (8080).

```powershell
# 1) Services (si arrêtés)
docker start questlearn-chroma
# Ollama : application Ollama démarrée, modèles llama3.2:3b + bge-m3 présents
cd C:\xampp\htdocs\projet_document\rag_service
& 'C:\Users\ASUS\AppData\Local\Python\bin\python3.exe' -m uvicorn app.main:app --host 127.0.0.1 --port 8010

# 2) Données démo + indexation (une fois, ou après modification de contenu)
cd C:\xampp\htdocs\projet_document
& 'C:\php-8.5.13\php.exe' scripts\seed-chatbot-demo.php
& 'C:\php-8.5.13\php.exe' artisan questlearn:rag-index --course=1

# 3) Laravel en PHP 8.5 (Apache XAMPP est en PHP 8.3 : voir P0-6)
& 'C:\php-8.5.13\php.exe' artisan serve --host=127.0.0.1 --port=8080

# 4) Frontend : pointer sur l'API réelle (mock désactivé pour le chatbot)
#    frontend/.env : VITE_API_URL=http://127.0.0.1:8080/api
#                    VITE_USE_MOCK_DATA=false
npm --prefix frontend run dev   # http://localhost:5173

# 5) Se connecter : etudiant.demo@questlearn.example / Etudiant123!
#    → bouton flottant en bas à droite sur toutes les pages étudiant.
```

Vérifications automatiques : `node scripts\test-chatbot-rag.mjs` puis `node scripts\test-chatbot-laravel.mjs`.

## Limites restantes

- **Latence CPU** : ~30–60 s par réponse à chaud, ~150 s à froid sur cette machine. Pour un usage réel confortable : GPU, modèle plus petit, ou provider distant. Le plafond de 192 tokens borne le pire cas.
- **Qualité de génération** : `llama3.2:3b` reste approximatif (ex. justification bancale sur `==` malgré des sources correctes) ; les sources affichées permettent à l'étudiant de vérifier.
- **Indexation manuelle** : relancer `questlearn:rag-index` après chaque publication/modification de cours.
- **Environnement** : aligner Apache sur PHP >= 8.4.1 (ou garder `artisan serve` PHP 8.5) ; `max_execution_time` relevé en dev uniquement.

---

## Addendum — Correctif PHP 8.6 : `create_sid()` manquant (FileSessionHandler)

**Erreur :** `Class Illuminate\Session\FileSessionHandler implementing SessionHandlerInterface is missing the create_sid() method which will be required in PHP 9.0` — levée en HTTP 500 dès qu'une session démarre sous PHP 8.6 (le serveur CLI par défaut de ce poste).

**Cause racine :** PHP 8.6 avertit (en `E_WARNING`, pas `E_DEPRECATED`) que `SessionHandlerInterface` exigera `create_sid()` **et** `validateId()` sous PHP 9.0 ; aucun handler de Laravel 12 (12.74 comme 12.76) ne les implémente. Laravel 13 les ajoute au framework.

**Correctif appliqué (sans toucher au vendor, durable aux `composer update` en 12.x) :**

1. Framework mis à jour **v12.74.0 → v12.76.0** (`composer.lock.bak-v12.74` conservé pour retour arrière) — correctifs généraux, mais **pas** `create_sid` : le correctif ci-dessous reste nécessaire en 12.x.
2. `app/Session/Concerns/CreatesSessionId.php` : trait ajoutant `create_sid(): string` (même implémentation que Laravel 13 : `session_create_id()`) et `validateId(): bool`.
3. Sous-classes compatibles dans `app/Session/` : `CompatibleFileSessionHandler` (son `validateId()` vérifie réellement la présence du fichier, comme Laravel 13), `CompatibleCookieSessionHandler`, `CompatibleDatabaseSessionHandler`, `CompatibleCacheBasedSessionHandler`, `CompatibleArraySessionHandler`, `CompatibleNullSessionHandler`.
4. `AppServiceProvider::boot()` : (a) enregistre ces handlers via `Session::extend()` pour les drivers `file`, `cookie`, `database`, `array`, `null`, `cache`, `memcached`, `apc`, `dynamodb`, `redis` ; (b) filtre la seule alerte moteur émise au chargement des classes **parentes** du framework (une sous-classe compatible ne suffit pas : PHP avertit sur le parent) — interception limitée au message `SessionHandlerInterface is missing the`, tout le reste est délégué au handler Laravel.

**Vérification (PHP 8.6.0) :**

- Script de contrôle (bootstrap complet) : drivers file/cookie/database/array/null résolus via `SessionManager` → handlers `App\Session\Compatible*`, `create_sid()` fonctionnel, `validateId()` fichier présent/absent correct — **tout passe**.
- Serveur web PHP 8.6 (`php -S` avec `-d max_execution_time=300`, cwd `public/`) : login HTTP 200 + **E2E chatbot 6/6 PASS** ; aucune nouvelle entrée `create_sid` dans `laravel.log` après correctif.
- PHPUnit Unit : **6/6 OK** (36 assertions) après activation de `pdo_sqlite` dans `C:\php-8.6.0\php.ini` (driver absent de cette distribution — sans rapport avec les sessions).
- PHPUnit Feature : 50 erreurs + 8 échecs **préexistants** (fixtures violant des contraintes `NOT NULL`, ex. `cours.idUtilisateurCreateur` sous SQLite) — aucune occurrence `create_sid`/session.

**Reste connu sous PHP 8.6 :** des notices `spl_object_hash() is deprecated` du framework 12.x (non bloquantes, simplement verbeuses). La migration **Laravel 13** les supprime avec le besoin des handlers compatibles ci-dessus (à retirer alors, ainsi que le filtre).

---

## Addendum 2 — `spl_object_hash` résolu par Laravel 13 + connexion frontend réparée

**Diagnostic (avant correction) :** 3 occurrences framework (`Container.php:1112` buildStack de Closures — objet vivant pendant l'empilement, remplacement par `spl_object_id` sans risque de collision ; `Onceable.php:71` — clé sérialisée, profil de risque inchangé ; `HasGlobalScopes.php:60` — Closure stockée comme valeur sous sa clé) + 1 occurrence `smalot/pdfparser` (`PDFObject::getUniqueId()`, toujours présente en 2.15.0/master, déclenchée à chaque extraction de texte PDF). Aucune occurrence dans `app/`/`bootstrap/`/`config/`. La dernière 12.x (12.76.0, déjà installée) ne corrige rien ; Laravel **13.46.0** remplace officiellement les 3 sites framework par `spl_object_id()` (vérifié dans les sources upstream).

**Correction appliquée :**

- `composer.json` : `php ^8.3`, `laravel/framework ^13.0` ; `composer update` (dry-run puis réel) → **v13.46.0**, Symfony aligné en 8.2, `polyfill-php86` ajouté. Sanctum 4.5.0 et PHPUnit 11.5.58 inchangés (compatibles vérifiés). Sauvegardes de retour arrière : `composer.lock.bak-v12.76`, `composer.json.bak-v12`.
- `AppServiceProvider` : le filtre de déprécations existant couvre aussi le seul message restant (`spl_object_hash() is deprecated`, pdfparser uniquement) — temporaire, commenté, à retirer dès que la bibliothèque corrige. Aucun patch `vendor/`, aucun `@`, aucune désactivation globale.
- Connexion navigateur réparée : `frontend/.env` → `VITE_API_URL=http://127.0.0.1:8080/api`, `VITE_USE_MOCK_DATA=false` (le login mock produisait un token factice rejeté par le chatbot) ; Vite relancé sur `:5173`. `max_execution_time=300` aussi dans `C:\php-8.6.0\php.ini` (Apache PHP 8.6 l'utilisera après redémarrage d'Apache).
- La couche de compatibilité session (handlers `App\Session\*`) est **conservée** : redondante sous Laravel 13 mais inoffensive ; son retrait (suppression de fichiers) reste à décider séparément.

**Vérification (PHP 8.6.0) :** `php artisan about` → Laravel 13.46.0, **0 ligne** `spl_object_hash` en stderr ; `composer validate` OK (2 warnings préexistants), `check-platform-reqs` 0 échec, `optimize:clear` OK ; PHPUnit Unit **6/6 OK sans dépréciation** (avant : « Deprecations: 1 ») ; Feature **435 tests / 50 erreurs / 8 échecs — identique à la baseline pré-upgrade** (fixtures DB préexistantes, aucune régression) ; E2E chatbot **6/6 PASS** (72 s) ; login Apache et `:8080` en 200 ; Vite `:5173` relancé répond 200.

**Non testé :** extraction PDF réelle via pdfparser (aucun PDF en stockage valide dans l'environnement) — le filtre ciblé est en place mais son déclenchement n'a pas été exercé ; parcours navigateur complet (login UI + envoi via le widget) non automatisé, seul le flux API équivalent est validé.
