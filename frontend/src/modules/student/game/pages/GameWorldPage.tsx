import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { studentGameService } from '../services/StudentGameService'
import { GameWorldHeader } from '../components/GameWorldHeader'
import { GameGuide } from '../components/GameGuide'
import { GameProgress } from '../components/GameProgress'
import { HallStage } from '../components/GameCinematic'
import { Alert } from '@/components/ui/Alert'
import { CircularProgress } from '@/components/ui/CircularProgress'
import type { GameWorldState, AICompanionGuide } from '../types/game.types'

export const GameWorldPage: React.FC = () => {
  const navigate = useNavigate()
  const [worldState, setWorldState] = useState<GameWorldState | null>(null)
  const [companion, setCompanion] = useState<AICompanionGuide | null>(null)
  const [hint, setHint] = useState<string | null>(null)
  const [enteringRoomId, setEnteringRoomId] = useState<number | null>(null)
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

  const handleEnterRoom = async (roomId: number) => {
    const access = await studentGameService.canAccessRoom(roomId)
    if (!access.canAccess) {
      alert(access.reason || 'Cette salle est verrouillée.')
      return
    }
    if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
      navigate(`/student/game/rooms/${roomId}`)
      return
    }
    setEnteringRoomId(roomId)
  }

  if (isLoading) {
    return (
      <div className="flex-1 flex flex-col items-center justify-center min-h-[60vh] space-y-4">
        <CircularProgress value={75} size={48} variant="accent" showText={false} />
        <p className="text-sm font-semibold text-slate-400 animate-pulse">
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
      {/* Header du Monde & Métriques */}
      <GameWorldHeader
        worldState={worldState}
        onContinue={(roomId) => handleEnterRoom(roomId)}
      />

      <HallStage
        rooms={worldState.salles}
        currentRoomId={worldState.salleCouranteId}
        entering={enteringRoomId !== null}
        onEnterDone={() => navigate(`/student/game/rooms/${enteringRoomId}`)}
        onSelectRoom={(room, locked) => {
          if (locked) {
            setHint('Cette salle est fermée. Terminez d’abord la salle précédente pour ouvrir la porte.')
            return
          }
          setHint(null)
          handleEnterRoom(room.idSalle)
        }}
      />
      <p className="text-sm text-slate-300 -mt-4" role="status">
        {hint || 'Cliquez sur une porte ouverte pour entrer dans la salle de classe.'}
      </p>

      {/* Progression globale & Guide Compagnon */}
      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        <GameProgress worldState={worldState} />
        {companion && (
          <GameGuide
            companion={companion}
            currentRoomId={worldState.salleCouranteId}
          />
        )}
      </div>
    </div>
  )
}
