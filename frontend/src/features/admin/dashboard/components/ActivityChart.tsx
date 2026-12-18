/**
 * ActivityChart — QuestLearn AI Admin Dashboard
 * Phase 4 — Graphique d'activité étudiants (connexions, défis, cours) avec sélecteur de période
 * Utilise Recharts (déjà installé dans la stack)
 */

import { useState } from 'react'
import {
  AreaChart,
  Area,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
  Legend,
} from 'recharts'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { BarChart3 } from 'lucide-react'
import { cn } from '@/lib/utils'
import type { ActivityChartData, ActivityPeriod } from '../types/dashboard.types'

interface ActivityChartProps {
  data7d: ActivityChartData
  data30d: ActivityChartData
  onPeriodChange?: (period: ActivityPeriod) => void
}

const SERIES = [
  { key: 'connexions', label: 'Connexions', color: '#2F6BFF' },
  { key: 'coursConsultes', label: 'Cours consultés', color: '#8B5CF6' },
  { key: 'defisTermines', label: 'Défis terminés', color: '#14B8A6' },
]

const CustomTooltip = ({ active, payload, label }: any) => {
  if (!active || !payload?.length) return null
  return (
    <div className="bg-white dark:bg-[#101D45] border border-[#E2E6F0] dark:border-[#1F3068] rounded-xl p-3 shadow-lg text-xs">
      <p className="font-bold text-[#20243A] dark:text-white mb-2">{label}</p>
      {payload.map((p: any) => (
        <div key={p.dataKey} className="flex items-center gap-2 mb-1">
          <span className="w-2.5 h-2.5 rounded-full flex-shrink-0" style={{ background: p.color }} />
          <span className="text-gray-500 dark:text-gray-400">{p.name} :</span>
          <span className="font-semibold text-[#20243A] dark:text-white">{p.value}</span>
        </div>
      ))}
    </div>
  )
}

export const ActivityChart = ({ data7d, data30d, onPeriodChange }: ActivityChartProps) => {
  const [period, setPeriod] = useState<ActivityPeriod>('7d')

  const handlePeriod = (p: ActivityPeriod) => {
    setPeriod(p)
    onPeriodChange?.(p)
  }

  const chartData = period === '7d' ? data7d.data : data30d.data

  // Show only every nth label for 30d to avoid clutter
  const tickFormatter = (value: string, index: number) => {
    if (period === '7d') return value
    return index % 5 === 0 ? value : ''
  }

  return (
    <Card className="p-0 overflow-hidden rounded-3xl h-full">
      <CardHeader className="px-6 pt-5 pb-2 flex flex-row items-start justify-between gap-4">
        <div className="flex items-start gap-3">
          <BarChart3 className="w-5 h-5 mt-1 text-[#2F6BFF]" />
          <div>
            <CardTitle>Activité des Étudiants</CardTitle>
            <CardDescription>Connexions, cours consultés et défis terminés</CardDescription>
          </div>
        </div>
        <div
          role="tablist"
          aria-label="Période"
          className="flex items-center p-1 rounded-full bg-[var(--ql-input-bg)] border border-[var(--ql-card-border)] shrink-0"
        >
          {(['7d', '30d'] as const).map((p) => (
            <button
              key={p}
              role="tab"
              aria-selected={period === p}
              type="button"
              onClick={() => handlePeriod(p)}
              className={cn(
                'px-4 py-1.5 rounded-full text-xs font-bold transition-colors cursor-pointer',
                period === p
                  ? 'bg-[#2F6BFF] text-white shadow'
                  : 'text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]'
              )}
            >
              {p === '7d' ? '7 jours' : '30 jours'}
            </button>
          ))}
        </div>
      </CardHeader>
      <CardContent className="px-2 pb-4">
        <ResponsiveContainer width="100%" height={260}>
          <AreaChart data={chartData} margin={{ top: 5, right: 20, left: -10, bottom: 0 }}>
            <defs>
              {SERIES.map((s) => (
                <linearGradient key={s.key} id={`grad-${s.key}`} x1="0" y1="0" x2="0" y2="1">
                  <stop offset="5%" stopColor={s.color} stopOpacity={0.32} />
                  <stop offset="95%" stopColor={s.color} stopOpacity={0.01} />
                </linearGradient>
              ))}
            </defs>
            <CartesianGrid
              strokeDasharray="3 3"
              stroke="currentColor"
              className="text-[#DCE5F8] dark:text-[#2B4088]/50"
              vertical={false}
            />
            <XAxis
              dataKey="date"
              tick={{ fontSize: 11, fill: 'currentColor', className: 'text-gray-400' }}
              tickLine={false}
              axisLine={false}
              tickFormatter={tickFormatter}
            />
            <YAxis
              tick={{ fontSize: 11, fill: 'currentColor', className: 'text-gray-400' }}
              tickLine={false}
              axisLine={false}
              width={35}
            />
            <Tooltip content={<CustomTooltip />} />
            <Legend
              verticalAlign="top"
              align="center"
              iconType="circle"
              iconSize={8}
              wrapperStyle={{ fontSize: 12, paddingBottom: 12 }}
              formatter={(value) => <span className="text-gray-600 dark:text-gray-300">{value}</span>}
            />
            {SERIES.map((s) => (
              <Area
                key={s.key}
                type="monotone"
                dataKey={s.key}
                name={s.label}
                stroke={s.color}
                strokeWidth={2.5}
                fill={`url(#grad-${s.key})`}
                dot={false}
                activeDot={{ r: 4, strokeWidth: 0 }}
              />
            ))}
          </AreaChart>
        </ResponsiveContainer>
      </CardContent>
    </Card>
  )
}
