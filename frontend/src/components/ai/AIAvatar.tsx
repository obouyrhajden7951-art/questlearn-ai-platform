import { Bot } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface AIAvatarProps {
  name?: string
  isThinking?: boolean
  size?: 'sm' | 'md' | 'lg'
  className?: string
}

export const AIAvatar = ({
  name = 'Ada AI',
  isThinking = false,
  size = 'md',
  className,
}: AIAvatarProps) => {
  const sizeStyles = {
    sm: 'w-7 h-7 text-xs',
    md: 'w-10 h-10 text-sm',
    lg: 'w-12 h-12 text-base',
  }

  return (
    <div className={cn('relative inline-flex items-center justify-center shrink-0 select-none', className)}>
      <div
        className={cn(
          'rounded-2xl flex items-center justify-center text-white transition-all',
          'bg-gradient-to-tr from-[#2F6BFF] via-[#8B5CF6] to-[#22D3EE] shadow-md shadow-[#2F6BFF]/30',
          isThinking && 'animate-pulse ring-2 ring-[#22D3EE]',
          sizeStyles[size]
        )}
      >
        <Bot className={size === 'sm' ? 'w-4 h-4' : 'w-5 h-5'} />
      </div>

      <span
        className={cn(
          'absolute -bottom-0.5 -right-0.5 rounded-full ring-2 ring-white dark:ring-[#050B24]',
          isThinking ? 'bg-[#22D3EE] animate-ping' : 'bg-[#22C55E]',
          size === 'sm' ? 'w-2 h-2' : 'w-2.5 h-2.5'
        )}
      />
    </div>
  )
}
