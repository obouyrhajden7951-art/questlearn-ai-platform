# Audit Phase 1 — Module pédagogique gamifié (lecture seule)

Date : 2026-12-11 · Périmètre : état réel du code (modèles, migrations, services, routes, frontend).
**Aucune modification structurelle ou de code pendant cet audit.** La base principale `questlearn_ai`
n'a pas été touchée ; aucune migration n'a été créée ni jouée.

## 1. Verdict d'ensemble

Le socle relationnel et la boucle de jeu existent **déjà** : cours → chapitres → leçons → ressources,
salles de jeu liées aux chapitres, défis par salle, parcours ordonné d'étapes, progression par salle
avec déblocage automatique après réussite, salle spéciale `TEST_FINAL`. Les manques sont précis et
localisés : **images de couverture/illustration** (aucune colonne), **statut/durée de chapitre**
(absents), **outils pédagogiques typés** (flashcards, glossaire, exercices corrigés — pas de modèle),
**validation de chapitre** (pas de suivi par chapitre), et une condition de salle finale **codée en dur**
(exactement 5 salles de niveau). Aucune table n'est à recréer pour le cœur du parcours.

## 2. Tables et relations réelles (vérifiées dans migrations + modèles)

| Table | Colonnes clés | Relations |
|---|---|---|
| `cours` | `idUtilisateurCreateur, titreCours, descriptionCours, dateCreationCours, statutCours` (aucune image) | → chapitres, parcours, groupes, tests |
| `chapitre` | `idCours, titreChapitre, descriptionChapitre, ordreChapitre` — unique `(idCours, ordreChapitre)` (aucune image/durée/statut) | → cours, leçons, objectifs, salle (unique), ressources via leçons |
| `lecon` | `idChapitre, titreLecon, contenuLecon (LONGTEXT), ordreLecon` — unique `(idChapitre, ordreLecon)` | → chapitre, ressources, transcription (via ressource VIDEO) |
| `ressource` | `idLecon, titreRessource, typeRessource ∈ {PDF, VIDEO, IMAGE, SCHEMA, AUTRE}, cheminFichier, urlExterne (ajoutée 000018), descriptionRessource, dateAjout` | → leçon ; transcription 1-1 |
| `salle_jeu` | `idChapitre` **nullable + unique** (salle NIVEAU ← 1 chapitre ; TEST_FINAL sans chapitre), `nomSalle, descriptionSalleJeu, ordreSalleJeu, typeSalle ∈ {NIVEAU, TEST_FINAL}, cheminImage3d, cheminScene3d` | → chapitre, étapes de parcours, défis, progressions |
| `etape_parcours` | `idParcours, idSalle, ordreEtapeParcours` — uniques `(parcours, ordre)` et `(parcours, salle)` | relie parcours ordonné ↔ salles |
| `defi` | `idSalle` **unique** (1 défi/salle), `titreDefi, consigne, typeDefi, contenuConfiguration (JSON), scoreMinimum, statutValidation, idUtilisateurValidateur, idAnalyse, dateGeneration, dateValidation` | → salle, questions/options/indices |
| `tentative` / `reponse_etudiant` | tentative par (étudiant, défi), réponses avec essais/scores | → défi, questions, options |
| `progression_etudiant` | unique `(idUtilisateur, idSalle)` ; `statut ∈ {VERROUILLEE, DEBLOQUEE, EN_COURS, TERMINEE}`, dates de déblocage/complétion, `sourceDeblocage` | → utilisateur, salle |
| `parcours`, `groupe`, `appartenance_groupe` | groupe = `(idCours, idParcours)` obligatoires ; parcours appartient à un cours | → cours, étudiants |
| `objectif_pedagogique` | `idChapitre, libelle, description…` | → chapitre |
| `notion_pedagogique` | `idAnalyse, nomNotion, definition…` (rattachée à une analyse de ressource, **pas** au chapitre/leçon) | → analyse_ia |
| `historique_activite` | `idEtudiant, idAdministrateur, typeActivite, description, données JSON, idTentative, idSalle` | journal (lectures de leçons tracées) |

```mermaid
graph TD
    Cours --> Chapitre
    Chapitre --> Lecon
    Lecon --> Ressource
    Ressource --> Transcription
    Chapitre --> ObjectifPedagogique
    Chapitre -. "1 salle NIVEAU max (idChapitre unique)" .-> SalleJeu
    Parcours --> EtapeParcours
    SalleJeu --> EtapeParcours
    SalleJeu --> Defi
    Defi --> QuestionDefi
    Etudiant --> AppartenanceGroupe
    Groupe --> Parcours
    Etudiant --> ProgressionEtudiant
    SalleJeu --> ProgressionEtudiant
    Etudiant --> Tentative
    Defi --> Tentative
```

## 3. Règles de déblocage et de progression constatées (code réel)

- **Initialisation** (`EtudiantJeuService::initialiserProgressionSiNecessaire`, l.99-127) : à la première
  consultation du parcours, `firstOrCreate` par salle — 1ʳᵉ étape `DEBLOQUEE`, autres `VERROUILLEE`.
- **Validation d'une salle** (`ProgressionService::validerReussiteTentative`, l.89-202) : transaction
  verrouillée ; salle terminée **uniquement lorsque tous ses défis `VALIDE` ont une tentative `REUSSIE`**
  (avec l'unicité actuelle : 1 défi/salle) ; passage à `TERMINEE` + XP idempotent ; **déblocage automatique
  de l'étape suivante** (`sourceDeblocage = AUTOMATIQUE`).
- **Salle spéciale** : `TEST_FINAL` débloquée seulement si le parcours contient **exactement 5 salles
  `NIVEAU` et que les 5 sont `TERMINEE`** (l.180-182, règle « cours pilote » du dictionnaire RG-47 codée
  en dur) ; bonus XP de parcours quand toutes les étapes incl. le test final réussi sont terminées.
- **Lecture de leçon ≠ validation** : la progression n'avance que sur réussite de défi — conforme à
  l'exigence « l'ouverture d'une leçon ne valide pas ». En revanche, **aucun suivi de validation par
  chapitre** : la notion de chapitre terminé n'existe pas (la salle du chapitre est l'unité de suivi).
- **Cas « chapitre ajouté après le début »** : les lignes de progression des nouvelles étapes sont créées
  à la prochaine consultation (`firstOrCreate`, `VERROUILLEE`) — mais rien ne les débloque
  automatiquement si leurs prédécesseurs sont déjà terminés (le déblocage ne se produit que dans
  `validerReussiteTentative`). Lacune à traiter en Phase 6.

## 4. API existantes réutilisables (vérifiées)
- **Admin** : CRUD cours/chapitres/leçons/ressources (upload + vidéo externe), parcours/étapes, salles,
  défis (+ génération IA en brouillon, validation), groupes/étudiants, statistiques, notifications.
- **Étudiant** : cours du groupe (`/etudiant/cours`, chapitre, leçon), défis validés, tentatives/réponses/
  indices, progression (`/etudiant/progression`, `/etudiant/mon-parcours`), gamification XP/badges.
- **RAG** : indexation manuelle par commande (et endpoint admin ajouté en phase précédente par l'agent),
  recherche `/v1/search`, chatbot cours.
- **Images** : aucun champ image sur cours/chapitre ; les images pédagogiques passent par `ressource`
  de type `IMAGE` rattachée à une **leçon** (disque privé, téléchargement authentifié). Les champs
  `cheminImage3d/cheminScene3d` des salles existent (décoratif 3D, pas exploité par l'UI actuelle).

## 5. Interfaces existantes
- **Admin** : cours complet (détail = chapitres/leçons/ressources via `LessonManager`), défis + validation,
  positionnement/diagnostics, notifications, statistiques, étudiants/groupes — le montage parcours/salles
  se fait aujourd'hui **par API** (pas d'écran dédié parcours/salles dans le plan V1, différé acté).
- **Étudiant** : catalogue de cours, détail chapitre, page leçon (texte, ressources, vidéo externe en
  iframe depuis la phase précédente), parcours de jeu (`GameWorldPage`/`GameRoomPage` sur
  `/etudiant/mon-parcours` + services avec **fallbacks mock résiduels** dans `StudentGameService` —
  mappeur réel présent mais détails de salle/compagnon partiellement simulés), progression et XP affichées.
- Aucune image de couverture n'est affichée (colonne absente) ; les listes affichent titre/description/statuts.

## 6. Outils pédagogiques (Phase 4) — correspondance avec l'existant

| Outil cible | Existant réutilisable | Manque |
|---|---|---|
| Fiches de révision | Ressources PDF/documentaires de leçon | type dédié + suivi de consultation |
| Flashcards | — | **nouveau modèle de contenu** (recto/verso) |
| Glossaire | `notion_pedagogique` (définition) via analyse de ressource | rattachement direct chapitre/leçon |
| Quiz interactifs | Défi QCM de salle (`question_defi/option_reponse`) | quiz de leçon hors salle (même modèle réutilisable) |
| Exercices corrigés | Défi + feedback de tentative | gabarit d'exercice avec corrigé guidé |
| Schémas/illustrations | Ressource `SCHEMA`/`IMAGE` | — (suffisant) |
| Vidéos pédagogiques | Ressource `VIDEO` fichier + externe YouTube/Vimeo | — (suffisant) |
| Documents téléchargeables | Ressource PDF/AUTRE | — (suffisant) |

## 7. Modèle de données proposé pour la suite (à valider, non implémenté)
Aucune table nouvelle n'est indispensable pour les Phases 2, 3 (images), 5, 6, 7, 8 hors deux points :
1. **Migration additive images/métadonnées** : `cours.cheminImageCouverture` (+point de terminaison de
   service authentifié sur le modèle des ressources privées), `chapitre.imageIllustration`,
   `chapitre.dureeMinutesEstimee`, `chapitre.statutChapitre` (recommandé pour refléter le brouillon/publié
   par chapitre si exigé) — toutes gardées par `hasColumn`, défauts sûrs.
2. **Outils typés (Phase 4)** : une table `outil_pedagogique` (rattachement `idChapitre` XOR `idLecon`,
   `typeOutil`, `contenu` JSON validé serveur — cartes pour flashcards, destinataire pour glossaire) +
   table d'interactions `utilisation_outil` (étudiant, outil, résultat complété/score, dates) reliée à la
   progression ; les quiz/exercices restent des défis existants pour éviter une double source de vérité.

La **validation de chapitre** proposée ne requiert aucune table : dérivée côté serveur de la salle du
chapitre (`TERMINEE` lorsque tous ses défis validés sont réussis) — même source que le déblocage actuel.

## 8. Risques et points d'attention
- **Contrainte `TEST_FINAL` codée à 5 salles** : à généraliser avant tout cours réel différent du pilote
  (condition configurable par parcours proposée en Phase 7).
- **Unicité salle↔chapitre et défi↔salle** : « une ou plusieurs activités par chapitre » exigera d'assouplir
  ces uniques (migration structurelle, décision explicite requise) ou de porter les activités multiples
  au niveau de la salle existante (questions du défi unique).
- **Chapitre ajouté en cours de parcours** : déblocage des nouvelles étapes non rattrapé (cf. §3).
- **Images** : servir les images via le disque privé + endpoint authentifié (patron ressources), jamais
  de chemin public ; validation MIME réelle + taille déjà encadrée par la configuration ressources.
- **UI jeu** : le service jeu étudiant contient encore des fallbacks mock (détails de salle) — à brancher
  sur `mon-parcours`/`progression` réels en Phase 8, sans les réintroduire en mode réel.

## 9. Étapes suivantes proposées (sous réserve de validation)
Phase 2 (images de cours) → Phase 3 (édition chapitre complète) → Phase 4 (outils, après validation du
schéma §7.2) → Phase 5 (association salle↔chapitre UI, existante côté données) → Phase 6 (validation de
chapitre dérivée + rattrapage des étapes ajoutées) → Phase 7 (conditions de salle spéciale configurables,
généralisation du « 5 ») → Phase 8 (expérience étudiant unifiée cours→salles→salle finale) → Phase 9
(tests par phase + suite complète maintenue verte, base isolée uniquement).

*Audit terminé. Aucune modification de schéma, de code ou de données effectuée. J'attends votre validation du modèle proposé (§7) avant toute implémentation.*
