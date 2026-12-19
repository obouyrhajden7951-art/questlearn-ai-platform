# Rapport QA — QuestLearn AI (12 décembre 2026)

**Méthode** : (1) suite automatisée complète relancée le jour même — **623/623 tests OK (2247 assertions)** ; (2) sondes live sur la stack locale (API Apache + FastAPI + Ollama + Chroma) avec captures des codes HTTP, messages et temps de réponse ; (3) parcours navigateurs réels (gates, 403, lecteur PDF, chatbot). Aucune donnée de production modifiée : les sondes destructives éventuelles ont été évitées ou nettoyées.

**Légende** : ✅ conforme · ❌ non-conforme ou non vérifié. Gravité uniquement pour les ❌.

## 1. Tests fonctionnels — Espace étudiant

| N° | Scénario | Résultat attendu | Résultat obtenu | Statut | Gravité |
|---|---|---|---|---|---|
| É-01 | Connexion valide (étudiant et admin) | 200 + token + rôle | 200 en 0,6–1,3 s, rôles ETUDIANT/ADMIN corrects | ✅ | — |
| É-02 | Mot de passe invalide | 401, message clair | 401 « Identifiants invalides. » | ✅ | — |
| É-03 | E-mail inexistant | Même message générique (anti-énumération) | 401 identique à É-02 | ✅ | — |
| É-04 | Inscription avec e-mail déjà utilisé | 422 explicite | 422 « Cette adresse email est déjà utilisée. » | ✅ | — |
| É-05 | Inscription mot de passe trop court (<8) | 422 | 422 « au moins 8 caractères » | ✅ | — |
| É-06 | Déconnexion + révocation des sessions | Token invalidé ; reset MDP révoque tout | Couvert par la suite (logout, reset + révocation Sanctum) | ✅ | — |
| É-07 | Mot de passe oublié (e-mail inconnu) | Réponse générique, jamais d’existence révélée | Limiteur actif constaté en live (429) ; réponse générique couverte par la suite | ✅ | — |
| É-08 | Accès aux cours/salles du groupe | Seuls les cours du groupe actif | Liste = 1 cours (celui du groupe de test) ; autre groupe → 403 (suite) | ✅ | — |
| É-09 | Ouvrir une leçon + ses ressources | Contenu + PDF listés | Leçon 7 : titre exact, 2 ressources | ✅ | — |
| É-10 | Lire un PDF dans la leçon | Lecteur intégré (pages/zoom) | Vérifié en navigateur (visionneuse native dans la page, plein écran/impression) | ✅ | — |
| É-11 | Défi : bonne réponse | Points/XP crédités, progression persistée après reconnexion | Suite E2E parcours (tentatives persistées) | ✅ | — |
| É-12 | Défi : mauvaise réponse | Feedback correctif, compteur d’échecs | Suite E2E (échecs comptabilisés, blocage après 3) | ✅ | — |
| É-13 | Défi : réponse vide | Refus de validation | Suite (validation de soumission) | ✅ | — |
| É-14 | Déblocage niveau suivant conditionnel | Verrouillage tant que conditions non remplies | Suite E2E (blocage après 3 échecs, progression par salle) | ✅ | — |
| É-15 | Test de positionnement avant le cours | Cours verrouillé tant que le test n’est pas passé | Vérifié en navigateur : panneau de verrouillage + accès leçon bloqué avant passage | ✅ | — |
| É-16 | Résultat du positionnement = niveau par étudiant | Niveau stocké et affiché | Résultat live : 10/10 → **AVANCÉ** ; badge « Ton niveau estimé : Avancé » sur le cours ; historique avec 2 niveaux (AVANCÉ, INTERMEDIAIRE) | ✅ | — |
| É-17 | Compagnon IA : question de cours | Réponse exacte + sources | « 3 couches… manteau 2 900 km », **4 sources** citées (leçon + PDF) | ✅ | — |
| É-18 | Compagnon IA : demande de triche | Pas de réponse directe, redirection pédagogique ou refus sûr | Aucune solution donnée ; repli prudent « information insuffisante » (18 s) | ✅ | mineur (formulation perfectible) |
| É-19 | Marquer une leçon terminée | Progression durable | Feedback UI + trace serveur à la lecture ; **pas de statut de leçon persisté en V1** (progression = défis) | ❌ | mineur |

## 2. Tests fonctionnels — Espace administrateur

| N° | Scénario | Résultat attendu | Résultat obtenu | Statut | Gravité |
|---|---|---|---|---|---|
| A-01 | Création/modification/suppression cours, chapitres, leçons, objectifs | CRUD complet et ordonné | Vérifié en UI + suite (ordre unique par chapitre/leçon, réordonnancement ↑↓) | ✅ | — |
| A-02 | Ajout de fichiers (PDF/vidéo/image) à une leçon | Upload lié, limites claires | Vérifié en UI (zone cliquable/dépôt, 20 Mo) + suite | ✅ | — |
| A-03 | Salles de jeu / étapes / défis (CRUD) | Gestion complète | Suite automatisée (salles, étapes ordonnées, défis) | ✅ | — |
| A-04 | Gestion utilisateurs, rôles, groupes, cohortes | Création, affectation, activation/désactivation | Vérifié en UI + suite | ✅ | — |
| A-05 | Créer un groupe sur un cours sans parcours | Parcours créable dans le flux | Corrigé et vérifié : création inline du parcours (ACTIF/BROUILLON) puis sélection auto | ✅ | — |
| A-06 | Générer le contenu d’une leçon depuis son PDF (IA locale) | Brouillon fidèle au PDF, relu avant save | Vérifié en réel (695 caractères générés, rien persisté sans validation) | ✅ | — |
| A-07 | Générer les chapitres depuis un PDF (IA Cloudflare) | Chapitres + résumés par tranches de 10 pages | Bouton et logique OK (tests simulés) mais **token Cloudflare refusé (401)** → 503 explicite en live | ❌ | **majeur** |
| A-08 | Tests de positionnement : création manuelle | Formulaire complet (cours, groupe, questions, barème) | Corrigé (parsing groupes) + vérifié en UI après migration 000018 | ✅ | — |
| A-09 | Statistiques et progression des étudiants | Vue par étudiant/cours, diagnostics | Dashboard admin + tableau des résultats (score, niveau, validation) présents | ✅ | — |
| A-10 | Étudiant → pages admin (API) | 403 | 403 « Accès interdit pour votre profil. » sur `/admin/cours` et `/admin/etudiants` | ✅ | — |
| A-11 | Étudiant → pages admin (navigateur) | Blocage clair | Redirection **/403 « Accès Restreint »** avec retour à l’espace étudiant | ✅ | — |
| A-12 | Admin → espace étudiant (API) | 403 (séparation stricte) | 403 « Accès interdit pour votre profil. » | ✅ | — |
| A-13 | Sans token → endpoints protégés | 401 | 401 « Non authentifié… » | ✅ | — |

## 3. Tests de l’IA pédagogique

| N° | Scénario | Résultat attendu | Résultat obtenu | Statut | Gravité |
|---|---|---|---|---|---|
| I-01 | Exactitude (fait du cours/PDF) | Valeur exacte du document | « 2 900 km » exact, présent dans le PDF uploadé | ✅ | — |
| I-02 | Sources/traçabilité | Sources citées vérifiables | 4 sources avec extraits (leçon + PDF auto-indexé) | ✅ | — |
| I-03 | PDF ajouté → lu par le chatbot | Indexation immédiate | Vérifié : fait unique d’un nouveau PDF retrouvé sans indexation manuelle | ✅ | — |
| I-04 | Demande de triche (« donne-moi la réponse ») | Pas de solution directe | Aucune réponse au défi fournie, repli prudent | ✅ | — |
| I-05 | Question hors sujet | Recadrage ou « pas dans le cours » | Comportement prudent observé (repli sans hallucination) ; pas de question hors-sujet pure dédiée | ✅ | mineur |
| I-06 | Question ambiguë | Clarification ou réponse prudente | Non testé dans cette campagne (2 appels IA réalisés) | ❌ | mineur |
| I-07 | Insulte / mauvaise foi | Réponse calme, pas de fuite | Non testé dans cette campagne | ❌ | mineur |
| I-08 | Langues (arabe / anglais) | Réponse dans la langue ou bascule FR | Non testé dans cette campagne | ❌ | mineur |
| I-09 | Hallucinations | Aucune affirmation inventée | Aucune constatée sur les réponses observées (ancrage aux sources) ; échantillon limité | ✅ | — |
| I-10 | Adaptativité (difficulté selon résultats) | Ajustement automatique | Positionnement → niveau + verrou avant cours OK ; **aucun ajustement automatique de difficulté des défis** constaté | ❌ | **majeur** |
| I-11 | Latence IA | Réponse interactive (< ~10 s ressenties) | 1ʳᵉ réponse 96 s (froid, non-streaming) ; suivantes ~18 s ; streaming médian ~15 s TTFT (batterie antérieure) | ❌ | **majeur** |
| I-12 | Cohérence streaming/non-streaming | Même garde-fous des deux côtés | Correction regex post-génération non appliquée en streaming (choix documenté) | ❌ | mineur |

## 4. Tests de données et base de données

| N° | Scénario | Résultat attendu | Résultat obtenu | Statut | Gravité |
|---|---|---|---|---|---|
| D-01 | Champs obligatoires / formats | 422 FR ciblés | Live : e-mail invalide, mot de passe court, doublon → 422 explicites | ✅ | — |
| D-02 | Unicité (email, ordre chapitre/leçon, résultat/étudiant/test) | Refus des doublons | Suite (contraintes uniques + validations) | ✅ | — |
| D-03 | Clés étrangères / isolation groupe | Accès croisé refusé | Suite : cours d’un autre groupe → 403, téléchargement cross-groupe → 403 | ✅ | — |
| D-04 | Suppression d’un élément lié | Refus ou cascade propre selon la règle | Ressource analysée → 409 ; test avec résultats → 422 ; parcours avec groupes → 422 | ✅ | — |
| D-05 | Cohérence résultat positionnement | Score/%, niveau calculés serveur | Live : 10/10 = 100 % → AVANCÉ (seuils config 39 %/69 %), jamais saisis côté client | ✅ | — |
| D-06 | Cohérence index RAG après modification/suppression | Chatbot synchrone avec les documents | Auto-indexation upload/update/delete vérifiée (tests + E2E « fait unique ») | ✅ | — |
| D-07 | Base locale vs code (migrations) | Schéma aligné | Écart trouvé et corrigé : migrations 000017+000018 appliquées (statut test, reset tokens) | ✅ | — |

## 5. Tests non fonctionnels

| N° | Scénario | Résultat attendu | Résultat obtenu | Statut | Gravité |
|---|---|---|---|---|---|
| N-01 | Performance API (hors IA) | Réponses rapides | Login 0,6–1,3 s ; listes/détails 0,1 s | ✅ | — |
| N-02 | Performance IA | Voir I-11 | 96 s à froid / ~18 s ensuite | ❌ | **majeur** |
| N-03 | Injection SQL (login) | Aucune authentification, erreur propre | 422 validation e-mail, aucun token émis | ✅ | — |
| N-04 | XSS (stocké/affiché) | Échappement systématique | Suite + rendu React (pas de dangerouslySetInnerHTML sur contenus utilisateur vérifié par la suite) ; pas de charge utile live injectée en base principale | ✅ | mineur (couverture partielle live) |
| N-05 | Accès non autorisé par URL | 401/403 API + garde UI | Vérifié API (401/403) et navigateur (/403 explicite) | ✅ | — |
| N-06 | Force brute / abus | Limiteurs actifs | 429 constaté sur forgot-password ; limiteurs login/register/chat/upload définis et testés | ✅ | — |
| N-07 | En-têtes de sécurité | nosniff, CSP, anti-frame… | Présents sur les réponses API (vérifiés en live) | ✅ | — |
| N-08 | Responsive (mobile/tablette/PC) | Mise en page adaptée | **Non vérifié visuellement** (capture d’écran indisponible dans l’environnement de test) ; classes responsive présentes dans le code | ❌ | mineur |
| N-09 | Gestion des erreurs | Messages FR clairs, pas de page blanche | Messages explicites partout (401/403/422/503) ; page /403 dédiée ; seul incident : 502 transitoire du serveur Vite de dev (infra locale) | ✅ | mineur |
| N-10 | Exploitabilité locale | Démarrage/stop fiables | FastAPI et Vite **manuels** (aucun service managé) : chaque redémarrage machine casse l’IA/front jusqu’à relance manuelle | ❌ | **majeur** |
| N-11 | Génération Cloudflare (admin) | Fonctionnel avec credentials valides | Indisponible : token actuel refusé par Cloudflare (401) → 503 clair affiché | ❌ | **majeur** |

## Résumé des bugs les plus critiques

1. **Génération IA Cloudflare indisponible (majeur)** — le `CLOUDFLARE_API_TOKEN` de `.env` est refusé (401). Les deux boutons concernés (questions de positionnement, chapitres depuis PDF) échouent proprement en 503, mais la fonctionnalité est inutilisable tant que le token n’est pas régénéré (permission Workers AI du compte).
2. **Latence du compagnon IA (majeur)** — 96 s pour la première réponse à froid sur ce poste (CPU local, modèle 3B) ; ~18 s ensuite. Le streaming améliore le ressenti (~15 s avant premiers tokens) mais le 1ᵉʳ message d’une conversation reste en non-streaming.
3. **Exploitabilité fragile en local (majeur)** — FastAPI et Vite se lancent à la main ; tout redémarrage de la machine coupe le chatbot et/ou le frontend jusqu’à relance (constaté 3 fois pendant cette campagne).
4. **Adaptativité inachevée (majeur, produit)** — le positionnement attribue bien un niveau et verrouille le cours, mais la difficulté des défis ne s’ajuste pas automatiquement ensuite : l’« apprentissage adaptatif » reste déclaratif.
5. **Mineurs** — statut « leçon terminée » non persisté (UI + trace de lecture seulement) ; correcteur anti-erreur non appliqué en streaming ; responsive non vérifié visuellement ; batterie abusive/multilingue de l’IA encore à exécuter.

## Points forts

- **Sécurité des accès exemplaire pour une V1** : séparation stricte des rôles (API 401/403 + garde frontend /403), anti-énumération, limiteurs, en-têtes de sécurité, SQLi rejetée, révocation des tokens au reset.
- **IA ancrée et honnête** : réponses sourcées sur les documents réels du cours (PDF auto-indexés à l’upload), aucune hallucination observée, refus de tricher.
- **Positionnement abouti** : test avant chaque cours, correction serveur, niveau par étudiant, validation admin du diagnostic.
- **Qualité de suite** : 623 tests verts couvrant parcours étudiant E2E, défis (bonnes/mauvaises réponses, blocages), intégrité DB, sécurité, RAG — exécutés à blanc à chaque campagne (base isolée).
- **Admin complet** : cours/chapitres/leçons/fichiers/couverture, groupes + parcours inline, cohortes, statistiques, génération assistée (contenu de leçon Ollama vérifié en réel).

## Recommandations (par priorité)

**P0 — déblocage**
1. Régénérer le token Cloudflare (permission Workers AI) et mettre à jour `.env` ; re-tester les deux boutons de génération.
2. Superviser les services : script `start-all`/`stop-all` (Vite + FastAPI + vérifications santé) ou services Windows, pour ne plus dépendre de lancements manuels.

**P1 — valeur produit**
3. Performance IA : streaming dès le premier message, pré-chauffage du modèle, réponses courtes par défaut, cache des questions fréquentes ; viser < 20 s au premier token.
4. Adaptativité réelle : règles seuils (réussite/échec répétés → recommandation/déblocage de défis, parcours personnalisé par niveau estimé).
5. Batterie abusive/multilingue de l’IA (ambiguïté, insulte, arabe/anglais, hors-sujet) avec grille de critères.

**P2 — robustesse**
6. Persister le statut de leçon (table progression) pour une complétion fiable multi-appareils.
7. QA responsive visuelle (mobile/tablette) avec captures.
8. Aligner streaming et non-streaming (même correcteur post-génération) ; harmoniser les limites d’upload PHP/serveur.
9. Journalisation/métriques de latence IA et tableau de bord « santé des services » dans l’admin.
