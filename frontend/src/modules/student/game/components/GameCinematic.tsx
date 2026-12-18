import React, { useEffect, useRef, useState } from 'react'
import { Lock, Check, SkipForward } from 'lucide-react'
import type { GameRoomDetails } from '../types/game.types'

// Position des 5 portes sur la dernière image de hall.mp4 (1920x1080), en % de l'image
const DOORS = [
  { left: 16.9, width: 8.3 },
  { left: 34.7, width: 7.5 },
  { left: 46.2, width: 7.5 },
  { left: 57.8, width: 7.5 },
  { left: 74.7, width: 8.1 },
]
const DOOR_TOP = 37.2
const DOOR_HEIGHT = 33

const prefersReducedMotion = () =>
  typeof window !== 'undefined' &&
  window.matchMedia?.('(prefers-reduced-motion: reduce)').matches === true

interface HallStageProps {
  rooms: GameRoomDetails[]
  currentRoomId?: number
  onSelectRoom: (room: GameRoomDetails, locked: boolean) => void
  /** Quand c'est vrai, la vidéo d'entrée dans la salle joue dans ce même cadre. */
  entering?: boolean
  onEnterDone?: () => void
}

/**
 * Arrivée sur le campus, puis les portes du hall deviennent cliquables.
 * La vidéo d'entrée (classe.mp4) joue au même endroit, dans le même cadre,
 * au lieu de recouvrir toute l'interface.
 */
export const HallStage: React.FC<HallStageProps> = ({ rooms, currentRoomId, onSelectRoom, entering = false, onEnterDone }) => {
  const [arrived, setArrived] = useState(prefersReducedMotion)
  const stageRef = useRef<HTMLDivElement>(null)
  const doors = [...rooms].sort((a, b) => a.ordreSalle - b.ordreSalle).slice(0, DOORS.length)

  useEffect(() => {
    if (entering) stageRef.current?.scrollIntoView({ behavior: 'smooth', block: 'center' })
  }, [entering])

  if (entering) {
    return (
      <div ref={stageRef} className="relative w-full aspect-video overflow-hidden rounded-xl bg-black">
        <video
          src="/videos/classe.mp4"
          className="w-full h-full object-cover"
          autoPlay
          muted
          playsInline
          onEnded={onEnterDone}
          onError={onEnterDone}
        />
        <button
          type="button"
          autoFocus
          onClick={onEnterDone}
          className="absolute top-3 right-3 flex items-center gap-2 rounded-lg bg-black/60 px-3 py-2 text-sm text-[#FFFFFF] cursor-pointer"
        >
          <SkipForward className="w-4 h-4" /> Passer
        </button>
      </div>
    )
  }

  return (
    <div className="[perspective:1400px]">
    <div ref={stageRef} className="relative w-full aspect-video overflow-hidden rounded-xl bg-black shadow-2xl shadow-black/60 transition-transform duration-500 hover:[transform:rotateX(2.5deg)_rotateY(-3.5deg)] [transform-style:preserve-3d]">
      {arrived ? (
        <img src="/videos/hall.jpg" alt="Hall du campus avec les portes des salles" className="w-full h-full object-cover" />
      ) : (
        <video
          src="/videos/hall.mp4"
          className="w-full h-full object-cover"
          autoPlay
          muted
          playsInline
          onEnded={() => setArrived(true)}
          onError={() => setArrived(true)}
        />
      )}

      {arrived &&
        doors.map((room, i) => {
          const locked = i > 0 && room.statut === 'LOCKED' // la porte 1 est toujours fermée
          return (
            <button
              key={room.idSalle}
              type="button"
              onClick={() => onSelectRoom(room, locked)}
              aria-label={`${room.nomSalle}${locked ? ' (verrouillée)' : ''}`}
              title={room.titreSalle}
              style={{ left: `${DOORS[i].left}%`, top: `${DOOR_TOP}%`, width: `${DOORS[i].width}%`, height: `${DOOR_HEIGHT}%` }}
              className={`absolute flex flex-col items-center justify-center rounded-sm border-2 text-white cursor-pointer transition-all duration-300 [transform-style:preserve-3d] hover:[transform:translateZ(48px)_scale(1.07)] hover:shadow-2xl hover:shadow-amber-300/30 focus-visible:outline-4 focus-visible:outline-white ${
                locked
                  ? 'border-transparent bg-black/55 hover:bg-black/40'
                  : room.statut === 'COMPLETED'
                    ? 'border-emerald-300 bg-emerald-300/20 hover:bg-emerald-300/35'
                    : 'border-amber-300 bg-amber-300/10 hover:bg-amber-300/35'
              } ${!locked && room.idSalle === currentRoomId ? 'motion-safe:animate-pulse' : ''}`}
            >
              {locked && <Lock className="w-1/3 h-auto" />}
              {room.statut === 'COMPLETED' && <Check className="w-1/2 h-auto" />}
              <span className="text-[10px] sm:text-lg font-bold drop-shadow-lg [transform:translateZ(30px)]">{i + 1}</span>
              <span className="max-w-full truncate px-1 text-[7px] sm:text-[10px] font-semibold text-white/90 drop-shadow-lg [transform:translateZ(22px)]">
                {room.nomSalle}
              </span>
            </button>
          )
        })}

      {!arrived && (
        <button
          type="button"
          onClick={() => setArrived(true)}
          className="absolute top-3 right-3 flex items-center gap-2 rounded-lg bg-black/60 px-3 py-2 text-sm text-[#FFFFFF] cursor-pointer"
        >
          <SkipForward className="w-4 h-4" /> Passer
        </button>
      )}
    </div>
    </div>
  )
}
