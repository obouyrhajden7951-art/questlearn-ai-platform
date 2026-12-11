import { cn } from '@/lib/utils'
import { Info, CheckCircle2, AlertTriangle, AlertCircle } from 'lucide-react'

export interface AlertProps {
  variant?: 'info' | 'success' | 'warning' | 'error'
  title?: string
  children: React.ReactNode
  className?: string
}

export const Alert = ({
  variant = 'info',
  title,
  children,
  className,
}: AlertProps) => {
  const configs = {
    info: {
      border: 'border-blue-500/30 bg-blue-50/60 dark:bg-blue-950/30 text-blue-900 dark:text-blue-200',
      icon: <Info className="w-5 h-5 text-blue-500 shrink-0 mt-0.5" />,
    },
    success: {
      border: 'border-[#22C55E]/30 bg-emerald-50/60 dark:bg-emerald-950/30 text-emerald-900 dark:text-emerald-200',
      icon: <CheckCircle2 className="w-5 h-5 text-[#22C55E] shrink-0 mt-0.5" />,
    },
    warning: {
      border: 'border-[#F59E0B]/30 bg-amber-50/60 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200',
      icon: <AlertTriangle className="w-5 h-5 text-[#F59E0B] shrink-0 mt-0.5" />,
    },
    error: {
      border: 'border-[#EF4444]/30 bg-red-50/60 dark:bg-red-950/30 text-red-900 dark:text-red-200',
      icon: <AlertCircle className="w-5 h-5 text-[#EF4444] shrink-0 mt-0.5" />,
    },
  }

  const { border, icon } = configs[variant]

  return (
    <div
      className={cn(
        'flex items-start gap-3 p-4 rounded-xl border text-sm',
        border,
        className
      )}
    >
      {icon}
      <div className="flex-1">
        {title && <h4 className="font-bold mb-0.5">{title}</h4>}
        <div className="opacity-90">{children}</div>
      </div>
    </div>
  )
}
