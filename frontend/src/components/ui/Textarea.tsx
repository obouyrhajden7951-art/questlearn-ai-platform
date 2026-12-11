import React from 'react'
import { cn } from '@/lib/utils'
import { FormLabel } from './FormLabel'
import { ValidationMessage } from './ValidationMessage'

export interface TextareaProps extends React.TextareaHTMLAttributes<HTMLTextAreaElement> {
  label?: string
  required?: boolean
  error?: string
  helperText?: string
}

export const Textarea = React.forwardRef<HTMLTextAreaElement, TextareaProps>(
  ({ className, label, required, error, helperText, id, rows = 3, ...props }, ref) => {
    const textareaId = id || (label ? label.toLowerCase().replace(/\s+/g, '-') : undefined)

    return (
      <div className="w-full flex flex-col space-y-1">
        {label && (
          <FormLabel htmlFor={textareaId} required={required}>
            {label}
          </FormLabel>
        )}
        <textarea
          id={textareaId}
          ref={ref}
          rows={rows}
          className={cn(
            'w-full rounded-xl p-3 text-sm transition-all duration-200 outline-none resize-y',
            'bg-white text-[#20243A] border border-[#E2E6F0] focus:border-[#6C63FF] focus:ring-2 focus:ring-[#6C63FF]/20 placeholder-gray-400',
            'dark:bg-[#151A2E] dark:text-[#F1F3F9] dark:border-[#252D4A] dark:focus:border-[#6C63FF] dark:focus:ring-[#6C63FF]/25 dark:placeholder-gray-500',
            error && 'border-[#EF4444] focus:border-[#EF4444] focus:ring-[#EF4444]/20 dark:border-[#EF4444]',
            className
          )}
          {...props}
        />
        <ValidationMessage type="error" message={error} />
        {!error && helperText && <p className="text-xs text-gray-500 dark:text-gray-400">{helperText}</p>}
      </div>
    )
  }
)

Textarea.displayName = 'Textarea'
