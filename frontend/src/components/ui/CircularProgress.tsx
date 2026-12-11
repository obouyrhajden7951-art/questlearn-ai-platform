import { cn } from '@/lib/utils'

export interface CircularProgressProps {
  value: number // 0 to 100
  size?: number
  strokeWidth?: number
  variant?: 'primary' | 'accent' | 'success' | 'warning'
  showText?: boolean
  className?: string
}

export const CircularProgress = ({
  value,
  size = 64,
  strokeWidth = 6,
  variant = 'primary',
  showText = true,
  className,
}: CircularProgressProps) => {
  const clamped = Math.min(100, Math.max(0, value))
  const radius = (size - strokeWidth) / 2
  const circumference = 2 * Math.PI * radius
  const offset = circumference - (clamped / 100) * circumference

  const strokeColors = {
    primary: '#6C63FF',
    accent: '#22D3EE',
    success: '#22C55E',
    warning: '#F59E0B',
  }

  return (
    <div className={cn('relative inline-flex items-center justify-center select-none', className)}>
      <svg width={size} height={size} className="transform -rotate-90">
        <circle
          cx={size / 2}
          cy={size / 2}
          r={radius}
          stroke="currentColor"
          strokeWidth={strokeWidth}
          className="text-gray-200 dark:text-[#252D4A]"
          fill="transparent"
        />
        <circle
          cx={size / 2}
          cy={size / 2}
          r={radius}
          stroke={strokeColors[variant]}
          strokeWidth={strokeWidth}
          strokeDasharray={circumference}
          strokeDashoffset={offset}
          strokeLinecap="round"
          fill="transparent"
          className="transition-all duration-500 ease-out"
        />
      </svg>
      {showText && (
        <span className="absolute text-xs font-bold text-[#20243A] dark:text-[#F1F3F9]">
          {clamped}%
        </span>
      )}
    </div>
  )
}
