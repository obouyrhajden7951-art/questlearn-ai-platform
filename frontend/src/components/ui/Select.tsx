import React from 'react'
import { cn } from '@/lib/utils'
import { FormLabel } from './FormLabel'
import { ValidationMessage } from './ValidationMessage'
import { ChevronDown } from 'lucide-react'

export interface SelectOption {
  value: string | number
  label: string
  disabled?: boolean
}

export interface SelectProps extends React.SelectHTMLAttributes<HTMLSelectElement> {
  label?: string
  required?: boolean
  error?: string
  helperText?: string
  options: SelectOption[]
}

export const Select = React.forwardRef<HTMLSelectElement, SelectProps>(
  ({ className, label, required, error, helperText, options, id, ...props }, ref) => {
    const selectId = id || (label ? label.toLowerCase().replace(/\s+/g, '-') : undefined)

    return (
      <div className="w-full flex flex-col space-y-1">
        {label && (
          <FormLabel htmlFor={selectId} required={required}>
            {label}
          </FormLabel>
        )}
        <div className="relative flex items-center">
          <select
            id={selectId}
            ref={ref}
            className={cn(
              'w-full appearance-none rounded-xl pl-4 pr-10 py-2.5 text-sm transition-all duration-200 outline-none cursor-pointer',
              'bg-white text-[#20243A] border border-[#E2E6F0] focus:border-[#2F6BFF] focus:ring-2 focus:ring-[#2F6BFF]/20',
              'dark:bg-[#0F1B42] dark:text-[#F1F3F9] dark:border-[#1F3068] dark:focus:border-[#2F6BFF] dark:focus:ring-[#2F6BFF]/25',
              error && 'border-[#EF4444] focus:border-[#EF4444] dark:border-[#EF4444]',
              className
            )}
            {...props}
          >
            {options.map((opt) => (
              <option key={String(opt.value)} value={opt.value} disabled={opt.disabled} className="dark:bg-[#101D45]">
                {opt.label}
              </option>
            ))}
          </select>
          <div className="absolute right-3.5 pointer-events-none text-gray-400 dark:text-gray-500">
            <ChevronDown className="w-4 h-4" />
          </div>
        </div>
        <ValidationMessage type="error" message={error} />
        {!error && helperText && <p className="text-xs text-gray-500 dark:text-gray-400">{helperText}</p>}
      </div>
    )
  }
)

Select.displayName = 'Select'
