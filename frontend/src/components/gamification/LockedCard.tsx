import { Card } from '@/components/ui/Card'
import { Lock } from 'lucide-react'

export interface LockedCardProps {
  title: string
  reason: string
  requiredLevel?: number
}

export const LockedCard = ({ title, reason, requiredLevel }: LockedCardProps) => {
  return (
    <Card className="border-dashed border-gray-300 dark:border-[#1F3068] bg-gray-50/50 dark:bg-[#0F1B42]/50 text-center p-6 flex flex-col items-center justify-center">
      <div className="w-12 h-12 rounded-2xl bg-gray-200 dark:bg-[#1F3068] flex items-center justify-center text-gray-400 mb-3">
        <Lock className="w-6 h-6" />
      </div>
      <h4 className="text-sm font-bold text-gray-500 dark:text-gray-400">
        {title}
      </h4>
      <p className="text-xs text-gray-400 dark:text-gray-500 mt-1 max-w-xs">
        {reason}
      </p>
      {requiredLevel && (
        <span className="text-[11px] font-bold text-[#2F6BFF] mt-2">
          Requis : Niveau {requiredLevel}
        </span>
      )}
    </Card>
  )
}
