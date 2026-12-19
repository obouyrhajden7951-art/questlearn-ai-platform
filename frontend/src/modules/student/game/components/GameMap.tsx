import React from 'react'
import { GameRoomNode } from './GameRoomNode'
import type { GameRoomDetails } from '../types/game.types'

interface GameMapProps {
  rooms: GameRoomDetails[]
  currentRoomId: number
  onSelectRoom: (room: GameRoomDetails) => void
}

/**
 * Carte stratégique en scène 3D CSS : conteneur en perspective, sol en grille
 * incliné (rotateX) sous les cartes, halos d'ambiance, et cartes en
 * preserve-3d avec inclinaison au survol (voir GameRoomNode).
 * Aucun asset externe : rendu 100 % CSS.
 */
export const GameMap: React.FC<GameMapProps> = ({ rooms, currentRoomId, onSelectRoom }) => {
  return (
    <div className="space-y-6 [perspective:1500px]">
      <div className="flex items-center justify-between">
        <div>
          <h2 className="text-xl font-black text-white tracking-tight flex items-center gap-2">
            <span>Carte Stratégique du Complexe</span>
            <span className="text-xs px-2.5 py-0.5 rounded-full bg-cyan-500/10 text-cyan-400 border border-cyan-500/20 font-bold">
              {rooms.length} Secteurs
            </span>
          </h2>
          <p className="text-xs sm:text-sm text-gray-400 mt-0.5">
            Sélectionnez une salle débloquée pour explorer son intérieur ou consultez les prérequis des secteurs verrouillés.
          </p>
        </div>
      </div>

      <div className="relative">
        {/* Sol 3D en grille inclinée */}
        <div
          aria-hidden="true"
          className="pointer-events-none absolute inset-x-0 -bottom-8 h-72 opacity-35 [transform:rotateX(64deg)] [transform-origin:bottom_center]"
          style={{
            backgroundImage:
              'linear-gradient(to right, rgba(34,211,238,0.35) 1px, transparent 1px), linear-gradient(to bottom, rgba(34,211,238,0.35) 1px, transparent 1px)',
            backgroundSize: '46px 46px',
            maskImage: 'radial-gradient(ellipse 90% 100% at 50% 100%, black 30%, transparent 75%)',
            WebkitMaskImage: 'radial-gradient(ellipse 90% 100% at 50% 100%, black 30%, transparent 75%)',
          }}
        />
        {/* Halos d'ambiance flottants */}
        <div aria-hidden="true" className="pointer-events-none absolute -left-10 top-6 h-44 w-44 rounded-full bg-cyan-500/15 blur-3xl" />
        <div aria-hidden="true" className="pointer-events-none absolute -right-8 top-32 h-40 w-40 rounded-full bg-violet-500/15 blur-3xl" />

        {/* Grille des salles en preserve-3d */}
        <div className="relative grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3 [transform-style:preserve-3d]">
          {rooms.map((room) => (
            <GameRoomNode
              key={room.idSalle}
              room={room}
              isCurrent={room.idSalle === currentRoomId}
              onClick={() => onSelectRoom(room)}
            />
          ))}
        </div>
      </div>
    </div>
  )
}
