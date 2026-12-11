import { Card } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Sparkles, ArrowRight } from 'lucide-react'

export interface AISuggestionCardProps {
  title: string
  recommendation: string
  reason?: string
  actionLabel?: string
  onAction?: () => void
}

export const AISuggestionCard = ({
  title,
  recommendation,
  reason,
  actionLabel = 'Appliquer la recommandation',
  onAction,
}: AISuggestionCardProps) => {
  return (
    <Card glow="primary" className="space-y-3 relative overflow-hidden">
      <div className="flex items-center gap-2 text-xs font-bold text-[#6C63FF] dark:text-[#8B5CF6]">
        <Sparkles className="w-4 h-4 text-[#22D3EE]" />
        <span>Conseil Personnalisé IA</span>
      </div>

      <div>
        <h4 className="text-sm font-bold text-[#20243A] dark:text-[#F1F3F9]">
          {title}
        </h4>
        <p className="text-xs text-gray-600 dark:text-gray-300 mt-1">
          {recommendation}
        </p>
        {reason && (
          <p className="text-[11px] text-gray-400 dark:text-gray-500 mt-1 italic">
            Diagnostic : {reason}
          </p>
        )}
      </div>

      <Button
        variant="primary"
        size="sm"
        onClick={onAction}
        rightIcon={<ArrowRight className="w-3.5 h-3.5" />}
      >
        {actionLabel}
      </Button>
    </Card>
  )
}
