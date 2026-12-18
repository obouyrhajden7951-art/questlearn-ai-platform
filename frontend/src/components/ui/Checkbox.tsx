import React from 'react'
import { cn } from '@/lib/utils'
import { Check } from 'lucide-react'

export interface CheckboxProps extends Omit<React.InputHTMLAttributes<HTMLInputElement>, 'type'> {
  label?: string
  description?: string
  error?: string
}

export const Checkbox = React.forwardRef<HTMLInputElement, CheckboxProps>(
  ({ className, label, description, error, id, checked, ...props }, ref) => {
    const checkboxId = id || (label ? label.toLowerCase().replace(/\s+/g, '-') : undefined)

    return (
      <div className="flex items-start gap-2.5 select-none">
        <div className="relative flex items-center justify-center mt-0.5">
          <input
            id={checkboxId}
            type="checkbox"
            ref={ref}
            checked={checked}
            className={cn(
              'peer h-4 w-4 appearance-none rounded-md border transition-all duration-200 cursor-pointer',
              'border-[#E2E6F0] bg-white checked:bg-[#2F6BFF] checked:border-[#2F6BFF] focus:ring-2 focus:ring-[#2F6BFF]/20',
              'dark:border-[#1F3068] dark:bg-[#0F1B42] dark:checked:bg-[#2F6BFF] dark:checked:border-[#2F6BFF]',
              error && 'border-[#EF4444]',
              className
            )}
            {...props}
          />
          <Check className="pointer-events-none absolute w-3 h-3 text-white opacity-0 peer-checked:opacity-100 transition-opacity" />
        </div>
        {(label || description) && (
          <label htmlFor={checkboxId} className="cursor-pointer text-sm">
            {label && <span className="font-medium text-[#20243A] dark:text-[#F1F3F9]">{label}</span>}
            {description && <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{description}</p>}
          </label>
        )}
      </div>
    )
  }
)

Checkbox.displayName = 'Checkbox'
