# Checklist Git pré-publication — QuestLearn AI

Date : 2026-12-11 · **Aucun commit ni push n'a été effectué** (décision propriétaire requise).
Le dépôt n'a encore **aucun commit** (branche `virsion2`). Après correction du `.gitignore`,
`git status --short` compte **53 entrées** non suivies.

## Inventaire des entrées non suivies (catégorisé)

### Sources nécessaires — à committer
- `app/`, `bootstrap/`, `config/`, `database/` (migrations, seeders, factories), `routes/`, `tests/`, `public/` (.htaccess, index.php), `artisan`, `composer.json`, `composer.lock`, `phpunit.xml`
- `frontend/` sources (src, index.html, configs Vite/TS, `package.json`, `package-lock.json`) — `node_modules/` et `dist/` ignorés
- `rag_service/` sources FastAPI (`app/`, `requirements.txt`, `requirements-dev.txt`, `tests/`, `README.md`, `pytest.ini`) — `.env`, `.venv/`, `data/`, `__pycache__/` déjà ignorés par `rag_service/.gitignore`
- Documentation projet : `README.md`, `docs/`, rapports et audits `*.md` à la racine (sauf décision contraire du propriétaire)

### Fichiers métier du propriétaire — à trancher avant commit
- `QuestLearnAiDictionnaireDesDonnees.xlsx`, `Regles_de_gestion_QIA.docx`, `regles_extracted.txt` : documents de travail ; recommandation : dépôt privé uniquement, ou exclusion si le repo devient public.

### À NE JAMAIS committer (vérifié déjà ignorés)
- `.env` (racine et `rag_service/.env`) — via `.gitignore` racine et `rag_service/.gitignore`
- `storage/logs/laravel.log` (17,3 Mo, contient des traces de tests/développement) — **corrigé dans cette phase** (`*.log`, `/storage/logs/*.log`)
- `questlearn_ai_final_v3.sql` (dump métier complet, aucun hash de mot de passe relevé mais données réelles de démo) — **corrigé dans cette phase**
- `.phpunit.result.cache`, `frontend/dist`, `node_modules/`, `*.bak-v12*` (sauvegardes Composer), `storage/app/private/*`, `storage/app/public/*` — **corrigés dans cette phase**
- `vendor/` — déjà ignoré dès l'origine

### Vérifications effectuées (`git check-ignore -v`)
`storage/logs/laravel.log`, `questlearn_ai_final_v3.sql`, `.env`, `frontend/dist/index.html`,
`rag_service/.env`, `.phpunit.result.cache`, `frontend/node_modules` : **tous ignorés** ✓

## Checklist avant le premier commit (à exécuter par le propriétaire)

- [ ] Relire `git status --short` : aucune entrée hors des catégories ci-dessus.
- [ ] `git check-ignore -v` sur les chemins sensibles (résultats ci-dessus attendus).
- [ ] Chercher les secrets dans l'index futur : `git grep -n "BEGIN .*PRIVATE KEY"` / mots de passe en dur hors seeders/tests.
- [ ] Décider du sort des fichiers métier (xlsx/docx/txt) et des `*.bak-v12*` (suppression locale possible).
- [ ] Choisir la branche de publication (actuellement `virsion2`, sans commit) et le message du commit initial.
- [ ] Premier commit **local uniquement**, puis relecture de `git ls-files` avant tout push.
- [ ] Ne jamais ajouter `.env` ni forcer (`git add -f`) un fichier ignoré sensible.
