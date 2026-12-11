import React from 'react'
import { Modal } from '@/components/ui/Modal'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import {
  Lock,
  CheckCircle2,
  Play,
  Target,
  BookOpen,
  ArrowRight,
  ShieldAlert,
  Sparkles,
} from 'lucide-react'
import type { GameRoomDetails } from '../types/game.types'

interface GameRoomPanelProps {
  room: GameRoomDetails | null
  isOpen: boolean
  onClose: () => void
  onEnterRoom: (roomId: number) => void
}

export const GameRoomPanel: React.FC<GameRoomPanelProps> = ({
  room,
  isOpen,
  onClose,
  onEnterRoom,
}) => {
  if (!room) return null

  const isLocked = room.statut === 'LOCKED'

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      title=""
      size="lg"
    >
      <div className="space-y-6">
        {/* Bannière d'illustration */}
        <div className="relative h-44 sm:h-52 -mt-4 -mx-6 rounded-t-2xl overflow-hidden border-b border-gray-800">
          <img
            src={room.image3dUrl || 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1000&q=80'}
            alt={room.titreSalle}
            className="w-full h-full object-cover"
          />
          <div className="absolute inset-0 bg-gradient-to-t from-[#0F172A] via-[#0F172A]/40 to-transparent" />

          <div className="absolute bottom-4 left-6 right-6 flex items-end justify-between gap-4">
            <div>
              <span className="text-xs font-black uppercase tracking-wider text-cyan-400">
                {room.nomSalle}
              </span>
              <h2 className="text-xl sm:text-2xl font-black text-white leading-tight">
                {room.titreSalle}
              </h2>
            </div>
            {isLocked ? (
              <Badge variant="default" className="bg-gray-900/90 text-gray-400 border-gray-700">
                <Lock className="w-3.5 h-3.5 mr-1 text-gray-500" /> Verrouillée
              </Badge>
            ) : room.statut === 'COMPLETED' ? (
              <Badge variant="success" className="bg-emerald-500/20 text-emerald-400 border-emerald-500/40">
                <CheckCircle2 className="w-3.5 h-3.5 mr-1" /> Terminée
              </Badge>
            ) : (
              <Badge variant="accent" className="bg-cyan-500/20 text-cyan-300 border-cyan-500/50">
                <Play className="w-3.5 h-3.5 mr-1 fill-cyan-400" /> Accessible
              </Badge>
            )}
          </div>
        </div>

        {/* Narrative & Description */}
        <div className="space-y-2">
          <h4 className="text-xs font-bold uppercase tracking-wider text-gray-400">Briefing de la Salle</h4>
          <p className="text-sm text-gray-300 leading-relaxed italic bg-black/30 p-3 rounded-xl border border-gray-800/80">
            « {room.introductionNarrative} »
          </p>
          <p className="text-sm text-gray-400 pt-1">
            {room.descriptionSalle}
          </p>
        </div>

        {/* Cours & Chapitre associés */}
        {room.coursAssocie && (
          <div className="bg-cyan-950/20 border border-cyan-500/20 rounded-xl p-3.5 flex items-center justify-between">
            <div className="flex items-center gap-2.5">
              <BookOpen className="w-4 h-4 text-cyan-400 shrink-0" />
              <div>
                <div className="text-xs text-gray-400">Cours d'ancrage</div>
                <div className="text-sm font-semibold text-white">{room.coursAssocie.titreCours}</div>
              </div>
            </div>
            {room.chapitreAssocie && (
              <Badge variant="cyan" size="sm" className="hidden sm:inline-flex text-cyan-300 border-cyan-500/30">
                {room.chapitreAssocie.titreChapitre}
              </Badge>
            )}
          </div>
        )}

        {/* Objectifs pédagogiques */}
        <div className="space-y-2.5">
          <h4 className="text-xs font-bold uppercase tracking-wider text-gray-400 flex items-center gap-1.5">
            <Target className="w-3.5 h-3.5 text-cyan-400" />
            Objectifs de l'Évasion ({room.objectifsPedagogiques.length})
          </h4>
          <ul className="space-y-2">
            {room.objectifsPedagogiques.map((obj, i) => (
              <li
                key={i}
                className="flex items-start gap-2 text-xs sm:text-sm text-gray-300 bg-gray-900/40 p-2.5 rounded-lg border border-gray-800"
              >
                <span className="w-5 h-5 rounded-full bg-cyan-500/10 text-cyan-400 text-xs font-bold flex items-center justify-center shrink-0 mt-0.5">
                  {i + 1}
                </span>
                <span>{obj}</span>
              </li>
            ))}
          </ul>
        </div>

        {/* Condition de déblocage si verrouillée */}
        {isLocked && (
          <div className="bg-amber-950/20 border border-amber-500/30 p-4 rounded-xl flex items-start gap-3">
            <ShieldAlert className="w-5 h-5 text-amber-400 shrink-0 mt-0.5" />
            <div>
              <div className="text-xs font-bold text-amber-400 uppercase tracking-wide">
                Protocole de déblocage requis
              </div>
              <div className="text-sm text-amber-200/90 mt-0.5">
                {room.conditionDeblocage || 'Vous devez d’abord accomplir les étapes antérieures du parcours.'}
              </div>
            </div>
          </div>
        )}

        {/* Actions du footer */}
        <div className="flex items-center justify-end gap-3 pt-4 border-t border-gray-800">
          <Button variant="ghost" onClick={onClose}>
            Fermer
          </Button>

          {isLocked ? (
            <Button variant="outline" disabled leftIcon={<Lock className="w-4 h-4" />}>
              Accès Verrouillé
            </Button>
          ) : (
            <Button
              variant="accent"
              onClick={() => onEnterRoom(room.idSalle)}
              rightIcon={<ArrowRight className="w-4 h-4" />}
              className="bg-gradient-to-r from-cyan-500 to-blue-600 text-black font-extrabold shadow-lg shadow-cyan-500/20 cursor-pointer"
            >
              {room.statut === 'COMPLETED' ? 'Revisiter la Salle' : 'Entrer dans la Salle'}
            </Button>
          )}
        </div>
      </div>
    </Modal>
  )
}
