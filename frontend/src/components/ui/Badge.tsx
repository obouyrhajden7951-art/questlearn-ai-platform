import { cn } from '@/lib/utils'

export interface BadgeProps extends React.HTMLAttributes<HTMLSpanElement> {
  variant?: 'default' | 'primary' | 'secondary' | 'accent' | 'success' | 'warning' | 'danger' | 'gold' | 'cyan'
  size?: 'sm' | 'md'
}

export const Badge = ({
  className,
  variant = 'default',
  size = 'md',
  children,
  ...props
}: BadgeProps) => {
  const sizeStyles = {
    sm: 'text-[10px] px-2 py-0.5 font-semibold',
    md: 'text-xs px-2.5 py-1 font-bold',
  }

  const variantStyles = {
    default:
      'bg-gray-100 text-gray-700 border border-gray-200 dark:bg-[#0F1B42] dark:text-gray-300 dark:border-[#1F3068]',
    primary:
      'bg-[#2F6BFF]/15 text-[#2F6BFF] border border-[#2F6BFF]/30 dark:bg-[#2F6BFF]/20 dark:text-[#8B5CF6]',
    secondary:
      'bg-[#8B5CF6]/15 text-[#8B5CF6] border border-[#8B5CF6]/30',
    accent:
      'bg-[#22D3EE]/15 text-[#06B6D4] border border-[#22D3EE]/30 dark:text-[#22D3EE]',
    cyan:
      'bg-[#22D3EE]/15 text-[#06B6D4] border border-[#22D3EE]/30 dark:text-[#22D3EE]',
    success:
      'bg-[#22C55E]/15 text-[#16A34A] border border-[#22C55E]/30 dark:text-[#22C55E]',
    warning:
      'bg-[#F59E0B]/15 text-[#D97706] border border-[#F59E0B]/30 dark:text-[#F59E0B]',
    gold:
      'bg-[#F59E0B]/15 text-[#D97706] border border-[#F59E0B]/30 dark:text-[#F59E0B]',
    danger:
      'bg-[#EF4444]/15 text-[#DC2626] border border-[#EF4444]/30 dark:text-[#EF4444]',
  }

  return (
    <span
      className={cn(
        'inline-flex items-center gap-1.5 rounded-full uppercase tracking-wider select-none',
        sizeStyles[size],
        variantStyles[variant],
        className
      )}
      {...props}
    >
      {children}
    </span>
  )
}
