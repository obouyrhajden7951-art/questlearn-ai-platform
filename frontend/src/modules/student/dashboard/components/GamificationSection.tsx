import React from 'react'
import { useNavigate } from 'react-router-dom'
import { Trophy, Star, BookOpen, CheckCircle2, Award, ChevronRight, Sparkles } from 'lucide-react'
import { ProgressBar } from '@/components/ui/ProgressBar'
import type { StudentGamificationProfile } from '../types/student-dashboard.types'

interface GamificationSectionProps {
  profile: StudentGamificationProfile
  startedCoursesCount?: number
  overallProgressPercent?: number
}

export const GamificationSection: React.FC<GamificationSectionProps> = ({
  profile,
  startedCoursesCount = 2,
  overallProgressPercent = 48,
}) => {
  const navigate = useNavigate()

  return (
    <div className="space-y-4">
      {/* 4 Cartes métriques principales */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        {/* 1. Niveau & Points XP */}
        <div className="p-5 rounded-2xl ql-card space-y-3 hover:border-[#8B5CF6]/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
              Niveau & XP
            </span>
            <div className="p-2 rounded-xl bg-[#8B5CF6]/15 text-[#A78BFA]">
              <Trophy className="w-4 h-4" />
            </div>
          </div>
          <div>
            <div className="flex items-baseline gap-2">
              <span className="text-2xl font-black text-white">Niv. {profile.level}</span>
              <span className="text-xs font-bold text-[#A78BFA] truncate">{profile.levelTitle}</span>
            </div>
            <div className="mt-2.5 space-y-1.5">
              <div className="flex justify-between text-[11px] text-slate-300 font-semibold">
                <span>{profile.currentXP} XP</span>
                <span className="text-slate-400">Obj. {profile.nextLevelXP} XP</span>
              </div>
              <ProgressBar value={profile.levelProgressPercent} variant="primary" size="sm" />
            </div>
          </div>
        </div>

        {/* 2. Étoiles disponibles */}
        <div className="p-5 rounded-2xl ql-card flex flex-col justify-between hover:border-[#FBBF24]/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
              Étoiles disponibles
            </span>
            <div className="p-2 rounded-xl bg-[#F59E0B]/15 text-[#FBBF24]">
              <Star className="w-4 h-4 fill-[#FBBF24]" />
            </div>
          </div>
          <div className="pt-2">
            <div className="flex items-baseline gap-1.5">
              <span className="text-2xl font-black text-[#FBBF24]">{profile.starsBalance}</span>
              <span className="text-xs font-semibold text-slate-300">étoiles</span>
            </div>
            <p className="text-[11px] text-slate-400 mt-1.5">
              Débloque les indices dans tes quêtes et salles
            </p>
          </div>
        </div>

        {/* 3. Cours commencés & progression */}
        <div className="p-5 rounded-2xl ql-card flex flex-col justify-between hover:border-[#22D3EE]/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
              Cours commencés
            </span>
            <div className="p-2 rounded-xl bg-[#06B6D4]/15 text-[#22D3EE]">
              <BookOpen className="w-4 h-4" />
            </div>
          </div>
          <div className="pt-2">
            <div className="flex items-baseline gap-2">
              <span className="text-2xl font-black text-white">{startedCoursesCount}</span>
              <span className="text-xs font-bold text-[#22D3EE]">{overallProgressPercent}% global</span>
            </div>
            <p className="text-[11px] text-slate-400 mt-1.5">
              Modules actifs dans ton programme
            </p>
          </div>
        </div>

        {/* 4. Missions terminées */}
        <div className="p-5 rounded-2xl ql-card flex flex-col justify-between hover:border-[#10B981]/40 transition-colors">
          <div className="flex items-center justify-between">
            <span className="text-[11px] font-bold uppercase tracking-wider text-slate-400">
              Missions terminées
            </span>
            <div className="p-2 rounded-xl bg-[#10B981]/15 text-[#10B981]">
              <CheckCircle2 className="w-4 h-4" />
            </div>
          </div>
          <div className="pt-2">
            <div className="flex items-baseline gap-2">
              <span className="text-2xl font-black text-white">
                {profile.completedChallengesCount}
              </span>
              <span className="text-xs font-semibold text-[#10B981]">
                {profile.streakDays}j série
              </span>
            </div>
            <p className="text-[11px] text-slate-400 mt-1.5">
              Quêtes et défis validés avec succès
            </p>
          </div>
        </div>
      </div>

      {/* Galerie compacte des badges débloqués */}
      <div className="p-5 rounded-2xl ql-card">
        <div className="flex items-center justify-between pb-3 mb-3 border-b border-white/10">
          <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
            <Award className="w-4 h-4 text-[#FBBF24]" />
            <span>Badges débloqués ({profile.badges.length})</span>
          </h3>
          <button
            type="button"
            onClick={() => navigate('/student/rewards')}
            className="text-xs text-[#22D3EE] font-bold hover:underline inline-flex items-center gap-1 cursor-pointer"
          >
            <span>Mes récompenses</span>
            <ChevronRight className="w-3.5 h-3.5" />
          </button>
        </div>

        {profile.badges.length === 0 ? (
          <div className="py-4 text-center text-xs text-slate-400 flex items-center justify-center gap-2">
            <Sparkles className="w-4 h-4 text-[#A78BFA]" />
            <span>Termine une première mission pour débloquer ton premier badge !</span>
          </div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            {profile.badges.map((badge) => (
              <div
                key={badge.id}
                className="p-3 rounded-xl bg-white/5 border border-white/10 flex items-start gap-2.5 hover:border-[#FBBF24]/40 transition-colors"
              >
                <div className="w-8 h-8 rounded-lg bg-gradient-to-tr from-[#F59E0B]/20 to-[#8B5CF6]/20 text-[#FBBF24] flex items-center justify-center shrink-0">
                  <Award className="w-4 h-4" />
                </div>
                <div className="min-w-0">
                  <h4 className="text-xs font-bold text-white truncate">{badge.title}</h4>
                  <p className="text-[11px] text-slate-400 line-clamp-1 mt-0.5">
                    {badge.description}
                  </p>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  )
}
