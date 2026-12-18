import { Card } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Sparkles, DoorOpen } from 'lucide-react'

export interface UnlockedCardProps {
  title: string
  description: string
  roomNumber: number
  onEnter?: () => void
}

export const UnlockedCard = ({
  title,
  description,
  roomNumber,
  onEnter,
}: UnlockedCardProps) => {
  return (
    <Card glow="primary" hoverEffect className="space-y-4">
      <div className="flex items-center justify-between">
        <span className="text-xs font-bold text-[#2F6BFF] uppercase tracking-wider flex items-center gap-1">
          <Sparkles className="w-3.5 h-3.5" /> Salle {roomNumber} Déverrouillée
        </span>
      </div>

      <div>
        <h4 className="text-base font-bold text-[#20243A] dark:text-[#F1F3F9]">
          {title}
        </h4>
        <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
          {description}
        </p>
      </div>

      <Button
        variant="primary"
        size="sm"
        className="w-full"
        onClick={onEnter}
        leftIcon={<DoorOpen className="w-4 h-4" />}
      >
        Entrer dans la salle
      </Button>
    </Card>
  )
}
