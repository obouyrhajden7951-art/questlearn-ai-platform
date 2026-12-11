import { cn } from '@/lib/utils'

export interface AILoadingAnimationProps {
  label?: string
  className?: string
}

export const AILoadingAnimation = ({
  label = 'Ada IA analyse vos données pédagogiques...',
  className,
}: AILoadingAnimationProps) => {
  return (
    <div className={cn('flex flex-col items-center justify-center p-6 space-y-3 select-none', className)}>
      <div className="flex items-center gap-1.5">
        <span className="w-2.5 h-2.5 rounded-full bg-[#6C63FF] animate-bounce [animation-delay:-0.3s]" />
        <span className="w-2.5 h-2.5 rounded-full bg-[#8B5CF6] animate-bounce [animation-delay:-0.15s]" />
        <span className="w-2.5 h-2.5 rounded-full bg-[#22D3EE] animate-bounce" />
      </div>
      {label && (
        <p className="text-xs text-gray-500 dark:text-gray-400 font-medium animate-pulse text-center">
          {label}
        </p>
      )}
    </div>
  )
}
