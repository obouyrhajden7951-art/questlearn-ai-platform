import { cn } from '@/lib/utils'

export interface DividerProps {
  label?: string
  className?: string
}

export const Divider = ({ label, className }: DividerProps) => {
  if (!label) {
    return <hr className={cn('my-4 border-t border-[#E2E6F0] dark:border-[#1F3068]', className)} />
  }

  return (
    <div className={cn('relative flex items-center my-6', className)}>
      <div className="flex-grow border-t border-[#E2E6F0] dark:border-[#1F3068]" />
      <span className="flex-shrink mx-4 text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
        {label}
      </span>
      <div className="flex-grow border-t border-[#E2E6F0] dark:border-[#1F3068]" />
    </div>
  )
}
