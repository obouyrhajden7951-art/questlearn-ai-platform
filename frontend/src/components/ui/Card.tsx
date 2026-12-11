import React from 'react'
import { cn } from '@/lib/utils'

export interface CardProps extends React.HTMLAttributes<HTMLDivElement> {
  glow?: 'none' | 'primary' | 'accent' | 'warning' | 'gold' | 'cyan'
  hoverEffect?: boolean
}

export const Card = React.forwardRef<HTMLDivElement, CardProps>(
  ({ className, glow = 'none', hoverEffect = false, children, ...props }, ref) => {
    const glowClasses = {
      none: '',
      primary: 'border-[#6C63FF]/40 shadow-lg shadow-[#6C63FF]/10',
      accent: 'border-[#22D3EE]/40 shadow-lg shadow-[#22D3EE]/10',
      cyan: 'border-[#22D3EE]/40 shadow-lg shadow-[#22D3EE]/10',
      warning: 'border-[#F59E0B]/40 shadow-lg shadow-[#F59E0B]/10',
      gold: 'border-[#F59E0B]/40 shadow-lg shadow-[#F59E0B]/10',
    }

    return (
      <div
        ref={ref}
        className={cn(
          'rounded-2xl border transition-all duration-200 p-6',
          'bg-white border-[#E2E6F0] shadow-sm text-[#20243A]',
          'dark:bg-[#191F35] dark:border-[#252D4A] dark:text-[#F1F3F9]',
          hoverEffect && 'hover:border-[#6C63FF]/60 hover:shadow-md cursor-pointer hover:-translate-y-0.5',
          glowClasses[glow],
          className
        )}
        {...props}
      >
        {children}
      </div>
    )
  }
)
Card.displayName = 'Card'

export const CardHeader = ({ className, ...props }: React.HTMLAttributes<HTMLDivElement>) => (
  <div className={cn('flex flex-col space-y-1.5 mb-4', className)} {...props} />
)

export const CardTitle = ({ className, ...props }: React.HTMLAttributes<HTMLHeadingElement>) => (
  <h3 className={cn('text-lg font-bold tracking-tight text-[#20243A] dark:text-[#F1F3F9]', className)} {...props} />
)

export const CardDescription = ({ className, ...props }: React.HTMLAttributes<HTMLParagraphElement>) => (
  <p className={cn('text-sm text-gray-500 dark:text-gray-400', className)} {...props} />
)

export const CardContent = ({ className, ...props }: React.HTMLAttributes<HTMLDivElement>) => (
  <div className={cn('', className)} {...props} />
)

export const CardFooter = ({ className, ...props }: React.HTMLAttributes<HTMLDivElement>) => (
  <div className={cn('flex items-center pt-4 mt-4 border-t border-[#E2E6F0] dark:border-[#252D4A]', className)} {...props} />
)
