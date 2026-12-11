import React from 'react'
import { Target, CheckCircle2 } from 'lucide-react'
import { ProgressBar } from '@/components/ui/ProgressBar'
import type { WeeklyGoal } from '../types/student-dashboard.types'

interface WeeklyGoalsSectionProps {
  goals: WeeklyGoal[]
}

export const WeeklyGoalsSection: React.FC<WeeklyGoalsSectionProps> = ({ goals }) => {
  return (
    <div className="p-5 rounded-3xl ql-card space-y-4">
      <div className="flex items-center justify-between pb-3 border-b border-white/10">
        <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
          <Target className="w-4 h-4 text-[#10B981]" />
          <span>Objectifs de la semaine</span>
        </h3>
        <span className="text-[11px] text-[#10B981] font-bold">
          {goals.filter((g) => g.statut === 'ATTEINT').length} / {goals.length} validés
        </span>
      </div>

      <div className="space-y-3">
        {goals.map((goal) => (
          <div
            key={goal.id}
            className={`p-3.5 rounded-2xl border text-xs space-y-2 ${
              goal.statut === 'ATTEINT'
                ? 'bg-[#10B981]/10 border-[#10B981]/30'
                : 'bg-white/5 border-white/10'
            }`}
          >
            <div className="flex items-center justify-between gap-2">
              <div className="flex items-center gap-1.5 min-w-0">
                {goal.statut === 'ATTEINT' ? (
                  <CheckCircle2 className="w-4 h-4 text-[#10B981] shrink-0" />
                ) : (
                  <span className="w-2 h-2 rounded-full bg-[#22D3EE] shrink-0" />
                )}
                <h4 className="font-bold text-white truncate">{goal.titre}</h4>
              </div>

              <div className="flex items-center gap-2 text-[10px] font-bold shrink-0">
                <span className="text-[#10B981]">+{goal.recompenseXP} XP</span>
                <span className="text-[#FBBF24]">+{goal.recompenseEtoiles} ⭐</span>
              </div>
            </div>

            <p className="text-slate-400 text-[11px]">{goal.description}</p>

            <div className="space-y-1 pt-1">
              <div className="flex justify-between text-[10px] text-slate-400 font-semibold">
                <span>
                  {goal.actuel} / {goal.cible} {goal.unite}
                </span>
                <span className="text-slate-200">{goal.progressionPourcentage}%</span>
              </div>
              <ProgressBar
                value={goal.progressionPourcentage}
                variant={goal.statut === 'ATTEINT' ? 'success' : 'accent'}
                size="sm"
              />
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}
