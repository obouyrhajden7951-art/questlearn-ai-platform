/**
 * STUDENT GAME SERVICE — QuestLearn AI
 * Connecteur API vers le backend Laravel (/api/etudiant/mon-parcours & /api/etudiant/progress/rooms)
 * avec repli transparent sur MockGameService.
 */

import { apiClient } from '../../../../services/api'
import { mockGameService } from './MockGameService'
import type {
  GameWorldState,
  GameRoomDetails,
  GameActivity,
  AICompanionGuide,
} from '../types/game.types'

/**
 * Construit toujours les trois activités d'une salle, dans cet ordre : QCM, vidéo, simulation.
 * Une activité sans contenu publié reste affichée mais n'est pas disponible.
 */
export const buildRoomActivities = (
  challenges: Array<{ idDefi: number; typeDefi?: string }>,
  simulations: Array<{ id: number; idChapitre?: number; idSalle?: number | null }>,
  idChapitre?: number,
  idSalle?: number,
): GameActivity[] => {
  const qcm = challenges.find((c) => c.typeDefi === 'QCM')
  const video = challenges.find((c) => c.typeDefi === 'VIDEO_INTERACTIVE')
  // Un jeu lié à cette salle passe en premier ; sinon un jeu du chapitre qui n'est lié à aucune salle.
  const simulation =
    (idSalle ? simulations.find((s) => s.idSalle === idSalle) : undefined) ??
    (idChapitre ? simulations.find((s) => !s.idSalle && s.idChapitre === idChapitre) : undefined) ??
    (idChapitre ? undefined : simulations[0])

  return [
    {
      kind: 'QCM',
      source: 'DEFI',
      available: Boolean(qcm),
      target: qcm ? { type: 'DEFI', idDefi: Number(qcm.idDefi) } : undefined,
    },
    {
      kind: 'VIDEO',
      source: 'DEFI',
      available: Boolean(video),
      target: video ? { type: 'DEFI', idDefi: Number(video.idDefi) } : undefined,
    },
    {
      kind: 'SIMULATION',
      source: 'SIMULATION',
      available: Boolean(simulation),
      target: simulation ? { type: 'SIMULATION', idSimulation: Number(simulation.id) } : undefined,
    },
  ]
}

export const studentGameService = {
  /**
   * Récupère l'état complet du monde et de la carte du jeu
   */
  async getGameWorld(): Promise<GameWorldState> {
    try {
      const res = await apiClient.get('/etudiant/mon-parcours')
      const responseData = res.data
      if (responseData && responseData.success && responseData.data) {
        const data = responseData.data
        const etapes = data.etapes || data.salles
        if (Array.isArray(etapes) && etapes.length > 0) {
          const mappedRooms: GameRoomDetails[] = etapes.map((s: any, idx: number) => ({
            idSalle: s.salle?.idSalle ?? idx + 1,
            nomSalle: s.salle?.nomSalle ?? `Salle 0${idx + 1}`,
            titreSalle: s.salle?.nomSalle ?? `Salle 0${idx + 1}`,
            descriptionSalle: s.salle?.descriptionSalleJeu ?? '',
            ambiance: 'CYBER',
            ordreSalle: s.ordreEtapeParcours ?? idx + 1,
            statut:
              s.progression?.statutProgression === 'TERMINEE'
                ? 'COMPLETED'
                : s.progression?.statutProgression === 'EN_COURS'
                  ? 'IN_PROGRESS'
                  : s.progression?.statutProgression === 'DEBLOQUEE'
                    ? 'AVAILABLE'
                    : 'LOCKED',
            progressionPourcentage: s.progression?.statutProgression === 'TERMINEE' ? 100 : 0,
            image3dUrl: s.salle?.image3dUrl || undefined,
            introductionNarrative: s.salle?.descriptionSalleJeu || 'Bienvenue dans cette salle de jeu.',
            objectifsPedagogiques: ['Accomplir les missions requises.'],
            missions: [],
          }))

          const completedCount = mappedRooms.filter((r) => r.statut === 'COMPLETED').length
          const unlockedCount = mappedRooms.filter((r) => r.statut !== 'LOCKED').length
          const currentRoom =
            mappedRooms.find((r) => r.statut === 'IN_PROGRESS') ||
            mappedRooms.find((r) => r.statut === 'AVAILABLE') ||
            mappedRooms[0]

          return {
            idMonde: 'world-server',
            titreMonde: data.parcours?.nomParcours || data.parcours?.titreParcours || 'Univers QuestLearn AI',
            introductionHistoire:
              data.parcours?.descriptionParcours || 'Votre parcours pédagogique interactif.',
            niveauEtudiant: data.progressionGlobale?.niveau ?? 3,
            titreEtudiant: 'Explorateur',
            xpActuel: data.progressionGlobale?.xp ?? 1450,
            xpProchainNiveau: 2000,
            etoilesTotal: data.progressionGlobale?.etoiles ?? 5,
            sallesTerminees: completedCount,
            sallesDebloquees: unlockedCount,
            totalSalles: mappedRooms.length,
            progressionGlobalePourcentage:
              data.progressionGlobale?.pourcentage ??
              Math.round((completedCount / mappedRooms.length) * 100),
            salleCouranteId: currentRoom.idSalle,
            salles: mappedRooms,
            objectifsParcours: ['Résoudre les énigmes en cours'],
          }
        }
      }
      return await mockGameService.getGameWorld()
    } catch {
      return await mockGameService.getGameWorld()
    }
  },

  async getRoomById(roomId: number): Promise<GameRoomDetails | null> {
    const mockRoom = await mockGameService.getRoomById(roomId)
    if (!mockRoom) return null

    // 1. La salle réelle (créée par l'admin), son chapitre et son cours, via le parcours de l'étudiant
    let dbSalle: any = null
    let dbParcours: any = null
    try {
      const res = await apiClient.get('/etudiant/mon-parcours')
      const data = res.data?.data
      const etapes = data?.etapes || data?.salles
      if (res.data?.success && Array.isArray(etapes)) {
        dbSalle = etapes.find((e: any) => Number(e.salle?.idSalle) === roomId)?.salle ?? null
        dbParcours = data.parcours ?? null
      }
    } catch {
      // Hors ligne : on garde les données de démonstration
    }

    // 2. Les défis validés de cette salle (QCM, vidéo interactive, etc.)
    let roomChallenges: any[] = []
    let challengeMissions: GameRoomDetails['missions'] = []
    try {
      const response = await apiClient.get('/etudiant/defis')
      const payload = response.data?.data
      const challenges = Array.isArray(payload?.data) ? payload.data : Array.isArray(payload) ? payload : []
      roomChallenges = challenges.filter((challenge: any) => Number(challenge.idSalle ?? challenge.salle?.idSalle) === roomId)
      challengeMissions = roomChallenges.map((challenge: any) => ({
        idMission: Number(challenge.idDefi),
        titreMission: challenge.titreDefi,
        descriptionMission: challenge.consigne || '',
        objectifPedagogique: 'Réaliser le défi pédagogique associé à cette salle.',
        difficulte: 'MOYEN' as const,
        statut: 'AVAILABLE' as const,
        progression: 0,
        idDefiAssocie: Number(challenge.idDefi),
      }))
    } catch {
      // Défis indisponibles : la salle reste affichée
    }

    // 3. Les simulations publiées pour le cours de l'étudiant
    let simulations: Array<{ id: number; idChapitre?: number; idSalle?: number | null }> = []
    try {
      const res = await apiClient.get('/etudiant/simulations')
      simulations = Array.isArray(res.data?.data) ? res.data.data : []
    } catch {
      // Aucune simulation publiée ou non accessible : la carte « Jeu » sera indisponible
    }

    // Salle trouvée en base : ses informations (nom, cours, chapitre) et ses seuls défis remplacent les données de démonstration.
    const room: GameRoomDetails = dbSalle
      ? {
          ...mockRoom,
          nomSalle: dbSalle.nomSalle ?? mockRoom.nomSalle,
          titreSalle: dbSalle.nomSalle ?? mockRoom.titreSalle,
          descriptionSalle: dbSalle.descriptionSalleJeu || '',
          introductionNarrative: dbSalle.descriptionSalleJeu || mockRoom.introductionNarrative,
          coursAssocie: dbParcours?.idCours
            ? { idCours: Number(dbParcours.idCours), titreCours: dbParcours.titreCours || `Cours #${dbParcours.idCours}` }
            : undefined,
          chapitreAssocie: dbSalle.chapitre
            ? { idChapitre: Number(dbSalle.chapitre.idChapitre), titreChapitre: dbSalle.chapitre.titreChapitre }
            : undefined,
          missions: challengeMissions,
        }
      : { ...mockRoom, missions: [...challengeMissions, ...mockRoom.missions] }

    return {
      ...room,
      activites: buildRoomActivities(roomChallenges, simulations, room.chapitreAssocie?.idChapitre, roomId),
    }
  },

  async getAICompanion(): Promise<AICompanionGuide> {
    try {
      return await mockGameService.getAICompanion()
    } catch {
      return await mockGameService.getAICompanion()
    }
  },

  async canAccessRoom(roomId: number): Promise<{ canAccess: boolean; reason?: string }> {
    return await mockGameService.canAccessRoom(roomId)
  },
}
