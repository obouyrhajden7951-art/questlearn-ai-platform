import React, { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import {
  ArrowLeft,
  Play,
  CheckCircle2,
  Clock,
  BookOpen,
  Target,
  Layers,
  ChevronRight,
  Bot,
} from 'lucide-react'
import { CourseCoverImage } from '@/components/learning/CourseCoverImage'
import { RoomIllustration } from '@/components/learning/RoomIllustration'
import { studentLearningService } from '../services/StudentLearningService'
import type { StudentCourse } from '../types/learning.types'

export const StudentCourseDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const [course, setCourse] = useState<StudentCourse | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    if (!id) return
    const load = async () => {
      setLoading(true)
      const data = await studentLearningService.getCourseById(Number(id))
      setCourse(data)
      setLoading(false)
    }
    load()
  }, [id])

  if (loading) {
    return <StudentLoadingScreen guide="female" message="Ouverture des chapitres du cours..." />
  }

  if (!course) {
    return (
      <div className="p-12 text-center text-slate-400 ql-card rounded-3xl space-y-4">
        <p className="text-sm">Cours introuvable ou inaccessible pour votre groupe.</p>
        <button
          type="button"
          onClick={() => navigate('/student/courses')}
          className="px-4 py-2 rounded-xl bg-[#22D3EE] text-[#060918] text-xs font-extrabold cursor-pointer"
        >
          Retour aux cours
        </button>
      </div>
    )
  }

  const handleStartOrContinue = () => {
    if (course.derniereLeconId) {
      navigate(`/student/lessons/${course.derniereLeconId}`)
    } else if (course.chapitres[0]?.lecons[0]) {
      navigate(`/student/lessons/${course.chapitres[0].lecons[0].idLecon}`)
    } else if (course.chapitres[0]) {
      navigate(`/student/courses/${course.idCours}/chapters/${course.chapitres[0].idChapitre}`)
    }
  }

  return (
    <div className="space-y-8 animate-fadeIn">
      {/* Header du Cours */}
      <div className="relative overflow-hidden rounded-[2rem] border border-[#22D3EE]/25 bg-gradient-to-br from-[#0F183D]/95 via-[#0B1128]/95 to-[#150E2E]/95 p-6 sm:p-8 shadow-xl space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <button
            type="button"
            onClick={() => navigate('/student/courses')}
            className="inline-flex items-center gap-2 text-xs font-bold text-slate-300 hover:text-white cursor-pointer"
          >
            <ArrowLeft className="w-4 h-4 text-[#22D3EE]" />
            <span>Retour aux cours</span>
          </button>

          <button
            type="button"
            onClick={() => navigate('/student/ai-assistant')}
            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#8B5CF6]/20 border border-[#A78BFA]/40 text-xs font-bold text-[#EDE9FE] hover:bg-[#8B5CF6]/30 transition-colors cursor-pointer"
          >
            <Bot className="w-3.5 h-3.5 text-[#22D3EE]" />
            <span>Poser une question IA</span>
          </button>
        </div>

        <div className="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
          <div className="space-y-3 max-w-2xl">
            <div className="flex flex-wrap items-center gap-2">
              <Badge variant="cyan" size="sm">
                {course.categorie}
              </Badge>
              <Badge variant="primary" size="sm">
                Niveau : {course.difficulte}
              </Badge>
              <span className="text-xs text-slate-400 flex items-center gap-1">
                <Clock className="w-3.5 h-3.5" /> ~{course.dureeEstimeeHeures} heures
              </span>
            </div>

            <h1 className="text-2xl sm:text-3xl lg:text-4xl font-black text-white tracking-tight">
              {course.titre}
            </h1>

            <p className="text-xs sm:text-sm text-slate-300 leading-relaxed">
              {course.descriptionDetaillee}
            </p>

            <div className="space-y-1.5 pt-2 max-w-md">
              <div className="flex justify-between text-xs font-bold text-slate-300">
                <span>Progression du cours</span>
                <span className="text-[#22D3EE]">{course.progressionPourcentage}%</span>
              </div>
              <ProgressBar value={course.progressionPourcentage} variant="accent" size="md" />
            </div>
          </div>

          <div className="w-full shrink-0 lg:w-80">
            <CourseCoverImage
              courseId={course.idCours}
              hasCover={Boolean(course.couvertureUrl)}
              alt={`Couverture du cours ${course.titre}`}
              className="h-52 w-full rounded-2xl object-cover"
              fallback={<RoomIllustration title={course.titre} className="h-52" />}
            />
          </div>

          <button
            type="button"
            onClick={handleStartOrContinue}
            className="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all shadow-lg shrink-0 w-full lg:w-auto cursor-pointer"
          >
            <Play className="w-4 h-4 fill-current" />
            <span>
              {course.progressionPourcentage > 0 ? 'Continuer le cours' : 'Commencer le cours'}
            </span>
          </button>
        </div>
      </div>

      {/* Objectifs & Prérequis */}
      {(course.objectifsPedagogiques.length > 0 || course.prerequis.length > 0) && (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          {course.objectifsPedagogiques.length > 0 && (
            <div className="p-6 rounded-3xl ql-card space-y-3">
              <h3 className="text-xs font-bold uppercase tracking-wider text-[#10B981] flex items-center gap-2">
                <Target className="w-4 h-4" /> Objectifs d'apprentissage
              </h3>
              <ul className="space-y-2 text-xs text-slate-200">
                {course.objectifsPedagogiques.map((obj, i) => (
                  <li key={i} className="flex items-start gap-2">
                    <CheckCircle2 className="w-3.5 h-3.5 text-[#10B981] shrink-0 mt-0.5" />
                    <span>{obj}</span>
                  </li>
                ))}
              </ul>
            </div>
          )}

          {course.prerequis.length > 0 && (
            <div className="p-6 rounded-3xl ql-card space-y-3">
              <h3 className="text-xs font-bold uppercase tracking-wider text-[#A78BFA] flex items-center gap-2">
                <Layers className="w-4 h-4" /> Prérequis recommandés
              </h3>
              <ul className="space-y-2 text-xs text-slate-200">
                {course.prerequis.map((pre, i) => (
                  <li key={i} className="flex items-start gap-2">
                    <span className="w-1.5 h-1.5 rounded-full bg-[#A78BFA] shrink-0 mt-1.5" />
                    <span>{pre}</span>
                  </li>
                ))}
              </ul>
            </div>
          )}
        </div>
      )}

      {/* Chapitres */}
      <div className="space-y-4">
        <h2 className="text-base font-black text-white flex items-center gap-2">
          <BookOpen className="w-5 h-5 text-[#22D3EE]" />
          <span>Chapitres du cours ({course.chapitres.length})</span>
        </h2>

        {course.chapitres.length === 0 ? (
          <div className="p-8 rounded-2xl ql-card text-center text-xs text-slate-400">
            Les chapitres de ce cours seront bientôt publiés.
          </div>
        ) : (
          <div className="space-y-3">
            {course.chapitres.map((ch, idx) => (
              <div
                key={ch.idChapitre}
                onClick={() =>
                  navigate(`/student/courses/${course.idCours}/chapters/${ch.idChapitre}`)
                }
                className="p-5 rounded-3xl ql-card hover:border-[#22D3EE]/40 transition-all cursor-pointer flex flex-col md:flex-row md:items-center justify-between gap-4"
              >
                <div className="flex items-start gap-4">
                  <div className="w-10 h-10 rounded-xl bg-[#06B6D4]/15 border border-[#22D3EE]/30 text-[#22D3EE] font-black text-sm flex items-center justify-center shrink-0">
                    {idx + 1}
                  </div>
                  <div className="space-y-1">
                    <h4 className="text-sm font-bold text-white">{ch.titre}</h4>
                    <p className="text-xs text-slate-400 line-clamp-1">{ch.description}</p>
                    <div className="flex flex-wrap items-center gap-3 text-[11px] text-slate-400">
                      <span className="flex items-center gap-1">
                        <Clock className="w-3 h-3" /> ~{ch.dureeEstimeeMinutes} min
                      </span>
                      <span>•</span>
                      <span>{ch.lecons.length} leçon(s)</span>
                    </div>
                  </div>
                </div>

                <div className="flex items-center gap-4 shrink-0">
                  <div className="w-24 text-right hidden sm:block">
                    <span className="text-[11px] font-bold text-slate-300 block mb-1">
                      {ch.progressionPourcentage}%
                    </span>
                    <ProgressBar
                      value={ch.progressionPourcentage}
                      variant={ch.progressionPourcentage === 100 ? 'success' : 'accent'}
                      size="sm"
                    />
                  </div>
                  <span className="inline-flex items-center gap-1 text-xs font-bold text-[#22D3EE]">
                    Ouvrir <ChevronRight className="w-4 h-4" />
                  </span>
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  )
}
