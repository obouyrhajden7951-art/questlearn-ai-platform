import React from 'react'
import { MoroccanGuideCharacter, type GuideCharacterId } from '@/components/characters/MoroccanGuides'
import { Loader2 } from 'lucide-react'

interface StudentLoadingScreenProps {
  message?: string
  guide?: GuideCharacterId
}

export const StudentLoadingScreen: React.FC<StudentLoadingScreenProps> = ({
  message = "Préparation de ton espace d'apprentissage...",
  guide = 'female',
}) => {
  return (
    <div className="min-h-[55vh] flex flex-col items-center justify-center p-6 text-center animate-fadeIn">
      <div className="relative max-w-sm w-full rounded-3xl ql-card-cyan p-6 flex flex-col items-center space-y-4">
        <div className="w-44">
          <MoroccanGuideCharacter
            character={guide}
            size="sm"
            showNameplate={false}
            speechBubble={message}
          />
        </div>
        <div className="flex items-center gap-2 text-xs font-bold text-[#22D3EE]">
          <Loader2 className="w-4 h-4 animate-spin" />
          <span>Synchronisation en cours</span>
        </div>
      </div>
    </div>
  )
}
