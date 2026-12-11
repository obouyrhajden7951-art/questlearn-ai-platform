/**
 * MOCK LEARNING SERVICE — QuestLearn AI
 * Phase 10 — Données réalistes avec le cours de démonstration « Architecture des ordinateurs »
 */

import type {
  StudentCourse,
  StudentChapter,
  StudentLesson,
  StudentLearningPath,
  StudentResource,
  LessonStatus,
} from '../types/learning.types'

const delay = (ms = 180) => new Promise((resolve) => setTimeout(resolve, ms))

export const DEMO_RESOURCES: StudentResource[] = [
  {
    idRessource: 101,
    titre: 'Schéma Architecture de Von Neumann (PDF)',
    description: 'Diagramme détaillé des bus de données, adresses et unité arithmétique.',
    typeRessource: 'PDF',
    urlOuFichier: '/resources/von_neumann_architecture.pdf',
    tailleOctets: 1540000,
    telechargeable: true,
  },
  {
    idRessource: 102,
    titre: 'Tableau des instructions Assembleur x86/ARM',
    description: 'Fiche mémotechnique des registres et mnémoniques de base.',
    typeRessource: 'DOCUMENT',
    urlOuFichier: '/resources/asm_cheat_sheet.pdf',
    tailleOctets: 820000,
    telechargeable: true,
  },
  {
    idRessource: 103,
    titre: 'Vidéo : Fonctionnement du cycle Fetch-Decode-Execute',
    description: 'Animation interactive pas à pas du cycle machine d’un processeur.',
    typeRessource: 'VIDEO',
    urlOuFichier: 'https://www.youtube.com/embed/Z5JC9Ve1sfI',
    telechargeable: false,
  },
  {
    idRessource: 104,
    titre: 'Simulateur Web CPU CPUlator (Lien externe)',
    description: 'Plateforme en ligne d’émulation et de débogage d’architectures MIPS/ARM.',
    typeRessource: 'LIEN_EXTERNE',
    urlOuFichier: 'https://cpulator.01xz.net/',
    telechargeable: false,
  },
]

export const DEMO_LESSONS: StudentLesson[] = [
  {
    idLecon: 1,
    idChapitre: 1,
    titre: 'Le Modèle de Von Neumann et les Composants Fondamentaux',
    description: 'Découvrez la structure universelle des ordinateurs modernes : CPU, mémoire et bus.',
    dureeMinutes: 15,
    ordre: 1,
    statut: 'TERMINE',
    typeContenu: 'MARKDOWN',
    notions: ['Modèle Von Neumann', 'ALU', 'Unité de Contrôle', 'Bus Système'],
    ressources: [DEMO_RESOURCES[0], DEMO_RESOURCES[2]],
    contenuTexte: `
# 1. Le Modèle de Von Neumann

Publié en 1945 par le mathématicien et physicien **John von Neumann**, ce modèle conceptuel forme encore aujourd'hui la base de la quasi-totalité des ordinateurs actuels.

> **Principe fondamental :** Les instructions du programme et les données partagent le même espace mémoire et sont acheminées par les mêmes bus.

---

## Les 4 Blocs Principaux

1. **L'Unité Arithmétique et Logique (ALU / UAL) :** Effectue les opérations arithmétiques (+, -, *, /) et logiques (AND, OR, NOT, XOR).
2. **L'Unité de Contrôle (Control Unit) :** Chef d'orchestre qui lit les instructions en mémoire, les décode et commande les autres unités.
3. **La Mémoire Centrale (RAM) :** Stocke temporairement à la fois les instructions du programme exécuté et les données manipulées.
4. **Les Organes d'Entrées/Sorties :** Assurent l'interaction avec le monde extérieur (clavier, écran, réseau, stockage secondaire).

\`\`\`
+-------------------------------------------------------+
|                 PROCESSEUR (CPU)                      |
|  +--------------------+      +---------------------+  |
|  | Unité de Contrôle  | <--> |     ALU (UAL)       |  |
|  +--------------------+      +---------------------+  |
|            ^                            ^             |
|            |      +--------------+      |             |
|            +----> |  Registres   | <----+             |
|                   +--------------+                    |
+-------------------------------------------------------+
                           |
                     BUS SYSTÈME
        (Bus d'adresses, de données et de contrôle)
                           |
+-------------------------------------------------------+
|                    MÉMOIRE (RAM)                      |
|           [ Instructions + Données ]                  |
+-------------------------------------------------------+
\`\`\`

---

## Le Goulet d'Étranglement de Von Neumann

Puisque le processeur et la mémoire sont physiquement séparés, le débit du bus de transfert limite la cadence globale d'exécution : c'est le **Von Neumann Bottleneck**. Pour pallier ce ralentissement, les processeurs modernes intègrent plusieurs niveaux de mémoires caches (L1, L2, L3) ultra-rapides.
    `.trim(),
  },
  {
    idLecon: 2,
    idChapitre: 1,
    titre: 'Le Cycle d’Exécution : Fetch, Decode, Execute',
    description: 'Comprendre pas à pas la mécanique interne cadencée par l’horloge du microprocesseur.',
    dureeMinutes: 18,
    ordre: 2,
    statut: 'EN_COURS',
    typeContenu: 'MARKDOWN',
    notions: ['Fetch-Decode-Execute', 'Program Counter', 'Instruction Register'],
    ressources: [DEMO_RESOURCES[1], DEMO_RESOURCES[2]],
    contenuTexte: `
# 2. Le Cycle Machine : Fetch - Decode - Execute

Chaque instruction exécutée par un processeur traverse invariablement un cycle découpé en trois phases élémentaires cadencées par le signal d'horloge.

---

### Étape 1 : Le Fetch (Recherche)
1. Le processeur consulte le registre **Program Counter (PC)** qui contient l'adresse mémoire de la prochaine instruction à exécuter.
2. L'adresse est émise sur le bus d'adresses vers la mémoire vive.
3. Le mot binaire représentant l'instruction est renvoyé par le bus de données et déposé dans le registre **Instruction Register (IR)**.
4. Le PC est incrémenté pour pointer vers l'instruction suivante.

### Étape 2 : Le Decode (Décodage)
L'unité de contrôle décode le code opération (**OpCode**) contenu dans l'IR et détermine les opérandes nécessaires ainsi que les circuits matériels à mobiliser.

### Étape 3 : L'Execute (Exécution)
L'instruction est exécutée (par exemple addition dans l'ALU ou écriture vers un registre). Si l'instruction modifie le flot d'exécution (branchement/saut JUMP), le PC est réécrit avec la nouvelle adresse cible.
    `.trim(),
  },
  {
    idLecon: 3,
    idChapitre: 1,
    titre: 'Les Bus et la Hiérarchie Mémoire',
    description: 'Registres, caches L1-L3, RAM et stockage de masse : le compromis vitesse / coût.',
    dureeMinutes: 12,
    ordre: 3,
    statut: 'NON_COMMENCE',
    typeContenu: 'MARKDOWN',
    notions: ['Hiérarchie Mémoire', 'Cache L1 L2 L3', 'Temps d’accès'],
    ressources: [DEMO_RESOURCES[0]],
    contenuTexte: `
# 3. La Hiérarchie Mémoire

Plus une mémoire est rapide, plus elle est coûteuse à fabriquer et de petite capacité. Les architectures informatiques superposent plusieurs niveaux :

| Niveau | Type de Mémoire | Temps d'accès | Capacité typique |
| :--- | :--- | :--- | :--- |
| **0** | Registres internes CPU | < 1 ns | ~ 1 Ko |
| **1** | Cache L1 (Instruction/Données) | 1 à 2 ns | 64 Ko à 512 Ko |
| **2** | Cache L2 | 3 à 5 ns | 1 Mo à 4 Mo |
| **3** | Cache L3 partagé | 10 à 20 ns | 8 Mo à 64 Mo |
| **4** | Mémoire Principale (RAM DDR5) | 50 à 80 ns | 16 Go à 64 Go |
| **5** | Stockage persistant (SSD NVMe) | ~ 20 000 ns (20 µs) | 512 Go à 4 To |
    `.trim(),
  },
]

export const DEMO_CHAPTERS: StudentChapter[] = [
  {
    idChapitre: 1,
    idCours: 1,
    titre: 'Chapitre 1 : Les Fondements du Processeur & Modèle de Von Neumann',
    description: 'Structure matérielle, bus de communication et cycle d’instruction fondamental.',
    ordre: 1,
    dureeEstimeeMinutes: 45,
    progressionPourcentage: 66,
    statut: 'EN_COURS',
    objectifsPedagogiques: [
      'Schématiser l’architecture de Von Neumann',
      'Décrire le cycle Fetch-Decode-Execute',
      'Comparer les niveaux de la hiérarchie mémoire',
    ],
    lecons: DEMO_LESSONS,
    ressourcesAssociees: DEMO_RESOURCES,
  },
  {
    idChapitre: 2,
    idCours: 1,
    titre: 'Chapitre 2 : L’Assembleur et les Jeux d’Instructions (ISA)',
    description: 'Différence entre architectures CISC et RISC, registres généraux et adressage.',
    ordre: 2,
    dureeEstimeeMinutes: 60,
    progressionPourcentage: 0,
    statut: 'NON_COMMENCE',
    objectifsPedagogiques: [
      'Distinguer les architectures RISC (ARM) et CISC (x86)',
      'Écrire des sous-programmes simples en langage assembleur',
      'Manipuler les modes d’adressage direct, indirect et indexé',
    ],
    lecons: [],
    ressourcesAssociees: [DEMO_RESOURCES[1], DEMO_RESOURCES[3]],
  },
  {
    idChapitre: 3,
    idCours: 1,
    titre: 'Chapitre 3 : Gestion de la Mémoire Virtuelle & Pagination',
    description: 'Translation d’adresses logiques en adresses physiques, TLB et mécanismes de protection.',
    ordre: 3,
    dureeEstimeeMinutes: 50,
    progressionPourcentage: 0,
    statut: 'NON_COMMENCE',
    objectifsPedagogiques: [
      'Expliquer le rôle de la MMU (Memory Management Unit)',
      'Calculer une translation d’adresse paginée avec taille de page de 4 Ko',
      'Identifier les mécanismes de segmentation et de protection ring 0/ring 3',
    ],
    lecons: [],
    ressourcesAssociees: [DEMO_RESOURCES[0]],
  },
]

export const DEMO_COURSES: StudentCourse[] = [
  {
    idCours: 1,
    titre: 'Architecture des Ordinateurs & Systèmes Numériques',
    descriptionCourte: 'Du transistor au microprocesseur moderne : comprenez les entrailles du matériel.',
    descriptionDetaillee:
      'Ce cours fondamental explore l’organisation matérielle des ordinateurs modernes. Vous étudierez le modèle de Von Neumann, le fonctionnement interne d’un processeur, le jeu d’instructions machine, la hiérarchie de mémoire et les mécanismes de gestion système essentiels pour tout ingénieur informatique.',
    couvertureUrl: '/assets/courses/architecture_cpu.png',
    categorie: 'Systèmes & Matériel',
    difficulte: 'DEBUTANT',
    dureeEstimeeHeures: 6,
    nbChapitres: 3,
    nbLecons: 7,
    progressionPourcentage: 28,
    statut: 'EN_COURS',
    objectifsPedagogiques: [
      'Comprendre la circulation des données à travers les bus système',
      'Analyser le fonctionnement interne d’un CPU multicœur moderne',
      'Maîtriser les principes de l’assembleur et de la mémoire virtuelle',
    ],
    prerequis: ['Bases de la logique binaire et booléenne', 'Notions de programmation impérative'],
    derniereLeconId: 2,
    chapitres: DEMO_CHAPTERS,
  },
  {
    idCours: 2,
    titre: 'Sécurité Web & Détection des Vulnérabilités OWASP',
    descriptionCourte: 'Maîtrisez la détection et la correction des failles web critiques (XSS, SQLi, CSRF).',
    descriptionDetaillee:
      'Approfondissement pratique des dix vulnérabilités les plus courantes sur le web selon l’OWASP. Apprenez à auditer les requêtes HTTP, neutraliser les injections de code et implémenter des défenses robustes.',
    couvertureUrl: '/assets/courses/owasp_security.png',
    categorie: 'Cybersécurité',
    difficulte: 'INTERMEDIAIRE',
    dureeEstimeeHeures: 8,
    nbChapitres: 4,
    nbLecons: 12,
    progressionPourcentage: 65,
    statut: 'EN_COURS',
    objectifsPedagogiques: [
      'Identifier et corriger les failles XSS et injections SQL',
      'Configurer les en-têtes CSP et flags de cookies sécurisés',
      'Développer des API REST protégées contre les attaques BOLA/IDOR',
    ],
    prerequis: ['Développement web HTML/PHP/JS', 'Connaissances des requêtes HTTP et SQL'],
    derniereLeconId: 104,
    chapitres: [],
  },
  {
    idCours: 3,
    titre: 'Cryptographie Moderne & Protocoles TLS',
    descriptionCourte: 'Chiffrement symétrique, asymétrique RSA, courbes elliptiques et certificats X.509.',
    descriptionDetaillee:
      'Une plongée complète dans les mathématiques appliquées de la sécurité informatique : chiffrement par bloc (AES), fonctions de hachage SHA, échange de clés Diffie-Hellman et établissement de session TLS 1.3.',
    couvertureUrl: '/assets/courses/cryptography.png',
    categorie: 'Cryptographie',
    difficulte: 'AVANCE',
    dureeEstimeeHeures: 10,
    nbChapitres: 4,
    nbLecons: 14,
    progressionPourcentage: 0,
    statut: 'NON_COMMENCE',
    objectifsPedagogiques: [
      'Distinguer confidentialité, intégrité et non-répudiation',
      'Manipuler OpenSSL pour générer des clés privées et requêtes CSR',
      'Décortiquer le handshake d’une connexion chiffrée TLS 1.3',
    ],
    prerequis: ['Algèbre modulaire de base', 'Architecture des réseaux TCP/IP'],
    chapitres: [],
  },
  {
    idCours: 4,
    titre: 'Algorithmique Avancée & Structures de Données',
    descriptionCourte: 'Arbres binaires, graphes, tables de hachage et optimisation de la complexité.',
    descriptionDetaillee:
      'Perfectionnez vos compétences en programmation en apprenant à choisir la structure de données idéale pour chaque problème et à concevoir des algorithmes efficaces en O(log n) et O(n).',
    couvertureUrl: '/assets/courses/algorithms.png',
    categorie: 'Algorithmique',
    difficulte: 'INTERMEDIAIRE',
    dureeEstimeeHeures: 7,
    nbChapitres: 3,
    nbLecons: 9,
    progressionPourcentage: 100,
    statut: 'TERMINE',
    objectifsPedagogiques: [
      'Calculer la complexité asymptotique (Grand O)',
      'Implémenter des algorithmes de parcours de graphes (BFS/DFS, Dijkstra)',
      'Optimiser la gestion mémoire avec des tables de hachage personnalisées',
    ],
    prerequis: ['Maîtrise d’un langage de programmation (Python, C++ ou Java)'],
    chapitres: [],
  },
]

export const DEMO_LEARNING_PATH: StudentLearningPath = {
  idParcours: 1,
  titre: 'Parcours Ingénierie des Systèmes & Cybersécurité',
  description:
    'Un cursus d’excellence complet vous guidant de la compréhension du matériel jusqu’à la défense applicative et l’Escape Game pédagogique.',
  progressionGlobale: 48,
  niveauRequis: 'Explorateur — Niveau 3',
  coursRecommandeId: 1,
  objectifsProchains: [
    'Valider le Chapitre 1 du cours Architecture des Ordinateurs',
    'Réussir le défi sur le cycle d’instruction Fetch-Decode-Execute',
    'Débloquer la Salle 02 de l’Escape Game pédagogique',
  ],
  cours: DEMO_COURSES,
}

// État de progression modifiable en mémoire (session locale)
let inMemoryProgress: Record<number, LessonStatus> = {
  1: 'TERMINE',
  2: 'EN_COURS',
  3: 'NON_COMMENCE',
}

export const mockLearningService = {
  resetForTests() {
    inMemoryProgress = { 1: 'TERMINE', 2: 'EN_COURS', 3: 'NON_COMMENCE' }
  },

  async getLearningPath(): Promise<StudentLearningPath> {
    await delay(150)
    return structuredClone(DEMO_LEARNING_PATH)
  },

  async getCourses(): Promise<StudentCourse[]> {
    await delay(120)
    return structuredClone(DEMO_COURSES)
  },

  async getCourseById(idCours: number): Promise<StudentCourse | null> {
    await delay(120)
    const found = DEMO_COURSES.find((c) => c.idCours === idCours)
    return found ? structuredClone(found) : null
  },

  async getChapterById(idCours: number, idChapitre: number): Promise<StudentChapter | null> {
    await delay(100)
    const course = DEMO_COURSES.find((c) => c.idCours === idCours)
    if (!course) return null
    const chapter = course.chapitres.find((ch) => ch.idChapitre === idChapitre)
    return chapter ? structuredClone(chapter) : null
  },

  async getLessonById(idLecon: number): Promise<{
    lesson: StudentLesson
    course: StudentCourse
    chapter: StudentChapter
    prevLessonId?: number
    nextLessonId?: number
  } | null> {
    await delay(100)
    for (const course of DEMO_COURSES) {
      for (const chapter of course.chapitres) {
        const index = chapter.lecons.findIndex((l) => l.idLecon === idLecon)
        if (index !== -1) {
          const lesson = structuredClone(chapter.lecons[index])
          lesson.statut = inMemoryProgress[idLecon] || lesson.statut
          const prevLessonId = index > 0 ? chapter.lecons[index - 1].idLecon : undefined
          const nextLessonId =
            index < chapter.lecons.length - 1 ? chapter.lecons[index + 1].idLecon : undefined
          return {
            lesson,
            course: structuredClone(course),
            chapter: structuredClone(chapter),
            prevLessonId,
            nextLessonId,
          }
        }
      }
    }
    return null
  },

  async markLessonCompleted(idLecon: number): Promise<void> {
    await delay(100)
    inMemoryProgress[idLecon] = 'TERMINE'
  },
}
