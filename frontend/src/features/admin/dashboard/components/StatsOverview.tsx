/**
 * StatsOverview — QuestLearn AI Admin Dashboard
 * Phase 4 — Grille de 6 cartes KPI avec indicateurs d'évolution
 */

import { Users, LayersIcon, BookOpen, Swords, Activity, TrendingUp, ArrowUpRight, ArrowDownRight } from 'lucide-react'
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
  glowClass: string
}

function calcChange(current: number, previous: number): number {
  if (previous === 0) return 0
  return Math.round(((current - previous) / previous) * 100)
}

export const StatsOverview = ({ stats }: { stats: DashboardStats }) => {
  const items: StatItem[] = [
    {
      label: 'Total Étudiants',
      value: stats.totalEtudiants,
      changePercent: calcChange(stats.totalEtudiants, stats.previousPeriod.totalEtudiants),
      changeLabel: 'vs mois précédent',
      Icon: Users,
      iconBg: 'bg-[#6C63FF]/12 dark:bg-[#6C63FF]/20',
      iconColor: 'text-[#6C63FF]',
      glowClass: '',
    },
    {
      label: 'Groupes',
      value: stats.totalGroupes,
      changePercent: calcChange(stats.totalGroupes, stats.previousPeriod.totalGroupes),
      changeLabel: 'vs mois précédent',
      Icon: LayersIcon,
      iconBg: 'bg-[#8B5CF6]/12 dark:bg-[#8B5CF6]/20',
      iconColor: 'text-[#8B5CF6]',
      glowClass: '',
    },
    {
      label: 'Cours',
      value: stats.totalCours,
      changePercent: calcChange(stats.totalCours, stats.previousPeriod.totalCours),
      changeLabel: 'vs mois précédent',
      Icon: BookOpen,
      iconBg: 'bg-[#22D3EE]/12 dark:bg-[#22D3EE]/20',
      iconColor: 'text-[#06B6D4] dark:text-[#22D3EE]',
      glowClass: '',
    },
    {
      label: 'Défis',
      value: stats.totalDefis,
      changePercent: calcChange(stats.totalDefis, stats.previousPeriod.totalDefis),
      changeLabel: 'vs mois précédent',
      Icon: Swords,
      iconBg: 'bg-[#F59E0B]/12 dark:bg-[#F59E0B]/20',
      iconColor: 'text-[#D97706] dark:text-[#F59E0B]',
      glowClass: '',
    },
    {
      label: 'Étudiants Actifs',
      value: stats.etudiantsActifs,
      changePercent: calcChange(stats.etudiantsActifs, stats.previousPeriod.etudiantsActifs),
      changeLabel: 'vs mois précédent',
      Icon: Activity,
      iconBg: 'bg-[#22C55E]/12 dark:bg-[#22C55E]/20',
      iconColor: 'text-[#16A34A] dark:text-[#22C55E]',
      glowClass: '',
    },
    {
      label: 'Progression Moyenne',
      value: `${stats.tauxProgressionMoyen}%`,
      changePercent: calcChange(stats.tauxProgressionMoyen, stats.previousPeriod.tauxProgressionMoyen),
      changeLabel: 'vs mois précédent',
      Icon: TrendingUp,
      iconBg: 'bg-[#6C63FF]/12 dark:bg-[#6C63FF]/20',
      iconColor: 'text-[#6C63FF]',
      glowClass: '',
    },
  ]

  return (
    <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
      {items.map((item) => {
        const isPositive = item.changePercent >= 0
        return (
          <Card
            key={item.label}
            className="relative p-4 flex flex-col gap-3 hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 group"
          >
            {/* Icon */}
            <div className={`w-10 h-10 rounded-xl flex items-center justify-center ${item.iconBg} border border-current/10 group-hover:scale-105 transition-transform duration-200`}>
              <item.Icon className={`w-5 h-5 ${item.iconColor}`} />
            </div>

            {/* Value */}
            <div>
              <div className="text-2xl font-black text-[#20243A] dark:text-white tracking-tight">
                {item.value}
              </div>
              <div className="text-xs font-medium text-gray-500 dark:text-gray-400 mt-0.5 leading-tight">
                {item.label}
              </div>
            </div>

            {/* Trend */}
            <div className={`flex items-center gap-1 text-[11px] font-semibold ${isPositive ? 'text-[#16A34A] dark:text-[#22C55E]' : 'text-[#DC2626] dark:text-[#EF4444]'}`}>
              {isPositive ? (
                <ArrowUpRight className="w-3.5 h-3.5 shrink-0" />
              ) : (
                <ArrowDownRight className="w-3.5 h-3.5 shrink-0" />
              )}
              <span>
                {isPositive ? '+' : ''}{item.changePercent}% {item.changeLabel}
              </span>
            </div>
          </Card>
        )
      })}
    </div>
  )
}
