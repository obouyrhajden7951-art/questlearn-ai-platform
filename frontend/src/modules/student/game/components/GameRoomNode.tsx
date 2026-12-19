import React from 'react'
import { Lock, CheckCircle2, Play, AlertCircle, ArrowUpRight, BookOpen, Gamepad2, Layers } from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import type { GameRoomDetails } from '../types/game.types'

interface GameRoomNodeProps {
  room: GameRoomDetails
  isCurrent: boolean
  onClick: () => void
}

export const GameRoomNode: React.FC<GameRoomNodeProps> = ({ room, isCurrent, onClick }) => {
  const isLocked = room.statut === 'LOCKED'
  const isCompleted = room.statut === 'COMPLETED'
  const isInProgress = room.statut === 'IN_PROGRESS'
  const isAvailable = room.statut === 'AVAILABLE'

  // Styles de bordure et d'effet selon le statut
  const getContainerStyles = () => {
    if (isLocked) {
      return 'border-gray-800 bg-[#0d1117]/80 opacity-75 grayscale hover:grayscale-0 hover:opacity-90'
    }
    if (isInProgress) {
      return 'border-cyan-500/80 bg-gradient-to-b from-[#0a1628] to-[#050b14] shadow-xl shadow-cyan-500/20 ring-2 ring-cyan-500/30'
    }
    if (isCompleted) {
      return 'border-emerald-500/40 bg-gradient-to-b from-[#061712] to-[#040d0a] shadow-lg shadow-emerald-500/10'
    }
    return 'border-blue-500/40 bg-gradient-to-b from-[#081220] to-[#040810] hover:border-blue-400'
  }

  const getStatusBadge = () => {
    if (isLocked) {
      return (
        <Badge variant="default" size="sm" className="bg-gray-900/80 text-gray-400 border-gray-700">
          <Lock className="w-3 h-3 mr-1 text-gray-500" />
          Verrouillée
        </Badge>
      )
    }
    if (isCompleted) {
      return (
        <Badge variant="success" size="sm" className="bg-emerald-500/10 text-emerald-400 border-emerald-500/30">
          <CheckCircle2 className="w-3 h-3 mr-1" />
          Terminée
        </Badge>
      )
    }
    if (isInProgress) {
      return (
        <Badge variant="accent" size="sm" className="bg-cyan-500/20 text-cyan-300 border-cyan-500/50 animate-pulse">
          <Play className="w-3 h-3 mr-1 fill-cyan-400" />
          En cours
        </Badge>
      )
    }
    return (
      <Badge variant="cyan" size="sm" className="bg-blue-500/10 text-blue-400 border-blue-500/30">
        Disponible
      </Badge>
    )
  }

  return (
    <div
      onClick={onClick}
      role="button"
      tabIndex={0}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault()
          onClick()
        }
      }}
      className={`relative group rounded-2xl border transition-all duration-300 p-5 cursor-pointer flex flex-col justify-between overflow-hidden [transform-style:preserve-3d] hover:[transform:rotateX(7deg)_rotateY(-9deg)_translateY(-6px)] hover:shadow-2xl hover:shadow-cyan-500/20 ${isInProgress ? 'ql-float-3d' : ''} ${getContainerStyles()}`}
    >
      {/* Halo d'ambiance si en cours */}
      {isInProgress && (
        <div className="absolute top-0 right-0 w-32 h-32 bg-cyan-500/15 rounded-full blur-2xl pointer-events-none" />
      )}

      {/* Header carte */}
      <div className="space-y-3 relative z-10 [transform:translateZ(30px)]">
        <div className="flex items-center justify-between gap-2">
          <div className="flex items-center gap-2">
            <span className="text-xs font-black tracking-wider uppercase text-cyan-400">
              {room.nomSalle}
            </span>
            {isCurrent && (
              <span className="px-2 py-0.5 text-[10px] font-black rounded-full bg-cyan-400 text-black uppercase">
                Actuelle
              </span>
            )}
          </div>
          {getStatusBadge()}
        </div>

        {/* Image miniature avec overlay */}
        <div className="relative h-28 w-full rounded-xl overflow-hidden border border-gray-800 [transform:translateZ(16px)]">
          {room.image3dUrl ? (
            <img
              src={room.image3dUrl}
              alt={room.titreSalle}
              className="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
          ) : (
            <div className="w-full h-full bg-gradient-to-br from-[#0B1228] via-[#151A2E] to-[#1E1B4B] flex items-center justify-center">
              <Gamepad2 className="w-12 h-12 text-cyan-400/50" />
            </div>
          )}
          <div className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent" />
          <div className="absolute bottom-2 left-2 right-2 flex items-center justify-between text-xs text-white">
            <span className="font-semibold truncate pr-2">{room.missions.length} Missions</span>
            <span className="font-bold text-cyan-300">{room.progressionPourcentage}%</span>
          </div>
        </div>

        {/* Titre et description */}
        <div>
          <h3 className="text-base font-bold text-white group-hover:text-cyan-300 transition-colors line-clamp-1">
            {room.titreSalle}
          </h3>
          <p className="text-xs text-gray-400 mt-1 line-clamp-2 leading-relaxed">
            {room.descriptionSalle}
          </p>
        </div>

        {/* Relation cours / chapitre */}
        {room.coursAssocie && (
          <div className="flex items-center gap-1.5 text-[11px] text-gray-500 bg-black/40 px-2.5 py-1.5 rounded-lg border border-gray-800/80">
            <BookOpen className="w-3.5 h-3.5 text-cyan-500 shrink-0" />
            <span className="truncate">{room.coursAssocie.titreCours}</span>
          </div>
        )}
      </div>

      {/* Footer avec jauge de progression ou condition de déblocage */}
      <div className="mt-4 pt-3 border-t border-gray-800/80 relative z-10 space-y-2 [transform:translateZ(22px)]">
        {isLocked ? (
          <div className="flex items-start gap-1.5 text-xs text-amber-400/90 bg-amber-500/10 p-2 rounded-lg border border-amber-500/20">
            <AlertCircle className="w-4 h-4 shrink-0 mt-0.5" />
            <span className="text-[11px] leading-tight">
              {room.conditionDeblocage || 'Prérequis non validés.'}
            </span>
          </div>
        ) : (
          <div className="space-y-1">
            <div className="flex justify-between text-[11px] text-gray-400">
              <span>Complétion secteur</span>
              <span className="font-semibold text-white">{room.progressionPourcentage}%</span>
            </div>
            <div className="w-full h-1.5 bg-gray-800 rounded-full overflow-hidden">
              <div
                className={`h-full rounded-full transition-all duration-500 ${
                  isCompleted ? 'bg-emerald-400' : 'bg-gradient-to-r from-cyan-500 to-blue-500'
                }`}
                style={{ width: `${room.progressionPourcentage}%` }}
              />
            </div>
          </div>
        )}

        <div className="flex items-center justify-between pt-1">
          <span className="text-[11px] text-gray-500">
            {room.missions.filter((m) => m.statut === 'COMPLETED').length} / {room.missions.length} résolues
          </span>
          <span className="text-xs font-semibold text-cyan-400 group-hover:translate-x-0.5 transition-transform flex items-center gap-0.5">
            {isLocked ? 'Voir prérequis' : 'Explorer'}
            <ArrowUpRight className="w-3.5 h-3.5" />
          </span>
        </div>
      </div>
    </div>
  )
}
