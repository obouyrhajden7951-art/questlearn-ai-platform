import React from 'react'
import { NavLink } from 'react-router-dom'
import { cn } from '@/lib/utils'

export interface NavigationItemProps {
  to: string
  label: string
  icon?: React.ReactNode
  badge?: string | number
  exact?: boolean
  className?: string
}

export const NavigationItem = ({
  to,
  label,
  icon,
  badge,
  exact = false,
  className,
}: NavigationItemProps) => {
  return (
    <NavLink
      to={to}
      end={exact}
      className={({ isActive }) =>
        cn(
          'flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-all duration-150',
          isActive
            ? 'bg-[#2F6BFF]/15 text-[#2F6BFF] dark:text-[#8B5CF6] font-semibold border border-[#2F6BFF]/30'
            : 'text-gray-600 hover:text-gray-950 hover:bg-gray-100/80 dark:text-gray-400 dark:hover:text-white dark:hover:bg-white/5',
          className
        )
      }
    >
      <div className="flex items-center gap-3">
        {icon && <span className="w-4 h-4 shrink-0">{icon}</span>}
        <span>{label}</span>
      </div>
      {badge !== undefined && (
        <span className="px-2 py-0.5 rounded-full text-[11px] font-bold bg-[#2F6BFF]/20 text-[#2F6BFF]">
          {badge}
        </span>
      )}
    </NavLink>
  )
}
