import { Card } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { HelpCircle, Star, ArrowRight } from 'lucide-react'

export interface ChallengeCardProps {
  title: string
  type: 'QCM' | 'ASSOCIATION' | 'DEBUG' | 'CODE'
  points: number
  minScore: number
  onStart?: () => void
}

export const ChallengeCard = ({
  title,
  type,
  points,
  minScore,
  onStart,
}: ChallengeCardProps) => {
  return (
    <Card hoverEffect className="space-y-3">
      <div className="flex items-center justify-between">
        <Badge variant="primary" size="sm">
          {type}
        </Badge>
        <span className="text-xs font-bold text-[#F59E0B] inline-flex items-center gap-1">
          <Star className="w-3.5 h-3.5 fill-[#F59E0B]" /> {points} pts
        </span>
      </div>

      <div>
        <h4 className="text-sm font-bold text-[#20243A] dark:text-[#F1F3F9]">
          {title}
        </h4>
        <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
          Score minimum requis : {minScore}/10
        </p>
      </div>

      <div className="flex items-center justify-between pt-2 border-t border-[#E2E6F0] dark:border-[#1F3068]">
        <span className="text-[11px] text-gray-400 flex items-center gap-1">
          <HelpCircle className="w-3 h-3" /> Indices dispo
        </span>
        <Button size="sm" variant="primary" onClick={onStart} rightIcon={<ArrowRight className="w-3 h-3" />}>
          Défier
        </Button>
      </div>
    </Card>
  )
}
