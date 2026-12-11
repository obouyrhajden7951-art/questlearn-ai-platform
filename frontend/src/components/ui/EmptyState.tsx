import React from 'react'
import { Inbox } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface EmptyStateProps {
  title: string
  description?: string
  icon?: React.ReactNode
  action?: React.ReactNode
  className?: string
}

export const EmptyState = ({
  title,
  description,
  icon = <Inbox className="w-10 h-10 text-gray-400 dark:text-gray-500" />,
  action,
  className,
}: EmptyStateProps) => {
  return (
    <div
      className={cn(
        'flex flex-col items-center justify-center p-8 text-center rounded-2xl border border-dashed border-[#E2E6F0] dark:border-[#252D4A]',
        className
      )}
    >
      <div className="p-3 rounded-2xl bg-gray-100 dark:bg-[#151A2E] mb-3">
        {icon}
      </div>
      <h4 className="text-base font-bold text-[#20243A] dark:text-[#F1F3F9] mb-1">
        {title}
      </h4>
      {description && (
        <p className="text-sm text-gray-500 dark:text-gray-400 max-w-sm mb-4">
          {description}
        </p>
      )}
      {action && <div className="mt-1">{action}</div>}
    </div>
  )
}
