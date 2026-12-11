/**
 * MOCK COURSE SERVICE — QuestLearn AI
 * Phase 6 — Données simulées réalistes et cohérentes
 *
 * ⚠️ DONNÉES DE DÉMONSTRATION UNIQUEMENT
 * Ce service sera remplacé par des appels API réels vers le backend PHP/Laravel.
 */

import type {
  CourseExtended,
  ChapterExtended,
  LessonExtended,
  ResourceExtended,
  CourseFormData,
  ChapterFormData,
  LessonFormData,
  CourseStatus,
} from '../types/courses.types'

// ─── Données complètes et cohérentes ──────────────────────────────────────────

let nextCourseId = 100
let nextChapterId = 600
let nextLessonId = 1500
let nextResourceId = 3000

const MOCK_RESOURCES: ResourceExtended[] = [
  { idRessource: 2001, idLecon: 1001, titreRessource: 'Architecture Von Neumann — Schéma.pdf', typeRessource: 'PDF', cheminFichier: '/mock/archi-von-neumann.pdf', descriptionRessource: 'Schéma détaillé de l\'architecture Von Neumann', tailleFichier: '2.4 Mo', dateAjout: '2026-09-15', coursAssocie: 'Architecture des ordinateurs', leconAssociee: 'L\'architecture Von Neumann' },
  { idRessource: 2002, idLecon: 1001, titreRessource: 'Vidéo — Histoire de l\'informatique', typeRessource: 'VIDEO', cheminFichier: '/mock/histoire-info.mp4', descriptionRessource: 'Vidéo de 12 minutes retraçant les grandes étapes', tailleFichier: '45.2 Mo', dateAjout: '2026-09-16', coursAssocie: 'Architecture des ordinateurs', leconAssociee: 'L\'architecture Von Neumann' },
  { idRessource: 2003, idLecon: 1003, titreRessource: 'Composants matériels — Infographie', typeRessource: 'IMAGE', cheminFichier: '/mock/composants.png', descriptionRessource: 'Infographie des principaux composants', tailleFichier: '1.8 Mo', dateAjout: '2026-09-20', coursAssocie: 'Architecture des ordinateurs', leconAssociee: 'Le processeur (CPU)' },
  { idRessource: 2004, idLecon: 1005, titreRessource: 'Exercice — Pipeline d\'instructions', typeRessource: 'PDF', cheminFichier: '/mock/exercice-pipeline.pdf', descriptionRessource: 'Exercice pratique sur le pipeline d\'instructions', tailleFichier: '890 Ko', dateAjout: '2026-09-25', coursAssocie: 'Architecture des ordinateurs', leconAssociee: 'Le pipeline d\'instructions' },
  { idRessource: 2005, idLecon: 1007, titreRessource: 'Schéma hiérarchie mémoire', typeRessource: 'SCHEMA', cheminFichier: '/mock/hierarchie-memoire.png', descriptionRessource: 'Pyramide de la hiérarchie mémoire', tailleFichier: '520 Ko', dateAjout: '2026-10-02', coursAssocie: 'Architecture des ordinateurs', leconAssociee: 'Hiérarchie des mémoires' },
  { idRessource: 2006, idCours: 2, titreRessource: 'Guide OWASP Top 10 (2026)', typeRessource: 'PDF', cheminFichier: '/mock/owasp-top10.pdf', descriptionRessource: 'Document de référence OWASP Top 10', tailleFichier: '4.1 Mo', dateAjout: '2026-10-10', coursAssocie: 'Sécurité Applicative & Failles OWASP' },
  { idRessource: 2007, idLecon: 1013, titreRessource: 'Démonstration Injection SQL', typeRessource: 'VIDEO', cheminFichier: '/mock/demo-sqli.mp4', descriptionRessource: 'Vidéo de démonstration d\'une injection SQL', tailleFichier: '18.5 Mo', dateAjout: '2026-10-12', coursAssocie: 'Sécurité Applicative & Failles OWASP', leconAssociee: 'Injection SQL (SQLi)' },
  { idRessource: 2008, idLecon: 1016, titreRessource: 'Lien — Documentation TLS Mozilla', typeRessource: 'LIEN', cheminFichier: 'https://wiki.mozilla.org/Security/Server_Side_TLS', descriptionRessource: 'Guide de configuration TLS côté serveur', tailleFichier: '—', dateAjout: '2026-10-20', coursAssocie: 'Cryptographie & Sécurisation des Données', leconAssociee: 'Certificats X.509 et TLS' },
  { idRessource: 2009, idCours: 4, titreRessource: 'Réseau neuronal — Schéma interactif', typeRessource: 'IMAGE', cheminFichier: '/mock/neural-network.svg', descriptionRessource: 'Schéma d\'un réseau neuronal multicouche', tailleFichier: '340 Ko', dateAjout: '2026-11-01', coursAssocie: 'Intelligence Artificielle & Modèles Prédictifs' },
  { idRessource: 2010, idLecon: 1020, titreRessource: 'TP — Conteneurisation Docker', typeRessource: 'DOCUMENT', cheminFichier: '/mock/tp-docker.docx', descriptionRessource: 'TP pratique : déployer une application avec Docker', tailleFichier: '1.2 Mo', dateAjout: '2026-11-10', coursAssocie: 'DevOps & Cloud Computing', leconAssociee: 'Introduction à Docker' },
]

const MOCK_LESSONS: LessonExtended[] = [
  // Cours 1 - Chap 1
  { idLecon: 1001, idChapitre: 501, titreLecon: 'L\'architecture Von Neumann', descriptionLecon: 'Modèle fondamental de Von Neumann et ses composants', contenuLecon: '# L\'architecture Von Neumann\n\nLe modèle de Von Neumann, proposé en 1945, est le fondement de la plupart des ordinateurs modernes.\n\n## Principe\n\nL\'architecture repose sur 4 composants principaux :\n- **L\'unité arithmétique et logique (UAL)** : effectue les calculs\n- **L\'unité de contrôle** : coordonne les opérations\n- **La mémoire** : stocke les données et les instructions\n- **Les entrées/sorties** : communiquent avec l\'extérieur\n\n## Caractéristique clé\n\nLes données et les instructions sont stockées dans la **même mémoire**, ce qui distingue ce modèle de l\'architecture Harvard.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '25 min', statutLecon: 'PUBLIE', ressources: [] },
  { idLecon: 1002, idChapitre: 501, titreLecon: 'L\'architecture Harvard', descriptionLecon: 'Différences entre l\'architecture Harvard et Von Neumann', contenuLecon: '# L\'architecture Harvard\n\nContrairement à l\'architecture Von Neumann, le modèle Harvard utilise des **mémoires séparées** pour les données et les instructions.\n\n## Avantages\n- Accès simultané aux données et aux instructions\n- Meilleure sécurité (séparation code/données)\n- Performances accrues pour certaines applications\n\n## Utilisations courantes\n- Microcontrôleurs (Arduino, PIC)\n- DSP (Digital Signal Processing)', ordreLecon: 2, typeContenu: 'TEXTE', dureeEstimee: '20 min', statutLecon: 'PUBLIE' },
  // Cours 1 - Chap 2
  { idLecon: 1003, idChapitre: 502, titreLecon: 'Le processeur (CPU)', descriptionLecon: 'Rôle et fonctionnement du processeur central', contenuLecon: '# Le processeur (CPU)\n\nLe processeur est le cerveau de l\'ordinateur.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '30 min', statutLecon: 'PUBLIE', ressources: [] },
  { idLecon: 1004, idChapitre: 502, titreLecon: 'La carte mère et le bus système', descriptionLecon: 'Architecture de la carte mère et interconnexions', contenuLecon: '# La carte mère\n\nLa carte mère relie tous les composants via le bus système.', ordreLecon: 2, typeContenu: 'TEXTE', dureeEstimee: '25 min', statutLecon: 'PUBLIE' },
  { idLecon: 1005, idChapitre: 502, titreLecon: 'Les périphériques d\'entrée/sortie', descriptionLecon: 'Clavier, souris, écran et contrôleurs', contenuLecon: '# Les périphériques\n\nLes périphériques permettent l\'interaction avec l\'utilisateur.', ordreLecon: 3, typeContenu: 'TEXTE', dureeEstimee: '20 min', statutLecon: 'BROUILLON' },
  // Cours 1 - Chap 3
  { idLecon: 1006, idChapitre: 503, titreLecon: 'Le cycle d\'instruction', descriptionLecon: 'Fetch, Decode, Execute', contenuLecon: '# Le cycle d\'instruction\n\nChaque instruction passe par 3 phases : Fetch → Decode → Execute.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '35 min', statutLecon: 'PUBLIE' },
  { idLecon: 1007, idChapitre: 503, titreLecon: 'Le pipeline d\'instructions', descriptionLecon: 'Exécution parallèle des instructions', contenuLecon: '# Le pipeline\n\nLe pipeline permet d\'exécuter plusieurs instructions en parallèle.', ordreLecon: 2, typeContenu: 'TEXTE', dureeEstimee: '30 min', statutLecon: 'PUBLIE', ressources: [] },
  // Cours 1 - Chap 4
  { idLecon: 1008, idChapitre: 504, titreLecon: 'Hiérarchie des mémoires', descriptionLecon: 'Registres, cache, RAM, disque', contenuLecon: '# La hiérarchie des mémoires\n\nDu plus rapide au plus lent : Registres → Cache L1/L2/L3 → RAM → SSD → HDD.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '25 min', statutLecon: 'PUBLIE', ressources: [] },
  { idLecon: 1009, idChapitre: 504, titreLecon: 'La mémoire cache', descriptionLecon: 'Fonctionnement et niveaux de cache', contenuLecon: '# La mémoire cache\n\nLa mémoire cache stocke les données fréquemment accédées.', ordreLecon: 2, typeContenu: 'TEXTE', dureeEstimee: '30 min', statutLecon: 'PUBLIE' },
  // Cours 1 - Chap 5
  { idLecon: 1010, idChapitre: 505, titreLecon: 'Les disques durs (HDD)', descriptionLecon: 'Fonctionnement mécanique et plateaux magnétiques', contenuLecon: '# Les disques durs HDD\n\nUn HDD utilise des plateaux magnétiques en rotation.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '20 min', statutLecon: 'PUBLIE' },
  { idLecon: 1011, idChapitre: 505, titreLecon: 'Les SSD et mémoire flash', descriptionLecon: 'Stockage à semi-conducteurs', contenuLecon: '# Les SSD\n\nLes SSD utilisent de la mémoire flash NAND, sans pièce mécanique.', ordreLecon: 2, typeContenu: 'TEXTE', dureeEstimee: '20 min', statutLecon: 'PUBLIE' },
  // Cours 2 - Chap 6
  { idLecon: 1012, idChapitre: 506, titreLecon: 'Les vulnérabilités XSS', descriptionLecon: 'Cross-Site Scripting : types et prévention', contenuLecon: '# XSS — Cross-Site Scripting\n\nLe XSS est l\'une des failles les plus courantes du web.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '30 min', statutLecon: 'PUBLIE' },
  { idLecon: 1013, idChapitre: 506, titreLecon: 'Injection SQL (SQLi)', descriptionLecon: 'Techniques d\'injection et protection', contenuLecon: '# Injection SQL\n\nL\'injection SQL permet d\'exécuter du code SQL malveillant.', ordreLecon: 2, typeContenu: 'TEXTE', dureeEstimee: '35 min', statutLecon: 'PUBLIE', ressources: [] },
  // Cours 3 - Chap 8
  { idLecon: 1014, idChapitre: 508, titreLecon: 'Chiffrement AES', descriptionLecon: 'L\'algorithme AES en détail', contenuLecon: '# AES — Advanced Encryption Standard\n\nAES est l\'algorithme de chiffrement symétrique le plus utilisé.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '30 min', statutLecon: 'PUBLIE' },
  { idLecon: 1015, idChapitre: 508, titreLecon: 'RSA et chiffrement asymétrique', descriptionLecon: 'Clés publiques et privées', contenuLecon: '# RSA\n\nRSA repose sur la difficulté de factoriser de grands nombres.', ordreLecon: 2, typeContenu: 'TEXTE', dureeEstimee: '35 min', statutLecon: 'PUBLIE' },
  { idLecon: 1016, idChapitre: 509, titreLecon: 'Certificats X.509 et TLS', descriptionLecon: 'Infrastructure à clé publique et HTTPS', contenuLecon: '# Certificats X.509\n\nLes certificats X.509 assurent l\'identité des serveurs.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '25 min', statutLecon: 'PUBLIE', ressources: [] },
  // Cours 4
  { idLecon: 1017, idChapitre: 510, titreLecon: 'Introduction au Machine Learning', descriptionLecon: 'Concepts fondamentaux de l\'apprentissage automatique', contenuLecon: '# Machine Learning\n\nLe Machine Learning permet aux machines d\'apprendre à partir de données.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '30 min', statutLecon: 'PUBLIE' },
  { idLecon: 1018, idChapitre: 510, titreLecon: 'Apprentissage supervisé vs non supervisé', descriptionLecon: 'Classification, régression, clustering', contenuLecon: '# Types d\'apprentissage\n\n- **Supervisé** : avec étiquettes (labels)\n- **Non supervisé** : sans étiquettes', ordreLecon: 2, typeContenu: 'TEXTE', dureeEstimee: '25 min', statutLecon: 'BROUILLON' },
  // Cours 5
  { idLecon: 1019, idChapitre: 512, titreLecon: 'Concepts de base des réseaux', descriptionLecon: 'Modèle OSI et TCP/IP', contenuLecon: '# Réseaux informatiques\n\nLe modèle OSI comporte 7 couches.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '30 min', statutLecon: 'PUBLIE' },
  { idLecon: 1020, idChapitre: 513, titreLecon: 'Introduction à Docker', descriptionLecon: 'Conteneurisation et déploiement', contenuLecon: '# Docker\n\nDocker permet de conteneuriser des applications.', ordreLecon: 1, typeContenu: 'TEXTE', dureeEstimee: '35 min', statutLecon: 'PUBLIE', ressources: [] },
]

const MOCK_CHAPTERS: ChapterExtended[] = [
  // Cours 1 — Architecture des ordinateurs
  { idChapitre: 501, idCours: 1, titreChapitre: 'Introduction à l\'architecture des ordinateurs', descriptionChapitre: 'Modèles fondamentaux et historique', ordreChapitre: 1, objectifsPedagogiques: ['Comprendre le modèle Von Neumann', 'Distinguer architectures Von Neumann et Harvard'], dureeEstimee: '45 min', statutChapitre: 'PUBLIE', totalLecons: 2 },
  { idChapitre: 502, idCours: 1, titreChapitre: 'Les composants matériels', descriptionChapitre: 'CPU, carte mère, périphériques d\'E/S', ordreChapitre: 2, objectifsPedagogiques: ['Identifier les composants matériels', 'Comprendre le rôle du bus système'], dureeEstimee: '1h15', statutChapitre: 'PUBLIE', totalLecons: 3 },
  { idChapitre: 503, idCours: 1, titreChapitre: 'Le processeur et son fonctionnement', descriptionChapitre: 'Cycle d\'instruction, pipeline et micro-architecture', ordreChapitre: 3, objectifsPedagogiques: ['Expliquer le cycle fetch-decode-execute', 'Comprendre le pipeline d\'instructions'], dureeEstimee: '1h', statutChapitre: 'PUBLIE', totalLecons: 2 },
  { idChapitre: 504, idCours: 1, titreChapitre: 'La mémoire informatique', descriptionChapitre: 'Hiérarchie, cache et gestion mémoire', ordreChapitre: 4, objectifsPedagogiques: ['Décrire la hiérarchie des mémoires', 'Expliquer le fonctionnement du cache'], dureeEstimee: '55 min', statutChapitre: 'PUBLIE', totalLecons: 2 },
  { idChapitre: 505, idCours: 1, titreChapitre: 'Les systèmes de stockage', descriptionChapitre: 'HDD, SSD et systèmes de fichiers', ordreChapitre: 5, objectifsPedagogiques: ['Comparer HDD et SSD', 'Comprendre les systèmes de fichiers'], dureeEstimee: '40 min', statutChapitre: 'PUBLIE', totalLecons: 2 },
  // Cours 2 — Sécurité applicative
  { idChapitre: 506, idCours: 2, titreChapitre: 'Les failles web courantes', descriptionChapitre: 'XSS, SQLi, CSRF et autres vulnérabilités', ordreChapitre: 1, objectifsPedagogiques: ['Identifier les vulnérabilités OWASP Top 10', 'Mettre en œuvre des protections'], dureeEstimee: '1h10', statutChapitre: 'PUBLIE', totalLecons: 2 },
  { idChapitre: 507, idCours: 2, titreChapitre: 'Architectures résilientes', descriptionChapitre: 'Design patterns de sécurité applicative', ordreChapitre: 2, objectifsPedagogiques: ['Concevoir des architectures sécurisées'], dureeEstimee: '50 min', statutChapitre: 'BROUILLON', totalLecons: 0 },
  // Cours 3 — Cryptographie
  { idChapitre: 508, idCours: 3, titreChapitre: 'Chiffrement symétrique et asymétrique', descriptionChapitre: 'AES, RSA et échanges de clés', ordreChapitre: 1, objectifsPedagogiques: ['Expliquer AES et RSA', 'Comprendre les échanges de clés'], dureeEstimee: '1h05', statutChapitre: 'PUBLIE', totalLecons: 2 },
  { idChapitre: 509, idCours: 3, titreChapitre: 'Certificats et infrastructure PKI', descriptionChapitre: 'X.509, chaîne de confiance et TLS', ordreChapitre: 2, objectifsPedagogiques: ['Comprendre les certificats numériques'], dureeEstimee: '45 min', statutChapitre: 'PUBLIE', totalLecons: 1 },
  // Cours 4 — IA
  { idChapitre: 510, idCours: 4, titreChapitre: 'Fondements du Machine Learning', descriptionChapitre: 'Concepts, types d\'apprentissage et premiers modèles', ordreChapitre: 1, objectifsPedagogiques: ['Distinguer supervisé et non supervisé'], dureeEstimee: '55 min', statutChapitre: 'PUBLIE', totalLecons: 2 },
  { idChapitre: 511, idCours: 4, titreChapitre: 'Réseaux de neurones artificiels', descriptionChapitre: 'Perceptrons, couches cachées et backpropagation', ordreChapitre: 2, objectifsPedagogiques: ['Comprendre le fonctionnement d\'un réseau de neurones'], dureeEstimee: '1h', statutChapitre: 'BROUILLON', totalLecons: 0 },
  // Cours 5 — Réseaux
  { idChapitre: 512, idCours: 5, titreChapitre: 'Fondamentaux des réseaux', descriptionChapitre: 'Modèle OSI, TCP/IP, adressage IP', ordreChapitre: 1, objectifsPedagogiques: ['Décrire les couches du modèle OSI'], dureeEstimee: '1h', statutChapitre: 'PUBLIE', totalLecons: 1 },
  // Cours 6 — DevOps
  { idChapitre: 513, idCours: 6, titreChapitre: 'Conteneurisation avec Docker', descriptionChapitre: 'Images, conteneurs et Docker Compose', ordreChapitre: 1, objectifsPedagogiques: ['Créer et gérer des conteneurs Docker'], dureeEstimee: '1h15', statutChapitre: 'PUBLIE', totalLecons: 1 },
]

const MOCK_COURSES: CourseExtended[] = [
  {
    idCours: 1, idUtilisateurCreateur: 1, titreCours: 'Architecture des ordinateurs',
    descriptionCours: 'Découvrez les fondements de l\'architecture des systèmes informatiques : modèle Von Neumann, composants matériels, processeurs, mémoires et systèmes de stockage.',
    statutCours: 'PUBLIE', dateCreationCours: '2026-09-01', dateModification: '2026-11-15',
    categorie: 'INFORMATIQUE', imageCouverture: '/mock/covers/archi-ordinateurs.jpg',
    objectifsPedagogiques: ['Comprendre l\'architecture Von Neumann', 'Identifier les composants matériels', 'Expliquer le fonctionnement du processeur', 'Décrire la hiérarchie des mémoires', 'Comparer les systèmes de stockage'],
    niveauDifficulte: 'DEBUTANT', dureeEstimee: '12h', prerequis: ['Notions de base en informatique'],
    nbEtudiantsInscrits: 89, progressionMoyenne: 67, totalChapitres: 5, totalLecons: 11,
  },
  {
    idCours: 2, idUtilisateurCreateur: 1, titreCours: 'Sécurité Applicative & Failles OWASP',
    descriptionCours: 'Découvrez les vulnérabilités courantes (XSS, SQLi, CSRF) et apprenez à concevoir des architectures résilientes.',
    statutCours: 'PUBLIE', dateCreationCours: '2026-09-10', dateModification: '2026-11-20',
    categorie: 'CYBERSECURITE', imageCouverture: '/mock/covers/securite-owasp.jpg',
    objectifsPedagogiques: ['Identifier les failles OWASP Top 10', 'Implémenter des protections contre XSS et SQLi', 'Concevoir des architectures résilientes'],
    niveauDifficulte: 'INTERMEDIAIRE', dureeEstimee: '10h', prerequis: ['Bases en développement web', 'HTML/CSS/JavaScript'],
    nbEtudiantsInscrits: 65, progressionMoyenne: 54, totalChapitres: 2, totalLecons: 2,
  },
  {
    idCours: 3, idUtilisateurCreateur: 1, titreCours: 'Cryptographie & Sécurisation des Données',
    descriptionCours: 'Principes mathématiques, protocoles symétriques et asymétriques, implémentation de certificats TLS.',
    statutCours: 'PUBLIE', dateCreationCours: '2026-09-20', dateModification: '2026-11-18',
    categorie: 'CYBERSECURITE', imageCouverture: '/mock/covers/cryptographie.jpg',
    objectifsPedagogiques: ['Maîtriser les algorithmes AES et RSA', 'Comprendre les certificats X.509', 'Implémenter TLS'],
    niveauDifficulte: 'AVANCE', dureeEstimee: '8h', prerequis: ['Mathématiques de base', 'Bases en cybersécurité'],
    nbEtudiantsInscrits: 42, progressionMoyenne: 38, totalChapitres: 2, totalLecons: 3,
  },
  {
    idCours: 4, idUtilisateurCreateur: 1, titreCours: 'Intelligence Artificielle & Modèles Prédictifs',
    descriptionCours: 'Concepts fondamentaux des réseaux de neurones, charge cognitive et remédiation personnalisée.',
    statutCours: 'BROUILLON', dateCreationCours: '2026-10-05', dateModification: '2026-11-25',
    categorie: 'IA_ML', imageCouverture: '/mock/covers/ia-modeles.jpg',
    objectifsPedagogiques: ['Comprendre les bases du Machine Learning', 'Implémenter un réseau de neurones simple', 'Évaluer les performances d\'un modèle'],
    niveauDifficulte: 'AVANCE', dureeEstimee: '15h', prerequis: ['Algèbre linéaire', 'Python', 'Statistiques'],
    nbEtudiantsInscrits: 0, progressionMoyenne: 0, totalChapitres: 2, totalLecons: 2,
  },
  {
    idCours: 5, idUtilisateurCreateur: 1, titreCours: 'Introduction aux Réseaux Informatiques',
    descriptionCours: 'Modèle OSI, protocoles TCP/IP, adressage, routage et services réseau.',
    statutCours: 'PUBLIE', dateCreationCours: '2026-10-15', dateModification: '2026-11-22',
    categorie: 'RESEAUX', imageCouverture: '/mock/covers/reseaux.jpg',
    objectifsPedagogiques: ['Décrire le modèle OSI', 'Configurer une adresse IP', 'Comprendre le routage'],
    niveauDifficulte: 'DEBUTANT', dureeEstimee: '10h', prerequis: ['Aucun prérequis'],
    nbEtudiantsInscrits: 112, progressionMoyenne: 72, totalChapitres: 1, totalLecons: 1,
  },
  {
    idCours: 6, idUtilisateurCreateur: 1, titreCours: 'DevOps & Cloud Computing',
    descriptionCours: 'Docker, Kubernetes, CI/CD, déploiement continu et infrastructure cloud.',
    statutCours: 'BROUILLON', dateCreationCours: '2026-11-01', dateModification: '2026-11-26',
    categorie: 'DEVOPS', imageCouverture: '/mock/covers/devops-cloud.jpg',
    objectifsPedagogiques: ['Maîtriser Docker et Docker Compose', 'Comprendre Kubernetes', 'Mettre en place un pipeline CI/CD'],
    niveauDifficulte: 'INTERMEDIAIRE', dureeEstimee: '14h', prerequis: ['Linux', 'Git'],
    nbEtudiantsInscrits: 0, progressionMoyenne: 0, totalChapitres: 1, totalLecons: 1,
  },
  {
    idCours: 7, idUtilisateurCreateur: 1, titreCours: 'Algorithmique Avancée',
    descriptionCours: 'Complexité, structures de données avancées, graphes, programmation dynamique.',
    statutCours: 'ARCHIVE', dateCreationCours: '2026-06-01', dateModification: '2026-09-30',
    categorie: 'INFORMATIQUE', imageCouverture: '/mock/covers/algorithmique.jpg',
    objectifsPedagogiques: ['Analyser la complexité algorithmique', 'Implémenter des structures de données avancées'],
    niveauDifficulte: 'AVANCE', dureeEstimee: '18h', prerequis: ['Algorithmique de base', 'Programmation C ou Java'],
    nbEtudiantsInscrits: 34, progressionMoyenne: 91, totalChapitres: 0, totalLecons: 0,
  },
]

// ─── Helpers — link resources to lessons ─────────────────────────────────────

function attachResources(lessons: LessonExtended[]): LessonExtended[] {
  return lessons.map((l) => ({
    ...l,
    ressources: MOCK_RESOURCES.filter((r) => r.idLecon === l.idLecon),
  }))
}

function attachLessons(chapters: ChapterExtended[]): ChapterExtended[] {
  return chapters.map((ch) => ({
    ...ch,
    lecons: attachResources(MOCK_LESSONS.filter((l) => l.idChapitre === ch.idChapitre)),
    totalLecons: MOCK_LESSONS.filter((l) => l.idChapitre === ch.idChapitre).length,
  }))
}

// ─── Mutable state (simulates in-memory DB) ──────────────────────────────────

let courses = [...MOCK_COURSES]
let chapters = [...MOCK_CHAPTERS]
let lessons = [...MOCK_LESSONS]
let resources = [...MOCK_RESOURCES]

function delay(ms = 300): Promise<void> {
  return new Promise((r) => setTimeout(r, ms + Math.random() * 200))
}

// ─── Service export ───────────────────────────────────────────────────────────

export const mockCourseService = {
  // ═══ Cours ═══════════════════════════════════════════════════════════════
  async getCourses(): Promise<CourseExtended[]> {
    await delay()
    return courses.map((c) => ({
      ...c,
      totalChapitres: chapters.filter((ch) => ch.idCours === c.idCours).length,
      totalLecons: lessons.filter((l) => chapters.filter((ch) => ch.idCours === c.idCours).map((ch) => ch.idChapitre).includes(l.idChapitre)).length,
    }))
  },

  async getCourse(id: number): Promise<CourseExtended | null> {
    await delay()
    const c = courses.find((c) => c.idCours === id)
    if (!c) return null
    const courseChapters = attachLessons(chapters.filter((ch) => ch.idCours === id))
    return { ...c, chapitres: courseChapters, totalChapitres: courseChapters.length, totalLecons: courseChapters.reduce((s, ch) => s + (ch.lecons?.length || 0), 0) }
  },

  async createCourse(data: CourseFormData): Promise<CourseExtended> {
    await delay(400)
    const newCourse: CourseExtended = {
      idCours: ++nextCourseId, idUtilisateurCreateur: 1,
      titreCours: data.titreCours, descriptionCours: data.descriptionCours,
      statutCours: data.statutCours, dateCreationCours: new Date().toISOString().slice(0, 10),
      dateModification: new Date().toISOString().slice(0, 10), categorie: data.categorie,
      imageCouverture: data.imageCouverture || undefined, objectifsPedagogiques: data.objectifsPedagogiques,
      niveauDifficulte: data.niveauDifficulte, dureeEstimee: data.dureeEstimee,
      prerequis: data.prerequis, nbEtudiantsInscrits: 0, progressionMoyenne: 0,
      totalChapitres: 0, totalLecons: 0,
    }
    courses = [...courses, newCourse]
    return newCourse
  },

  async updateCourse(id: number, data: Partial<CourseFormData>): Promise<CourseExtended | null> {
    await delay(400)
    const idx = courses.findIndex((c) => c.idCours === id)
    if (idx === -1) return null
    courses[idx] = { ...courses[idx], ...data, dateModification: new Date().toISOString().slice(0, 10) }
    courses = [...courses]
    return courses[idx]
  },

  async archiveCourse(id: number): Promise<boolean> {
    await delay()
    const idx = courses.findIndex((c) => c.idCours === id)
    if (idx === -1) return false
    courses[idx] = { ...courses[idx], statutCours: 'ARCHIVE' as const, dateModification: new Date().toISOString().slice(0, 10) }
    courses = [...courses]
    return true
  },

  // ═══ Chapitres ═══════════════════════════════════════════════════════════
  async getChapters(courseId: number): Promise<ChapterExtended[]> {
    await delay()
    return attachLessons(chapters.filter((ch) => ch.idCours === courseId).sort((a, b) => a.ordreChapitre - b.ordreChapitre))
  },

  async getChapter(id: number): Promise<ChapterExtended | null> {
    await delay()
    const ch = chapters.find((c) => c.idChapitre === id)
    if (!ch) return null
    return { ...ch, lecons: attachResources(lessons.filter((l) => l.idChapitre === id)), totalLecons: lessons.filter((l) => l.idChapitre === id).length }
  },

  async createChapter(courseId: number, data: ChapterFormData): Promise<ChapterExtended> {
    await delay(400)
    const existing = chapters.filter((c) => c.idCours === courseId)
    const newCh: ChapterExtended = {
      idChapitre: ++nextChapterId, idCours: courseId,
      titreChapitre: data.titreChapitre, descriptionChapitre: data.descriptionChapitre,
      ordreChapitre: existing.length + 1, objectifsPedagogiques: data.objectifsPedagogiques,
      dureeEstimee: data.dureeEstimee, statutChapitre: data.statutChapitre, totalLecons: 0,
    }
    chapters = [...chapters, newCh]
    return newCh
  },

  async updateChapter(id: number, data: Partial<ChapterFormData>): Promise<ChapterExtended | null> {
    await delay(400)
    const idx = chapters.findIndex((c) => c.idChapitre === id)
    if (idx === -1) return null
    chapters[idx] = { ...chapters[idx], ...data }
    chapters = [...chapters]
    return chapters[idx]
  },

  async deleteChapter(id: number): Promise<boolean> {
    await delay()
    lessons = lessons.filter((l) => l.idChapitre !== id)
    chapters = chapters.filter((c) => c.idChapitre !== id)
    return true
  },

  async reorderChapters(courseId: number, orderedIds: number[]): Promise<void> {
    await delay()
    orderedIds.forEach((id, i) => {
      const idx = chapters.findIndex((c) => c.idChapitre === id)
      if (idx !== -1) chapters[idx] = { ...chapters[idx], ordreChapitre: i + 1 }
    })
    chapters = [...chapters]
  },

  // ═══ Leçons ═══════════════════════════════════════════════════════════════
  async getLessons(chapterId: number): Promise<LessonExtended[]> {
    await delay()
    return attachResources(lessons.filter((l) => l.idChapitre === chapterId).sort((a, b) => a.ordreLecon - b.ordreLecon))
  },

  async createLesson(chapterId: number, data: LessonFormData): Promise<LessonExtended> {
    await delay(400)
    const existing = lessons.filter((l) => l.idChapitre === chapterId)
    const newL: LessonExtended = {
      idLecon: ++nextLessonId, idChapitre: chapterId,
      titreLecon: data.titreLecon, descriptionLecon: data.descriptionLecon,
      contenuLecon: data.contenuLecon, ordreLecon: existing.length + 1,
      typeContenu: data.typeContenu, dureeEstimee: data.dureeEstimee,
      statutLecon: data.statutLecon, ressources: [],
    }
    lessons = [...lessons, newL]
    return newL
  },

  async updateLesson(id: number, data: Partial<LessonFormData>): Promise<LessonExtended | null> {
    await delay(400)
    const idx = lessons.findIndex((l) => l.idLecon === id)
    if (idx === -1) return null
    lessons[idx] = { ...lessons[idx], ...data }
    lessons = [...lessons]
    return lessons[idx]
  },

  async deleteLesson(id: number): Promise<boolean> {
    await delay()
    lessons = lessons.filter((l) => l.idLecon !== id)
    return true
  },

  // ═══ Ressources ═══════════════════════════════════════════════════════════
  async getResources(): Promise<ResourceExtended[]> {
    await delay()
    return [...resources]
  },

  async deleteResource(id: number): Promise<boolean> {
    await delay()
    resources = resources.filter((r) => r.idRessource !== id)
    return true
  },
}
