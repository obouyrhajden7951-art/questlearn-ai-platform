import { useState } from 'react'
import { cn } from '@/lib/utils'
import { CheckCircle2, AlertTriangle, AlertCircle, Info, X } from 'lucide-react'

export interface ToastProps {
  id: string
  title: string
  message?: string
  variant?: 'info' | 'success' | 'warning' | 'error'
  onClose: (id: string) => void
}

export const Toast = ({
  id,
  title,
  message,
  variant = 'info',
  onClose,
}: ToastProps) => {
  const configs = {
    info: {
      border: 'border-blue-500/40 bg-blue-50 dark:bg-blue-950/50 text-blue-900 dark:text-blue-100',
      icon: <Info className="w-5 h-5 text-blue-500 shrink-0" />,
    },
    success: {
      border: 'border-[#22C55E]/40 bg-emerald-50 dark:bg-emerald-950/50 text-emerald-900 dark:text-emerald-100',
      icon: <CheckCircle2 className="w-5 h-5 text-[#22C55E] shrink-0" />,
    },
    warning: {
      border: 'border-[#F59E0B]/40 bg-amber-50 dark:bg-amber-950/50 text-amber-900 dark:text-amber-100',
      icon: <AlertTriangle className="w-5 h-5 text-[#F59E0B] shrink-0" />,
    },
    error: {
      border: 'border-[#EF4444]/40 bg-red-50 dark:bg-red-950/50 text-red-900 dark:text-red-100',
      icon: <AlertCircle className="w-5 h-5 text-[#EF4444] shrink-0" />,
    },
  }

  const { border, icon } = configs[variant]

  return (
    <div
      className={cn(
        'flex items-start gap-3 p-4 rounded-xl border shadow-lg backdrop-blur-md animate-in slide-in-from-top-4 duration-200 max-w-sm',
        border
      )}
    >
      {icon}
      <div className="flex-1">
        <h5 className="text-xs font-bold leading-tight">{title}</h5>
        {message && <p className="text-xs opacity-90 mt-0.5">{message}</p>}
      </div>
      <button
        onClick={() => onClose(id)}
        className="text-gray-400 hover:text-gray-700 dark:hover:text-white p-0.5 rounded cursor-pointer"
        aria-label="Fermer"
      >
        <X className="w-3.5 h-3.5" />
      </button>
    </div>
  )
}
