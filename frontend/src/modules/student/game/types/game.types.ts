/**
 * TYPES ESCAPE GAME ÉTUDIANT — QuestLearn AI (Phase 11)
 * Définition des types pour l'univers de jeu, les salles, les missions, la progression et le compagnon IA.
 */

export type RoomStatus = 'LOCKED' | 'AVAILABLE' | 'IN_PROGRESS' | 'COMPLETED'

export type MissionDifficulty = 'FACILE' | 'MOYEN' | 'DIFFICILE'

export type MissionStatus = 'LOCKED' | 'AVAILABLE' | 'IN_PROGRESS' | 'COMPLETED'

export interface GameMission {
  idMission: number
  titreMission: string
  descriptionMission: string
  objectifPedagogique: string
  difficulte: MissionDifficulty
  statut: MissionStatus
  progression: number // 0 à 100
  idDefiAssocie?: number
  dureeEstimeeMinutes?: number
  recompenseXp?: number
  etoilesMax?: number
}

export interface GameRoomDetails {
  idSalle: number
  nomSalle: string
  titreSalle: string
  descriptionSalle: string
  ambiance: 'CYBER' | 'QUANTUM' | 'AI_LAB' | 'ARCHIVE' | 'MAINFRAME'
  ordreSalle: number
  statut: RoomStatus
  progressionPourcentage: number
  conditionDeblocage?: string
  image3dUrl?: string
  scene3dUrl?: string
  introductionNarrative: string
  objectifsPedagogiques: string[]
  coursAssocie?: {
    idCours: number
    titreCours: string
  }
  chapitreAssocie?: {
    idChapitre: number
    titreChapitre: string
  }
  missions: GameMission[]
}

export interface GameWorldState {
  idMonde: string
  titreMonde: string
  introductionHistoire: string
  niveauEtudiant: number
  titreEtudiant: string
  xpActuel: number
  xpProchainNiveau: number
  etoilesTotal: number
  sallesTerminees: number
  sallesDebloquees: number
  totalSalles: number
  progressionGlobalePourcentage: number
  salleCouranteId: number
  salles: GameRoomDetails[]
  objectifsParcours: string[]
}

export interface AICompanionGuide {
  idPersonnage: number
  nom: string
  role: string
  avatar: string
  messageAccueil: string
  conseilSalleCourante: string
  messagesContextuels: Record<number, string> // idSalle -> message
}
