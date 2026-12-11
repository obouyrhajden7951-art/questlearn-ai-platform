import React from 'react'
import { useNavigate } from 'react-router-dom'
import { Swords, Sparkles, Star, Zap, ArrowRight, Play, Compass } from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import type { StudentChallengeItem } from '../types/student-dashboard.types'

interface ChallengesSectionProps {
  recommandes: StudentChallengeItem[]
  disponibles: StudentChallengeItem[]
  enCours: StudentChallengeItem[]
}

export const ChallengesSection: React.FC<ChallengesSectionProps> = ({
  recommandes,
  disponibles,
  enCours,
}) => {
  const navigate = useNavigate()

  const getDifficultyBadge = (diff: StudentChallengeItem['difficulte']) => {
    switch (diff) {
      case 'FACILE':
        return (
          <Badge variant="success" size="sm">
            Facile
          </Badge>
        )
      case 'MOYEN':
        return (
          <Badge variant="cyan" size="sm">
            Moyen
          </Badge>
        )
      case 'DIFFICILE':
        return (
          <Badge variant="warning" size="sm">
            Difficile
          </Badge>
        )
      case 'EXPERT':
        return (
          <Badge variant="danger" size="sm">
            Expert
          </Badge>
        )
    }
  }

  const nextAdventure = enCours[0] || recommandes[0] || disponibles[0]
  const secondaryItems = [...recommandes, ...disponibles]
    .filter((item) => item.idDefi !== nextAdventure?.idDefi)
    .slice(0, 3)

  return (
    <div className="space-y-5">
      {/* Section dédiée : Ta prochaine aventure t'attend */}
      {nextAdventure && (
        <div className="relative overflow-hidden rounded-3xl border border-[#F59E0B]/35 bg-gradient-to-r from-[#1A1338]/90 via-[#0E1633]/95 to-[#09152B]/95 p-6 shadow-[0_20px_50px_-15px_rgba(245,158,11,0.2)]">
          <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div className="space-y-2.5 max-w-2xl">
              <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F59E0B]/15 border border-[#F59E0B]/40 text-[#FBBF24] text-xs font-extrabold">
                <Compass className="w-3.5 h-3.5" />
                <span>Ta prochaine aventure t'attend</span>
              </div>

              <h2 className="text-xl sm:text-2xl font-black text-white">
                {nextAdventure.titreDefi}
              </h2>
              <p className="text-xs sm:text-sm text-slate-300 leading-relaxed">
                {nextAdventure.descriptionCourte}
              </p>

              <div className="flex flex-wrap items-center gap-3 pt-1">
                {getDifficultyBadge(nextAdventure.difficulte)}
                <span className="inline-flex items-center gap-1 text-xs font-bold text-[#10B981]">
                  <Zap className="w-3.5 h-3.5" /> +{nextAdventure.pointsXP} XP
                </span>
                <span className="inline-flex items-center gap-1 text-xs font-bold text-[#FBBF24]">
                  <Star className="w-3.5 h-3.5 fill-[#FBBF24]" /> +{nextAdventure.etoilesRecompense} étoiles
                </span>
              </div>
            </div>

            <div className="flex flex-col sm:flex-row gap-2.5 shrink-0">
              <button
                type="button"
                onClick={() => navigate('/student/missions')}
                className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl text-xs sm:text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all cursor-pointer"
              >
                <Play className="w-4 h-4 fill-current" />
                <span>{nextAdventure.statut === 'EN_COURS' ? 'Reprendre la mission' : 'Relever la mission'}</span>
              </button>
              <button
                type="button"
                onClick={() => navigate('/student/game')}
                className="inline-flex items-center justify-center gap-2 px-4 py-3 rounded-2xl text-xs sm:text-sm font-bold text-white bg-white/5 hover:bg-white/10 border border-white/15 transition-all cursor-pointer"
              >
                <span>Mode Escape Game</span>
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Autres missions et défis accessibles */}
      <div className="flex items-center justify-between gap-3">
        <div>
          <h3 className="text-base font-black text-white flex items-center gap-2">
            <Swords className="w-5 h-5 text-[#A78BFA]" />
            <span>Missions & défis recommandés</span>
          </h3>
          <p className="text-xs text-slate-400">
            Relève les quêtes adaptées à ton niveau pour gagner des XP et des étoiles.
          </p>
        </div>
        <button
          type="button"
          onClick={() => navigate('/student/missions')}
          className="inline-flex items-center gap-1.5 text-xs font-bold text-[#22D3EE] hover:underline cursor-pointer"
        >
          <span>Journal de quêtes</span>
          <ArrowRight className="w-4 h-4" />
        </button>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        {secondaryItems.map((item) => (
          <div
            key={item.idDefi}
            className={`p-5 rounded-2xl ql-card flex flex-col justify-between transition-all hover:border-[#8B5CF6]/45 ${
              item.isRecommended ? 'border-[#8B5CF6]/35' : ''
            }`}
          >
            <div className="space-y-2.5">
              <div className="flex flex-wrap items-center justify-between gap-1.5">
                <div className="flex items-center gap-1.5">
                  {getDifficultyBadge(item.difficulte)}
                  <Badge variant="primary" size="sm">
                    {item.typeDefi}
                  </Badge>
                </div>
                {item.isRecommended && (
                  <span className="inline-flex items-center gap-1 text-[10px] font-bold text-[#C4B5FD] bg-[#8B5CF6]/15 px-2 py-0.5 rounded-full">
                    <Sparkles className="w-3 h-3" /> Conseillé
                  </span>
                )}
              </div>

              <h4 className="text-sm font-bold text-white leading-snug">{item.titreDefi}</h4>
              <p className="text-xs text-slate-400 line-clamp-2">{item.descriptionCourte}</p>
            </div>

            <div className="pt-4 mt-4 border-t border-white/10 flex items-center justify-between">
              <div className="flex items-center gap-2.5 text-xs font-bold">
                <span className="flex items-center gap-1 text-[#10B981]">
                  <Zap className="w-3.5 h-3.5" /> +{item.pointsXP} XP
                </span>
                <span className="flex items-center gap-1 text-[#FBBF24]">
                  <Star className="w-3.5 h-3.5 fill-[#FBBF24]" /> +{item.etoilesRecompense}
                </span>
              </div>

              <button
                type="button"
                onClick={() => navigate('/student/missions')}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-[#6366F1]/20 hover:bg-[#6366F1]/35 text-white border border-[#6366F1]/40 transition-colors cursor-pointer"
              >
                <Play className="w-3 h-3 fill-current" />
                <span>{item.statut === 'EN_COURS' ? 'Reprendre' : 'Ouvrir'}</span>
              </button>
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}
