import { BookOpen, Star } from 'lucide-react'

/** Logo QuestLearn AI : livre ouvert surmonté d'une étoile dorée */
export const BrandMark = ({ className = '' }: { className?: string }) => (
  <div
    className={`relative w-11 h-11 rounded-xl bg-gradient-to-tr from-[#F5B83D]/20 to-[#2F6BFF]/30 border border-[#F5B83D]/50 flex items-center justify-center shrink-0 shadow-lg shadow-[#2F6BFF]/25 ${className}`}
    aria-hidden="true"
  >
    <BookOpen className="w-6 h-6 text-[#F5B83D] mt-1" />
    <Star className="absolute top-0.5 left-1/2 -translate-x-1/2 w-3.5 h-3.5 fill-[#F5B83D] text-[#F5B83D]" />
  </div>
)
