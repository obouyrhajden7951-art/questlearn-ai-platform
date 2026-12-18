/**
 * StudentProgress — QuestLearn AI Admin Dashboard
 * Phase 4 — Section progression des étudiants avec graphique donut et niveaux
 */

import { Cell, PieChart, Pie, Tooltip, ResponsiveContainer } from 'recharts'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { ProgressBar } from '@/components/ui/ProgressBar'
import type { StudentProgressionData } from '../types/dashboard.types'
import { Users, AlertTriangle, CheckCircle2, TrendingUp } from 'lucide-react'

const CustomPieTooltip = ({ active, payload }: any) => {
  if (!active || !payload?.length) return null
  const { name, value, payload: p } = payload[0]
  return (
    <div className="bg-white dark:bg-[#101D45] border border-[#E2E6F0] dark:border-[#1F3068] rounded-xl p-3 shadow-lg text-xs">
      <p className="font-semibold text-[#20243A] dark:text-white">{name}</p>
      <p className="text-gray-500 dark:text-gray-400">{value} étudiants</p>
    </div>
  )
}

export const StudentProgress = ({ data }: { data: StudentProgressionData }) => {
  const summaryCards = [
    {
      label: 'Progression moyenne',
      value: `${data.progressionMoyenne}%`,
      sub: 'Sur l\'ensemble des étudiants',
      Icon: TrendingUp,
      color: 'text-[#8B5CF6]',
      bg: 'bg-[#8B5CF6]/12',
    },
    {
      label: 'En difficulté',
      value: data.etudiantsEnDifficulte,
      sub: 'Remédiation recommandée',
      Icon: AlertTriangle,
      color: 'text-[#EF4444]',
      bg: 'bg-[#EF4444]/10',
    },
    {
      label: 'Parcours terminé',
      value: data.etudiantsAyantTermine,
      sub: `Sur ${data.totalEtudiants} inscrits`,
      Icon: CheckCircle2,
      color: 'text-[#22C55E]',
      bg: 'bg-[#22C55E]/10',
    },
    {
      label: 'Total étudiants',
      value: data.totalEtudiants,
      sub: 'Inscrits sur les parcours',
      Icon: Users,
      color: 'text-[#06B6D4] dark:text-[#22D3EE]',
      bg: 'bg-[#22D3EE]/10',
    },
  ]

  return (
    <Card className="p-0 overflow-hidden rounded-3xl h-full">
      <CardHeader className="px-6 pt-5 pb-4">
        <CardTitle>Progression des Étudiants</CardTitle>
        <CardDescription>Répartition par niveau et indicateurs clés</CardDescription>
      </CardHeader>
      <CardContent className="px-6 pb-6">
        {/* Summary mini-cards */}
        <div className="grid grid-cols-2 gap-3 mb-6">
          {summaryCards.map((c) => (
            <div
              key={c.label}
              className="flex items-center gap-3 p-3 rounded-2xl bg-[var(--ql-input-bg)] border border-[var(--ql-card-border)]"
            >
              <div className={`w-9 h-9 rounded-lg flex items-center justify-center ${c.bg} shrink-0`}>
                <c.Icon className={`w-4.5 h-4.5 ${c.color}`} />
              </div>
              <div className="min-w-0">
                <div className="text-base font-black text-[#20243A] dark:text-white">{c.value}</div>
                <div className="text-[11px] text-gray-500 dark:text-gray-400 leading-tight truncate">{c.label}</div>
              </div>
            </div>
          ))}
        </div>

        {/* Donut chart */}
        <div className="flex flex-col sm:flex-row items-center gap-6">
          <div className="shrink-0">
            <ResponsiveContainer width={160} height={160}>
              <PieChart>
                <Pie
                  data={data.niveaux}
                  dataKey="count"
                  nameKey="label"
                  cx="50%"
                  cy="50%"
                  innerRadius={48}
                  outerRadius={72}
                  paddingAngle={2}
                  strokeWidth={0}
                >
                  {data.niveaux.map((n, i) => (
                    <Cell key={i} fill={n.color} />
                  ))}
                </Pie>
                <Tooltip content={<CustomPieTooltip />} />
              </PieChart>
            </ResponsiveContainer>
          </div>

          {/* Legend & progress bars */}
          <div className="flex-1 w-full space-y-2.5">
            {data.niveaux.map((n) => {
              const pct = Math.round((n.count / data.totalEtudiants) * 100)
              return (
                <div key={n.label} className="space-y-1">
                  <div className="flex justify-between text-xs">
                    <div className="flex items-center gap-1.5">
                      <span
                        className="inline-block w-2 h-2 rounded-full"
                        style={{ background: n.color }}
                      />
                      <span className="text-gray-600 dark:text-gray-300 font-medium">{n.label}</span>
                    </div>
                    <span className="font-semibold text-[#20243A] dark:text-white">{n.count}</span>
                  </div>
                  <div className="w-full h-1.5 rounded-full bg-gray-100 dark:bg-[#0F1B42] overflow-hidden">
                    <div
                      className="h-full rounded-full transition-all duration-500"
                      style={{ width: `${pct}%`, background: n.color }}
                    />
                  </div>
                </div>
              )
            })}
          </div>
        </div>
      </CardContent>
    </Card>
  )
}
