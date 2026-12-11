# QuestLearn AI — Backend API (Phases 1 à 7)

Architecture backend API REST sécurisée, modulaire et scalable avec Laravel 12 & MySQL 8 pour la plateforme d'apprentissage gamifiée **QuestLearn AI**.

Le projet implémente :
- **Phase 1** : Authentification Sanctum, modèle `Utilisateur` aligné sur le schéma SQL existant, inscription, connexion, déconnexion et profil.
- **Phase 2** : Gestion des étudiants et des groupes (affectations, conservation d'historique, unicité d'appartenance active, respect de la vie privée).
- **Phase 3** : Gestion pédagogique complète (Cours, Chapitres, Leçons, Ressources de fichiers, Objectifs pédagogiques, consultation conditionnelle étudiante).
- **Phase 4** : Gestion des parcours pédagogiques et de l'univers du jeu (Parcours, Salles 3D, Étapes ordonnées, Personnages IA, progression du joueur et choix définitif RG-59).
- **Phase 5** : Création et gestion des défis pédagogiques (Défis QCM, ASSOCIATION, DEBUG, etc., configuration JSON, questions, barèmes, options, indices, validation admin et consultation sécurisée étudiant).
- **Phase 6** : Gestion des tentatives, enregistrement des réponses et correction automatique (`DefiCorrectionService`, démarrage sécurisé, calcul du score sur 10, soumission transactionnelle, exécution des triggers SQL et historique des tentatives).
- **Phase 7** : Gamification et progression individuelle (Dotation de 5 étoiles, solde `GAIN`/`PERTE`, indices gradués max 3, alerte après 3 échecs `notification_admin`, décisions administratives `decision_admin`, progression séquentielle individuelle `progression_etudiant`).

---

## 1. Respect du Schéma SQL Existant (`questlearn_ai_final_v3.sql`)

Toutes les tables et colonnes correspondent rigoureusement à `questlearn_ai_final_v3.sql`. Aucune table n'est modifiée ou supprimée.

### Tables de la Phase 3 :
1. **`cours`** :
   - `idCours` (INT UNSIGNED AUTO_INCREMENT PRIMARY KEY)
   - `idUtilisateurCreateur` (INT UNSIGNED)
   - `titreCours` (VARCHAR(200) NOT NULL)
   - `descriptionCours` (TEXT NULL)
   - `dateCreationCours` (DATETIME DEFAULT CURRENT_TIMESTAMP)
   - `statutCours` (`BROUILLON`, `PUBLIE`, `ARCHIVE`)

2. **`chapitre`** :
   - `idChapitre` (INT UNSIGNED AUTO_INCREMENT PRIMARY KEY)
   - `idCours` (INT UNSIGNED NOT NULL)
   - `titreChapitre` (VARCHAR(200) NOT NULL)
   - `descriptionChapitre` (TEXT NULL)
   - `ordreChapitre` (INT UNSIGNED NOT NULL, `CHECK (ordreChapitre >= 1)`)
   - Contrainte d'unicité : `UNIQUE KEY uq_chapitre_cours_ordre (idCours, ordreChapitre)`

3. **`lecon`** :
   - `idLecon` (INT UNSIGNED AUTO_INCREMENT PRIMARY KEY)
   - `idChapitre` (INT UNSIGNED NOT NULL)
   - `titreLecon` (VARCHAR(200) NOT NULL)
   - `contenuLecon` (LONGTEXT NULL)
   - `ordreLecon` (INT UNSIGNED NOT NULL, `CHECK (ordreLecon >= 1)`)
   - Contrainte d'unicité : `UNIQUE KEY uq_lecon_chapitre_ordre (idChapitre, ordreLecon)`

4. **`ressource`** :
   - `idRessource` (INT UNSIGNED AUTO_INCREMENT PRIMARY KEY)
   - `idLecon` (INT UNSIGNED NOT NULL)
   - `titreRessource` (VARCHAR(200) NOT NULL)
   - `typeRessource` (`PDF`, `VIDEO`, `IMAGE`, `SCHEMA`, `AUTRE`)
   - `cheminFichier` (VARCHAR(500) NOT NULL)
   - `descriptionRessource` (TEXT NULL)
   - `dateAjout` (DATETIME DEFAULT CURRENT_TIMESTAMP)

5. **`objectif_pedagogique`** :
   - `idObjectif` (INT UNSIGNED AUTO_INCREMENT PRIMARY KEY)
   - `idChapitre` (INT UNSIGNED NOT NULL)
   - `libelle` (VARCHAR(250) NOT NULL)
   - `descriptionObjectifPedagogique` (TEXT NULL)

6. **`transcription`** :
   - `idTranscription` (INT UNSIGNED AUTO_INCREMENT PRIMARY KEY)
   - `idRessource` (INT UNSIGNED NOT NULL, `UNIQUE KEY uq_transcription_ressource`)
   - `texte` (LONGTEXT NOT NULL)
   - `langue` (VARCHAR(30) NULL)
   - `statutTranscription` (`EN_COURS`, `TERMINEE`, `ECHEC`)

---

## 2. Stockage des Fichiers & Sécurité des Ressources

* **Système de stockage** : Utilise le système de disques de Laravel ([config/filesystems.php](file:///c:/MAMP/htdocs/projet_document/config/filesystems.php)).
* **Sécurité des chemins** : Aucun fichier n'est stocké en base de données sous forme de blob. Seul le chemin relatif interne géré par Laravel est persisté dans `cheminFichier`. Le client ne peut jamais fournir un chemin arbitraire.
* **Téléchargement contrôlé** : Les fichiers sont servis via un contrôleur avec vérification des permissions. Un étudiant ne peut télécharger une ressource que si le cours parent est `PUBLIE` et associé à son groupe actif. Les chemins internes ne sont jamais divulgués.
* **Nettoyage automatique** : La suppression d'une ressource (ou en cascade d'une leçon/chapitre) supprime physiquement le fichier associé sur le disque de stockage.
* **Configuration** : Gérée dans [config/pedagogie.php](file:///c:/MAMP/htdocs/projet_document/config/pedagogie.php) (taille maximale paramétrable via `RESSOURCE_MAX_FILE_SIZE_KB`, par défaut 20 Mo).

---

## 3. Répertoire des Routes API (Phase 3)

Toutes les routes sont préfixées par `/api`.

### A. Cours (ADMIN)
| Méthode | URL | Description | Codes HTTP |
|---|---|---|---|
| `POST` | `/api/admin/cours` | Créer un cours (créateur = utilisateur connecté, statut = `BROUILLON`) | `201`, `403`, `422` |
| `GET` | `/api/admin/cours` | Lister les cours (pagination, recherche `?search=`, filtre `?statut=`) | `200`, `403` |
| `GET` | `/api/admin/cours/{id}` | Détails d'un cours avec chapitres, nombre de leçons et ressources | `200`, `403`, `404` |
| `PUT` | `/api/admin/cours/{id}` | Modifier titre et description | `200`, `403`, `404`, `422` |
| `PATCH` | `/api/admin/cours/{id}/publier` | Publier un cours (`statutCours = 'PUBLIE'`) | `200`, `403`, `404` |
| `PATCH` | `/api/admin/cours/{id}/archiver` | Archiver un cours (`statutCours = 'ARCHIVE'`) | `200`, `403`, `404` |

### B. Chapitres (ADMIN)
| Méthode | URL | Description | Codes HTTP |
|---|---|---|---|
| `POST` | `/api/admin/cours/{idCours}/chapitres` | Créer un chapitre (ordre unique et >= 1) | `201`, `403`, `404`, `422` |
| `GET` | `/api/admin/cours/{idCours}/chapitres` | Lister les chapitres d'un cours ordonnés par `ordreChapitre` | `200`, `403`, `404` |
| `GET` | `/api/admin/chapitres/{id}` | Détails d'un chapitre avec leçons et objectifs pédagogiques | `200`, `403`, `404` |
| `PUT` | `/api/admin/chapitres/{id}` | Modifier titre, description ou ordre | `200`, `403`, `404`, `422` |
| `DELETE` | `/api/admin/chapitres/{id}` | Supprimer un chapitre et ses fichiers physiques | `200`, `403`, `404` |

### C. Leçons (ADMIN)
| Méthode | URL | Description | Codes HTTP |
|---|---|---|---|
| `POST` | `/api/admin/chapitres/{idChapitre}/lecons` | Créer une leçon (ordre unique et >= 1) | `201`, `403`, `404`, `422` |
| `GET` | `/api/admin/chapitres/{idChapitre}/lecons` | Lister les leçons d'un chapitre ordonnées par `ordreLecon` | `200`, `403`, `404` |
| `GET` | `/api/admin/lecons/{id}` | Détails d'une leçon (contenu et ressources) | `200`, `403`, `404` |
| `PUT` | `/api/admin/lecons/{id}` | Modifier titre, contenu ou ordre | `200`, `403`, `404`, `422` |
| `DELETE` | `/api/admin/lecons/{id}` | Supprimer une leçon et ses ressources sur disque | `200`, `403`, `404` |

### D. Ressources Multimédia (ADMIN)
| Méthode | URL | Description | Codes HTTP |
|---|---|---|---|
| `POST` | `/api/admin/lecons/{idLecon}/ressources` | Téléverser une ressource (`multipart/form-data`) | `201`, `403`, `404`, `422` |
| `GET` | `/api/admin/lecons/{idLecon}/ressources` | Lister les ressources d'une leçon | `200`, `403`, `404` |
| `GET` | `/api/admin/ressources/{id}/fichier` | Télécharger le fichier physique de la ressource | `200`, `403`, `404` |
| `PUT` | `/api/admin/ressources/{id}` | Modifier titre, description, ou remplacer le fichier | `200`, `403`, `404`, `422` |
| `DELETE` | `/api/admin/ressources/{id}` | Supprimer une ressource et son fichier du stockage | `200`, `403`, `404` |

### E. Objectifs Pédagogiques (ADMIN)
| Méthode | URL | Description | Codes HTTP |
|---|---|---|---|
| `POST` | `/api/admin/chapitres/{idChapitre}/objectifs` | Créer un objectif pédagogique | `201`, `403`, `404`, `422` |
| `GET` | `/api/admin/chapitres/{idChapitre}/objectifs` | Lister les objectifs d'un chapitre | `200`, `403`, `404` |
| `PUT` | `/api/admin/objectifs/{id}` | Modifier un objectif pédagogique | `200`, `403`, `404`, `422` |
| `DELETE` | `/api/admin/objectifs/{id}` | Supprimer un objectif pédagogique | `200`, `403`, `404` |

### F. Consultation Pédagogique Étudiante (`role: ETUDIANT`)
| Méthode | URL | Description | Codes HTTP |
|---|---|---|---|
| `GET` | `/api/etudiant/cours` | Liste des cours publiés (`PUBLIE`) rattachés au groupe actif de l'étudiant | `200`, `401`, `403` |
| `GET` | `/api/etudiant/cours/{id}` | Détails d'un cours publié accessible avec chapitres ordonnés | `200`, `401`, `403`, `404` |
| `GET` | `/api/etudiant/chapitres/{id}` | Détails d'un chapitre accessible avec objectifs et leçons | `200`, `401`, `403`, `404` |
| `GET` | `/api/etudiant/lecons/{id}` | Contenu de la leçon accessible et liste des ressources | `200`, `401`, `403`, `404` |
| `GET` | `/api/etudiant/ressources/{id}/fichier` | Téléchargement sécurisé d'une ressource autorisée | `200`, `401`, `403`, `404` |

---

## 4. Exemples de requêtes (Postman / cURL)

### 1. Créer un cours (Admin)
```http
POST /api/admin/cours HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ADMIN>
Content-Type: application/json

{
  "titreCours": "Algorithmique Avancée",
  "descriptionCours": "Structures arborescentes et graphes"
}
```

### 2. Téléverser une ressource PDF (Admin - Multipart)
```http
POST /api/admin/lecons/1/ressources HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ADMIN>
Content-Type: multipart/form-data; boundary=----WebKitFormBoundary

------WebKitFormBoundary
Content-Disposition: form-data; name="titreRessource"

Support Cours PDF
------WebKitFormBoundary
Content-Disposition: form-data; name="typeRessource"

PDF
------WebKitFormBoundary
Content-Disposition: form-data; name="descriptionRessource"

Fiche de synthèse n°1
------WebKitFormBoundary
Content-Disposition: form-data; name="fichier"; filename="chapitre1.pdf"
Content-Type: application/pdf

<contenu binaire du fichier>
------WebKitFormBoundary--
```

### 3. Consulter les cours accessibles (Étudiant)
```http
GET /api/etudiant/cours HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 4. Consulter son parcours de jeu et sa progression (Étudiant)
```http
GET /api/etudiant/mon-parcours HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 5. Choisir définitivement un personnage IA (Étudiant - RG-59)
```http
POST /api/etudiant/choix-personnage HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Content-Type: application/json
Accept: application/json

{
  "idPersonnage": 1
}
```

### 6. Créer un Défi avec Configuration JSON (Admin)
```http
POST /api/admin/defis HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ADMIN>
Content-Type: application/json
Accept: application/json

{
  "idSalle": 1,
  "titreDefi": "Défi des Algorithmes",
  "consigne": "Résolvez le QCM pour valider la salle.",
  "typeDefi": "QCM",
  "scoreMinimum": 6.5,
  "contenuConfiguration": {
    "displayMode": "single_page",
    "timerMinutes": 15
  }
}
```

### 7. Valider un Défi (Admin - Procédure sp_valider_defi)
```http
POST /api/admin/defis/1/valider HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ADMIN>
Accept: application/json
```

### 8. Consulter les Défis Accessibles (Étudiant)
```http
GET /api/etudiant/defis HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 9. Démarrer ou Reprendre une Tentative (Étudiant - Phase 6)
```http
POST /api/student/defis/1/start HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 10. Enregistrer une Réponse QCM (Étudiant - Phase 6)
```http
POST /api/student/tentatives/1/reponses HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Content-Type: application/json
Accept: application/json

{
  "idQuestion": 1,
  "idOption": 2
}
```

### 11. Clôturer et Soumettre la Tentative (Étudiant - Phase 6)
```http
POST /api/student/tentatives/1/submit HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 12. Consulter l'Historique de ses Tentatives (Étudiant - Phase 6)
```http
GET /api/student/tentatives HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 13. Consulter son Solde d'Étoiles (Étudiant - Phase 7)
```http
GET /api/student/stars HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 14. Demander et Débloquer un Indice (Étudiant - Phase 7)
```http
POST /api/student/challenges/1/hints/1/use HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 15. Prendre une Décision Administrative suite à 3 Échecs (Admin - Phase 7)
```http
POST /api/admin/decisions HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ADMIN>
Content-Type: application/json
Accept: application/json

{
  "idNotification": 1,
  "typeDecision": "NOUVELLE_TENTATIVE",
  "justification": "Séance de tutorat validée avec le professeur."
}
```

### 16. Démarrer une Conversation avec le Chatbot de Cours (Étudiant - Phase 8)
```http
POST /api/student/ai/chatbot/start HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Content-Type: application/json
Accept: application/json

{
  "idChapitre": 1,
  "message": "Peux-tu m'expliquer simplement le concept de boucle while avec une analogie ?"
}
```

### 17. Échanger avec le Compagnon IA du Jeu (Étudiant - Phase 8)
```http
POST /api/student/ai/companion/start HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Content-Type: application/json
Accept: application/json

{
  "idPersonnage": 1,
  "idSalle": 2,
  "message": "Bonjour ! J'hésite sur le défi de cette salle, peux-tu me guider sans me donner la solution ?"
}
```

### 18. Consulter ses Difficultés et Maîtrises (Étudiant - Phase 8)
```http
GET /api/student/ai/difficulties HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

```http
GET /api/student/ai/masteries HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ETUDIANT>
Accept: application/json
```

### 19. Suivi Pédagogique et Maîtrise des Notions d'un Étudiant (Admin - Phase 8)
```http
GET /api/admin/ai/students/2/difficulties HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ADMIN>
Accept: application/json
```

```http
GET /api/admin/ai/students/2/masteries HTTP/1.1
Host: 127.0.0.1:8000
Authorization: Bearer <TOKEN_ADMIN>
Accept: application/json
```

---

## 5. Exécution des Tests PHPUnit

Exécuter toute la suite de tests (Phases 1 à 8) :
```bash
php artisan test
```

Exécuter spécifiquement les tests de la Phase 7 :
```bash
# Tests de la gamification, indices, étoiles et progression
php artisan test --filter=GamificationProgressionTest
```

Exécuter spécifiquement les tests de la Phase 8 :
```bash
# Tests du chatbot pédagogique, compagnon IA, difficultés et maîtrises
php artisan test --filter=AIChatbotCompanionTest
```

Exécuter spécifiquement les tests de la Phase 11 :
```bash
# Tests des examens finaux et correction assistée par IA
php artisan test --filter=AdminExamTest
php artisan test --filter=StudentExamTest
```

---

# PHASE 11 — EXAMENS FINAUX ET CORRECTION ASSISTÉE PAR IA

## 1. Objectifs de la Phase 11
- Permettre à l'administrateur ou à l'enseignant de créer et configurer des examens finaux sommatifs (durée, barème, dates, association au cours et au groupe).
- Gérer les questions d'examen : QCM (avec options et correction déterministe) et questions ouvertes (TEXTE, CODE, AUTRE).
- Permettre aux étudiants autorisés de démarrer et soumettre leur examen.
- Assister l'enseignant dans la correction grâce à un service IA dédié proposant une note et une justification pédagogique pour les réponses ouvertes.
- **Règle absolue** : La proposition de l'IA ne devient **jamais** automatiquement une note officielle. La validation humaine est obligatoire.
- Publier la note officielle : l'étudiant ne peut consulter ses résultats et commentaires qu'après publication officielle.

## 2. Tables SQL créées (`2026_01_01_000011_create_phase11_tables.php`)
1. `examen` : En-tête de l'examen (`idCours`, `idGroupe`, `titreExamen`, `dureeMinutes`, `baremeTotal`, `statutExamen`, `dateDebut`, `dateFin`).
2. `question_examen` : Questions de l'examen (`enonceQuestion`, `typeQuestion`, `baremeQuestion`, `criteresCorrection`, `reponseAttendue`).
3. `option_examen` : Options pour les QCM (`texteOption`, `estCorrecte`, `ordreOption`).
4. `soumission_examen` : Copies des étudiants (`idEtudiant`, `statutSoumission`, `scoreTotal`, `scoreProposeIA`, `commentaireEnseignant`, `idEnseignantValidateur`, `dateValidation`, `datePublication`).
5. `reponse_examen` : Réponses détaillées par question (`idOptionExamen`, `texteReponse`, `scoreObtenu`, `scoreProposeIA`, `justificationIA`, `statutCorrection`).

## 3. Architecture Logicielle
- **Services Métier & IA (`app/Services/Exam/`)** :
  - `AIProviderInterface` : Contrat d'évaluation des réponses ouvertes.
  - `AIProviderService` : Implémentation basée sur le fournisseur IA configuré (`AI_PROVIDER`, `AI_API_KEY`), avec mode dégradé gracieux.
  - `ExamCorrectionService` : Correction automatique instantanée des QCM et orchestration des propositions IA.
  - `ExamGradingService` : Révision manuelle et ajustement des notes par l'enseignant.
  - `ExamPublicationService` : Validation formelle humaine et publication officielle des notes.
- **Contrôleurs API** :
  - `AdminExamController` : CRUD et publication des examens, listing des copies.
  - `AdminExamQuestionController` : Ajout, modification et suppression des questions/options.
  - `AdminExamCorrectionController` : Consultation copie, demande proposition IA, révision, validation et publication.
  - `StudentExamController` : Consultation des examens disponibles, passage, soumission et résultats publiés.

## 4. Routes API

### Administrateur / Enseignant
| Méthode | Route | Description |
|---|---|---|
| `GET` | `/api/admin/exams` | Liste paginée et filtrée des examens |
| `POST` | `/api/admin/exams` | Créer un examen (brouillon) |
| `GET` | `/api/admin/exams/{id}` | Consulter un examen avec questions et options |
| `PUT` | `/api/admin/exams/{id}` | Mettre à jour un examen |
| `POST` | `/api/admin/exams/{id}/publish` | Publier ou désactiver un examen |
| `GET` | `/api/admin/exams/{id}/submissions` | Lister les copies des étudiants pour cet examen |
| `POST` | `/api/admin/exams/{id}/questions` | Ajouter une question (QCM ou ouverte) |
| `PUT` | `/api/admin/exams/{id}/questions/{questionId}` | Modifier une question et ses options |
| `DELETE` | `/api/admin/exams/{id}/questions/{questionId}` | Supprimer une question |
| `GET` | `/api/admin/exam-submissions/{id}` | Consulter la copie détaillée d'un étudiant |
| `POST` | `/api/admin/exam-submissions/{id}/ai-correction` | Demander une proposition de correction IA |
| `PUT` | `/api/admin/exam-submissions/{id}/correction` | Modifier manuellement notes et commentaires |
| `POST` | `/api/admin/exam-submissions/{id}/validate` | Valider formellement la correction |
| `POST` | `/api/admin/exam-submissions/{id}/publish-result` | Publier la note officielle pour l'étudiant |

### Étudiant (`/api/etudiant/...` et `/api/student/...`)
| Méthode | Route | Description |
|---|---|---|
| `GET` | `/api/student/exams` | Examens disponibles pour le groupe de l'étudiant |
| `GET` | `/api/student/exams/{id}` | Consulter les consignes et questions (sans corrigé) |
| `POST` | `/api/student/exams/{id}/start` | Démarrer l'examen (session unique) |
| `POST` | `/api/student/exams/{id}/submit` | Soumettre ses réponses (auto-correction QCM) |
| `GET` | `/api/student/exam-submissions` | Historique de ses soumissions et statuts |
| `GET` | `/api/student/exam-submissions/{id}/result` | Consulter sa note officielle (après publication) |

## 5. Exemples de Requêtes & Réponses cURL

### Créer un examen (Admin)
```bash
curl -X POST http://127.0.0.1:8000/api/admin/exams \
  -H "Authorization: Bearer <TOKEN_ADMIN>" \
  -H "Content-Type: application/json" \
  -d '{
    "idCours": 1,
    "idGroupe": 2,
    "titreExamen": "Examen Final POO et Architecture",
    "descriptionExamen": "Calculatrice interdite. Durée : 90 min.",
    "dureeMinutes": 90,
    "baremeTotal": 20
  }'
```

### Soumettre l'examen (Étudiant)
```bash
curl -X POST http://127.0.0.1:8000/api/student/exams/1/submit \
  -H "Authorization: Bearer <TOKEN_ETUDIANT>" \
  -H "Content-Type: application/json" \
  -d '{
    "reponses": [
      { "idQuestionExamen": 1, "idOptionExamen": 3 },
      { "idQuestionExamen": 2, "texteReponse": "Le principe SOLID S stipule..." }
    ]
  }'
```

### Demander la proposition de correction IA (Admin)
```bash
curl -X POST http://127.0.0.1:8000/api/admin/exam-submissions/1/ai-correction \
  -H "Authorization: Bearer <TOKEN_ADMIN>" \
  -H "Accept: application/json"
```

### Valider et publier la note (Admin)
```bash
curl -X POST http://127.0.0.1:8000/api/admin/exam-submissions/1/publish-result \
  -H "Authorization: Bearer <TOKEN_ADMIN>" \
  -H "Accept: application/json"
```
