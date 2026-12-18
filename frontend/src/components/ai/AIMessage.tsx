import React from 'react'
import { AIAvatar } from './AIAvatar'
import { Avatar } from '@/components/ui/Avatar'
import { cn } from '@/lib/utils'

export interface AIMessageProps {
  content: React.ReactNode
  sender: 'ai' | 'user'
  timestamp?: string
  isThinking?: boolean
  className?: string
}

export const AIMessage = ({
  content,
  sender,
  timestamp = 'À l’instant',
  isThinking = false,
  className,
}: AIMessageProps) => {
  const isAI = sender === 'ai'

  return (
    <div
      className={cn(
        'flex gap-3 max-w-2xl',
        isAI ? 'mr-auto' : 'ml-auto flex-row-reverse',
        className
      )}
    >
      {isAI ? (
        <AIAvatar isThinking={isThinking} size="sm" />
      ) : (
        <Avatar name="Moi" size="sm" />
      )}

      <div className="flex flex-col space-y-1">
        <div className={cn('flex items-center gap-2 text-[10px] text-gray-400', isAI ? '' : 'justify-end')}>
          <span className="font-bold">{isAI ? 'Ada (IA Tuteur)' : 'Vous'}</span>
          <span>•</span>
          <span>{timestamp}</span>
        </div>

        <div
          className={cn(
            'p-3.5 rounded-2xl text-xs sm:text-sm leading-relaxed border',
            isAI
              ? 'bg-white border-[#E2E6F0] text-[#20243A] dark:bg-[#101D45] dark:border-[#1F3068] dark:text-[#F1F3F9] rounded-tl-sm shadow-sm'
              : 'bg-[#2F6BFF] text-white border-transparent rounded-tr-sm shadow-md shadow-[#2F6BFF]/20'
          )}
        >
          {content}
        </div>
      </div>
    </div>
  )
}
