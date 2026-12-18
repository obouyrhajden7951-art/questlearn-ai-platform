import { ShieldCheck } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface LevelBadgeProps {
  level: number
  title?: string
  className?: string
}

export const LevelBadge = ({ level, title, className }: LevelBadgeProps) => {
  return (
    <div
      className={cn(
        'inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border select-none',
        'bg-[#2F6BFF]/10 border-[#2F6BFF]/30 text-[#2F6BFF] dark:text-[#8B5CF6]',
        className
      )}
    >
      <div className="w-5 h-5 rounded-lg bg-[#2F6BFF] text-white flex items-center justify-center font-black text-[10px]">
        {level}
      </div>
      <div className="flex flex-col">
        <span className="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
          Niveau {level}
        </span>
        {title && <span className="text-xs font-bold -mt-0.5">{title}</span>}
      </div>
    </div>
  )
}
