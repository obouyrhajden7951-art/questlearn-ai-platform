import React from 'react'
import { Activity, CheckCircle2, Award, Zap, BookOpen, Clock } from 'lucide-react'
import type { StudentActivityItem } from '../types/student-dashboard.types'

interface RecentActivitySectionProps {
  activities: StudentActivityItem[]
}

export const RecentActivitySection: React.FC<RecentActivitySectionProps> = ({ activities }) => {
  const getActivityIcon = (type: StudentActivityItem['type']) => {
    switch (type) {
      case 'DEFI_REUSSI':
        return <CheckCircle2 className="w-4 h-4 text-[#10B981]" />
      case 'BADGE_OBTENU':
        return <Award className="w-4 h-4 text-[#FBBF24]" />
      case 'XP_GAGNE':
        return <Zap className="w-4 h-4 text-[#A78BFA]" />
      case 'LECON_TERMINEE':
      case 'PROGRESSION_COURS':
      default:
        return <BookOpen className="w-4 h-4 text-[#22D3EE]" />
    }
  }

  const formatActivityDate = (dateStr: string) => {
    const d = new Date(dateStr)
    if (Number.isNaN(d.getTime())) return dateStr
    return d.toLocaleDateString('fr-FR', {
      day: 'numeric',
      month: 'short',
      hour: '2-digit',
      minute: '2-digit',
    })
  }

  return (
    <div className="p-5 rounded-3xl ql-card space-y-4">
      <div className="flex items-center justify-between pb-3 border-b border-white/10">
        <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
          <Activity className="w-4 h-4 text-[#22D3EE]" />
          <span>Activité récente</span>
        </h3>
        <span className="text-[11px] text-slate-400">Chronologie</span>
      </div>

      {activities.length === 0 ? (
        <div className="p-6 text-center text-slate-400 text-xs">
          Aucune activité enregistrée. Commence un cours pour lancer ta chronologie !
        </div>
      ) : (
        <div className="space-y-3">
          {activities.map((act) => (
            <div
              key={act.id}
              className="flex items-start gap-3 p-3.5 rounded-2xl bg-white/5 border border-white/10 text-xs"
            >
              <div className="p-2 rounded-xl bg-[var(--ql-panel)] border border-white/10 shrink-0">
                {getActivityIcon(act.type)}
              </div>
              <div className="flex-1 min-w-0">
                <div className="flex flex-wrap items-center justify-between gap-1">
                  <h4 className="font-bold text-white truncate">{act.titre}</h4>
                  <span className="text-[10px] text-slate-400 flex items-center gap-1 shrink-0">
                    <Clock className="w-3 h-3" /> {formatActivityDate(act.date)}
                  </span>
                </div>
                <p className="text-slate-400 text-[11px] mt-0.5">{act.description}</p>
                {(act.xpGagnes || act.etoilesGagnees) && (
                  <div className="flex items-center gap-2 mt-1.5 text-[10px] font-bold">
                    {act.xpGagnes && <span className="text-[#10B981]">+{act.xpGagnes} XP</span>}
                    {act.etoilesGagnees && (
                      <span className="text-[#FBBF24]">+{act.etoilesGagnees} ⭐</span>
                    )}
                  </div>
                )}
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
