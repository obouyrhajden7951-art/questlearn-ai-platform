import React from 'react'
import { cn } from '@/lib/utils'

export interface RadioProps extends Omit<React.InputHTMLAttributes<HTMLInputElement>, 'type'> {
  label?: string
  description?: string
}

export const Radio = React.forwardRef<HTMLInputElement, RadioProps>(
  ({ className, label, description, id, ...props }, ref) => {
    const radioId = id || (label ? label.toLowerCase().replace(/\s+/g, '-') : undefined)

    return (
      <div className="flex items-start gap-2.5 select-none">
        <div className="relative flex items-center justify-center mt-0.5">
          <input
            id={radioId}
            type="radio"
            ref={ref}
            className={cn(
              'peer h-4 w-4 appearance-none rounded-full border transition-all duration-200 cursor-pointer',
              'border-[#E2E6F0] bg-white checked:border-[#2F6BFF] focus:ring-2 focus:ring-[#2F6BFF]/20',
              'dark:border-[#1F3068] dark:bg-[#0F1B42] dark:checked:border-[#2F6BFF]',
              className
            )}
            {...props}
          />
          <div className="pointer-events-none absolute w-2 h-2 rounded-full bg-[#2F6BFF] opacity-0 peer-checked:opacity-100 transition-opacity" />
        </div>
        {(label || description) && (
          <label htmlFor={radioId} className="cursor-pointer text-sm">
            {label && <span className="font-medium text-[#20243A] dark:text-[#F1F3F9]">{label}</span>}
            {description && <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{description}</p>}
          </label>
        )}
      </div>
    )
  }
)

Radio.displayName = 'Radio'
