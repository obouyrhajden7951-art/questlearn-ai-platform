import React from 'react'
import {
  Lock,
  CheckCircle2,
  Play,
  Clock,
  Sparkles,
  Star,
  Target,
  ArrowRight,
  Shield,
} from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import type { GameMission } from '../types/game.types'

interface GameMissionListProps {
  missions: GameMission[]
  onSelectMission: (mission: GameMission) => void
}

export const GameMissionList: React.FC<GameMissionListProps> = ({ missions, onSelectMission }) => {
  const getDifficultyBadge = (diff: GameMission['difficulte']) => {
    switch (diff) {
      case 'FACILE':
        return (
          <Badge variant="success" size="sm" className="bg-emerald-500/10 text-emerald-400 border-emerald-500/30">
            Facile
          </Badge>
        )
      case 'MOYEN':
        return (
          <Badge variant="warning" size="sm" className="bg-amber-500/10 text-amber-400 border-amber-500/30">
            Moyen
          </Badge>
        )
      case 'DIFFICILE':
        return (
          <Badge variant="danger" size="sm" className="bg-rose-500/10 text-rose-400 border-rose-500/30">
            Difficile
          </Badge>
        )
    }
  }

  const getStatusBadge = (status: GameMission['statut']) => {
    switch (status) {
      case 'COMPLETED':
        return (
          <Badge variant="success" size="sm" className="bg-emerald-500/15 text-emerald-400 border-emerald-500/30">
            <CheckCircle2 className="w-3 h-3 mr-1" />
            Accomplie
          </Badge>
        )
      case 'IN_PROGRESS':
        return (
          <Badge variant="accent" size="sm" className="bg-cyan-500/20 text-cyan-300 border-cyan-500/50 animate-pulse">
            <Play className="w-3 h-3 mr-1 fill-cyan-400" />
            En cours
          </Badge>
        )
      case 'AVAILABLE':
        return (
          <Badge variant="cyan" size="sm" className="bg-blue-500/10 text-blue-400 border-blue-500/30">
            Accessible
          </Badge>
        )
      case 'LOCKED':
        return (
          <Badge variant="default" size="sm" className="bg-gray-800/80 text-gray-400 border-gray-700">
            <Lock className="w-3 h-3 mr-1 text-gray-500" />
            Verrouillée
          </Badge>
        )
    }
  }

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between">
        <div>
          <h3 className="text-lg font-bold text-white flex items-center gap-2">
            <span>Missions d'Évasion de la Salle</span>
            <span className="text-xs px-2.5 py-0.5 rounded-full bg-cyan-500/10 text-cyan-400 border border-cyan-500/20 font-bold">
              {missions.length} Missions
            </span>
          </h3>
          <p className="text-xs text-gray-400 mt-0.5">
            Accomplissez chaque mission pour débloquer les verrous et passer au secteur suivant.
          </p>
        </div>
      </div>

      <div className="space-y-3">
        {missions.map((mission) => {
          const isLocked = mission.statut === 'LOCKED'
          const isCompleted = mission.statut === 'COMPLETED'
          const isInProgress = mission.statut === 'IN_PROGRESS'

          return (
            <div
              key={mission.idMission}
              className={`rounded-2xl border p-4 sm:p-5 transition-all duration-300 ${
                isLocked
                  ? 'border-gray-800/80 bg-[#0a0d14]/60 opacity-70'
                  : isInProgress
                    ? 'border-cyan-500/60 bg-gradient-to-r from-[#0a1628] to-[#060c16] shadow-lg shadow-cyan-500/10'
                    : isCompleted
                      ? 'border-emerald-500/30 bg-gradient-to-r from-[#05140f] to-[#030906]'
                      : 'border-gray-800 bg-[#0d121d] hover:border-cyan-500/40'
              }`}
            >
              <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div className="space-y-1.5 flex-1">
                  <div className="flex flex-wrap items-center gap-2">
                    {getStatusBadge(mission.statut)}
                    {getDifficultyBadge(mission.difficulte)}
                    {mission.dureeEstimeeMinutes && (
                      <span className="flex items-center text-xs text-gray-400">
                        <Clock className="w-3.5 h-3.5 mr-1 text-gray-500" />
                        ~{mission.dureeEstimeeMinutes} min
                      </span>
                    )}
                    {mission.recompenseXp && (
                      <span className="flex items-center text-xs text-purple-400 font-semibold">
                        <Sparkles className="w-3.5 h-3.5 mr-1" />
                        +{mission.recompenseXp} XP
                      </span>
                    )}
                    {mission.etoilesMax && (
                      <span className="flex items-center text-xs text-amber-400 font-semibold">
                        <Star className="w-3.5 h-3.5 mr-1 fill-amber-400" />
                        jusqu'à {mission.etoilesMax} ⭐
                      </span>
                    )}
                  </div>

                  <h4 className="text-base font-bold text-white">
                    {mission.titreMission}
                  </h4>

                  <p className="text-xs sm:text-sm text-gray-300 leading-relaxed">
                    {mission.descriptionMission}
                  </p>

                  <div className="flex items-center gap-1.5 text-xs text-cyan-400 pt-1">
                    <Target className="w-3.5 h-3.5 shrink-0" />
                    <span className="font-medium">Objectif : {mission.objectifPedagogique}</span>
                  </div>
                </div>

                {/* Bouton d'action */}
                <div className="flex sm:flex-col items-center sm:items-end justify-between sm:justify-center gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-gray-800/80">
                  {!isLocked && (
                    <div className="text-xs text-gray-400 sm:text-right">
                      Progression : <span className="font-bold text-white">{mission.progression}%</span>
                    </div>
                  )}

                  <Button
                    size="sm"
                    variant={isInProgress ? 'accent' : isCompleted ? 'outline' : isLocked ? 'ghost' : 'accent'}
                    disabled={isLocked}
                    onClick={() => onSelectMission(mission)}
                    rightIcon={!isLocked ? <ArrowRight className="w-4 h-4" /> : undefined}
                    leftIcon={isLocked ? <Lock className="w-3.5 h-3.5" /> : undefined}
                    className={`cursor-pointer ${
                      isInProgress
                        ? 'bg-gradient-to-r from-cyan-500 to-blue-600 text-black font-extrabold shadow-md shadow-cyan-500/20'
                        : isCompleted
                          ? 'border-emerald-500/40 text-emerald-300 hover:bg-emerald-950/20'
                          : ''
                    }`}
                  >
                    {isCompleted ? 'Rejouer la mission' : isInProgress ? 'Continuer' : isLocked ? 'Verrouillée' : 'Démarrer'}
                  </Button>
                </div>
              </div>
            </div>
          )
        })}
      </div>
    </div>
  )
}
