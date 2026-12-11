import React from 'react'
import { cn } from '@/lib/utils'

export interface TableColumn<T> {
  header: string
  accessor?: keyof T | ((row: T) => React.ReactNode)
  align?: 'left' | 'center' | 'right'
  className?: string
}

export interface DataTableProps<T> {
  columns: TableColumn<T>[]
  data: T[]
  keyExtractor: (row: T, index: number) => string | number
  emptyMessage?: string
  className?: string
}

export function DataTable<T>({
  columns,
  data,
  keyExtractor,
  emptyMessage = 'Aucune donnée disponible',
  className,
}: DataTableProps<T>) {
  return (
    <div className={cn('w-full overflow-x-auto rounded-2xl border border-[#E2E6F0] dark:border-[#252D4A]', className)}>
      <table className="w-full text-left text-sm border-collapse">
        <thead>
          <tr className="border-b border-[#E2E6F0] bg-gray-50/80 dark:border-[#252D4A] dark:bg-[#151A2E]">
            {columns.map((col, idx) => (
              <th
                key={idx}
                className={cn(
                  'px-4 py-3.5 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400',
                  col.align === 'center' && 'text-center',
                  col.align === 'right' && 'text-right',
                  col.className
                )}
              >
                {col.header}
              </th>
            ))}
          </tr>
        </thead>
        <tbody className="divide-y divide-[#E2E6F0] dark:divide-[#252D4A] bg-white dark:bg-[#191F35]">
          {data.length === 0 ? (
            <tr>
              <td colSpan={columns.length} className="px-4 py-8 text-center text-sm text-gray-400">
                {emptyMessage}
              </td>
            </tr>
          ) : (
            data.map((row, rowIdx) => (
              <tr
                key={keyExtractor(row, rowIdx)}
                className="hover:bg-gray-50/80 dark:hover:bg-[#212946] transition-colors"
              >
                {columns.map((col, colIdx) => {
                  let content: React.ReactNode
                  if (typeof col.accessor === 'function') {
                    content = col.accessor(row)
                  } else if (col.accessor) {
                    content = row[col.accessor] as unknown as React.ReactNode
                  } else {
                    content = null
                  }

                  return (
                    <td
                      key={colIdx}
                      className={cn(
                        'px-4 py-3 text-sm text-[#20243A] dark:text-[#F1F3F9]',
                        col.align === 'center' && 'text-center',
                        col.align === 'right' && 'text-right',
                        col.className
                      )}
                    >
                      {content}
                    </td>
                  )
                })}
              </tr>
            ))
          )}
        </tbody>
      </table>
    </div>
  )
}

export const TableActions = ({ children, className }: { children: React.ReactNode; className?: string }) => {
  return <div className={cn('flex items-center gap-2 justify-end', className)}>{children}</div>
}
