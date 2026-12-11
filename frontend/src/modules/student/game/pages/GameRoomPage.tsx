import React, { useEffect, useState } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import { studentGameService } from '../services/StudentGameService'
import { GameMissionList } from '../components/GameMissionList'
import { GameGuide } from '../components/GameGuide'
import { Alert } from '@/components/ui/Alert'
import { CircularProgress } from '@/components/ui/CircularProgress'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import {
  ArrowLeft,
  BookOpen,
  Target,
  Sparkles,
  ChevronLeft,
  ChevronRight,
  ShieldAlert,
  Layers,
  Lock,
} from 'lucide-react'
import type { GameRoomDetails, GameMission, AICompanionGuide } from '../types/game.types'

export const GameRoomPage: React.FC = () => {
  const { roomId } = useParams<{ roomId: string }>()
  const navigate = useNavigate()
  const parsedRoomId = parseInt(roomId || '1', 10)

  const [room, setRoom] = useState<GameRoomDetails | null>(null)
  const [companion, setCompanion] = useState<AICompanionGuide | null>(null)
  const [isLoading, setIsLoading] = useState(true)
  const [accessDeniedReason, setAccessDeniedReason] = useState<string | null>(null)

  useEffect(() => {
    const fetchRoom = async () => {
      try {
        setIsLoading(true)
        setAccessDeniedReason(null)

        // Vérification de sécurité d'accès à la salle
        const accessCheck = await studentGameService.canAccessRoom(parsedRoomId)
        if (!accessCheck.canAccess) {
          setAccessDeniedReason(accessCheck.reason || 'Cette salle est verrouillée.')
          setIsLoading(false)
          return
        }

        const [roomData, companionData] = await Promise.all([
          studentGameService.getRoomById(parsedRoomId),
          studentGameService.getAICompanion(),
        ])

        if (!roomData) {
          setAccessDeniedReason('Salle introuvable dans le complexe.')
        } else {
          setRoom(roomData)
        }
        setCompanion(companionData)
      } catch (err: any) {
        setAccessDeniedReason(err.message || 'Erreur lors du chargement de la salle.')
      } finally {
        setIsLoading(false)
      }
    }

    fetchRoom()
  }, [parsedRoomId])

  const handleSelectMission = (mission: GameMission) => {
    if (mission.statut === 'LOCKED') return
    navigate(`/student/game/mission/${mission.idMission}`, {
      state: { roomId: parsedRoomId, mission },
    })
  }

  if (isLoading) {
    return (
      <div className="flex-1 flex flex-col items-center justify-center min-h-[60vh] space-y-4">
        <CircularProgress value={75} size={48} variant="accent" showText={false} />
        <p className="text-sm font-semibold text-gray-400 animate-pulse">
          Ouverture du sas de sécurité et synchronisation de l’environnement...
        </p>
      </div>
    )
  }

  if (accessDeniedReason || !room) {
    return (
      <div className="flex-1 flex flex-col items-center justify-center p-6 max-w-2xl mx-auto w-full space-y-6">
        <div className="p-4 rounded-full bg-amber-500/10 border border-amber-500/30 text-amber-400">
          <ShieldAlert className="w-12 h-12" />
        </div>
        <div className="text-center space-y-2">
          <h2 className="text-2xl font-black text-white">Accès Non Autorisé</h2>
          <p className="text-sm text-gray-400 max-w-md mx-auto">
            {accessDeniedReason || 'Ce secteur requiert la validation préalable des étapes antérieures.'}
          </p>
        </div>
        <Button
          variant="accent"
          onClick={() => navigate('/student/game')}
          leftIcon={<ArrowLeft className="w-4 h-4" />}
          className="cursor-pointer"
        >
          Retour à la Carte du Complexe
        </Button>
      </div>
    )
  }

  return (
    <div className="flex-1 flex flex-col space-y-8 pb-12">
      {/* 1. Hero Bannière immersive de la salle */}
      <div className="relative h-72 sm:h-96 w-full overflow-hidden border-b border-gray-800">
        <img
          src={room.image3dUrl || 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1600&q=80'}
          alt={room.titreSalle}
          className="w-full h-full object-cover object-center"
        />
        <div className="absolute inset-0 bg-gradient-to-t from-[#070A12] via-[#070A12]/60 to-black/40" />

        <div className="absolute top-6 left-4 sm:left-8 right-4 sm:right-8 flex items-center justify-between">
          <Button
            variant="ghost"
            size="sm"
            onClick={() => navigate('/student/game')}
            leftIcon={<ArrowLeft className="w-4 h-4" />}
            className="text-gray-300 hover:text-white bg-black/40 backdrop-blur-md border border-gray-700/60"
          >
            Carte du Complexe
          </Button>

          <div className="flex items-center gap-2">
            <Button
              variant="ghost"
              size="sm"
              disabled={parsedRoomId <= 1}
              onClick={() => navigate(`/student/game/rooms/${parsedRoomId - 1}`)}
              leftIcon={<ChevronLeft className="w-4 h-4" />}
              className="text-gray-300 hover:text-white bg-black/40 backdrop-blur-md border border-gray-700/60"
            >
              Salle préc.
            </Button>
            <Button
              variant="ghost"
              size="sm"
              disabled={parsedRoomId >= 5}
              onClick={() => navigate(`/student/game/rooms/${parsedRoomId + 1}`)}
              rightIcon={<ChevronRight className="w-4 h-4" />}
              className="text-gray-300 hover:text-white bg-black/40 backdrop-blur-md border border-gray-700/60"
            >
              Salle suiv.
            </Button>
          </div>
        </div>

        <div className="absolute bottom-6 left-4 sm:left-8 right-4 sm:right-8 space-y-3 max-w-4xl">
          <div className="flex flex-wrap items-center gap-2">
            <Badge variant="accent" size="sm" className="bg-cyan-500/20 text-cyan-300 border-cyan-500/40">
              {room.nomSalle}
            </Badge>
            <Badge variant="default" size="sm" className="bg-black/40 text-gray-300 border-gray-700">
              Ambiance : {room.ambiance}
            </Badge>
            <Badge variant="success" size="sm" className="bg-emerald-500/20 text-emerald-400 border-emerald-500/30">
              Progression : {room.progressionPourcentage}%
            </Badge>
          </div>

          <h1 className="text-2xl sm:text-4xl font-black text-white leading-tight">
            {room.titreSalle}
          </h1>

          <p className="text-xs sm:text-sm text-gray-300 italic bg-black/50 p-3 rounded-xl border border-gray-800/80 backdrop-blur-sm max-w-2xl">
            « {room.introductionNarrative} »
          </p>
        </div>
      </div>

      {/* 2. Contenu principal de la salle */}
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full grid grid-cols-1 lg:grid-cols-3 gap-8">
        {/* Colonne gauche (2/3) : Liste des missions & objectifs */}
        <div className="lg:col-span-2 space-y-8">
          {/* Objectifs didactiques */}
          <div className="rounded-2xl border border-gray-800 bg-[#0d121d]/80 p-5 space-y-3">
            <h3 className="text-sm font-bold uppercase tracking-wider text-gray-300 flex items-center gap-2">
              <Target className="w-4 h-4 text-cyan-400" />
              Objectifs d'Évasion du Secteur
            </h3>
            <ul className="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
              {room.objectifsPedagogiques.map((obj, i) => (
                <li
                  key={i}
                  className="flex items-start gap-2 text-xs sm:text-sm text-gray-300 bg-black/30 p-3 rounded-xl border border-gray-800/60"
                >
                  <span className="w-5 h-5 rounded-full bg-cyan-500/15 text-cyan-400 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">
                    {i + 1}
                  </span>
                  <span>{obj}</span>
                </li>
              ))}
            </ul>
          </div>

          {/* Liste des missions disponibles */}
          <GameMissionList
            missions={room.missions}
            onSelectMission={handleSelectMission}
          />
        </div>

        {/* Colonne droite (1/3) : Cours associé & Guide tuteur IA */}
        <div className="space-y-6">
          {room.coursAssocie && (
            <div className="rounded-2xl border border-cyan-500/20 bg-gradient-to-br from-[#0c1322] to-[#04060a] p-5 space-y-3">
              <div className="flex items-center gap-2 text-cyan-400 text-xs font-bold uppercase tracking-wider">
                <BookOpen className="w-4 h-4" />
                <span>Cours & Chapitre Liés</span>
              </div>
              <h4 className="text-base font-bold text-white">
                {room.coursAssocie.titreCours}
              </h4>
              {room.chapitreAssocie && (
                <p className="text-xs text-gray-400">
                  Chapitre : <span className="text-gray-200">{room.chapitreAssocie.titreChapitre}</span>
                </p>
              )}
              <Button
                variant="outline"
                size="sm"
                onClick={() => navigate(`/student/courses/${room.coursAssocie?.idCours}`)}
                className="w-full text-xs border-cyan-500/30 text-cyan-300 hover:bg-cyan-950/30"
              >
                Réviser le cours théorique
              </Button>
            </div>
          )}

          {/* Guide Tuteur IA */}
          {companion && (
            <GameGuide
              companion={companion}
              currentRoomId={room.idSalle}
            />
          )}
        </div>
      </div>
    </div>
  )
}
