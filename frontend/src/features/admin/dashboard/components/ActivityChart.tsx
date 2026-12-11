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
import { Button } from '@/components/ui/Button'
import type { ActivityChartData, ActivityPeriod } from '../types/dashboard.types'

interface ActivityChartProps {
  data7d: ActivityChartData
  data30d: ActivityChartData
  onPeriodChange?: (period: ActivityPeriod) => void
}

const SERIES = [
  { key: 'connexions', label: 'Connexions', color: '#6C63FF' },
  { key: 'coursConsultes', label: 'Cours consultés', color: '#22D3EE' },
  { key: 'defisTermines', label: 'Défis terminés', color: '#22C55E' },
]

const CustomTooltip = ({ active, payload, label }: any) => {
  if (!active || !payload?.length) return null
  return (
    <div className="bg-white dark:bg-[#191F35] border border-[#E2E6F0] dark:border-[#252D4A] rounded-xl p-3 shadow-lg text-xs">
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
    <Card className="p-0 overflow-hidden">
      <CardHeader className="px-6 pt-5 pb-4 flex flex-row items-start justify-between gap-4">
        <div>
          <CardTitle>Activité des Étudiants</CardTitle>
          <CardDescription>
            Connexions, cours consultés et défis terminés
          </CardDescription>
        </div>
        <div className="flex items-center gap-1.5 shrink-0">
          <Button
            variant={period === '7d' ? 'primary' : 'ghost'}
            size="sm"
            onClick={() => handlePeriod('7d')}
          >
            7 jours
          </Button>
          <Button
            variant={period === '30d' ? 'primary' : 'ghost'}
            size="sm"
            onClick={() => handlePeriod('30d')}
          >
            30 jours
          </Button>
        </div>
      </CardHeader>
      <CardContent className="px-2 pb-4">
        <ResponsiveContainer width="100%" height={260}>
          <AreaChart data={chartData} margin={{ top: 5, right: 20, left: -10, bottom: 0 }}>
            <defs>
              {SERIES.map((s) => (
                <linearGradient key={s.key} id={`grad-${s.key}`} x1="0" y1="0" x2="0" y2="1">
                  <stop offset="5%" stopColor={s.color} stopOpacity={0.18} />
                  <stop offset="95%" stopColor={s.color} stopOpacity={0.01} />
                </linearGradient>
              ))}
            </defs>
            <CartesianGrid
              strokeDasharray="3 3"
              stroke="currentColor"
              className="text-gray-200 dark:text-gray-700/40"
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
              wrapperStyle={{ fontSize: 12, paddingTop: 8 }}
              formatter={(value) => <span className="text-gray-600 dark:text-gray-300">{value}</span>}
            />
            {SERIES.map((s) => (
              <Area
                key={s.key}
                type="monotone"
                dataKey={s.key}
                name={s.label}
                stroke={s.color}
                strokeWidth={2}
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
