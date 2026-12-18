import { cn } from '@/lib/utils'

export interface SwitchProps {
  checked: boolean
  onChange: (checked: boolean) => void
  label?: string
  description?: string
  disabled?: boolean
  className?: string
}

export const Switch = ({
  checked,
  onChange,
  label,
  description,
  disabled = false,
  className,
}: SwitchProps) => {
  return (
    <div className={cn('flex items-center justify-between gap-4 select-none', className)}>
      {(label || description) && (
        <div>
          {label && (
            <span className="text-sm font-medium text-[#20243A] dark:text-[#F1F3F9] cursor-pointer" onClick={() => !disabled && onChange(!checked)}>
              {label}
            </span>
          )}
          {description && <p className="text-xs text-gray-500 dark:text-gray-400">{description}</p>}
        </div>
      )}
      <button
        type="button"
        role="switch"
        aria-checked={checked}
        disabled={disabled}
        onClick={() => onChange(!checked)}
        className={cn(
          'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-[#2F6BFF] focus:ring-offset-2 disabled:opacity-50',
          checked ? 'bg-[#2F6BFF]' : 'bg-gray-300 dark:bg-[#1F3068]'
        )}
      >
        <span
          className={cn(
            'pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-md ring-0 transition duration-200 ease-in-out',
            checked ? 'translate-x-5' : 'translate-x-0'
          )}
        />
      </button>
    </div>
  )
}
