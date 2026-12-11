import React, { useState } from 'react'
import { AIAvatar } from '@/components/ai/AIAvatar'
import { Badge } from '@/components/ui/Badge'
import { Sparkles, MessageSquare, ChevronRight, X } from 'lucide-react'
import type { AICompanionGuide } from '../types/game.types'

interface GameGuideProps {
  companion: AICompanionGuide
  currentRoomId?: number
}

export const GameGuide: React.FC<GameGuideProps> = ({ companion, currentRoomId }) => {
  const [isExpanded, setIsExpanded] = useState(true)

  const activeMessage = currentRoomId && companion.messagesContextuels[currentRoomId]
    ? companion.messagesContextuels[currentRoomId]
    : companion.conseilSalleCourante

  if (!isExpanded) {
    return (
      <button
        onClick={() => setIsExpanded(true)}
        className="fixed bottom-6 right-6 z-40 flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-[#0d1624] border border-cyan-500/40 text-cyan-300 shadow-2xl hover:bg-cyan-950/40 transition-all cursor-pointer backdrop-blur-md"
      >
        <AIAvatar size="sm" isThinking={false} />
        <span className="text-xs font-bold">Conseil {companion.nom}</span>
        <Sparkles className="w-3.5 h-3.5 text-cyan-400" />
      </button>
    )
  }

  return (
    <div className="rounded-2xl border border-cyan-500/20 bg-gradient-to-br from-[#0c1322]/90 via-[#090d16]/90 to-[#04060a]/90 backdrop-blur-xl p-5 shadow-2xl space-y-3 relative overflow-hidden">
      <div className="absolute top-0 right-0 w-32 h-32 bg-cyan-500/10 rounded-full blur-2xl pointer-events-none" />

      {/* En-tête du guide */}
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-3">
          <AIAvatar size="md" isThinking={false} />
          <div>
            <div className="flex items-center gap-2">
              <span className="text-sm font-bold text-white">{companion.nom}</span>
              <Badge variant="accent" size="sm" className="bg-cyan-500/10 text-cyan-400 border-cyan-500/30 text-[10px]">
                Guide Tuteur IA
              </Badge>
            </div>
            <div className="text-[11px] text-gray-400">{companion.role}</div>
          </div>
        </div>

        <button
          onClick={() => setIsExpanded(false)}
          className="p-1.5 rounded-lg text-gray-500 hover:text-gray-300 hover:bg-white/5 transition-colors cursor-pointer"
          title="Réduire"
        >
          <X className="w-4 h-4" />
        </button>
      </div>

      {/* Message contextuel narratif */}
      <div className="bg-black/40 rounded-xl p-3.5 border border-cyan-500/15 relative">
        <div className="flex items-start gap-2.5">
          <MessageSquare className="w-4 h-4 text-cyan-400 shrink-0 mt-0.5" />
          <p className="text-xs sm:text-sm text-gray-300 leading-relaxed italic">
            « {activeMessage} »
          </p>
        </div>
      </div>

      {/* Note d'information statique (sans appel automatique d'API IA) */}
      <div className="flex items-center justify-between text-[11px] text-gray-500 pt-1">
        <span>Analyse contextuelle passive</span>
        <span className="text-cyan-400 flex items-center gap-1 font-semibold">
          Prêt pour la mission
          <ChevronRight className="w-3 h-3" />
        </span>
      </div>
    </div>
  )
}
