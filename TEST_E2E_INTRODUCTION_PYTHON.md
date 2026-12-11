# Test E2E — Introduction à Python

**Date :** 10 décembre 2026  
**Résultat global :** **BLOCKED avant toute écriture**  
**Raison :** la configuration Laravel effective cible la base principale `questlearn_ai` sur MySQL, pas une base isolée de test.

## 1. Environnement utilisé

- Projet : `C:\xampp\htdocs\projet_document`
- Backend déclaré et installé : Laravel 13.46.0, API REST, Sanctum.
- Frontend : React/Vite; le code active les mocks par défaut si `VITE_USE_MOCK_DATA` n’est pas explicitement `false`. Aucun scénario navigateur n’a été lancé.
- RAG configuré : FastAPI `http://127.0.0.1:8010`; le token est présent (sa valeur n’est pas divulguée).
- Ollama configuré : `http://127.0.0.1:11434`, modèles `llama3.2:3b` et `bge-m3`.
- Chroma configuré : `127.0.0.1:8000`, collection `questlearn_course_documents`.
- Stockage Laravel `local` : `C:\xampp\htdocs\projet_document\storage\app/private`; les ressources sont stockées sous `ressources_pedagogiques`.
- Source PDF : aucun fichier PDF n’a été trouvé dans le dépôt ni fourni avec cette demande.

## 2. Configuration de la base de test

| Contrôle | Résultat |
|---|---|
| Connexion Laravel effective | `mysql` |
| Base sélectionnée | `questlearn_ai` |
| Hôte/port | `127.0.0.1:3306` |
| Environnement Laravel | `local` |
| Base de test isolée activée | **Non** |
| Connexion ou requête SQL exécutée | **Non** |

La configuration pointe explicitement vers la base principale. Le scénario a donc été arrêté avant toute création de compte, cours, groupe, fichier ou donnée vectorielle. Aucun healthcheck n’a été envoyé à Ollama, FastAPI ou Chroma, car ces services locaux ne sont pas identifiés comme instances de test et l’index Chroma configuré est la collection courante.

## 3. Comptes étudiants créés

Aucun compte n’a été créé. Aucun identifiant ni mot de passe de test n’a été utilisé.

## 4. Cours et chapitres créés

Aucun cours, chapitre ou leçon n’a été créé, modifié ou publié.

Constat de code : `Cours` expose les champs titre, description et statut, mais aucun champ structuré `niveau`. Le niveau « Débutant » ne peut donc pas être enregistré comme attribut de cours avec le modèle actuel; il pourrait seulement figurer dans le texte descriptif si le parcours est repris.

## 5. PDF utilisé

Aucun PDF n’a été téléversé. L’API d’upload existe sous `POST /api/admin/lecons/{idLecon}/ressources`; la validation accepte le type PDF et la configuration indique une limite de 20 Mo. Le service d’extraction RAG prend en charge PDF et TXT. Le stockage effectif et le téléchargement étudiant n’ont pas été testés.

## 6. Indexation RAG

- **Statut : BLOCKED.** La commande `questlearn:rag-index` existe et propose `--course` pour cibler un cours. Elle n’a pas été lancée : elle écrit dans Chroma et peut supprimer les documents obsolètes du cours ciblé.
- L’instance FastAPI et la collection Chroma configurées ne sont pas identifiées comme dédiées à l’E2E.
- Aucun fichier PDF ni texte de cours n’a été indexé; aucun chunk, embedding ou identifiant Chroma n’existe comme preuve de ce scénario.

## 7. Résultats des questions chatbot

Aucune question n’a été envoyée. Il n’y a donc aucune réponse ni source à comparer au PDF. Les questions et les contrôles hors sujet restent **BLOCKED**.

Inspection statique : Laravel dérive les cours et groupes autorisés de l’appartenance active de l’étudiant, transmet ces périmètres au service RAG et vérifie les sources renvoyées. Ce constat de code ne prouve pas que FastAPI, Ollama ou Chroma répondent réellement.

## 8. Groupes et affectations

Aucun groupe ni lien d’appartenance n’a été créé.

Les routes Laravel de groupe permettent de créer des groupes, leur affecter un cours et un parcours, puis d’ajouter des étudiants. L’écran React `/admin/groups` affiche toutefois des données codées en dur et ses boutons n’exécutent pas ces opérations; l’interface actuelle ne permet donc pas le scénario ADMIN demandé sans passer par les API.

## 9. Défis par groupe

Aucun défi n’a été créé.

Le modèle lie un défi à une salle, et le parcours d’un étudiant provient du groupe actif. Il n’existe pas de clé `idGroupe` directe sur un défi. La séparation peut être réalisable avec les fonctionnalités existantes en affectant à chaque groupe un parcours distinct du même cours, puis des salles et défis distincts dans chaque parcours. Cette voie doit être confirmée par un test sur la base isolée; aucune association directe défi-groupe n’est revendiquée.

## 10. Résultats des étudiants

Aucun étudiant ne s’est connecté; aucun cours, document, chatbot, défi, score, tentative ou activité n’a été consulté ou enregistré.

## 11. Progression pédagogique

Aucune progression n’a été créée. Le modèle `ProgressionEtudiant` suit les salles de jeu, pas les leçons. Le frontend marque actuellement une leçon terminée dans son service mock; aucune route API de complétion de leçon n’a été trouvée. La vérification « leçons terminées » du scénario n’est donc pas implémentée avec le modèle observé.

## 12. Vérifications administrateur

Aucun tableau de bord ni résultat ADMIN n’a été consulté avec des données réelles. Les routes API de cours, étudiants, groupes, défis, examens et statistiques sont déclarées. En revanche, plusieurs écrans actifs restent statiques ou mockés, dont les vues étudiants, groupes, chapitres, examens, statistiques et tableau de bord; leur présence ne constitue pas une preuve de fonctionnement E2E.

## 13. Erreurs rencontrées

- Blocage de sécurité : la base effective est `questlearn_ai`, non une base E2E isolée.
- Aucun essai HTTP de création ou d’upload n’a été tenté; aucun code HTTP 401/403/404/422/500 ne peut être rapporté.
- Aucun essai de service RAG ou de stockage n’a été tenté; aucune disponibilité Ollama/Chroma n’est confirmée.
- Limitation produit constatée par inspection : pas de niveau structuré sur le cours ni de progression persistée par leçon.
- Limitation d’interface constatée : certaines pages ADMIN utilisent des mocks malgré les routes API disponibles.

## 14. Fonctionnalités impossibles à tester dans cette exécution

- Création et publication d’un cours, de chapitres et leçons.
- Upload, stockage, ouverture et téléchargement du PDF.
- Indexation Chroma, embeddings bge-m3, chat FastAPI et génération Ollama.
- Création et authentification de 10 comptes, deux groupes et leurs affectations.
- Isolation des défis et permissions entre étudiants.
- Progression, résultats, tentatives, étoiles et statistiques persistés.
- Vérification navigateur des appels React vers Laravel.

## 15. Conclusion

Le scénario est **BLOCKED**, pas échoué fonctionnellement : les opérations n’ont volontairement pas été lancées, car la connexion effective vise la base principale. Aucun PASS E2E n’est revendiqué. Les seules preuves disponibles sont la configuration effective, les routes déclarées et l’inspection du code.

Pour reprendre en sécurité, activer une configuration Laravel dédiée à une base de test (par exemple `questlearn_ai_test`), confirmer qu’elle est effective sans divulguer de secret, et fournir/activer des cibles dédiées pour le stockage de fichiers et la collection Chroma. Il faudra aussi fournir un PDF de test ou autoriser sa préparation. Je vérifierai les cibles avant toute écriture, puis pourrai reprendre le scénario en conservant des identifiants de test sans mots de passe dans le rapport.

---

**Intégrité des données :** aucune modification de MySQL, du stockage, de Chroma, de `.env`, du code ou des configurations n’a été effectuée. Aucune migration ni commande d’indexation n’a été exécutée. Le présent rapport est le seul fichier créé pour cette demande.
