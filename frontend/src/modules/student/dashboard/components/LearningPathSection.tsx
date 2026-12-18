import React from 'react'
import { useNavigate } from 'react-router-dom'
import { BookOpen, Play, ArrowRight, Clock, Sparkles } from 'lucide-react'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { Badge } from '@/components/ui/Badge'
import type { StudentCourseProgress } from '../types/student-dashboard.types'

interface LearningPathSectionProps {
  coursEnCours: StudentCourseProgress
  autresCours: StudentCourseProgress[]
}

export const LearningPathSection: React.FC<LearningPathSectionProps> = ({
  coursEnCours,
  autresCours,
}) => {
  const navigate = useNavigate()

  return (
    <div className="space-y-4">
      <div className="flex items-center justify-between gap-3">
        <div>
          <h2 className="text-lg font-black text-white flex items-center gap-2">
            <BookOpen className="w-5 h-5 text-[#22D3EE]" />
            <span>Continue ton aventure</span>
          </h2>
          <p className="text-xs text-slate-400">
            Cours récemment consultés et reprise immédiate de ta progression.
          </p>
        </div>
        <button
          type="button"
          onClick={() => navigate('/student/courses')}
          className="inline-flex items-center gap-1.5 text-xs font-bold text-[#22D3EE] hover:text-[#67E8F9] cursor-pointer"
        >
          <span>Tous mes cours</span>
          <ArrowRight className="w-4 h-4" />
        </button>
      </div>

      {/* Cours principal en cours */}
      <div className="p-6 rounded-3xl ql-card-cyan space-y-4">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div className="flex items-center gap-2">
            <Badge variant="cyan" size="sm">
              <Sparkles className="w-3 h-3 mr-1" /> En cours
            </Badge>
            <span className="text-xs font-semibold text-slate-400">Cours actif</span>
          </div>
          <span className="text-sm font-black text-[#22D3EE]">
            {coursEnCours.progressionPourcentage}% complété
          </span>
        </div>

        <div>
          <h3 className="text-lg font-black text-white">{coursEnCours.titre}</h3>
          <p className="text-xs sm:text-sm text-slate-300 mt-1 max-w-2xl">
            {coursEnCours.description}
          </p>
        </div>

        <ProgressBar value={coursEnCours.progressionPourcentage} variant="accent" size="md" />

        {/* Dernière leçon consultée */}
        <div className="p-4 rounded-2xl bg-[var(--ql-panel)] border border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="space-y-1 min-w-0">
            <span className="text-[10px] font-bold uppercase tracking-wider text-[#22D3EE]">
              Dernière leçon consultée
            </span>
            <h4 className="text-sm font-bold text-white truncate">
              {coursEnCours.derniereLecon.titre}
            </h4>
            <div className="flex flex-wrap items-center gap-2 text-[11px] text-slate-400">
              <span className="inline-flex items-center gap-1">
                <Clock className="w-3.5 h-3.5" /> {coursEnCours.derniereLecon.dureeMinutes} min
              </span>
              <span>•</span>
              <span className="truncate">{coursEnCours.chapitreActuel}</span>
            </div>
          </div>

          <button
            type="button"
            onClick={() => navigate(`/student/courses/${coursEnCours.idCours}`)}
            className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] hover:brightness-110 transition-all shrink-0 cursor-pointer"
          >
            <Play className="w-3.5 h-3.5 fill-current" />
            <span>Reprendre</span>
          </button>
        </div>
      </div>

      {/* Autres cours récents */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
        {autresCours.map((cours) => (
          <div
            key={cours.idCours}
            onClick={() => navigate(`/student/courses/${cours.idCours}`)}
            className="p-4 rounded-2xl ql-card hover:border-[#22D3EE]/40 transition-all cursor-pointer flex flex-col justify-between group"
          >
            <div>
              <div className="flex items-center justify-between mb-2">
                <Badge
                  variant={
                    cours.statut === 'TERMINE'
                      ? 'success'
                      : cours.statut === 'EN_COURS'
                        ? 'cyan'
                        : 'default'
                  }
                  size="sm"
                >
                  {cours.statut === 'TERMINE'
                    ? 'Terminé'
                    : cours.statut === 'EN_COURS'
                      ? 'En cours'
                      : 'Disponible'}
                </Badge>
                <span className="text-xs font-bold text-slate-300">
                  {cours.progressionPourcentage}%
                </span>
              </div>
              <h4 className="text-sm font-bold text-white line-clamp-1 group-hover:text-[#22D3EE] transition-colors">
                {cours.titre}
              </h4>
              <p className="text-xs text-slate-400 line-clamp-2 mt-1">{cours.description}</p>
            </div>

            <div className="mt-4 pt-3 border-t border-white/10 flex items-center justify-between text-xs text-[#22D3EE] font-semibold">
              <span>{cours.statut === 'TERMINE' ? 'Revoir le cours' : 'Continuer'}</span>
              <ArrowRight className="w-3.5 h-3.5 group-hover:translate-x-0.5 transition-transform" />
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}
