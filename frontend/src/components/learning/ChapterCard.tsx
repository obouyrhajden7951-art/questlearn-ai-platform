import React from 'react'
import { Card } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Bookmark, ListOrdered } from 'lucide-react'

export interface ChapterCardProps {
  order: number
  title: string
  description?: string
  lessonsCount: number
  objectivesCount: number
  children?: React.ReactNode
}

export const ChapterCard = ({
  order,
  title,
  description,
  lessonsCount,
  objectivesCount,
  children,
}: ChapterCardProps) => {
  return (
    <Card className="space-y-3">
      <div className="flex items-start justify-between gap-4">
        <div className="flex items-center gap-3">
          <div className="w-8 h-8 rounded-xl bg-gray-100 dark:bg-[#151A2E] border border-[#E2E6F0] dark:border-[#252D4A] flex items-center justify-center font-black text-sm text-[#6C63FF]">
            {order}
          </div>
          <div>
            <h4 className="text-sm font-bold text-[#20243A] dark:text-[#F1F3F9]">
              {title}
            </h4>
            {description && (
              <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                {description}
              </p>
            )}
          </div>
        </div>

        <div className="flex items-center gap-2">
          <Badge variant="primary" size="sm">
            <ListOrdered className="w-3 h-3 mr-1" /> {lessonsCount} leçons
          </Badge>
          {objectivesCount > 0 && (
            <Badge variant="default" size="sm">
              <Bookmark className="w-3 h-3 mr-1" /> {objectivesCount} obj.
            </Badge>
          )}
        </div>
      </div>

      {children && <div className="pt-2">{children}</div>}
    </Card>
  )
}
