import { cn } from '@/lib/utils'

export interface TabItem {
  id: string
  label: string
  icon?: React.ReactNode
  badge?: string | number
  disabled?: boolean
}

export interface TabsProps {
  tabs: TabItem[]
  activeTab: string
  onChange: (id: string) => void
  variant?: 'underline' | 'pills'
  className?: string
}

export const Tabs = ({
  tabs,
  activeTab,
  onChange,
  variant = 'underline',
  className,
}: TabsProps) => {
  return (
    <div
      className={cn(
        'flex items-center gap-1 overflow-x-auto scrollbar-none',
        variant === 'underline' && 'border-b border-[#E2E6F0] dark:border-[#1F3068]',
        variant === 'pills' && 'p-1 rounded-xl bg-gray-100 dark:bg-[#0F1B42]',
        className
      )}
    >
      {tabs.map((tab) => {
        const isActive = tab.id === activeTab
        return (
          <button
            key={tab.id}
            type="button"
            disabled={tab.disabled}
            onClick={() => onChange(tab.id)}
            className={cn(
              'flex items-center gap-2 px-4 py-2 text-sm font-medium rounded-lg transition-all duration-150 cursor-pointer whitespace-nowrap disabled:opacity-40 disabled:cursor-not-allowed',
              variant === 'underline' && [
                'border-b-2 -mb-px rounded-b-none',
                isActive
                  ? 'border-[#2F6BFF] text-[#2F6BFF] dark:text-[#8B5CF6] font-semibold'
                  : 'border-transparent text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white',
              ],
              variant === 'pills' && [
                isActive
                  ? 'bg-white text-[#2F6BFF] shadow-sm dark:bg-[#101D45] dark:text-[#8B5CF6] font-semibold'
                  : 'text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white',
              ]
            )}
          >
            {tab.icon && <span className="w-4 h-4 shrink-0">{tab.icon}</span>}
            <span>{tab.label}</span>
            {tab.badge !== undefined && (
              <span
                className={cn(
                  'px-1.5 py-0.2 rounded-full text-[10px] font-bold',
                  isActive
                    ? 'bg-[#2F6BFF]/15 text-[#2F6BFF]'
                    : 'bg-gray-200 text-gray-700 dark:bg-[#1F3068] dark:text-gray-300'
                )}
              >
                {tab.badge}
              </span>
            )}
          </button>
        )
      })}
    </div>
  )
}
