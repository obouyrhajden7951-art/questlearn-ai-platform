import { ProgressBar } from '@/components/ui/ProgressBar'
import { Card } from '@/components/ui/Card'
import { Award, CheckCircle2 } from 'lucide-react'

export interface LearningProgressProps {
  completedLessons: number
  totalLessons: number
  completedChapters: number
  totalChapters: number
}

export const LearningProgress = ({
  completedLessons,
  totalLessons,
  completedChapters,
  totalChapters,
}: LearningProgressProps) => {
  const percentage = totalLessons > 0 ? Math.round((completedLessons / totalLessons) * 100) : 0

  return (
    <Card className="space-y-4">
      <div className="flex items-center justify-between">
        <h4 className="text-sm font-bold text-[#20243A] dark:text-[#F1F3F9] flex items-center gap-2">
          <Award className="w-4 h-4 text-[#2F6BFF]" />
          Progression Globale
        </h4>
        <span className="text-sm font-black text-[#2F6BFF]">{percentage}%</span>
      </div>

      <ProgressBar value={percentage} variant="primary" size="md" />

      <div className="grid grid-cols-2 gap-3 text-xs text-gray-500 dark:text-gray-400 pt-2 border-t border-[#E2E6F0] dark:border-[#1F3068]">
        <div className="flex items-center gap-1.5">
          <CheckCircle2 className="w-3.5 h-3.5 text-[#22C55E]" />
          <span>{completedLessons} / {totalLessons} Leçons</span>
        </div>
        <div className="flex items-center gap-1.5">
          <CheckCircle2 className="w-3.5 h-3.5 text-[#22C55E]" />
          <span>{completedChapters} / {totalChapters} Chapitres</span>
        </div>
      </div>
    </Card>
  )
}
