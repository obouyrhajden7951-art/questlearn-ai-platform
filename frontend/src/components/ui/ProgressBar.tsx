import { cn } from '@/lib/utils'

export interface ProgressBarProps {
  value: number // 0 to 100
  label?: string
  showValue?: boolean
  variant?: 'primary' | 'accent' | 'success' | 'warning'
  size?: 'sm' | 'md' | 'lg'
  className?: string
}

export const ProgressBar = ({
  value,
  label,
  showValue = false,
  variant = 'primary',
  size = 'md',
  className,
}: ProgressBarProps) => {
  const clamped = Math.min(100, Math.max(0, value))

  const heightStyles = {
    sm: 'h-1.5',
    md: 'h-2.5',
    lg: 'h-4',
  }

  const variantStyles = {
    primary: 'bg-gradient-to-r from-[#6C63FF] to-[#8B5CF6]',
    accent: 'bg-gradient-to-r from-[#22D3EE] to-[#06B6D4]',
    success: 'bg-gradient-to-r from-[#22C55E] to-[#16A34A]',
    warning: 'bg-gradient-to-r from-[#F59E0B] to-[#D97706]',
  }

  return (
    <div className={cn('w-full flex flex-col space-y-1.5', className)}>
      {(label || showValue) && (
        <div className="flex items-center justify-between text-xs font-semibold">
          {label && <span className="text-gray-700 dark:text-gray-300">{label}</span>}
          {showValue && <span className="text-gray-500 dark:text-gray-400">{clamped}%</span>}
        </div>
      )}
      <div
        className={cn(
          'w-full rounded-full overflow-hidden bg-gray-200 dark:bg-[#151A2E] p-0.5',
          heightStyles[size]
        )}
      >
        <div
          className={cn('h-full rounded-full transition-all duration-300', variantStyles[variant])}
          style={{ width: `${clamped}%` }}
        />
      </div>
    </div>
  )
}
