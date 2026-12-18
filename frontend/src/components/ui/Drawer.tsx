import React, { useEffect } from 'react'
import { createPortal } from 'react-dom'
import { X } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface DrawerProps {
  isOpen: boolean
  onClose: () => void
  title?: string
  children: React.ReactNode
  footer?: React.ReactNode
  position?: 'right' | 'left'
  className?: string
}

export const Drawer = ({
  isOpen,
  onClose,
  title,
  children,
  footer,
  position = 'right',
  className,
}: DrawerProps) => {
  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose()
    }
    if (isOpen) {
      document.body.style.overflow = 'hidden'
      window.addEventListener('keydown', handleKeyDown)
    }
    return () => {
      document.body.style.overflow = 'unset'
      window.removeEventListener('keydown', handleKeyDown)
    }
  }, [isOpen, onClose])

  if (!isOpen) return null

  return createPortal(
    <div className="fixed inset-0 z-50 flex bg-black/60 backdrop-blur-sm animate-in fade-in duration-200">
      <div className="fixed inset-0" onClick={onClose} />
      <div
        className={cn(
          'relative z-10 w-full max-w-md h-full shadow-2xl flex flex-col border transition-transform duration-200',
          'bg-white border-[#E2E6F0] text-[#20243A]',
          'dark:bg-[#101D45] dark:border-[#1F3068] dark:text-[#F1F3F9]',
          position === 'right' ? 'ml-auto animate-in slide-in-from-right' : 'mr-auto animate-in slide-in-from-left',
          className
        )}
      >
        <div className="flex items-center justify-between px-6 py-4 border-b border-[#E2E6F0] dark:border-[#1F3068]">
          <h3 className="text-lg font-bold tracking-tight">{title}</h3>
          <button
            onClick={onClose}
            className="text-gray-400 hover:text-gray-700 dark:hover:text-white p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-white/5 transition-colors cursor-pointer"
            aria-label="Fermer le panneau"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="flex-1 px-6 py-5 overflow-y-auto">
          {children}
        </div>

        {footer && (
          <div className="flex items-center justify-end gap-3 px-6 py-4 bg-gray-50 dark:bg-[#0F1B42] border-t border-[#E2E6F0] dark:border-[#1F3068]">
            {footer}
          </div>
        )}
      </div>
    </div>,
    document.body
  )
}
