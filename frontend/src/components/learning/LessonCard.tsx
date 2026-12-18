import { FileText, CheckCircle2, PlayCircle } from 'lucide-react'
import { cn } from '@/lib/utils'

export interface LessonCardProps {
  order: number
  title: string
  resourcesCount?: number
  isCompleted?: boolean
  isActive?: boolean
  onClick?: () => void
}

export const LessonCard = ({
  order,
  title,
  resourcesCount = 0,
  isCompleted = false,
  isActive = false,
  onClick,
}: LessonCardProps) => {
  return (
    <div
      onClick={onClick}
      className={cn(
        'flex items-center justify-between p-3 rounded-xl border transition-all cursor-pointer',
        isActive
          ? 'bg-[#2F6BFF]/10 border-[#2F6BFF] text-[#2F6BFF] dark:text-[#8B5CF6]'
          : 'bg-white dark:bg-[#101D45] border-[#E2E6F0] dark:border-[#1F3068] text-[#20243A] dark:text-[#F1F3F9] hover:border-[#2F6BFF]/50'
      )}
    >
      <div className="flex items-center gap-3">
        <span className="text-xs font-bold text-gray-400 w-5 text-center">
          {order}
        </span>
        {isCompleted ? (
          <CheckCircle2 className="w-4 h-4 text-[#22C55E]" />
        ) : (
          <PlayCircle className="w-4 h-4 text-[#2F6BFF]" />
        )}
        <span className="text-xs font-semibold">{title}</span>
      </div>

      {resourcesCount > 0 && (
        <span className="text-[11px] text-gray-500 dark:text-gray-400 flex items-center gap-1">
          <FileText className="w-3 h-3" /> {resourcesCount}
        </span>
      )}
    </div>
  )
}
