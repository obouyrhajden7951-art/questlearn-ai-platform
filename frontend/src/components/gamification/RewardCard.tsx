import { Card } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Gift, Star } from 'lucide-react'

export interface RewardCardProps {
  title: string
  rewardStars: number
  rewardXP: number
  onClaim?: () => void
  claimed?: boolean
}

export const RewardCard = ({
  title,
  rewardStars,
  rewardXP,
  onClaim,
  claimed = false,
}: RewardCardProps) => {
  return (
    <Card glow={claimed ? 'none' : 'warning'} className="text-center p-6 space-y-4">
      <div className="w-12 h-12 rounded-2xl bg-[#F59E0B]/15 text-[#F59E0B] border border-[#F59E0B]/30 flex items-center justify-center mx-auto">
        <Gift className="w-6 h-6" />
      </div>

      <div>
        <h4 className="text-sm font-bold text-[#20243A] dark:text-[#F1F3F9]">
          {title}
        </h4>
        <div className="flex items-center justify-center gap-3 mt-2 font-bold text-sm">
          <span className="text-[#F59E0B] inline-flex items-center gap-1">
            <Star className="w-4 h-4 fill-[#F59E0B]" /> +{rewardStars} Étoiles
          </span>
          <span className="text-[#8B5CF6]">+{rewardXP} XP</span>
        </div>
      </div>

      <Button
        variant={claimed ? 'secondary' : 'warning'}
        size="sm"
        disabled={claimed}
        onClick={onClaim}
        className="w-full"
      >
        {claimed ? 'Récompense Récupérée' : 'Récupérer le Gain'}
      </Button>
    </Card>
  )
}
