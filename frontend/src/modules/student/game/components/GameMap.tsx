import React from 'react'
import { GameRoomNode } from './GameRoomNode'
import type { GameRoomDetails } from '../types/game.types'

interface GameMapProps {
  rooms: GameRoomDetails[]
  currentRoomId: number
  onSelectRoom: (room: GameRoomDetails) => void
}

export const GameMap: React.FC<GameMapProps> = ({ rooms, currentRoomId, onSelectRoom }) => {
  return (
    <div className="space-y-6">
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

      {/* Grille responsive des salles */}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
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
  )
}
