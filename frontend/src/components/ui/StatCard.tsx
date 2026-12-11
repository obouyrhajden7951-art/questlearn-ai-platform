import React from 'react'
import { Card } from './Card'
import { cn } from '@/lib/utils'

export interface StatCardProps {
  title: string
  value: string | number
  subtitle?: string
  icon?: React.ReactNode
  trend?: {
    value: string
    isPositive?: boolean
  }
  glow?: 'none' | 'primary' | 'accent' | 'warning' | 'gold' | 'cyan'
}

export const StatCard = ({
  title,
  value,
  subtitle,
  icon,
  trend,
  glow = 'none',
}: StatCardProps) => {
  return (
    <Card glow={glow} className="relative overflow-hidden">
      <div className="flex items-start justify-between">
        <div>
          <p className="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-1">
            {title}
          </p>
          <div className="text-2xl font-black text-[#20243A] dark:text-[#F1F3F9] tracking-tight">{value}</div>
          {subtitle && <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">{subtitle}</p>}
          {trend && (
            <p
              className={cn(
                'text-xs font-semibold mt-2 inline-flex items-center gap-1',
                trend.isPositive ? 'text-[#22C55E]' : 'text-[#EF4444]'
              )}
            >
              <span>{trend.isPositive ? '↑' : '↓'}</span>
              <span>{trend.value}</span>
            </p>
          )}
        </div>
        {icon && (
          <div className="p-3 bg-gray-100 dark:bg-[#151A2E] rounded-xl text-[#6C63FF] dark:text-[#8B5CF6] border border-[#E2E6F0] dark:border-[#252D4A]">
            {icon}
          </div>
        )}
      </div>
    </Card>
  )
}
