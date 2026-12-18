import React from 'react'
import { Trophy, CheckCircle2, FileEdit, Archive, Clock } from 'lucide-react'
import type { ChallengeStats } from '../types/challenges.types'

interface ChallengeStatsCardsProps {
  stats: ChallengeStats
}

export const ChallengeStatsCards: React.FC<ChallengeStatsCardsProps> = ({ stats }) => {
  const cards = [
    {
      label: 'Total des défis',
      value: stats.total,
      icon: Trophy,
      accent: 'text-indigo-500 bg-indigo-500/10',
    },
    {
      label: 'Défis publiés',
      value: stats.publies,
      icon: CheckCircle2,
      accent: 'text-emerald-500 bg-emerald-500/10',
    },
    {
      label: 'En brouillon',
      value: stats.brouillons,
      icon: FileEdit,
      accent: 'text-slate-500 bg-slate-500/10',
    },
    {
      label: 'En attente validation',
      value: stats.enAttenteValidation,
      icon: Clock,
      accent: 'text-amber-500 bg-amber-500/10',
    },
    {
      label: 'Archivés',
      value: stats.archives,
      icon: Archive,
      accent: 'text-purple-500 bg-purple-500/10',
    },
  ]

  return (
    <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
      {cards.map((card) => {
        const Icon = card.icon
        return (
          <div
            key={card.label}
            className="p-4 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 shadow-sm flex items-center justify-between"
          >
            <div>
              <span className="text-[11px] font-semibold text-gray-500 dark:text-gray-400 block">
                {card.label}
              </span>
              <span className="text-2xl font-black text-gray-900 dark:text-white mt-1 block">
                {card.value}
              </span>
            </div>
            <div className={`p-2.5 rounded-xl ${card.accent}`}>
              <Icon className="w-5 h-5" />
            </div>
          </div>
        )
      })}
    </div>
  )
}
