import { Card } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { Swords, Star, ArrowRight } from 'lucide-react'

export interface MissionCardProps {
  title: string
  description: string
  progress: number
  rewardStars: number
  rewardXP: number
  onStart?: () => void
  status?: 'en_cours' | 'complete' | 'bloque'
}

export const MissionCard = ({
  title,
  description,
  progress,
  rewardStars,
  rewardXP,
  onStart,
  status = 'en_cours',
}: MissionCardProps) => {
  return (
    <Card hoverEffect glow={status === 'en_cours' ? 'accent' : 'none'} className="space-y-4">
      <div className="flex items-start justify-between gap-3">
        <div className="flex items-center gap-3">
          <div className="p-2.5 rounded-xl bg-[#22D3EE]/15 text-[#06B6D4] dark:text-[#22D3EE] border border-[#22D3EE]/30">
            <Swords className="w-5 h-5" />
          </div>
          <div>
            <h4 className="text-sm font-bold text-[#20243A] dark:text-[#F1F3F9]">
              {title}
            </h4>
            <p className="text-xs text-gray-500 dark:text-gray-400">
              {description}
            </p>
          </div>
        </div>
        <Badge variant={status === 'complete' ? 'success' : 'accent'} size="sm">
          {status === 'complete' ? 'Terminé' : `${progress}%`}
        </Badge>
      </div>

      <ProgressBar value={progress} variant="accent" size="sm" />

      <div className="flex items-center justify-between pt-2 border-t border-[#E2E6F0] dark:border-[#252D4A] text-xs">
        <div className="flex items-center gap-3 font-bold">
          <span className="text-[#F59E0B] inline-flex items-center gap-1">
            <Star className="w-3.5 h-3.5 fill-[#F59E0B]" /> +{rewardStars}
          </span>
          <span className="text-[#8B5CF6]">+{rewardXP} XP</span>
        </div>

        <Button
          size="sm"
          variant={status === 'complete' ? 'ghost' : 'accent'}
          onClick={onStart}
          rightIcon={<ArrowRight className="w-3.5 h-3.5" />}
        >
          {status === 'complete' ? 'Revoir' : 'Continuer'}
        </Button>
      </div>
    </Card>
  )
}
