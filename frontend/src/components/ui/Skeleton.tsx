import { cn } from '@/lib/utils'

export interface SkeletonProps extends React.HTMLAttributes<HTMLDivElement> {
  variant?: 'text' | 'circular' | 'rectangular'
}

export const Skeleton = ({
  className,
  variant = 'rectangular',
  ...props
}: SkeletonProps) => {
  const variantStyles = {
    text: 'h-4 w-full rounded',
    circular: 'rounded-full',
    rectangular: 'rounded-xl',
  }

  return (
    <div
      className={cn(
        'animate-pulse bg-gray-200 dark:bg-[#1F3068]',
        variantStyles[variant],
        className
      )}
      {...props}
    />
  )
}
