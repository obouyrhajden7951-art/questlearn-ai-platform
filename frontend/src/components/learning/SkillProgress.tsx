import { ProgressBar } from '@/components/ui/ProgressBar'

export interface SkillProgressProps {
  skill: string
  mastery: number // 0 to 100
  levelLabel?: string
}

export const SkillProgress = ({ skill, mastery, levelLabel }: SkillProgressProps) => {
  return (
    <div className="space-y-1">
      <div className="flex items-center justify-between text-xs font-semibold">
        <span className="text-[#20243A] dark:text-[#F1F3F9]">{skill}</span>
        <span className="text-gray-500 dark:text-gray-400">
          {levelLabel ? `${levelLabel} (${mastery}%)` : `${mastery}%`}
        </span>
      </div>
      <ProgressBar value={mastery} variant="accent" size="sm" />
    </div>
  )
}
