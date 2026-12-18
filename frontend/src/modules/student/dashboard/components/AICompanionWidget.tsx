import React from 'react'
import { useNavigate } from 'react-router-dom'
import { Bot, Sparkles, MessageSquare, ArrowRight } from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import guideFemaleImg from '@/assets/characters/guide-female.png'
import type { StudentAICompanion } from '../types/student-dashboard.types'

interface AICompanionWidgetProps {
  companion: StudentAICompanion
  onOpenChatbot?: () => void
}

export const AICompanionWidget: React.FC<AICompanionWidgetProps> = ({
  companion,
  onOpenChatbot,
}) => {
  const navigate = useNavigate()

  const handleOpenAssistant = () => {
    if (onOpenChatbot) {
      onOpenChatbot()
    } else {
      navigate('/student/ai-assistant')
    }
  }

  return (
    <div className="p-5 rounded-3xl ql-card-cyan space-y-4">
      <div className="flex items-center justify-between pb-3 border-b border-white/10">
        <div className="flex items-center gap-3 min-w-0">
          <div className="w-11 h-11 rounded-2xl bg-gradient-to-tr from-[#8B5CF6]/25 to-[#06B6D4]/25 border border-[#22D3EE]/40 overflow-hidden shrink-0 flex items-center justify-center">
            <img
              src={guideFemaleImg}
              alt="Salma — Compagnon IA"
              className="w-10 h-10 object-contain"
            />
          </div>
          <div className="min-w-0">
            <h3 className="text-xs font-extrabold text-white truncate">{companion.nom}</h3>
            <span className="text-[11px] text-[#22D3EE] font-medium block truncate">
              {companion.role}
            </span>
          </div>
        </div>
        <Badge variant="cyan" size="sm">
          <Sparkles className="w-3 h-3 mr-1" /> RAG IA
        </Badge>
      </div>

      <div className="p-3.5 rounded-2xl bg-[var(--ql-panel)] border border-white/10 text-xs text-slate-200 leading-relaxed">
        {companion.currentAdvice}
      </div>

      <button
        type="button"
        onClick={handleOpenAssistant}
        className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold text-white bg-gradient-to-r from-[#6366F1] via-[#8B5CF6] to-[#06B6D4] hover:brightness-110 transition-all cursor-pointer"
      >
        <MessageSquare className="w-3.5 h-3.5" />
        <span>Poser une question à l'Assistant IA</span>
        <ArrowRight className="w-3.5 h-3.5" />
      </button>

      <div className="flex items-center gap-1.5 text-[11px] text-slate-400">
        <Bot className="w-3.5 h-3.5 text-[#A78BFA] shrink-0" />
        <span>Connecté aux cours officiels (Laravel + ChromaDB + Ollama)</span>
      </div>
    </div>
  )
}
