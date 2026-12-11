import React from 'react'
import { Award, Lock } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface AchievementBadgeProps {
  title: string
  description: string
  icon?: React.ReactNode
  unlocked?: boolean
  dateUnlocked?: string
  className?: string
}

export const AchievementBadge = ({
  title,
  description,
  icon = <Award className="w-6 h-6" />,
  unlocked = false,
  dateUnlocked,
  className,
}: AchievementBadgeProps) => {
  return (
    <div
      className={cn(
        'flex items-center gap-3.5 p-3.5 rounded-2xl border transition-all duration-200 select-none',
        unlocked
          ? 'bg-white border-[#E2E6F0] dark:bg-[#191F35] dark:border-[#252D4A] shadow-sm'
          : 'bg-gray-100/60 border-dashed border-gray-300 dark:bg-[#151A2E]/60 dark:border-[#252D4A] opacity-60',
        className
      )}
    >
      <div
        className={cn(
          'w-11 h-11 rounded-xl flex items-center justify-center shrink-0',
          unlocked
            ? 'bg-[#F59E0B]/15 text-[#F59E0B] border border-[#F59E0B]/30'
            : 'bg-gray-200 text-gray-400 dark:bg-[#252D4A] dark:text-gray-500'
        )}
      >
        {unlocked ? icon : <Lock className="w-5 h-5" />}
      </div>
      <div className="flex-1 min-w-0">
        <h5 className="text-xs font-bold text-[#20243A] dark:text-[#F1F3F9] truncate">
          {title}
        </h5>
        <p className="text-[11px] text-gray-500 dark:text-gray-400 truncate">
          {description}
        </p>
        {unlocked && dateUnlocked && (
          <span className="text-[10px] text-[#22C55E] font-semibold mt-0.5 inline-block">
            Débloqué le {dateUnlocked}
          </span>
        )}
      </div>
    </div>
  )
}
