import React from 'react'
import { cn } from '@/lib/utils'
import { Loader2 } from 'lucide-react'

export interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: 'primary' | 'secondary' | 'outline' | 'ghost' | 'danger' | 'accent' | 'warning' | 'gold' | 'cyan'
  size?: 'sm' | 'md' | 'lg'
  isLoading?: boolean
  isIconOnly?: boolean
  leftIcon?: React.ReactNode
  rightIcon?: React.ReactNode
}

export const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(
  (
    {
      className,
      variant = 'primary',
      size = 'md',
      isLoading = false,
      isIconOnly = false,
      leftIcon,
      rightIcon,
      children,
      disabled,
      ...props
    },
    ref
  ) => {
    const baseStyles =
      'inline-flex items-center justify-center font-medium rounded-xl transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#6C63FF] disabled:opacity-50 disabled:cursor-not-allowed active:scale-[0.98] select-none cursor-pointer'

    const sizeStyles = {
      sm: isIconOnly ? 'p-1.5' : 'text-xs px-3 py-1.5 gap-1.5',
      md: isIconOnly ? 'p-2.5' : 'text-sm px-4 py-2.5 gap-2',
      lg: isIconOnly ? 'p-3.5' : 'text-base px-6 py-3.5 gap-2.5',
    }

    const variantStyles = {
      primary:
        'bg-[#6C63FF] hover:bg-[#5B52F2] text-white shadow-md shadow-[#6C63FF]/25 hover:shadow-lg hover:shadow-[#6C63FF]/35 focus:ring-offset-white dark:focus:ring-offset-[#101426]',
      secondary:
        'bg-[#8B5CF6] hover:bg-[#7C3AED] text-white shadow-md shadow-[#8B5CF6]/20 hover:shadow-lg hover:shadow-[#8B5CF6]/30',
      outline:
        'border border-[#6C63FF]/40 text-[#6C63FF] hover:bg-[#6C63FF]/10 dark:text-[#8B5CF6] dark:border-[#8B5CF6]/40 dark:hover:bg-[#8B5CF6]/15',
      ghost:
        'text-gray-700 hover:text-gray-950 hover:bg-gray-200/60 dark:text-gray-300 dark:hover:text-white dark:hover:bg-white/10',
      danger:
        'bg-[#EF4444] hover:bg-[#DC2626] text-white shadow-md shadow-[#EF4444]/25',
      accent:
        'bg-[#22D3EE] hover:bg-[#06B6D4] text-[#101426] font-semibold shadow-md shadow-[#22D3EE]/25',
      cyan:
        'bg-[#22D3EE] hover:bg-[#06B6D4] text-[#101426] font-semibold shadow-md shadow-[#22D3EE]/25',
      warning:
        'bg-[#F59E0B] hover:bg-[#D97706] text-[#101426] font-semibold shadow-md shadow-[#F59E0B]/25',
      gold:
        'bg-[#F59E0B] hover:bg-[#D97706] text-[#101426] font-semibold shadow-md shadow-[#F59E0B]/25',
    }

    return (
      <button
        ref={ref}
        disabled={disabled || isLoading}
        className={cn(baseStyles, sizeStyles[size], variantStyles[variant], className)}
        {...props}
      >
        {isLoading ? (
          <Loader2 className="w-4 h-4 animate-spin text-current" />
        ) : (
          leftIcon && <span className="inline-flex shrink-0">{leftIcon}</span>
        )}
        {!isIconOnly && children && <span>{children}</span>}
        {isIconOnly && !isLoading && children}
        {!isLoading && rightIcon && <span className="inline-flex shrink-0">{rightIcon}</span>}
      </button>
    )
  }
)

Button.displayName = 'Button'
