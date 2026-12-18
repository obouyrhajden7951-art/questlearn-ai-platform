/**
 * StatsOverview — QuestLearn AI Admin Dashboard
 * Phase 4 — Grille de 6 cartes KPI avec indicateurs d'évolution
 */

import { Users, Layers, BookOpen, Trophy, Activity, TrendingUp, ArrowUp, ArrowDown, Minus } from 'lucide-react'
import { Card } from '@/components/ui/Card'
import type { DashboardStats } from '../types/dashboard.types'

interface StatItem {
  label: string
  value: string | number
  changePercent: number
  changeLabel: string
  Icon: React.ElementType
  iconBg: string
  iconColor: string
  spark: string
}

function calcChange(current: number, previous: number): number {
  if (previous === 0) return 0
  return Math.round(((current - previous) / previous) * 100)
}


/** Courbe d'ornement : monte si l'évolution est positive, descend si négative, plate à 0 % */
function sparkPath(change: number): string {
  if (change > 0) return 'M0,34 C18,32 24,20 44,24 C64,28 72,12 92,14 C104,15 112,8 120,4 L120,40 L0,40 Z'
  if (change < 0) return 'M0,6 C18,8 26,20 46,16 C66,12 76,28 96,26 C106,25 114,32 120,34 L120,40 L0,40 Z'
  return 'M0,26 C20,22 30,30 52,26 C74,22 90,30 120,25 L120,40 L0,40 Z'
}

export const StatsOverview = ({ stats }: { stats: DashboardStats }) => {
  const items: StatItem[] = [
    {
      label: 'Total Étudiants',
      value: stats.totalEtudiants,
      changePercent: calcChange(stats.totalEtudiants, stats.previousPeriod.totalEtudiants),
      changeLabel: 'vs mois précédent',
      Icon: Users,
      iconBg: 'bg-[#2F6BFF]/12 dark:bg-[#2F6BFF]/20',
      iconColor: 'text-[#2F6BFF]',
      spark: '#2F6BFF',
    },
    {
      label: 'Groupes',
      value: stats.totalGroupes,
      changePercent: calcChange(stats.totalGroupes, stats.previousPeriod.totalGroupes),
      changeLabel: 'vs mois précédent',
      Icon: Layers,
      iconBg: 'bg-[#8B5CF6]/12 dark:bg-[#8B5CF6]/20',
      iconColor: 'text-[#8B5CF6]',
      spark: '#8B5CF6',
    },
    {
      label: 'Cours',
      value: stats.totalCours,
      changePercent: calcChange(stats.totalCours, stats.previousPeriod.totalCours),
      changeLabel: 'vs mois précédent',
      Icon: BookOpen,
      iconBg: 'bg-[#22D3EE]/12 dark:bg-[#22D3EE]/20',
      iconColor: 'text-[#06B6D4] dark:text-[#22D3EE]',
      spark: '#14B8A6',
    },
    {
      label: 'Défis',
      value: stats.totalDefis,
      changePercent: calcChange(stats.totalDefis, stats.previousPeriod.totalDefis),
      changeLabel: 'vs mois précédent',
      Icon: Trophy,
      iconBg: 'bg-[#F59E0B]/12 dark:bg-[#F59E0B]/20',
      iconColor: 'text-[#D97706] dark:text-[#F59E0B]',
      spark: '#F59E0B',
    },
    {
      label: 'Étudiants Actifs',
      value: stats.etudiantsActifs,
      changePercent: calcChange(stats.etudiantsActifs, stats.previousPeriod.etudiantsActifs),
      changeLabel: 'vs mois précédent',
      Icon: Activity,
      iconBg: 'bg-[#22C55E]/12 dark:bg-[#22C55E]/20',
      iconColor: 'text-[#16A34A] dark:text-[#22C55E]',
      spark: '#22C55E',
    },
    {
      label: 'Progression Moyenne',
      value: `${stats.tauxProgressionMoyen}%`,
      changePercent: calcChange(stats.tauxProgressionMoyen, stats.previousPeriod.tauxProgressionMoyen),
      changeLabel: 'vs mois précédent',
      Icon: TrendingUp,
      iconBg: 'bg-[#2F6BFF]/12 dark:bg-[#2F6BFF]/20',
      iconColor: 'text-[#2F6BFF]',
      spark: '#8B5CF6',
    },
  ]

  return (
    <div className="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-4">
      {items.map((item, idx) => {
        const sparkId = `spark-${idx}`
        const isPositive = item.changePercent > 0
        const isNeutral = item.changePercent === 0
        const trendColor = isNeutral
          ? 'text-[var(--color-text-muted)]'
          : isPositive
            ? 'text-[#16A34A] dark:text-[#22C55E]'
            : 'text-[#DC2626] dark:text-[#EF4444]'
        return (
          <Card
            key={item.label}
            className="relative overflow-hidden p-4 rounded-3xl flex flex-col gap-3 min-h-[148px] hover:shadow-lg transition-all duration-200 hover:-translate-y-0.5 group"
          >
            {/* Icône */}
            <div className={`w-11 h-11 rounded-xl flex items-center justify-center ${item.iconBg} group-hover:scale-105 transition-transform duration-200`}>
              <item.Icon className={`w-5 h-5 ${item.iconColor}`} />
            </div>

            {/* Valeur */}
            <div className="relative z-10">
              <div className="text-3xl font-black text-[var(--color-text-primary)] tracking-tight leading-none">
                {item.value}
              </div>
              <div className="text-xs font-medium text-[var(--color-text-secondary)] mt-1.5 leading-tight">
                {item.label}
              </div>
            </div>

            {/* Tendance */}
            <div
              className={`relative z-10 flex items-center gap-1 text-[11px] font-bold ${trendColor}`}
              title={item.changeLabel}
            >
              {isNeutral ? (
                <Minus className="w-3.5 h-3.5 shrink-0" />
              ) : isPositive ? (
                <ArrowUp className="w-3.5 h-3.5 shrink-0" />
              ) : (
                <ArrowDown className="w-3.5 h-3.5 shrink-0" />
              )}
              <span>
                {isPositive ? '+' : ''}
                {item.changePercent}%
              </span>
            </div>

            {/* Courbe décorative : suit le sens de l'évolution */}
            <svg
              viewBox="0 0 120 40"
              preserveAspectRatio="none"
              aria-hidden="true"
              className="absolute right-0 bottom-0 w-[85%] h-11 opacity-70"
            >
              <defs>
                <linearGradient id={sparkId} x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stopColor={item.spark} stopOpacity="0.35" />
                  <stop offset="100%" stopColor={item.spark} stopOpacity="0" />
                </linearGradient>
              </defs>
              <path d={sparkPath(item.changePercent)} fill={`url(#${sparkId})`} />
            </svg>
          </Card>
        )
      })}
    </div>
  )
}
