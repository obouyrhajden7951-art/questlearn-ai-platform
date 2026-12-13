import React, { useEffect, useState } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import { studentGameService } from '../services/StudentGameService'
import { GameMissionList } from '../components/GameMissionList'
import { GameGuide } from '../components/GameGuide'
import { GameActivityBoard } from '../components/GameActivityBoard'
import { GameAdaStage } from '../components/GameAdaStage'
import { GameStageNav, GameStageDock, GameStageHelp, GameStageXpToast } from '../components/GameStageControls'
import { useGameHud } from '../hooks/useGameHud'
import { CircularProgress } from '@/components/ui/CircularProgress'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { MotionConfig } from 'framer-motion'
import { ArrowLeft, BookOpen, ChevronLeft, ChevronRight, ShieldAlert, Target } from 'lucide-react'
import type { GameRoomDetails, GameMission, GameActivity, AICompanionGuide } from '../types/game.types'

export const GameRoomPage: React.FC = () => {
  const { roomId } = useParams<{ roomId: string }>()
  const navigate = useNavigate()
  const parsedRoomId = parseInt(roomId || '1', 10)
  const TOTAL_ROOMS = 5
  const { setHud, adaOpen, setAdaOpen } = useGameHud()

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

  // La barre supérieure affiche le lieu et la progression de la salle
  useEffect(() => {
    if (!room) return
    setHud({ location: 'Salle des Connaissances', progression: room.progressionPourcentage })
    return () => setHud({})
  }, [room, setHud])

  const handleSelectMission = (mission: GameMission) => {
    if (mission.statut === 'LOCKED') return
    navigate(`/student/game/mission/${mission.idMission}`, {
      state: { roomId: parsedRoomId, mission },
    })
  }

  const handleStartActivity = (activity: GameActivity) => {
    const target = activity.target
    if (!activity.available || !target) return
    if (target.type === 'SIMULATION') {
      navigate(`/student/simulations/${target.idSimulation}`)
    } else {
      navigate('/student/challenges', { state: { challengeId: target.idDefi } })
    }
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

  const activitySubtitle = room.coursAssocie
    ? `Cours : ${room.coursAssocie.titreCours}${room.chapitreAssocie ? ` · Chapitre : ${room.chapitreAssocie.titreChapitre}` : ''}`
    : room.descriptionSalle
  const lastCompleted = [...room.missions].reverse().find((m) => m.statut === 'COMPLETED' && m.recompenseXp)
  const adaMessage = companion
    ? companion.messagesContextuels[room.idSalle] ?? companion.conseilSalleCourante
    : ''

  return (
    <div className="flex-1 flex flex-col pb-12">
      {/* 1. La salle : image conservée, HUD posé par-dessus */}
      <MotionConfig reducedMotion="user">
        <div
          className="relative w-full aspect-video overflow-hidden bg-black mx-auto"
          style={{ containerType: 'inline-size', maxWidth: 'calc(100vh * 16 / 9)' }}
        >
          <img
            src="/videos/classe.jpg"
            alt={`Salle de classe : ${room.titreSalle}`}
            className="w-full h-full object-cover"
          />
          {/* Fondu haut/bas : intègre la barre supérieure et la barre de navigation à l'image */}
          <div className="absolute inset-0 pointer-events-none bg-[linear-gradient(to_bottom,rgba(4,8,20,0.55),transparent_16%,transparent_70%,rgba(4,8,20,0.7))]" />

          {/* Le HUD n'est affiché qu'à partir de lg ; en dessous, la section pédagogique prend le relais */}
          <div className="absolute inset-0 hidden lg:block" style={{ fontSize: 'max(9px, 1.05cqw)' }}>
            <GameActivityBoard
              variant="stage"
              title={room.titreSalle}
              subtitle={activitySubtitle}
              activities={room.activites ?? []}
              onStart={handleStartActivity}
            />

            {companion && <GameAdaStage name={companion.nom} message={adaMessage} open={adaOpen} />}

            <GameStageNav
              hasPrev={parsedRoomId > 1}
              hasNext={parsedRoomId < TOTAL_ROOMS}
              onBack={() => navigate('/student/game')}
              onPrev={() => navigate(`/student/game/rooms/${parsedRoomId - 1}`)}
              onNext={() => navigate(`/student/game/rooms/${parsedRoomId + 1}`)}
            />
            <GameStageHelp />
            {lastCompleted?.recompenseXp ? <GameStageXpToast xp={lastCompleted.recompenseXp} /> : null}
            <GameStageDock onNavigate={navigate} />
          </div>
        </div>
      </MotionConfig>

      {/* Navigation entre salles sur petit écran */}
      <div className="lg:hidden flex items-center justify-between gap-2 px-4 pt-4">
        <Button variant="ghost" size="sm" onClick={() => navigate('/student/game')} leftIcon={<ArrowLeft className="w-4 h-4" />} className="text-white">
          Hall
        </Button>
        <div className="flex gap-2">
          <Button variant="ghost" size="sm" disabled={parsedRoomId <= 1} onClick={() => navigate(`/student/game/rooms/${parsedRoomId - 1}`)} leftIcon={<ChevronLeft className="w-4 h-4" />} className="text-white">
            Précédente
          </Button>
          <Button variant="ghost" size="sm" disabled={parsedRoomId >= TOTAL_ROOMS} onClick={() => navigate(`/student/game/rooms/${parsedRoomId + 1}`)} rightIcon={<ChevronRight className="w-4 h-4" />} className="text-white">
            Suivante
          </Button>
        </div>
      </div>

      {/* 2. Section pédagogique : titre, puis objectifs (gauche) et cours (droite), puis Ada */}
      <div className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 w-full pt-8 space-y-6">
        <header className="space-y-3">
          <div className="flex flex-wrap items-center gap-2">
            <Badge variant="accent" size="sm" className="bg-cyan-500/20 text-cyan-300 border-cyan-500/40">{room.nomSalle}</Badge>
            <Badge variant="success" size="sm" className="bg-emerald-500/20 text-emerald-400 border-emerald-500/30">
              Progression : {room.progressionPourcentage}%
            </Badge>
          </div>
          <h1 className="text-2xl sm:text-3xl font-black !text-white">{room.titreSalle}</h1>
          <p className="text-sm !text-gray-300 italic max-w-3xl">« {room.introductionNarrative} »</p>
        </header>

        {/* Petit écran : le HUD de la scène est masqué, les trois activités passent sous la salle */}
        <div className="lg:hidden">
          <GameActivityBoard
            variant="stacked"
            title={room.titreSalle}
            subtitle={activitySubtitle}
            activities={room.activites ?? []}
            onStart={handleStartActivity}
          />
        </div>

        <section aria-label="Missions de la salle" className="space-y-3">
          <h2 className="text-base font-bold !text-white flex items-center gap-2">
            <Target className="w-5 h-5 text-cyan-400" />
            Missions de la salle
          </h2>
          {room.missions.length > 0 ? (
            <GameMissionList missions={room.missions} onSelectMission={handleSelectMission} />
          ) : (
            <p className="gl-card p-5 text-sm !text-gray-300">Aucun défi publié pour cette salle pour le moment.</p>
          )}
        </section>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
          <section className="gl-card p-5 space-y-4">
            <h2 className="text-base font-bold !text-white flex items-center gap-2">
              <Target className="w-5 h-5 text-cyan-400" />
              Objectifs d’apprentissage
            </h2>
            <ul className="space-y-2.5">
              {room.objectifsPedagogiques.map((obj, i) => (
                <li key={i} className="flex items-start gap-3 text-sm text-gray-200 bg-black/25 p-3 rounded-xl border border-white/5">
                  <span className="w-6 h-6 rounded-full bg-cyan-500/15 text-cyan-300 text-xs font-bold flex items-center justify-center shrink-0">
                    {i + 1}
                  </span>
                  <span>{obj}</span>
                </li>
              ))}
            </ul>
          </section>

          {room.coursAssocie && (
            <section className="gl-card p-5 flex flex-col gap-4">
              <h2 className="text-base font-bold !text-white flex items-center gap-2">
                <BookOpen className="w-5 h-5 text-cyan-400" />
                Cours et chapitre liés
              </h2>
              <div className="space-y-1.5 flex-1">
                <p className="text-lg font-bold !text-white leading-snug">{room.coursAssocie.titreCours}</p>
                {room.chapitreAssocie && (
                  <p className="text-sm !text-gray-400">
                    Chapitre : <span className="text-gray-200">{room.chapitreAssocie.titreChapitre}</span>
                  </p>
                )}
              </div>
              <Button
                variant="outline"
                size="sm"
                onClick={() => navigate(`/student/courses/${room.coursAssocie?.idCours}`)}
                className="w-full border-cyan-500/40 text-cyan-300 hover:bg-cyan-950/30"
              >
                Réviser le cours théorique
              </Button>
            </section>
          )}
        </div>

        {companion && <GameGuide companion={companion} currentRoomId={room.idSalle} />}
      </div>
    </div>
  )
}
