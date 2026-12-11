import React from 'react'
import { cn } from '@/lib/utils'

export interface FormLabelProps extends React.LabelHTMLAttributes<HTMLLabelElement> {
  required?: boolean
}

export const FormLabel = ({ className, required, children, ...props }: FormLabelProps) => {
  return (
    <label
      className={cn(
        'text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider flex items-center gap-1',
        className
      )}
      {...props}
    >
      {children}
      {required && <span className="text-[#EF4444] font-bold">*</span>}
    </label>
  )
}
