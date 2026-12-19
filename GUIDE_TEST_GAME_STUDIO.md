# Guide de test — Game Studio v2

Ce guide suppose le mode A du `GUIDE_DEMARRAGE_LOCAL_QUESTLEARN.md` (XAMPP + Apache) ou le mode B (`php artisan serve`).
Chaque commande se lance dans son propre terminal, depuis le bon dossier.

## 0. Le message « Chargement impossible : serveur injoignable »

Il veut dire que le **frontend n'arrive pas à joindre Laravel**. Ce n'est pas un bug du Game Studio. Vérifie dans l'ordre :

1. MySQL est démarré (XAMPP) ; Apache aussi en mode A.
2. `frontend/.env` pointe vers le bon backend, puis **redémarre `npm run dev`** après toute modification :
   - Mode A : `VITE_API_URL=http://localhost/projet_document/public/api`
   - Mode B : `VITE_API_URL=http://127.0.0.1:8080/api`
3. Ouvre l'adresse de l'API dans le navigateur (par exemple `http://127.0.0.1:8080/up` en mode B). Si ça ne répond pas, Laravel n'est pas lancé.
4. Ouvre la console du navigateur (F12 > Réseau) et regarde la requête `admin/simulations/chapitres` : une erreur CORS ou un 404 indique la mauvaise URL.

## 1. Mettre à jour la base (une seule fois)

La v2 ajoute une colonne `idSalle` à la table `simulations`.

```powershell
cd C:\xampp\htdocs\projet_document
php artisan migrate
php artisan db:seed --class=SimulationDemoSeeder   # cours + chapitre + salle + étudiant de démo
```

## 2. Lancer le frontend

```powershell
cd C:\xampp\htdocs\projet_document\frontend
npm install
npm run dev
```

Ouvre `http://localhost:5173`, connecte-toi en admin, puis menu **Game Studio**.

## 3. Test manuel côté admin

| # | Action | Résultat attendu |
|---|---|---|
| 1 | Ouvrir Game Studio | Les 4 types de jeux sont visibles mais grisés, avec « 🔒 Choisis d'abord le cours, le chapitre et la salle » |
| 2 | Choisir Cours, puis Chapitre | La salle se remplit toute seule (un chapitre = une salle) ; les cartes de jeux s'activent |
| 3 | Basculer en mode clair / sombre | Tout reste lisible dans les deux modes |
| 4 | Cliquer **Jeu d'association** > « + Créer un jeu » | L'éditeur s'ouvre |
| 5 | Titre, 2 concepts, au moins 4 mots-clés (2 par concept) | Le message orange disparaît, l'aperçu jouable apparaît |
| 6 | Tester l'aperçu en glissant les cartes | Le jeu fonctionne |
| 7 | **Enregistrer en brouillon** | Le jeu apparaît dans « Jeux de cette salle » |
| 8 | **Publier : défi 3 de la salle** | Statut « Publié » |
| 9 | **CyberTyping Hero** > créer un jeu > « ▶ Tester le jeu » | Le jeu de frappe se lance dans l'éditeur |
| 10 | **Laboratoire binaire** / **Simulation** | « Générer avec l'IA » (demande une clé IA, voir plus bas) |

Le bouton « ✨ Suggérer avec l'IA » et la génération des types IA ont besoin de `AI_API_KEY` dans le `.env` racine.
Sans clé, les jeux **saisis à la main** (association, CyberTyping) fonctionnent quand même.

## 4. Test côté étudiant

1. Déconnecte-toi, connecte-toi avec `etudiant.demo@questlearn.example`.
2. Va dans le jeu (`/student/game`), ouvre la salle du chapitre.
3. Le jeu publié est le **défi 3**, après le QCM et la vidéo interactive.
4. Joue-le jusqu'au bout : le score et les étoiles doivent s'enregistrer.

## 5. Tests automatiques

```powershell
# Frontend (dossier frontend)
npx tsx src/tests/cyber-typing.test.ts
npx tsx src/tests/game-activities.test.ts
npm run build

# Backend (racine du projet)
php artisan test tests/Feature/SimulationTest.php tests/Unit/FormulaLabTest.php
```

Note : `npm run build` échoue encore à cause de `src/features/auth/ResetPasswordPage.tsx`
(`resetPasswordSchema` et `resetPassword` n'existent pas). Cette erreur existait avant le Game Studio
et ne gêne pas `npm run dev`.
