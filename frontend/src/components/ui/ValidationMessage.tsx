import { cn } from '@/lib/utils'
import { AlertCircle, CheckCircle2 } from 'lucide-react'

export interface ValidationMessageProps {
  type?: 'error' | 'success'
  message?: string
  className?: string
}

export const ValidationMessage = ({
  type = 'error',
  message,
  className,
}: ValidationMessageProps) => {
  if (!message) return null

  const isError = type === 'error'

  return (
    <p
      className={cn(
        'text-xs flex items-center gap-1.5 font-medium mt-1',
        isError ? 'text-[#EF4444]' : 'text-[#22C55E]',
        className
      )}
    >
      {isError ? (
        <AlertCircle className="w-3.5 h-3.5 shrink-0" />
      ) : (
        <CheckCircle2 className="w-3.5 h-3.5 shrink-0" />
      )}
      <span>{message}</span>
    </p>
  )
}
