import React, { useEffect, useState } from 'react'
import { useParams, useNavigate, useLocation } from 'react-router-dom'
import { studentGameService } from '../services/StudentGameService'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { Alert } from '@/components/ui/Alert'
import { CircularProgress } from '@/components/ui/CircularProgress'
import {
  ArrowLeft,
  Clock,
  Sparkles,
  Star,
  Target,
  ShieldCheck,
  CheckCircle2,
  Lock,
  Play,
  Info,
} from 'lucide-react'
import type { GameMission, GameRoomDetails } from '../types/game.types'

export const GameMissionPage: React.FC = () => {
  const { missionId } = useParams<{ missionId: string }>()
  const navigate = useNavigate()
  const location = useLocation()
  const parsedMissionId = parseInt(missionId || '101', 10)

  const [mission, setMission] = useState<GameMission | null>(
    (location.state as any)?.mission || null
  )
  const [roomId, setRoomId] = useState<number>((location.state as any)?.roomId || 1)
  const [room, setRoom] = useState<GameRoomDetails | null>(null)
  const [isLoading, setIsLoading] = useState(!mission)

  useEffect(() => {
    if (!mission) {
      const fetchMissionDetails = async () => {
        try {
          setIsLoading(true)
          const world = await studentGameService.getGameWorld()
          for (const r of world.salles) {
            const found = r.missions.find((m) => m.idMission === parsedMissionId)
            if (found) {
              setMission(found)
              setRoomId(r.idSalle)
              setRoom(r)
              break
            }
          }
        } catch {
          // Géré par l'état null
        } finally {
          setIsLoading(false)
        }
      }
      fetchMissionDetails()
    }
  }, [mission, parsedMissionId])

  if (isLoading) {
    return (
      <div className="flex-1 flex flex-col items-center justify-center min-h-[60vh] space-y-4">
        <CircularProgress value={75} size={48} variant="accent" showText={false} />
        <p className="text-sm font-semibold text-gray-400 animate-pulse">
          Chargement des spécifications de la mission...
        </p>
      </div>
    )
  }

  if (!mission) {
    return (
      <div className="flex-1 flex flex-col items-center justify-center p-6 max-w-lg mx-auto w-full space-y-4">
        <Alert variant="error" title="Mission introuvable">
          Cette mission n'existe pas ou n'est plus accessible.
        </Alert>
        <Button variant="accent" onClick={() => navigate('/student/game')}>
          Retour au Complexe
        </Button>
      </div>
    )
  }

  return (
    <div className="flex-1 flex flex-col p-4 sm:p-6 lg:p-8 space-y-8 max-w-5xl mx-auto w-full">
      {/* Navigation retour */}
      <div className="flex items-center justify-between border-b border-gray-800 pb-4">
        <Button
          variant="ghost"
          size="sm"
          onClick={() => navigate(`/student/game/rooms/${roomId}`)}
          leftIcon={<ArrowLeft className="w-4 h-4" />}
          className="text-gray-400 hover:text-white"
        >
          Retour à la Salle 0{roomId}
        </Button>

        <div className="flex items-center gap-2">
          <Badge variant="accent" size="sm" className="bg-cyan-500/10 text-cyan-400 border-cyan-500/30">
            Phase 11 : Sas de Mission
          </Badge>
          <Badge variant="default" size="sm" className="text-gray-400 border-gray-700 bg-black/40">
            ID Mission #{mission.idMission}
          </Badge>
        </div>
      </div>

      {/* Carte centrale de présentation de la mission */}
      <div className="relative rounded-3xl border border-cyan-500/30 bg-gradient-to-br from-[#0c1424] via-[#080d18] to-[#04060c] p-6 sm:p-10 shadow-2xl overflow-hidden space-y-6">
        <div className="absolute top-0 right-0 w-80 h-80 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none" />

        <div className="space-y-3 relative z-10">
          <div className="flex flex-wrap items-center gap-2">
            <Badge variant="cyan" size="sm" className="text-cyan-300 border-cyan-500/40">
              Difficulté : {mission.difficulte}
            </Badge>
            {mission.dureeEstimeeMinutes && (
              <span className="flex items-center text-xs text-gray-400">
                <Clock className="w-3.5 h-3.5 mr-1 text-gray-500" />
                Durée estimée : {mission.dureeEstimeeMinutes} min
              </span>
            )}
            {mission.recompenseXp && (
              <span className="flex items-center text-xs text-purple-400 font-semibold">
                <Sparkles className="w-3.5 h-3.5 mr-1" />
                +{mission.recompenseXp} XP à la clé
              </span>
            )}
            {mission.etoilesMax && (
              <span className="flex items-center text-xs text-amber-400 font-semibold">
                <Star className="w-3.5 h-3.5 mr-1 fill-amber-400" />
                {mission.etoilesMax} Étoiles max
              </span>
            )}
          </div>

          <h1 className="text-2xl sm:text-4xl font-black text-white">
            {mission.titreMission}
          </h1>

          <p className="text-sm sm:text-base text-gray-300 leading-relaxed">
            {mission.descriptionMission}
          </p>
        </div>

        {/* Objectif d'apprentissage */}
        <div className="bg-cyan-950/20 border border-cyan-500/20 rounded-2xl p-4 sm:p-5 relative z-10 space-y-2">
          <div className="text-xs font-bold uppercase tracking-wider text-cyan-400 flex items-center gap-2">
            <Target className="w-4 h-4" />
            <span>Compétence Visée</span>
          </div>
          <p className="text-sm text-gray-200">
            {mission.objectifPedagogique}
          </p>
        </div>

        {/* Redirection vers le moteur de défis réel */}
        <div className="bg-purple-950/20 border border-purple-500/30 rounded-2xl p-4 sm:p-5 relative z-10 flex items-start gap-3">
          <Info className="w-5 h-5 text-purple-400 shrink-0 mt-0.5" />
          <div className="space-y-1">
            <div className="text-xs font-bold uppercase tracking-wider text-purple-300">
              Défi Pédagogique
            </div>
            <p className="text-xs sm:text-sm text-purple-200/90 leading-relaxed">
              Le bouton ci-dessous ouvre le défi réel de cette mission (réponses enregistrées et corrigées côté serveur).
            </p>
          </div>
        </div>

        {/* Actions */}
        <div className="pt-4 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-gray-800/80 relative z-10">
          <div className="text-xs text-gray-400">
            Statut actuel : <span className="font-bold text-cyan-400">{mission.statut}</span> ({mission.progression}%)
          </div>

          <div className="flex items-center gap-3 w-full sm:w-auto">
            <Button
              variant="ghost"
              onClick={() => navigate(`/student/game/rooms/${roomId}`)}
              className="w-full sm:w-auto"
            >
              Retour à la salle
            </Button>
            <Button
              variant="accent"
              onClick={() => {
                if (mission.idDefiAssocie) {
                  navigate('/student/challenges', { state: { challengeId: mission.idDefiAssocie } })
                } else {
                  navigate('/student/missions')
                }
              }}
              rightIcon={<Play className="w-4 h-4 fill-black" />}
              className="w-full sm:w-auto bg-gradient-to-r from-cyan-500 to-blue-600 text-black font-extrabold shadow-lg shadow-cyan-500/25 cursor-pointer"
            >
              Lancer l'Énigme
            </Button>
          </div>
        </div>
      </div>
    </div>
  )
}
