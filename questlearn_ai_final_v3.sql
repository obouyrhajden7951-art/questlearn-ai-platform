/* ============================================================================
   QuestLearn AI - Version Finale Hybride (Compatible MySQL 8.0+ & MariaDB 10.2+)
   Objectif : Combiner la propreté structurelle (3NF) de la V1 avec la sécurité
              métier et l'automatisation de la V3.1 pour démarrer le Backend.
   ============================================================================ */

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS `questlearn_ai`;
CREATE DATABASE `questlearn_ai`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `questlearn_ai`;

-- ============================================================================
-- 1. TABLES DE STRUCTURE ET UTILISATEURS
-- ============================================================================

CREATE TABLE `utilisateur` (
  `idUtilisateur` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomUtilisateur` VARCHAR(100) NOT NULL,
  `prenomUtilisateur` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `motDePasse` VARCHAR(255) NOT NULL,
  `role` ENUM('ADMIN','ETUDIANT') NOT NULL,
  `dateCreationUtilisateur` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statutUtilisateur` TINYINT(1) NOT NULL DEFAULT 1,
  `dateChoixPersonnage` DATETIME NULL,
  PRIMARY KEY (`idUtilisateur`),
  UNIQUE KEY `uq_utilisateur_email` (`email`),
  CONSTRAINT `chk_utilisateur_statut_bool` CHECK (`statutUtilisateur` IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cours` (
  `idCours` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateurCreateur` INT UNSIGNED NOT NULL,
  `titreCours` VARCHAR(200) NOT NULL,
  `descriptionCours` TEXT NULL,
  `dateCreationCours` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statutCours` ENUM('BROUILLON','PUBLIE','ARCHIVE') NOT NULL DEFAULT 'BROUILLON',
  PRIMARY KEY (`idCours`),
  KEY `idx_cours_createur` (`idUtilisateurCreateur`),
  CONSTRAINT `fk_cours_createur` FOREIGN KEY (`idUtilisateurCreateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `chapitre` (
  `idChapitre` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idCours` INT UNSIGNED NOT NULL,
  `titreChapitre` VARCHAR(200) NOT NULL,
  `descriptionChapitre` TEXT NULL,
  `ordreChapitre` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`idChapitre`),
  UNIQUE KEY `uq_chapitre_cours_ordre` (`idCours`,`ordreChapitre`),
  KEY `idx_chapitre_cours` (`idCours`),
  CONSTRAINT `fk_chapitre_cours` FOREIGN KEY (`idCours`)
    REFERENCES `cours` (`idCours`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_chapitre_ordre` CHECK (`ordreChapitre` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lecon` (
  `idLecon` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idChapitre` INT UNSIGNED NOT NULL,
  `titreLecon` VARCHAR(200) NOT NULL,
  `contenuLecon` LONGTEXT NULL,
  `ordreLecon` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`idLecon`),
  UNIQUE KEY `uq_lecon_chapitre_ordre` (`idChapitre`,`ordreLecon`),
  KEY `idx_lecon_chapitre` (`idChapitre`),
  CONSTRAINT `fk_lecon_chapitre` FOREIGN KEY (`idChapitre`)
    REFERENCES `chapitre` (`idChapitre`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_lecon_ordre` CHECK (`ordreLecon` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ressource` (
  `idRessource` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idLecon` INT UNSIGNED NOT NULL,
  `titreRessource` VARCHAR(200) NOT NULL,
  `typeRessource` ENUM('PDF','VIDEO','IMAGE','SCHEMA','AUTRE') NOT NULL,
  `cheminFichier` VARCHAR(500) NOT NULL,
  `descriptionRessource` TEXT NULL,
  `dateAjout` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idRessource`),
  KEY `idx_ressource_lecon` (`idLecon`),
  CONSTRAINT `fk_ressource_lecon` FOREIGN KEY (`idLecon`)
    REFERENCES `lecon` (`idLecon`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `objectif_pedagogique` (
  `idObjectif` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idChapitre` INT UNSIGNED NOT NULL,
  `libelle` VARCHAR(250) NOT NULL,
  `descriptionObjectifPedagogique` TEXT NULL,
  PRIMARY KEY (`idObjectif`),
  KEY `idx_objectif_chapitre` (`idChapitre`),
  CONSTRAINT `fk_objectif_chapitre` FOREIGN KEY (`idChapitre`)
    REFERENCES `chapitre` (`idChapitre`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transcription` (
  `idTranscription` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idRessource` INT UNSIGNED NOT NULL,
  `texte` LONGTEXT NOT NULL,
  `langue` VARCHAR(30) NULL,
  `statutTranscription` ENUM('EN_COURS','TERMINEE','ECHEC') NULL DEFAULT 'EN_COURS',
  PRIMARY KEY (`idTranscription`),
  UNIQUE KEY `uq_transcription_ressource` (`idRessource`),
  CONSTRAINT `fk_transcription_ressource` FOREIGN KEY (`idRessource`)
    REFERENCES `ressource` (`idRessource`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. IA & ANALYSE PEDAGOGIQUE
-- ============================================================================

CREATE TABLE `analyse_ia` (
  `idAnalyse` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateurDeclencheur` INT UNSIGNED NOT NULL,
  `idRessource` INT UNSIGNED NOT NULL,
  `dateAnalyse` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statutAnalyseIA` ENUM('EN_COURS','TERMINEE','ECHEC') NOT NULL DEFAULT 'EN_COURS',
  `resultatAnalyse` LONGTEXT NULL,
  `versionModele` VARCHAR(100) NULL,
  PRIMARY KEY (`idAnalyse`),
  KEY `idx_analyse_declencheur` (`idUtilisateurDeclencheur`),
  KEY `idx_analyse_ressource` (`idRessource`),
  CONSTRAINT `fk_analyse_declencheur` FOREIGN KEY (`idUtilisateurDeclencheur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_analyse_ressource` FOREIGN KEY (`idRessource`)
    REFERENCES `ressource` (`idRessource`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notion_pedagogique` (
  `idNotion` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idAnalyse` INT UNSIGNED NOT NULL,
  `nomNotion` VARCHAR(200) NOT NULL,
  `definition` TEXT NULL,
  `difficulteEstimee` ENUM('FACILE','MOYENNE','DIFFICILE') NULL,
  PRIMARY KEY (`idNotion`),
  KEY `idx_notion_analyse` (`idAnalyse`),
  CONSTRAINT `fk_notion_analyse` FOREIGN KEY (`idAnalyse`)
    REFERENCES `analyse_ia` (`idAnalyse`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. PARCOURS, GROUPES & GAMIFICATION (SALLES / PERSONNAGES)
-- ============================================================================

CREATE TABLE `parcours` (
  `idParcours` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idCours` INT UNSIGNED NOT NULL,
  `nomParcours` VARCHAR(200) NOT NULL,
  `descriptionParcours` TEXT NULL,
  `dateCreationParcours` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statutParcours` ENUM('BROUILLON','ACTIF','TERMINE') NOT NULL DEFAULT 'BROUILLON',
  PRIMARY KEY (`idParcours`),
  KEY `idx_parcours_cours` (`idCours`),
  CONSTRAINT `fk_parcours_cours` FOREIGN KEY (`idCours`)
    REFERENCES `cours` (`idCours`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `groupe` (
  `idGroupe` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idCours` INT UNSIGNED NOT NULL,
  `idParcours` INT UNSIGNED NOT NULL,
  `nomGroupe` VARCHAR(100) NOT NULL,
  `descriptionGroupe` TEXT NULL,
  `dateCreationGroupe` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statutGroupe` ENUM('ACTIF','INACTIF') NOT NULL DEFAULT 'ACTIF',
  PRIMARY KEY (`idGroupe`),
  KEY `idx_groupe_cours` (`idCours`),
  KEY `idx_groupe_parcours` (`idParcours`),
  CONSTRAINT `fk_groupe_cours` FOREIGN KEY (`idCours`)
    REFERENCES `cours` (`idCours`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_groupe_parcours` FOREIGN KEY (`idParcours`)
    REFERENCES `parcours` (`idParcours`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `appartenance_groupe` (
  `idAppartenance` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idGroupe` INT UNSIGNED NOT NULL,
  `dateDebutAppartenanceGroupe` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateFinAppartenanceGroupe` DATETIME NULL,
  `statutAppartenanceGroupe` ENUM('ACTIF','TERMINE') NOT NULL DEFAULT 'ACTIF',
  `actif_utilisateur_virtuel` INT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN `statutAppartenanceGroupe` = 'ACTIF' THEN `idUtilisateur` ELSE NULL END
  ) VIRTUAL,
  PRIMARY KEY (`idAppartenance`),
  KEY `idx_appartenance_utilisateur` (`idUtilisateur`),
  KEY `idx_appartenance_groupe` (`idGroupe`),
  UNIQUE KEY `uq_appartenance_etudiant_actif` (`actif_utilisateur_virtuel`),
  CONSTRAINT `fk_appartenance_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_appartenance_groupe` FOREIGN KEY (`idGroupe`)
    REFERENCES `groupe` (`idGroupe`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_appartenance_dates` CHECK (`dateFinAppartenanceGroupe` IS NULL OR `dateFinAppartenanceGroupe` > `dateDebutAppartenanceGroupe`),
  CONSTRAINT `chk_appartenance_statut_fin` CHECK (
    (`statutAppartenanceGroupe` = 'ACTIF' AND `dateFinAppartenanceGroupe` IS NULL)
    OR (`statutAppartenanceGroupe` = 'TERMINE' AND `dateFinAppartenanceGroupe` IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `salle_jeu` (
  `idSalle` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idChapitre` INT UNSIGNED NULL,
  `nomSalle` VARCHAR(150) NOT NULL,
  `descriptionSalleJeu` TEXT NULL,
  `ordreSalleJeu` INT UNSIGNED NOT NULL,
  `typeSalle` ENUM('NIVEAU','TEST_FINAL') NOT NULL DEFAULT 'NIVEAU',
  `cheminImage3d` VARCHAR(500) NULL,
  `cheminScene3d` VARCHAR(500) NULL,
  PRIMARY KEY (`idSalle`),
  UNIQUE KEY `uq_salle_chapitre` (`idChapitre`),
  UNIQUE KEY `uq_salle_scene3d` (`cheminScene3d`),
  CONSTRAINT `fk_salle_chapitre` FOREIGN KEY (`idChapitre`)
    REFERENCES `chapitre` (`idChapitre`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_salle_ordre` CHECK (`ordreSalleJeu` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `etape_parcours` (
  `idEtape` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idParcours` INT UNSIGNED NOT NULL,
  `idSalle` INT UNSIGNED NOT NULL,
  `ordreEtapeParcours` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`idEtape`),
  UNIQUE KEY `uq_etape_parcours_ordre` (`idParcours`,`ordreEtapeParcours`),
  UNIQUE KEY `uq_etape_parcours_salle` (`idParcours`,`idSalle`),
  KEY `idx_etape_parcours` (`idParcours`),
  KEY `idx_etape_salle` (`idSalle`),
  CONSTRAINT `fk_etape_parcours` FOREIGN KEY (`idParcours`)
    REFERENCES `parcours` (`idParcours`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_etape_salle` FOREIGN KEY (`idSalle`)
    REFERENCES `salle_jeu` (`idSalle`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_etape_ordre` CHECK (`ordreEtapeParcours` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `personnage_ia` (
  `idPersonnage` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomPersonnageIA` VARCHAR(100) NOT NULL,
  `typePersonnage` ENUM('MASCULIN','FEMININ') NOT NULL,
  `descriptionPersonnageIA` TEXT NOT NULL,
  `imagePersonnage` VARCHAR(500) NOT NULL,
  `modele3d` VARCHAR(500) NULL,
  `animationIdle` VARCHAR(500) NULL,
  `animationMarche` VARCHAR(500) NULL,
  PRIMARY KEY (`idPersonnage`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `choix_personnage` (
  `idChoix` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idPersonnage` INT UNSIGNED NOT NULL,
  `dateChoix` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idChoix`),
  UNIQUE KEY `uq_choix_utilisateur` (`idUtilisateur`),
  KEY `idx_choix_personnage` (`idPersonnage`),
  CONSTRAINT `fk_choix_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_choix_personnage` FOREIGN KEY (`idPersonnage`)
    REFERENCES `personnage_ia` (`idPersonnage`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. DEFIS, QUESTIONS, INDICES & TENTATIVES
-- ============================================================================

CREATE TABLE `defi` (
  `idDefi` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idSalle` INT UNSIGNED NOT NULL,
  `idUtilisateurValidateur` INT UNSIGNED NULL,
  `idAnalyse` INT UNSIGNED NULL,
  `titreDefi` VARCHAR(200) NOT NULL,
  `consigne` TEXT NOT NULL,
  `typeDefi` ENUM('QCM','ASSOCIATION','VIDEO_INTERACTIVE','GLISSER_DEPOSER','DEBUG','ENIGME','AUTRE') NOT NULL,
  `contenuConfiguration` LONGTEXT NOT NULL,
  `scoreMinimum` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `statutValidation` ENUM('A_VALIDER','VALIDE','REFUSE') NOT NULL DEFAULT 'A_VALIDER',
  `dateGeneration` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateValidation` DATETIME NULL,
  PRIMARY KEY (`idDefi`),
  UNIQUE KEY `uq_defi_salle` (`idSalle`),
  KEY `idx_defi_validateur` (`idUtilisateurValidateur`),
  KEY `idx_defi_analyse` (`idAnalyse`),
  CONSTRAINT `fk_defi_salle` FOREIGN KEY (`idSalle`)
    REFERENCES `salle_jeu` (`idSalle`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_defi_validateur` FOREIGN KEY (`idUtilisateurValidateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_defi_analyse` FOREIGN KEY (`idAnalyse`)
    REFERENCES `analyse_ia` (`idAnalyse`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_defi_score_min` CHECK (`scoreMinimum` >= 0 AND `scoreMinimum` <= 10),
  CONSTRAINT `chk_defi_json` CHECK (JSON_VALID(`contenuConfiguration`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `question_defi` (
  `idQuestion` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idDefi` INT UNSIGNED NOT NULL,
  `enonceQuestionDefi` TEXT NOT NULL,
  `typeQuestionDefi` ENUM('QCM','TEXTE','ASSOCIATION','AUTRE') NOT NULL,
  `baremeQuestionDefi` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
  `ordreQuestionDefi` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`idQuestion`),
  UNIQUE KEY `uq_question_defi_ordre` (`idDefi`,`ordreQuestionDefi`),
  CONSTRAINT `fk_question_defi` FOREIGN KEY (`idDefi`)
    REFERENCES `defi` (`idDefi`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_question_bareme` CHECK (`baremeQuestionDefi` > 0),
  CONSTRAINT `chk_question_ordre` CHECK (`ordreQuestionDefi` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `option_reponse` (
  `idOption` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idQuestion` INT UNSIGNED NOT NULL,
  `texteOptionReponse` TEXT NOT NULL,
  `estCorrecteOptionReponse` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`idOption`),
  KEY `idx_option_question` (`idQuestion`),
  CONSTRAINT `fk_option_question` FOREIGN KEY (`idQuestion`)
    REFERENCES `question_defi` (`idQuestion`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_option_correcte_bool` CHECK (`estCorrecteOptionReponse` IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `indice` (
  `idIndice` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idDefi` INT UNSIGNED NOT NULL,
  `contenuIndice` TEXT NOT NULL,
  `ordreIndice` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`idIndice`),
  UNIQUE KEY `uq_indice_defi_ordre` (`idDefi`,`ordreIndice`),
  CONSTRAINT `fk_indice_defi` FOREIGN KEY (`idDefi`)
    REFERENCES `defi` (`idDefi`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_indice_ordre` CHECK (`ordreIndice` IN (1,2,3))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tentative` (
  `idTentative` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idDefi` INT UNSIGNED NOT NULL,
  `dateDebutTentative` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateFinTentative` DATETIME NULL,
  `pointsTotal` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `nbEssais` INT UNSIGNED NOT NULL DEFAULT 0,
  `scoreTentative` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `statutTentative` ENUM('EN_COURS','REUSSIE','ECHOUEE') NOT NULL DEFAULT 'EN_COURS',
  `en_cours_user_virtuel` INT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN `statutTentative` = 'EN_COURS' THEN `idUtilisateur` ELSE NULL END
  ) VIRTUAL,
  `en_cours_defi_virtuel` INT UNSIGNED GENERATED ALWAYS AS (
    CASE WHEN `statutTentative` = 'EN_COURS' THEN `idDefi` ELSE NULL END
  ) VIRTUAL,
  PRIMARY KEY (`idTentative`),
  KEY `idx_tentative_utilisateur` (`idUtilisateur`),
  KEY `idx_tentative_defi` (`idDefi`),
  UNIQUE KEY `uq_tentative_en_cours` (`en_cours_user_virtuel`, `en_cours_defi_virtuel`),
  CONSTRAINT `fk_tentative_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_tentative_defi` FOREIGN KEY (`idDefi`)
    REFERENCES `defi` (`idDefi`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_tentative_dates` CHECK (`dateFinTentative` IS NULL OR `dateFinTentative` >= `dateDebutTentative`),
  CONSTRAINT `chk_tentative_points` CHECK (`pointsTotal` >= 0),
  CONSTRAINT `chk_tentative_score` CHECK (`scoreTentative` >= 0 AND `scoreTentative` <= 10),
  CONSTRAINT `chk_tentative_statut_fin` CHECK (
    (`statutTentative` = 'EN_COURS' AND `dateFinTentative` IS NULL)
    OR (`statutTentative` IN ('REUSSIE','ECHOUEE') AND `dateFinTentative` IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reponse_etudiant` (
  `idReponse` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idTentative` INT UNSIGNED NOT NULL,
  `idQuestion` INT UNSIGNED NOT NULL,
  `idOption` INT UNSIGNED NULL,
  `contenuReponseEtudiant` LONGTEXT NOT NULL,
  `estCorrecteReponseEtudiant` TINYINT(1) NOT NULL DEFAULT 0,
  `numeroEssai` TINYINT UNSIGNED NOT NULL,
  `pointsObtenus` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `dateReponse` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idReponse`),
  KEY `idx_reponse_tentative` (`idTentative`),
  KEY `idx_reponse_question` (`idQuestion`),
  KEY `idx_reponse_option` (`idOption`),
  CONSTRAINT `fk_reponse_tentative` FOREIGN KEY (`idTentative`)
    REFERENCES `tentative` (`idTentative`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_reponse_question` FOREIGN KEY (`idQuestion`)
    REFERENCES `question_defi` (`idQuestion`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_reponse_option` FOREIGN KEY (`idOption`)
    REFERENCES `option_reponse` (`idOption`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_reponse_correcte_bool` CHECK (`estCorrecteReponseEtudiant` IN (0,1)),
  CONSTRAINT `chk_reponse_numero_essai` CHECK (`numeroEssai` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `utilisation_indice` (
  `idUtilisation` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idIndice` INT UNSIGNED NOT NULL,
  `idTentative` INT UNSIGNED NOT NULL,
  `dateUtilisation` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idUtilisation`),
  UNIQUE KEY `uq_utilisation_unique` (`idUtilisateur`,`idIndice`,`idTentative`),
  KEY `idx_utilisation_indice` (`idIndice`),
  KEY `idx_utilisation_tentative` (`idTentative`),
  CONSTRAINT `fk_utilisation_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_utilisation_indice` FOREIGN KEY (`idIndice`)
    REFERENCES `indice` (`idIndice`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_utilisation_tentative` FOREIGN KEY (`idTentative`)
    REFERENCES `tentative` (`idTentative`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. PROGRESSION, ETOILES, NOTIFICATIONS & DECISIONS ADMIN
-- ============================================================================

CREATE TABLE `progression_etudiant` (
  `idProgression` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idSalle` INT UNSIGNED NOT NULL,
  `statutProgressionEtudiant` ENUM('VERROUILLEE','DEBLOQUEE','EN_COURS','TERMINEE') NOT NULL DEFAULT 'VERROUILLEE',
  `dateDeblocage` DATETIME NULL,
  `dateCompletion` DATETIME NULL,
  `sourceDeblocage` ENUM('AUTOMATIQUE','ADMINISTRATEUR') NOT NULL DEFAULT 'AUTOMATIQUE',
  PRIMARY KEY (`idProgression`),
  UNIQUE KEY `uq_progression_utilisateur_salle` (`idUtilisateur`,`idSalle`),
  KEY `idx_progression_salle` (`idSalle`),
  CONSTRAINT `fk_progression_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_progression_salle` FOREIGN KEY (`idSalle`)
    REFERENCES `salle_jeu` (`idSalle`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_progression_dates_statut` CHECK (
    (`statutProgressionEtudiant` = 'VERROUILLEE' AND `dateDeblocage` IS NULL AND `dateCompletion` IS NULL)
    OR (`statutProgressionEtudiant` IN ('DEBLOQUEE','EN_COURS') AND `dateDeblocage` IS NOT NULL AND `dateCompletion` IS NULL)
    OR (`statutProgressionEtudiant` = 'TERMINEE' AND `dateDeblocage` IS NOT NULL AND `dateCompletion` IS NOT NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `transaction_etoile` (
  `idTransaction` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idTentative` INT UNSIGNED NULL,
  `nombre` INT UNSIGNED NOT NULL,
  `typeTransaction` ENUM('GAIN','PERTE') NOT NULL,
  `motif` VARCHAR(250) NOT NULL,
  `dateTransaction` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idTransaction`),
  KEY `idx_transaction_utilisateur` (`idUtilisateur`),
  KEY `idx_transaction_tentative` (`idTentative`),
  CONSTRAINT `fk_transaction_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_transaction_tentative` FOREIGN KEY (`idTentative`)
    REFERENCES `tentative` (`idTentative`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_transaction_nombre` CHECK (`nombre` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notification_admin` (
  `idNotification` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateurEtudiant` INT UNSIGNED NOT NULL,
  `idDefi` INT UNSIGNED NOT NULL,
  `idUtilisateurAdminDestinataire` INT UNSIGNED NULL,
  `message` TEXT NOT NULL,
  `dateCreationNotificationAdmin` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statutNotificationAdmin` ENUM('NON_LUE','LUE','TRAITEE') NOT NULL DEFAULT 'NON_LUE',
  PRIMARY KEY (`idNotification`),
  KEY `idx_notification_etudiant` (`idUtilisateurEtudiant`),
  KEY `idx_notification_defi` (`idDefi`),
  KEY `idx_notification_admin` (`idUtilisateurAdminDestinataire`),
  CONSTRAINT `fk_notification_etudiant` FOREIGN KEY (`idUtilisateurEtudiant`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_notification_defi` FOREIGN KEY (`idDefi`)
    REFERENCES `defi` (`idDefi`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_notification_admin` FOREIGN KEY (`idUtilisateurAdminDestinataire`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `decision_admin` (
  `idDecision` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idNotification` INT UNSIGNED NOT NULL,
  `idUtilisateurAdmin` INT UNSIGNED NOT NULL,
  `idUtilisateurEtudiant` INT UNSIGNED NOT NULL,
  `idSalle` INT UNSIGNED NOT NULL,
  `typeDecision` ENUM('NOUVELLE_TENTATIVE','DEBLOCAGE') NOT NULL,
  `justification` TEXT NOT NULL,
  `dateDecision` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idDecision`),
  UNIQUE KEY `uq_decision_notification` (`idNotification`),
  KEY `idx_decision_admin` (`idUtilisateurAdmin`),
  KEY `idx_decision_etudiant` (`idUtilisateurEtudiant`),
  KEY `idx_decision_salle` (`idSalle`),
  CONSTRAINT `fk_decision_notification` FOREIGN KEY (`idNotification`)
    REFERENCES `notification_admin` (`idNotification`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_decision_admin` FOREIGN KEY (`idUtilisateurAdmin`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_decision_etudiant` FOREIGN KEY (`idUtilisateurEtudiant`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_decision_salle` FOREIGN KEY (`idSalle`)
    REFERENCES `salle_jeu` (`idSalle`) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. CHATBOT, SUIVI DES DIFFICULTES & TESTS DE POSITIONNEMENT
-- ============================================================================

CREATE TABLE `conversation_ia` (
  `idConversation` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idChapitre` INT UNSIGNED NULL,
  `idPersonnage` INT UNSIGNED NULL,
  `typeConversation` ENUM('CHATBOT_COURS','COMPAGNON_JEU') NOT NULL,
  `dateDebutConversationIA` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateFinConversationIA` DATETIME NULL,
  PRIMARY KEY (`idConversation`),
  KEY `idx_conversation_utilisateur` (`idUtilisateur`),
  KEY `idx_conversation_chapitre` (`idChapitre`),
  KEY `idx_conversation_personnage` (`idPersonnage`),
  CONSTRAINT `fk_conversation_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_conversation_chapitre` FOREIGN KEY (`idChapitre`)
    REFERENCES `chapitre` (`idChapitre`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `fk_conversation_personnage` FOREIGN KEY (`idPersonnage`)
    REFERENCES `personnage_ia` (`idPersonnage`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_conversation_dates` CHECK (`dateFinConversationIA` IS NULL OR `dateFinConversationIA` >= `dateDebutConversationIA`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `message_ia` (
  `idMessage` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idConversation` INT UNSIGNED NOT NULL,
  `roleMessage` ENUM('ETUDIANT','IA') NOT NULL,
  `contenuMessageIA` LONGTEXT NOT NULL,
  `dateEnvoi` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idMessage`),
  KEY `idx_message_conversation` (`idConversation`),
  CONSTRAINT `fk_message_conversation` FOREIGN KEY (`idConversation`)
    REFERENCES `conversation_ia` (`idConversation`) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `difficulte_etudiant` (
  `idDifficulte` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idNotion` INT UNSIGNED NOT NULL,
  `descriptionDifficulteEtudiant` TEXT NOT NULL,
  `niveauDifficulte` ENUM('FAIBLE','MOYEN','ELEVE') NOT NULL,
  `nombreOccurrences` INT UNSIGNED NOT NULL DEFAULT 1,
  `datePremiereDetection` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `dateDerniereDetection` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statutDifficulteEtudiant` ENUM('A_TRAITER','EN_COURS','SURMONTEE') NOT NULL DEFAULT 'A_TRAITER',
  PRIMARY KEY (`idDifficulte`),
  UNIQUE KEY `uq_difficulte_utilisateur_notion` (`idUtilisateur`,`idNotion`),
  KEY `idx_difficulte_notion` (`idNotion`),
  CONSTRAINT `fk_difficulte_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_difficulte_notion` FOREIGN KEY (`idNotion`)
    REFERENCES `notion_pedagogique` (`idNotion`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_difficulte_occurrences` CHECK (`nombreOccurrences` >= 1),
  CONSTRAINT `chk_difficulte_dates` CHECK (`dateDerniereDetection` >= `datePremiereDetection`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `maitrise_notion` (
  `idMaitrise` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idNotion` INT UNSIGNED NOT NULL,
  `niveauMaitrise` ENUM('NON_ACQUISE','EN_COURS','ACQUISE') NOT NULL,
  `scoreMoyen` DECIMAL(5,2) NOT NULL,
  `dateMiseAJour` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`idMaitrise`),
  UNIQUE KEY `uq_maitrise_utilisateur_notion` (`idUtilisateur`,`idNotion`),
  KEY `idx_maitrise_notion` (`idNotion`),
  CONSTRAINT `fk_maitrise_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_maitrise_notion` FOREIGN KEY (`idNotion`)
    REFERENCES `notion_pedagogique` (`idNotion`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_maitrise_score` CHECK (`scoreMoyen` >= 0 AND `scoreMoyen` <= 10)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `test_positionnement` (
  `idTest` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idGroupe` INT UNSIGNED NOT NULL,
  `idCours` INT UNSIGNED NOT NULL,
  `titreTestPositionnement` VARCHAR(200) NOT NULL,
  `descriptionTestPositionnement` TEXT NULL,
  `dureeMinutes` INT UNSIGNED NOT NULL,
  `dateCreationTestPositionnement` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idTest`),
  KEY `idx_test_groupe` (`idGroupe`),
  KEY `idx_test_cours` (`idCours`),
  CONSTRAINT `fk_test_groupe` FOREIGN KEY (`idGroupe`)
    REFERENCES `groupe` (`idGroupe`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_test_cours` FOREIGN KEY (`idCours`)
    REFERENCES `cours` (`idCours`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_test_duree` CHECK (`dureeMinutes` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `question_test` (
  `idQuestionTest` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idTest` INT UNSIGNED NOT NULL,
  `enonceQuestionTest` TEXT NOT NULL,
  `typeQuestionTest` ENUM('QCM','TEXTE','AUTRE') NOT NULL,
  `baremeQuestionTest` DECIMAL(5,2) NOT NULL,
  PRIMARY KEY (`idQuestionTest`),
  KEY `idx_question_test_test` (`idTest`),
  CONSTRAINT `fk_question_test_test` FOREIGN KEY (`idTest`)
    REFERENCES `test_positionnement` (`idTest`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_question_test_bareme` CHECK (`baremeQuestionTest` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `option_test` (
  `idOptionTest` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idQuestionTest` INT UNSIGNED NOT NULL,
  `texteOptionTest` TEXT NOT NULL,
  `estCorrecteOptionTest` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`idOptionTest`),
  KEY `idx_option_test_question` (`idQuestionTest`),
  CONSTRAINT `fk_option_test_question` FOREIGN KEY (`idQuestionTest`)
    REFERENCES `question_test` (`idQuestionTest`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `chk_option_test_correcte_bool` CHECK (`estCorrecteOptionTest` IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `resultat_positionnement` (
  `idResultat` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUtilisateur` INT UNSIGNED NOT NULL,
  `idTest` INT UNSIGNED NOT NULL,
  `scoreResultatPositionnement` DECIMAL(5,2) NOT NULL,
  `niveauEstime` ENUM('DEBUTANT','INTERMEDIAIRE','AVANCE') NOT NULL,
  `datePassage` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`idResultat`),
  UNIQUE KEY `uq_resultat_utilisateur_test` (`idUtilisateur`,`idTest`),
  KEY `idx_resultat_test` (`idTest`),
  CONSTRAINT `fk_resultat_utilisateur` FOREIGN KEY (`idUtilisateur`)
    REFERENCES `utilisateur` (`idUtilisateur`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_resultat_test` FOREIGN KEY (`idTest`)
    REFERENCES `test_positionnement` (`idTest`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `chk_resultat_score` CHECK (`scoreResultatPositionnement` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reponse_test` (
  `idReponseTest` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idResultat` INT UNSIGNED NOT NULL,
  `idQuestionTest` INT UNSIGNED NOT NULL,
  `idOptionTest` INT UNSIGNED NULL,
  `contenuReponseTest` TEXT NULL,
  `estCorrecteReponseTest` TINYINT(1) NULL,
  PRIMARY KEY (`idReponseTest`),
  KEY `idx_reponse_test_resultat` (`idResultat`),
  KEY `idx_reponse_test_question` (`idQuestionTest`),
  KEY `idx_reponse_test_option` (`idOptionTest`),
  CONSTRAINT `fk_reponse_test_resultat` FOREIGN KEY (`idResultat`)
    REFERENCES `resultat_positionnement` (`idResultat`) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_reponse_test_question` FOREIGN KEY (`idQuestionTest`)
    REFERENCES `question_test` (`idQuestionTest`) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_reponse_test_option` FOREIGN KEY (`idOptionTest`)
    REFERENCES `option_test` (`idOptionTest`) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT `chk_reponse_test_correcte_bool` CHECK (`estCorrecteReponseTest` IS NULL OR `estCorrecteReponseTest` IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 7. VUES METIER (ISSUES DE V3.1 - RG-111)
-- ============================================================================

CREATE OR REPLACE VIEW `v_solde_etoiles_etudiant` AS
SELECT 
    u.idUtilisateur,
    u.nomUtilisateur,
    u.prenomUtilisateur,
    COALESCE(SUM(
        CASE 
            WHEN t.typeTransaction = 'GAIN' THEN t.nombre
            WHEN t.typeTransaction = 'PERTE' THEN -t.nombre
            ELSE 0
        END
    ), 0) AS soldeEtoilesActuel
FROM utilisateur u
LEFT JOIN transaction_etoile t ON u.idUtilisateur = t.idUtilisateur
WHERE u.role = 'ETUDIANT'
GROUP BY u.idUtilisateur, u.nomUtilisateur, u.prenomUtilisateur;

-- ============================================================================
-- 8. TRIGGERS DE SECURITE & COHERENCE METIER (ISSUS DE V3.1)
-- ============================================================================

DELIMITER //

-- Cohérence salle_jeu (remplace chk_salle_type_chapitre incompatible avec ON DELETE SET NULL)
CREATE TRIGGER `trg_before_insert_salle_jeu`
BEFORE INSERT ON `salle_jeu`
FOR EACH ROW
BEGIN
    IF NOT (
        (NEW.typeSalle = 'NIVEAU' AND NEW.idChapitre IS NOT NULL)
        OR (NEW.typeSalle = 'TEST_FINAL' AND NEW.idChapitre IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Une salle NIVEAU doit avoir un chapitre, et TEST_FINAL aucun chapitre';
    END IF;
END //

CREATE TRIGGER `trg_before_update_salle_jeu`
BEFORE UPDATE ON `salle_jeu`
FOR EACH ROW
BEGIN
    IF NOT (
        (NEW.typeSalle = 'NIVEAU' AND NEW.idChapitre IS NOT NULL)
        OR (NEW.typeSalle = 'TEST_FINAL' AND NEW.idChapitre IS NULL)
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Une salle NIVEAU doit avoir un chapitre, et TEST_FINAL aucun chapitre';
    END IF;
END //

-- Cohérence conversation_ia (remplace chk_conversation_type_refs incompatible avec ON DELETE SET NULL)
CREATE TRIGGER `trg_before_insert_conversation_ia`
BEFORE INSERT ON `conversation_ia`
FOR EACH ROW
BEGIN
    IF NOT (
        (NEW.typeConversation = 'CHATBOT_COURS' AND NEW.idChapitre IS NOT NULL AND NEW.idPersonnage IS NULL)
        OR (NEW.typeConversation = 'COMPAGNON_JEU' AND NEW.idChapitre IS NULL AND NEW.idPersonnage IS NOT NULL)
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Incoherence conversation_ia : CHATBOT_COURS exige idChapitre, COMPAGNON_JEU exige idPersonnage';
    END IF;
END //

CREATE TRIGGER `trg_before_update_conversation_ia`
BEFORE UPDATE ON `conversation_ia`
FOR EACH ROW
BEGIN
    IF NOT (
        (NEW.typeConversation = 'CHATBOT_COURS' AND NEW.idChapitre IS NOT NULL AND NEW.idPersonnage IS NULL)
        OR (NEW.typeConversation = 'COMPAGNON_JEU' AND NEW.idChapitre IS NULL AND NEW.idPersonnage IS NOT NULL)
    ) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Incoherence conversation_ia : CHATBOT_COURS exige idChapitre, COMPAGNON_JEU exige idPersonnage';
    END IF;
END //

-- RG-106 : Attribution automatique de 5 étoiles à la création d'un étudiant
CREATE TRIGGER `trg_after_insert_utilisateur_etoiles`
AFTER INSERT ON `utilisateur`
FOR EACH ROW
BEGIN
    IF NEW.role = 'ETUDIANT' THEN
        INSERT INTO `transaction_etoile` (`idUtilisateur`, `idTentative`, `nombre`, `typeTransaction`, `motif`, `dateTransaction`)
        VALUES (NEW.idUtilisateur, NULL, 5, 'GAIN', 'Étoiles initiales à la création du compte (RG-106)', NOW());
    END IF;
END //

-- RG-112 : Empêcher le solde d'étoiles de devenir négatif
CREATE TRIGGER `trg_before_insert_transaction_etoile`
BEFORE INSERT ON `transaction_etoile`
FOR EACH ROW
BEGIN
    DECLARE v_solde INT DEFAULT 0;
    IF NEW.typeTransaction = 'PERTE' THEN
        SELECT COALESCE(SUM(CASE WHEN typeTransaction = 'GAIN' THEN nombre ELSE -nombre END), 0)
        INTO v_solde
        FROM transaction_etoile
        WHERE idUtilisateur = NEW.idUtilisateur;

        IF (v_solde - NEW.nombre) < 0 THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solde d etoiles insuffisant : le solde ne peut jamais descendre en dessous de 0 (RG-112)';
        END IF;
    END IF;
END //

-- RG-10 : Vérifier que le parcours d'un groupe appartient bien au même cours
CREATE TRIGGER `trg_before_insert_groupe_coherence`
BEFORE INSERT ON `groupe`
FOR EACH ROW
BEGIN
    DECLARE v_cours_parcours INT UNSIGNED;
    SELECT idCours INTO v_cours_parcours FROM parcours WHERE idParcours = NEW.idParcours;
    IF v_cours_parcours IS NULL OR v_cours_parcours <> NEW.idCours THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Incoherence (RG-10) : le parcours selectionne n appartient pas au cours du groupe';
    END IF;
END //

-- RG-59 : Interdire la modification du choix de personnage une fois effectué
CREATE TRIGGER `trg_before_update_choix_personnage`
BEFORE UPDATE ON `choix_personnage`
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Action interdite (RG-59) : le choix du personnage IA est definitif';
END //

-- Anti-triche QCM Test : Correction forcée côté serveur
CREATE TRIGGER `trg_before_insert_reponse_test`
BEFORE INSERT ON `reponse_test`
FOR EACH ROW
BEGIN
    DECLARE v_est_correcte TINYINT(1);
    IF NEW.idOptionTest IS NOT NULL THEN
        SELECT estCorrecteOptionTest INTO v_est_correcte
        FROM option_test
        WHERE idOptionTest = NEW.idOptionTest AND idQuestionTest = NEW.idQuestionTest;
        
        IF v_est_correcte IS NULL THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Option invalide pour cette question de test';
        END IF;
        SET NEW.estCorrecteReponseTest = v_est_correcte;
    END IF;
END //

-- Anti-triche QCM Défi : Correction forcée côté serveur
CREATE TRIGGER `trg_before_insert_reponse_etudiant`
BEFORE INSERT ON `reponse_etudiant`
FOR EACH ROW
BEGIN
    DECLARE v_est_correcte TINYINT(1);
    IF NEW.idOption IS NOT NULL THEN
        SELECT estCorrecteOptionReponse INTO v_est_correcte
        FROM option_reponse
        WHERE idOption = NEW.idOption AND idQuestion = NEW.idQuestion;
        
        IF v_est_correcte IS NULL THEN
            SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Option invalide pour cette question de defi';
        END IF;
        SET NEW.estCorrecteReponseEtudiant = v_est_correcte;
    END IF;
END //

-- RG-114 & RG-131 : Automatisation après clôture d'une tentative (Déblocage suivant ou Alerte Admin après 3 échecs)
CREATE TRIGGER `trg_after_update_tentative_cloture`
AFTER UPDATE ON `tentative`
FOR EACH ROW
BEGIN
    DECLARE v_id_salle INT UNSIGNED;
    DECLARE v_ordre_etape INT UNSIGNED;
    DECLARE v_id_parcours INT UNSIGNED;
    DECLARE v_id_salle_suivante INT UNSIGNED;
    DECLARE v_nb_echecs INT UNSIGNED;

    IF OLD.statutTentative = 'EN_COURS' AND NEW.statutTentative IN ('REUSSIE', 'ECHOUEE') THEN
        SELECT idSalle INTO v_id_salle FROM defi WHERE idDefi = NEW.idDefi;

        IF NEW.statutTentative = 'REUSSIE' THEN
            -- Marquer la salle actuelle comme TERMINEE
            UPDATE progression_etudiant
            SET statutProgressionEtudiant = 'TERMINEE',
                dateCompletion = NOW()
            WHERE idUtilisateur = NEW.idUtilisateur AND idSalle = v_id_salle;

            -- Débloquer l'étape suivante du parcours de l'étudiant (RG-131, RG-132)
            SELECT g.idParcours INTO v_id_parcours
            FROM appartenance_groupe ag
            JOIN groupe g ON ag.idGroupe = g.idGroupe
            WHERE ag.idUtilisateur = NEW.idUtilisateur AND ag.statutAppartenanceGroupe = 'ACTIF'
            LIMIT 1;

            IF v_id_parcours IS NOT NULL THEN
                SELECT ordreEtapeParcours INTO v_ordre_etape
                FROM etape_parcours
                WHERE idParcours = v_id_parcours AND idSalle = v_id_salle;

                SELECT idSalle INTO v_id_salle_suivante
                FROM etape_parcours
                WHERE idParcours = v_id_parcours AND ordreEtapeParcours = v_ordre_etape + 1;

                IF v_id_salle_suivante IS NOT NULL THEN
                    UPDATE progression_etudiant
                    SET statutProgressionEtudiant = 'DEBLOQUEE',
                        dateDeblocage = NOW(),
                        sourceDeblocage = 'AUTOMATIQUE'
                    WHERE idUtilisateur = NEW.idUtilisateur 
                      AND idSalle = v_id_salle_suivante
                      AND statutProgressionEtudiant = 'VERROUILLEE';
                END IF;
            END IF;

        ELSEIF NEW.statutTentative = 'ECHOUEE' THEN
            -- Vérifier si l'étudiant a atteint 3 échecs sur ce défi (RG-114)
            SELECT COUNT(*) INTO v_nb_echecs
            FROM tentative
            WHERE idUtilisateur = NEW.idUtilisateur AND idDefi = NEW.idDefi AND statutTentative = 'ECHOUEE';

            IF v_nb_echecs >= 3 THEN
                INSERT INTO notification_admin (`idUtilisateurEtudiant`, `idDefi`, `message`, `statutNotificationAdmin`)
                VALUES (NEW.idUtilisateur, NEW.idDefi, CONCAT('Alerte : 3 echecs atteints sur le defi #', NEW.idDefi), 'NON_LUE');
            END IF;
        END IF;
    END IF;
END //

-- ============================================================================
-- 9. PROCEDURES STOCKEES POUR LE BACKEND (API READY)
-- ============================================================================

-- Initialiser la progression d'un étudiant sur toutes les salles d'un parcours (RG-130)
CREATE PROCEDURE `sp_initialiser_progression_parcours`(
    IN p_idUtilisateur INT UNSIGNED,
    IN p_idParcours INT UNSIGNED
)
BEGIN
    INSERT IGNORE INTO progression_etudiant (`idUtilisateur`, `idSalle`, `statutProgressionEtudiant`, `dateDeblocage`, `sourceDeblocage`)
    SELECT 
        p_idUtilisateur,
        ep.idSalle,
        IF(ep.ordreEtapeParcours = 1, 'DEBLOQUEE', 'VERROUILLEE'),
        IF(ep.ordreEtapeParcours = 1, NOW(), NULL),
        'AUTOMATIQUE'
    FROM etape_parcours ep
    WHERE ep.idParcours = p_idParcours
    ORDER BY ep.ordreEtapeParcours ASC;
END //

-- Utiliser un indice en toute sécurité (vérifie appartenance, solde et débit)
CREATE PROCEDURE `sp_utiliser_indice`(
    IN p_idUtilisateur INT UNSIGNED,
    IN p_idTentative INT UNSIGNED,
    IN p_idIndice INT UNSIGNED
)
BEGIN
    DECLARE v_owner INT UNSIGNED;
    DECLARE v_defi_tentative INT UNSIGNED;
    DECLARE v_defi_indice INT UNSIGNED;

    SELECT idUtilisateur, idDefi INTO v_owner, v_defi_tentative
    FROM tentative WHERE idTentative = p_idTentative AND statutTentative = 'EN_COURS';

    IF v_owner IS NULL OR v_owner <> p_idUtilisateur THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tentative invalide ou n appartenant pas a cet etudiant';
    END IF;

    SELECT idDefi INTO v_defi_indice FROM indice WHERE idIndice = p_idIndice;
    IF v_defi_indice IS NULL OR v_defi_indice <> v_defi_tentative THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cet indice ne correspond pas au defi de la tentative';
    END IF;

    -- Le trigger trg_before_insert_transaction_etoile bloquera si solde < 1
    INSERT INTO transaction_etoile (`idUtilisateur`, `idTentative`, `nombre`, `typeTransaction`, `motif`)
    VALUES (p_idUtilisateur, p_idTentative, 1, 'PERTE', CONCAT('Utilisation indice #', p_idIndice));

    INSERT INTO utilisation_indice (`idUtilisateur`, `idIndice`, `idTentative`)
    VALUES (p_idUtilisateur, p_idIndice, p_idTentative);
END //

-- Validation d'un défi réservée aux ADMIN (RG-66, RG-67)
CREATE PROCEDURE `sp_valider_defi`(
    IN p_idAdmin INT UNSIGNED,
    IN p_idDefi INT UNSIGNED,
    IN p_statut ENUM('VALIDE', 'REFUSE')
)
BEGIN
    DECLARE v_role VARCHAR(20);
    SELECT role INTO v_role FROM utilisateur WHERE idUtilisateur = p_idAdmin;

    IF v_role IS NULL OR v_role <> 'ADMIN' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seul un ADMIN peut valider ou refuser un defi';
    END IF;

    UPDATE defi
    SET statutValidation = p_statut,
        idUtilisateurValidateur = p_idAdmin,
        dateValidation = NOW()
    WHERE idDefi = p_idDefi;
END //

DELIMITER ;
SET FOREIGN_KEY_CHECKS = 1;
