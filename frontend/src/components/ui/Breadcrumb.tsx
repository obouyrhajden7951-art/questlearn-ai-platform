import React from 'react'
import { Link } from 'react-router-dom'
import { ChevronRight, Home } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface BreadcrumbItem {
  label: string
  to?: string
}

export interface BreadcrumbProps {
  items: BreadcrumbItem[]
  showHome?: boolean
  className?: string
}

export const Breadcrumb = ({ items, showHome = true, className }: BreadcrumbProps) => {
  return (
    <nav aria-label="Fil d'Ariane" className={cn('flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400', className)}>
      {showHome && (
        <Link
          to="/"
          className="flex items-center hover:text-[#6C63FF] dark:hover:text-[#8B5CF6] transition-colors"
        >
          <Home className="w-3.5 h-3.5" />
        </Link>
      )}

      {items.map((item, index) => {
        const isLast = index === items.length - 1
        return (
          <React.Fragment key={index}>
            {(showHome || index > 0) && (
              <ChevronRight className="w-3 h-3 text-gray-400 dark:text-gray-600 shrink-0" />
            )}
            {item.to && !isLast ? (
              <Link
                to={item.to}
                className="hover:text-[#6C63FF] dark:hover:text-[#8B5CF6] transition-colors truncate"
              >
                {item.label}
              </Link>
            ) : (
              <span className="font-semibold text-[#20243A] dark:text-[#F1F3F9] truncate">
                {item.label}
              </span>
            )}
          </React.Fragment>
        )
      })}
    </nav>
  )
}
