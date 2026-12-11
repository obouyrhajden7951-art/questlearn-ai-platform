/**
 * MOCK GAME SERVICE — QuestLearn AI (Phase 11)
 * Données immersives complètes de l'univers Escape Game pédagogique, cohérentes avec les cours de la Phase 10.
 */

import type {
  GameWorldState,
  GameRoomDetails,
  AICompanionGuide,
} from '../types/game.types'

const delay = (ms = 150) => new Promise((resolve) => setTimeout(resolve, ms))

export const INITIAL_ROOMS: GameRoomDetails[] = [
  {
    idSalle: 1,
    nomSalle: 'Salle 01',
    titreSalle: 'Le Hub d’Initiation — Le Sanctuaire Binaire',
    descriptionSalle: 'Explorez les origines de l’architecture informatique et découvrez les fondamentaux de l’encodage binaire et du modèle de Von Neumann.',
    ambiance: 'MAINFRAME',
    ordreSalle: 1,
    statut: 'COMPLETED',
    progressionPourcentage: 100,
    image3dUrl: 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1200&q=80',
    introductionNarrative: 'Bienvenue au cœur du système central de QuestLearn. Le processeur principal a été déverrouillé avec succès lors de vos sessions initiales.',
    objectifsPedagogiques: [
      'Identifier les registres fondamentaux d’une architecture matérielle',
      'Comprendre le cycle Fetch-Decode-Execute',
      'Valider l’accès au bus d’adresses principal',
    ],
    coursAssocie: {
      idCours: 1,
      titreCours: 'Architecture des Ordinateurs & Systèmes Numériques',
    },
    chapitreAssocie: {
      idChapitre: 1,
      titreChapitre: 'Le Modèle de Von Neumann & Processeurs Modernes',
    },
    missions: [
      {
        idMission: 101,
        titreMission: 'Mission Alpha : Reconnaissance des bus de données',
        descriptionMission: 'Localisez les bus de communication entre l’Unité de Contrôle et l’UAL.',
        objectifPedagogique: 'Distinguer les bus de données, d’adresses et de contrôle.',
        difficulte: 'FACILE',
        statut: 'COMPLETED',
        progression: 100,
        idDefiAssocie: 1,
        dureeEstimeeMinutes: 15,
        recompenseXp: 120,
        etoilesMax: 3,
      },
      {
        idMission: 102,
        titreMission: 'Mission Bêta : L’Énigme de l’Accumulateur',
        descriptionMission: 'Configurez la mémoire tampon pour préparer l’instruction suivante.',
        objectifPedagogique: 'Comprendre le rôle des registres d’états et compteurs de programme.',
        difficulte: 'MOYEN',
        statut: 'COMPLETED',
        progression: 100,
        idDefiAssocie: 2,
        dureeEstimeeMinutes: 20,
        recompenseXp: 150,
        etoilesMax: 3,
      },
    ],
  },
  {
    idSalle: 2,
    nomSalle: 'Salle 02',
    titreSalle: 'Laboratoire Informatique — L’Atelier Assembleur',
    descriptionSalle: 'Pénétrez dans la salle d’exécution machine pour décoder les micro-instructions et reprogrammer les cycles d’horloge défaillants.',
    ambiance: 'CYBER',
    ordreSalle: 2,
    statut: 'IN_PROGRESS',
    progressionPourcentage: 60,
    image3dUrl: 'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?auto=format&fit=crop&w=1200&q=80',
    introductionNarrative: 'Attention : le séquenceur d’instructions du processeur central subit des micro-coupures. Vous devez réaligner les registres généraux avant la surcharge thermique.',
    objectifsPedagogiques: [
      'Analyser le jeu d’instructions x86/ARM de base',
      'Résoudre les dépendances de données dans le pipeline',
      'Dégager l’accès vers la chambre mémoire',
    ],
    coursAssocie: {
      idCours: 1,
      titreCours: 'Architecture des Ordinateurs & Systèmes Numériques',
    },
    chapitreAssocie: {
      idChapitre: 2,
      titreChapitre: 'Assembleur, Jeu d’Instructions (ISA) & Registres',
    },
    missions: [
      {
        idMission: 201,
        titreMission: 'Mission Gamma : Décodage du Jeu d’Instructions',
        descriptionMission: 'Reconstituez la séquence MOV, ADD, CMP pour déverrouiller la vanne d’accès.',
        objectifPedagogique: 'Traduire du pseudocode en instructions machine élémentaires.',
        difficulte: 'MOYEN',
        statut: 'COMPLETED',
        progression: 100,
        idDefiAssocie: 3,
        dureeEstimeeMinutes: 25,
        recompenseXp: 200,
        etoilesMax: 3,
      },
      {
        idMission: 202,
        titreMission: 'Mission Delta : La Défaillance du Pipeline',
        descriptionMission: 'Identifiez le conflit de données (Data Hazard) qui bloque l’unité arithmétique.',
        objectifPedagogique: 'Appliquer une technique de forwarding ou d’insertion de NOP.',
        difficulte: 'DIFFICILE',
        statut: 'IN_PROGRESS',
        progression: 45,
        idDefiAssocie: 4,
        dureeEstimeeMinutes: 30,
        recompenseXp: 250,
        etoilesMax: 3,
      },
    ],
  },
  {
    idSalle: 3,
    nomSalle: 'Salle 03',
    titreSalle: 'Réseau & Communication — Le Labyrinthe des Protocoles',
    descriptionSalle: 'Naviguez à travers le réseau interconnecté, sécurisez les sockets et déjouez les interceptions de paquets malveillants.',
    ambiance: 'QUANTUM',
    ordreSalle: 3,
    statut: 'AVAILABLE',
    progressionPourcentage: 0,
    conditionDeblocage: 'Terminer la Mission Delta de la Salle 02',
    image3dUrl: 'https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=1200&q=80',
    introductionNarrative: 'Les portes blindées du terminal réseau viennent de s’ouvrir. Des paquets corrompus circulent sur la couche transport. Vos compétences d’analyse réseau sont requises.',
    objectifsPedagogiques: [
      'Maîtriser le modèle en couches OSI / TCP-IP',
      'Résoudre un routage dynamique défaillant',
      'Sécuriser une négociation TLS handshake',
    ],
    coursAssocie: {
      idCours: 2,
      titreCours: 'Réseaux Informatiques & Télécommunications',
    },
    missions: [
      {
        idMission: 301,
        titreMission: 'Mission Épsilon : Routage des Paquets Égarés',
        descriptionMission: 'Reconfigurez la table de routage CIDR pour rétablir la communication.',
        objectifPedagogique: 'Calculer les masques de sous-réseaux et adresses de broadcast.',
        difficulte: 'MOYEN',
        statut: 'AVAILABLE',
        progression: 0,
        idDefiAssocie: 5,
        dureeEstimeeMinutes: 20,
        recompenseXp: 180,
        etoilesMax: 3,
      },
      {
        idMission: 302,
        titreMission: 'Mission Zêta : Le Bouclier Cryptographique',
        descriptionMission: 'Reconstituez la chaîne de certificats X.509 pour déchiffrer la sortie.',
        objectifPedagogique: 'Vérifier la validité des autorités de certification et hachages SHA-256.',
        difficulte: 'DIFFICILE',
        statut: 'LOCKED',
        progression: 0,
        idDefiAssocie: 6,
        dureeEstimeeMinutes: 35,
        recompenseXp: 300,
        etoilesMax: 3,
      },
    ],
  },
  {
    idSalle: 4,
    nomSalle: 'Salle 04',
    titreSalle: 'Intelligence Artificielle — Le Cœur Synaptique',
    descriptionSalle: 'Connectez-vous au réseau de neurones matriciel de QuestLearn pour optimiser la fonction de perte et corriger les biais cognitifs.',
    ambiance: 'AI_LAB',
    ordreSalle: 4,
    statut: 'LOCKED',
    progressionPourcentage: 0,
    conditionDeblocage: 'Valider l’ensemble des missions de la Salle 03',
    image3dUrl: 'https://images.unsplash.com/photo-1620712943543-bcc4688e7485?auto=format&fit=crop&w=1200&q=80',
    introductionNarrative: 'Accès restreint. Le sous-système synaptique est sous scellé de sécurité niveau 4. Vous devez d’abord rétablir l’intégrité du réseau.',
    objectifsPedagogiques: [
      'Comprendre la rétropropagation du gradient (backpropagation)',
      'Éviter l’overfitting sur un jeu d’apprentissage',
      'Optimiser les poids d’attention d’un Transformer',
    ],
    coursAssocie: {
      idCours: 3,
      titreCours: 'Intelligence Artificielle & Réseaux de Neurones',
    },
    missions: [
      {
        idMission: 401,
        titreMission: 'Mission Thêta : Descente de Gradient Stochastique',
        descriptionMission: 'Réglez le pas d’apprentissage pour converger vers le minimum global.',
        objectifPedagogique: 'Visualiser la surface d’erreur et ajuster le learning rate.',
        difficulte: 'DIFFICILE',
        statut: 'LOCKED',
        progression: 0,
        dureeEstimeeMinutes: 40,
        recompenseXp: 350,
        etoilesMax: 3,
      },
    ],
  },
  {
    idSalle: 5,
    nomSalle: 'Salle 05',
    titreSalle: 'Laboratoire Avancé — La Chambre Quantique',
    descriptionSalle: 'L’épreuve ultime de l’Escape Game. Superposition de qubits, intrication et résolution d’algorithmes quantiques.',
    ambiance: 'ARCHIVE',
    ordreSalle: 5,
    statut: 'LOCKED',
    progressionPourcentage: 0,
    conditionDeblocage: 'Terminer la Salle 04 avec au moins 12 étoiles au total',
    image3dUrl: 'https://images.unsplash.com/photo-1635070041078-e363dbe005cb?auto=format&fit=crop&w=1200&q=80',
    introductionNarrative: 'La Chambre Quantique reste verrouillée par un champ de confinement. Seuls les étudiants ayant maîtrisé le coeur synaptique pourront y entrer.',
    objectifsPedagogiques: [
      'Appliquer les portes de Hadamard et CNOT',
      'Comprendre l’algorithme de Grover',
      'Libérer le système QuestLearn AI dans son état nominal',
    ],
    missions: [
      {
        idMission: 501,
        titreMission: 'Mission Oméga : L’Intrication Ultime',
        descriptionMission: 'Configurez le circuit quantique pour générer l’état de Bell salvateur.',
        objectifPedagogique: 'Valider l’échappatoire définitive de l’Escape Game.',
        difficulte: 'DIFFICILE',
        statut: 'LOCKED',
        progression: 0,
        dureeEstimeeMinutes: 45,
        recompenseXp: 500,
        etoilesMax: 3,
      },
    ],
  },
]

export const DEMO_AI_COMPANION: AICompanionGuide = {
  idPersonnage: 1,
  nom: 'Ada',
  role: 'Compagnon Tuteur & Guide de l’Escape Game',
  avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=250&q=80',
  messageAccueil: 'Salutations explorateur ! Le système central a subi des anomalies lors de la dernière mise à jour. Nous progressons ensemble pour restaurer chaque secteur du laboratoire.',
  conseilSalleCourante: 'Dans la Salle 02 (Atelier Assembleur), surveillez de près l’ordre séquentiel des instructions. Une simple interversion de registres peut créer un conflit de données dans le pipeline.',
  messagesContextuels: {
    1: 'Secteur 01 stabilisé ! Vos bases sur Von Neumann sont désormais solides.',
    2: 'Vous êtes dans le Laboratoire Assembleur. Concentrez-vous sur la Mission Delta pour déverrouiller la chambre réseau.',
    3: 'La Salle 03 est prête à être explorée ! Préparez vos calculs de sous-réseaux et de masques CIDR.',
    4: 'Ce secteur nécessite l’accréditation du réseau. Terminez d’abord les missions de la Salle 03.',
    5: 'Chambre ultime. Terminez les 4 premières salles avec brio pour ouvrir ce sanctuaire.',
  },
}

let inMemoryRooms = structuredClone(INITIAL_ROOMS)

export const mockGameService = {
  resetForTests() {
    inMemoryRooms = structuredClone(INITIAL_ROOMS)
  },

  async getGameWorld(): Promise<GameWorldState> {
    await delay(120)
    const completedCount = inMemoryRooms.filter((r) => r.statut === 'COMPLETED').length
    const unlockedCount = inMemoryRooms.filter((r) => r.statut !== 'LOCKED').length
    const currentRoom = inMemoryRooms.find((r) => r.statut === 'IN_PROGRESS') || inMemoryRooms[0]

    return {
      idMonde: 'world-nexus-alpha',
      titreMonde: 'QuestLearn AI — Labyrinthe des Connaissances',
      introductionHistoire: 'Une panne critique a scellé les 5 secteurs du complexe informatique QuestLearn. Progressez de salle en salle en résolvant les énigmes scientifiques pour rétablir la matrice centrale.',
      niveauEtudiant: 3,
      titreEtudiant: 'Apprenti Architecte',
      xpActuel: 1450,
      xpProchainNiveau: 2000,
      etoilesTotal: 8,
      sallesTerminees: completedCount,
      sallesDebloquees: unlockedCount,
      totalSalles: inMemoryRooms.length,
      progressionGlobalePourcentage: Math.round(
        inMemoryRooms.reduce((acc, r) => acc + r.progressionPourcentage, 0) / inMemoryRooms.length
      ),
      salleCouranteId: currentRoom.idSalle,
      salles: inMemoryRooms,
      objectifsParcours: [
        'Résoudre le conflit de données dans la Salle 02',
        'Débloquer la Salle 03 (Réseaux & Communication)',
        'Collecter 10 étoiles d’excellence pour le rang supérieur',
      ],
    }
  },

  async getRoomById(roomId: number): Promise<GameRoomDetails | null> {
    await delay(100)
    const room = inMemoryRooms.find((r) => r.idSalle === roomId)
    return room ? structuredClone(room) : null
  },

  async getAICompanion(): Promise<AICompanionGuide> {
    await delay(80)
    return structuredClone(DEMO_AI_COMPANION)
  },

  async canAccessRoom(roomId: number): Promise<{ canAccess: boolean; reason?: string }> {
    await delay(60)
    const room = inMemoryRooms.find((r) => r.idSalle === roomId)
    if (!room) {
      return { canAccess: false, reason: 'Salle inexistante.' }
    }
    if (room.statut === 'LOCKED') {
      return {
        canAccess: false,
        reason: room.conditionDeblocage || 'Cette salle est actuellement verrouillée par les protocoles de sécurité.',
      }
    }
    return { canAccess: true }
  },
}
