import { Zap } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface XPBadgeProps {
  xp: number
  size?: 'sm' | 'md' | 'lg'
  className?: string
}

export const XPBadge = ({ xp, size = 'md', className }: XPBadgeProps) => {
  const sizeStyles = {
    sm: 'text-[10px] px-2 py-0.5 gap-1',
    md: 'text-xs px-2.5 py-1 gap-1.5',
    lg: 'text-sm px-3.5 py-1.5 gap-2',
  }

  return (
    <span
      className={cn(
        'inline-flex items-center rounded-full font-bold select-none',
        'bg-[#8B5CF6]/15 text-[#8B5CF6] border border-[#8B5CF6]/30 dark:bg-[#8B5CF6]/20 shadow-sm',
        sizeStyles[size],
        className
      )}
    >
      <Zap className="w-3.5 h-3.5 fill-[#8B5CF6] text-[#8B5CF6]" />
      <span>+{xp} XP</span>
    </span>
  )
}
