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
  AICompanionGuide,
} from '../types/game.types'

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
    const room = await mockGameService.getRoomById(roomId)
    if (!room) return null
    try {
      const response = await apiClient.get('/etudiant/defis')
      const payload = response.data?.data
      const challenges = Array.isArray(payload?.data) ? payload.data : Array.isArray(payload) ? payload : []
      const roomChallenges = challenges.filter((challenge: any) => Number(challenge.idSalle ?? challenge.salle?.idSalle) === roomId)
      const challengeMissions = roomChallenges.map((challenge: any) => ({
        idMission: Number(challenge.idDefi),
        titreMission: challenge.titreDefi,
        descriptionMission: challenge.consigne || '',
        objectifPedagogique: 'Réaliser le défi pédagogique associé à cette salle.',
        difficulte: 'MOYEN' as const,
        statut: 'AVAILABLE' as const,
        progression: 0,
        idDefiAssocie: Number(challenge.idDefi),
      }))
      return { ...room, missions: [...challengeMissions, ...room.missions] }
    } catch {
      return room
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
