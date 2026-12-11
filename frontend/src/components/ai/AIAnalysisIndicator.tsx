import { Activity } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface AIAnalysisIndicatorProps {
  difficulty: 'FACILE' | 'MOYENNE' | 'ELEVEE' | 'CRITIQUE'
  scoreMastery?: number
  className?: string
}

export const AIAnalysisIndicator = ({
  difficulty,
  scoreMastery,
  className,
}: AIAnalysisIndicatorProps) => {
  const configs = {
    FACILE: {
      label: 'Charge Cognitive Légère',
      color: 'bg-[#22C55E]/15 text-[#22C55E] border-[#22C55E]/30',
    },
    MOYENNE: {
      label: 'Complexité Modérée',
      color: 'bg-[#22D3EE]/15 text-[#06B6D4] dark:text-[#22D3EE] border-[#22D3EE]/30',
    },
    ELEVEE: {
      label: 'Difficulté Élevée — Indice Recommandé',
      color: 'bg-[#F59E0B]/15 text-[#F59E0B] border-[#F59E0B]/30',
    },
    CRITIQUE: {
      label: 'Alerte Décrochage Potentiel',
      color: 'bg-[#EF4444]/15 text-[#EF4444] border-[#EF4444]/30',
    },
  }

  const { label, color } = configs[difficulty]

  return (
    <div
      className={cn(
        'inline-flex items-center gap-2 px-3 py-1.5 rounded-full border text-xs font-semibold select-none',
        color,
        className
      )}
    >
      <Activity className="w-3.5 h-3.5 animate-pulse" />
      <span>{label}</span>
      {scoreMastery !== undefined && (
        <span className="opacity-80">({scoreMastery}%)</span>
      )}
    </div>
  )
}
