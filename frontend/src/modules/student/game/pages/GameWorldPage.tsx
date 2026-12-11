import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { studentGameService } from '../services/StudentGameService'
import { GameWorldHeader } from '../components/GameWorldHeader'
import { GameMap } from '../components/GameMap'
import { GameRoomPanel } from '../components/GameRoomPanel'
import { GameGuide } from '../components/GameGuide'
import { GameProgress } from '../components/GameProgress'
import { Alert } from '@/components/ui/Alert'
import { CircularProgress } from '@/components/ui/CircularProgress'
import type { GameWorldState, GameRoomDetails, AICompanionGuide } from '../types/game.types'

export const GameWorldPage: React.FC = () => {
  const navigate = useNavigate()
  const [worldState, setWorldState] = useState<GameWorldState | null>(null)
  const [companion, setCompanion] = useState<AICompanionGuide | null>(null)
  const [selectedRoom, setSelectedRoom] = useState<GameRoomDetails | null>(null)
  const [isPanelOpen, setIsPanelOpen] = useState(false)
  const [isLoading, setIsLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    const loadGameData = async () => {
      try {
        setIsLoading(true)
        const [worldData, companionData] = await Promise.all([
          studentGameService.getGameWorld(),
          studentGameService.getAICompanion(),
        ])
        setWorldState(worldData)
        setCompanion(companionData)
      } catch (err: any) {
        setError(err.message || 'Impossible de charger l’univers Escape Game.')
      } finally {
        setIsLoading(false)
      }
    }

    loadGameData()
  }, [])

  const handleSelectRoom = (room: GameRoomDetails) => {
    setSelectedRoom(room)
    setIsPanelOpen(true)
  }

  const handleEnterRoom = async (roomId: number) => {
    const access = await studentGameService.canAccessRoom(roomId)
    if (!access.canAccess) {
      alert(access.reason || 'Cette salle est verrouillée.')
      return
    }
    setIsPanelOpen(false)
    navigate(`/student/game/rooms/${roomId}`)
  }

  if (isLoading) {
    return (
      <div className="flex-1 flex flex-col items-center justify-center min-h-[60vh] space-y-4">
        <CircularProgress value={75} size={48} variant="accent" showText={false} />
        <p className="text-sm font-semibold text-gray-400 animate-pulse">
          Initialisation de l’univers Escape Game QuestLearn AI...
        </p>
      </div>
    )
  }

  if (error || !worldState) {
    return (
      <div className="p-6 max-w-4xl mx-auto w-full">
        <Alert variant="error" title="Erreur de chargement du jeu">
          {error || 'Données introuvables.'}
        </Alert>
      </div>
    )
  }

  return (
    <div className="flex-1 flex flex-col p-4 sm:p-6 lg:p-8 space-y-8 max-w-7xl mx-auto w-full">
      {/* 1. Header du Monde & Métriques */}
      <GameWorldHeader
        worldState={worldState}
        onContinue={(roomId) => handleEnterRoom(roomId)}
      />

      <div className="grid grid-cols-1 lg:grid-cols-4 gap-8">
        {/* 2. Colonne principale : Carte stratégique des salles */}
        <div className="lg:col-span-3 space-y-6">
          <GameMap
            rooms={worldState.salles}
            currentRoomId={worldState.salleCouranteId}
            onSelectRoom={handleSelectRoom}
          />
        </div>

        {/* 3. Colonne latérale : Progression globale & Guide Compagnon */}
        <div className="space-y-6">
          <GameProgress worldState={worldState} />
          {companion && (
            <GameGuide
              companion={companion}
              currentRoomId={worldState.salleCouranteId}
            />
          )}
        </div>
      </div>

      {/* 4. Panneau modal d'inspection d'une salle */}
      <GameRoomPanel
        room={selectedRoom}
        isOpen={isPanelOpen}
        onClose={() => setIsPanelOpen(false)}
        onEnterRoom={handleEnterRoom}
      />
    </div>
  )
}
