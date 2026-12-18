import { ChevronLeft, ChevronRight } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface PaginationProps {
  currentPage: number
  totalPages: number
  onPageChange: (page: number) => void
  className?: string
}

export const Pagination = ({
  currentPage,
  totalPages,
  onPageChange,
  className,
}: PaginationProps) => {
  if (totalPages <= 1) return null

  const pages = Array.from({ length: totalPages }, (_, i) => i + 1)

  return (
    <div className={cn('flex items-center justify-center gap-1.5 select-none', className)}>
      <button
        type="button"
        disabled={currentPage <= 1}
        onClick={() => onPageChange(currentPage - 1)}
        className="p-2 rounded-lg border border-[#E2E6F0] dark:border-[#1F3068] text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-[#101D45] disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer transition-colors"
        aria-label="Page précédente"
      >
        <ChevronLeft className="w-4 h-4" />
      </button>

      {pages.map((p) => {
        const isActive = p === currentPage
        return (
          <button
            key={p}
            type="button"
            onClick={() => onPageChange(p)}
            className={cn(
              'w-8 h-8 rounded-lg text-xs font-semibold transition-all cursor-pointer',
              isActive
                ? 'bg-[#2F6BFF] text-white shadow-sm'
                : 'border border-[#E2E6F0] dark:border-[#1F3068] text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-[#101D45]'
            )}
          >
            {p}
          </button>
        )
      })}

      <button
        type="button"
        disabled={currentPage >= totalPages}
        onClick={() => onPageChange(currentPage + 1)}
        className="p-2 rounded-lg border border-[#E2E6F0] dark:border-[#1F3068] text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-[#101D45] disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer transition-colors"
        aria-label="Page suivante"
      >
        <ChevronRight className="w-4 h-4" />
      </button>
    </div>
  )
}
