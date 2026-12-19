# Déploiement backend mutualisé (PHP/MySQL) — QuestLearn AI

But : héberger Laravel + MySQL sur un hébergement mutualisé 24h/24 (PC éteint possible),
puis repointer le frontend Cloudflare (`questlearn-ai.idelhamza393.workers.dev`)
vers cette API HTTPS publique.

> Les identifiants (compte hébergeur, base MySQL, secrets) ne se partagent **jamais**
> dans le chat. Seul le **nom du sous-domaine** est à communiquer.

## Prérequis indispensables (à vérifier dans l’offre)

- **PHP 8.3 ou 8.4** (imposé par `composer.json` : `"php": "^8.3"`, Laravel 13)
- MySQL 8 ou MariaDB, base(s) MySQL incluse(s)
- Extensions : `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`,
  `json`, `bcmath`, `fileinfo`, `curl`
- Idéalement : accès **SSH/terminal** (pour `composer install`) + Composer
- **SSL gratuit** (Let's Encrypt) activable pour le sous-domaine
- Sous-domaine gratuit temporaire fourni par l’hébergeur (phase de test)

## Étapes

### 1. Compte + base MySQL
Créer le compte d’hébergement, activer PHP 8.3+, puis créer la base MySQL dans le
panneau (cPanel ou équivalent). Noter localement : nom de base, utilisateur,
mot de passe, hôte MySQL.

### 2. Envoyer les fichiers
Envoyer le projet (racine, avec `app/ config/ database/ public/ routes/`…)
dans le dossier du sous-domaine, **sans** : `vendor/`, `frontend/`, `rag_service/`,
`.git/`, `projet_document.zip`, `node_modules/`, `.env` local.
- Si le panneau permet de choisir le dossier racine du sous-domaine :
  pointer directement sur le dossier **`public/`** du projet.
- Sinon (docroot = racine du projet), déposer à la racine du projet un `.htaccess` :

```apache
<IfModule mod_rewrite.c>
RewriteEngine On
RewriteRule ^(.*)$ public/$1 [QSA,L]
</IfModule>
```

### 3. Dépendances Composer
Terminal SSH ou terminal du panneau, dans le dossier du projet :

```bash
composer install --no-dev --optimize-autoloader
```

(si Composer est indisponible sur l’hébergement : prévenir, on téléverse le
dossier `vendor/` généré localement — plus lourd.)

### 4. Importer la base
phpMyAdmin de l’hébergeur → sélectionner la base créée → **Importer** →
fichier fourni : `storage/app/questlearn_ai_dump.sql` (export local de
`questlearn_ai`). Vérifier que les tables apparaissent (dont `utilisateur`).

### 5. Fichier `.env` de production (sur le serveur uniquement)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<SOUS-DOMAINE>
APP_KEY=            # générer via : php artisan key:generate

DB_CONNECTION=mysql
DB_HOST=<hote_mysql_du_panneau>
DB_PORT=3306
DB_DATABASE=<base_creee>
DB_USERNAME=<utilisateur_base>
DB_PASSWORD=<mot_de_passe_base>

FRONTEND_URL=https://questlearn-ai.idelhamza393.workers.dev
CORS_ALLOWED_ORIGINS=https://questlearn-ai.idelhamza393.workers.dev,http://localhost:5173

GOOGLE_CLIENT_ID=<meme valeur qu'en local>
GOOGLE_CLIENT_SECRET=<meme valeur qu'en local>
GOOGLE_REDIRECT_URI=https://<SOUS-DOMAINE>/api/auth/google/callback

QUEUE_CONNECTION=sync
CACHE_STORE=file
SESSION_DRIVER=file
MAIL_MAILER=log
```

Recopier aussi, si vous voulez les fonctions IA de génération, les clés
Cloudflare déjà présentes dans le `.env` local (`CF_API_TOKEN`, `CF_ACCOUNT_ID`).

### 6. Permissions
Rendre inscriptibles par le serveur web : `storage/` et `bootstrap/cache/`
(panel fichiers → permissions 775, ou `chmod -R 775 storage bootstrap/cache` en SSH).

### 7. SSL + test
Activer le certificat gratuit du panneau pour le sous-domaine, puis tester :
`https://<SOUS-DOMAINE>/api/auth/login` (POST email/mot de passe d’un compte de test).

### 8. Basculer le frontend (fait par l’assistant)
Donner **uniquement le nom du sous-domaine** à l’assistant, qui mettra à jour :
la variable `VITE_API_URL` du build Cloudflare, la commande de build Wrangler,
et l’URI de redirection Google (à ajouter aussi dans Google Console).

## Limites connues du mutualisé (phase de test)

- Le service RAG local (FastAPI + Ollama + Chroma, `127.0.0.1:8010`) n’existe pas
  sur un mutualisé : chatbot avec contexte documentaire et génération de contenu
  Ollama indisponibles. Les générations basées sur Cloudflare Workers AI restent
  fonctionnelles si les clés CF sont recopiées dans le `.env` serveur.
- Files d’attente/cron limités : `QUEUE_CONNECTION=sync` (prévu au template).
- Limites PHP de l’hébergeur (upload, temps d’exécution) à augmenter dans le
  panneau si possible (fichiers de cours volumineux).
