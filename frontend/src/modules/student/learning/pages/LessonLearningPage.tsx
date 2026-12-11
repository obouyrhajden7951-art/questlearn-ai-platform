import React, { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import {
  ArrowLeft,
  ArrowRight,
  CheckCircle2,
  Clock,
  Download,
  ExternalLink,
  Bot,
  FileText,
} from 'lucide-react'
import { studentLearningService } from '../services/StudentLearningService'
import type { StudentChapter, StudentCourse, StudentLesson } from '../types/learning.types'

export const LessonLearningPage: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()

  const [lessonData, setLessonData] = useState<{
    lesson: StudentLesson
    course: StudentCourse
    chapter: StudentChapter
    prevLessonId?: number
    nextLessonId?: number
  } | null>(null)
  const [loading, setLoading] = useState(true)
  const [isCompleted, setIsCompleted] = useState(false)
  const [feedback, setFeedback] = useState<string | null>(null)

  useEffect(() => {
    if (!id) return
    const load = async () => {
      setLoading(true)
      const data = await studentLearningService.getLessonById(Number(id))
      setLessonData(data)
      if (data) {
        setIsCompleted(data.lesson.statut === 'TERMINE')
      }
      setLoading(false)
    }
    load()
  }, [id])

  const handleToggleComplete = async () => {
    if (!lessonData) return
    await studentLearningService.markLessonCompleted(lessonData.lesson.idLecon)
    setIsCompleted(true)
    setFeedback('Lecture enregistrée dans ton historique. Termine les défis de la salle pour faire progresser ton parcours.')
    setTimeout(() => setFeedback(null), 4000)
  }

  if (loading) {
    return <StudentLoadingScreen guide="female" message="Préparation du contenu de la leçon..." />
  }

  if (!lessonData) {
    return (
      <div className="p-12 text-center text-slate-400 ql-card rounded-3xl space-y-4">
        <p className="text-sm">Leçon introuvable.</p>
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

  const { lesson, course, chapter, prevLessonId, nextLessonId } = lessonData

  return (
    <div className="max-w-5xl mx-auto space-y-6 animate-fadeIn pb-12">
      {/* Navigation supérieure */}
      <div className="p-4 rounded-2xl ql-card flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div className="flex items-center gap-3 min-w-0">
          <button
            type="button"
            onClick={() =>
              navigate(`/student/courses/${course.idCours}/chapters/${chapter.idChapitre}`)
            }
            className="inline-flex items-center gap-1.5 text-xs font-bold text-slate-300 hover:text-white cursor-pointer shrink-0"
          >
            <ArrowLeft className="w-4 h-4 text-[#22D3EE]" />
            <span className="truncate max-w-[180px]">{chapter.titre}</span>
          </button>

          <div className="hidden md:block text-xs text-slate-400 truncate">
            {course.titre} • Leçon #{lesson.ordre}
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-2">
          <button
            type="button"
            onClick={() =>
              navigate('/student/ai-assistant', {
                state: { idChapitre: chapter.idChapitre, chapterTitle: chapter.titre },
              })
            }
            className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-[#8B5CF6]/20 hover:bg-[#8B5CF6]/35 border border-[#A78BFA]/40 transition-colors cursor-pointer"
          >
            <Bot className="w-4 h-4 text-[#22D3EE]" />
            <span>Demander à l'Assistant IA</span>
          </button>

          <button
            type="button"
            onClick={handleToggleComplete}
            className={`inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold transition-all cursor-pointer ${
              isCompleted
                ? 'bg-[#10B981]/20 text-[#10B981] border border-[#10B981]/40'
                : 'bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] text-[#060918]'
            }`}
          >
            <CheckCircle2 className="w-4 h-4" />
            <span>{isCompleted ? 'Leçon terminée' : 'Marquer comme terminée'}</span>
          </button>
        </div>
      </div>

      {feedback && (
        <div className="p-3.5 rounded-xl bg-[#10B981]/15 border border-[#10B981]/35 text-xs font-semibold text-[#10B981] flex items-center gap-2">
          <CheckCircle2 className="w-4 h-4 shrink-0" />
          <span>{feedback}</span>
        </div>
      )}

      {/* Contenu principal */}
      <div className="p-6 sm:p-10 rounded-3xl ql-card space-y-6">
        <div className="space-y-2 pb-4 border-b border-white/10">
          <div className="flex items-center gap-2">
            <Badge variant="cyan" size="sm">
              Leçon #{lesson.ordre}
            </Badge>
            <span className="text-xs text-slate-400 flex items-center gap-1 font-semibold">
              <Clock className="w-3.5 h-3.5" /> ~{lesson.dureeMinutes} min
            </span>
          </div>
          <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
            {lesson.titre}
          </h1>
          {lesson.description && (
            <p className="text-xs sm:text-sm text-slate-300">{lesson.description}</p>
          )}
        </div>

        {lesson.notions.length > 0 && (
          <div className="flex flex-wrap items-center gap-1.5">
            <span className="text-xs font-bold text-slate-400 mr-1">Notions :</span>
            {lesson.notions.map((n) => (
              <span
                key={n}
                className="px-2.5 py-0.5 rounded-lg bg-[#6366F1]/20 border border-[#6366F1]/30 text-[#C7D2FE] text-xs font-medium"
              >
                {n}
              </span>
            ))}
          </div>
        )}

        {lesson.typeContenu === 'VIDEO' && lesson.videoUrl && (
          <div className="rounded-2xl overflow-hidden aspect-video bg-black/80 border border-white/10">
            <iframe
              src={lesson.videoUrl}
              title={lesson.titre}
              className="w-full h-full"
              allowFullScreen
            />
          </div>
        )}

        {lesson.contenuTexte && (
          <div className="p-5 rounded-2xl bg-[#070C1F]/80 border border-white/10 text-xs sm:text-sm leading-relaxed text-slate-200 whitespace-pre-line font-sans">
            {lesson.contenuTexte}
          </div>
        )}
      </div>

      {/* Ressources */}
      {lesson.ressources.length > 0 && (
        <div className="p-6 rounded-3xl ql-card space-y-3">
          <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
            <FileText className="w-4 h-4 text-[#22D3EE]" /> Supports & Ressources (
            {lesson.ressources.length})
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {lesson.ressources.map((res) => (
              <React.Fragment key={res.idRessource}>
                <div className="p-3.5 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-3 text-xs">
                  <div className="min-w-0">
                    <div className="flex items-center gap-2">
                      <Badge variant="cyan" size="sm">
                        {res.typeRessource}
                      </Badge>
                      <span className="font-bold text-white truncate">{res.titre}</span>
                    </div>
                    {res.description && (
                      <p className="text-[11px] text-slate-400 line-clamp-1 mt-0.5">
                        {res.description}
                      </p>
                    )}
                  </div>

                  {!res.urlExterne && (
                    <a
                      href={res.urlOuFichier}
                      target="_blank"
                      rel="noreferrer"
                      className="p-2 rounded-xl bg-white/10 text-slate-200 hover:text-[#22D3EE] shrink-0"
                      title={res.telechargeable ? 'Télécharger' : 'Ouvrir'}
                    >
                      {res.telechargeable ? (
                        <Download className="w-4 h-4" />
                      ) : (
                        <ExternalLink className="w-4 h-4" />
                      )}
                    </a>
                  )}
                </div>
                {res.urlExterne && (
                  <div className="rounded-2xl overflow-hidden aspect-video bg-black/80 border border-white/10 md:col-span-2">
                    <iframe
                      src={res.urlExterne}
                      title={res.titre}
                      sandbox="allow-scripts allow-same-origin allow-presentation"
                      referrerPolicy="strict-origin-when-cross-origin"
                      loading="lazy"
                      allowFullScreen
                      className="w-full h-full"
                    />
                  </div>
                )}
              </React.Fragment>
            ))}
          </div>
        </div>
      )}

      {/* Navigation Précédente / Suivante */}
      <div className="flex items-center justify-between gap-3 pt-2">
        {prevLessonId ? (
          <button
            type="button"
            onClick={() => navigate(`/student/lessons/${prevLessonId}`)}
            className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-slate-200 bg-white/5 hover:bg-white/10 border border-white/15 cursor-pointer"
          >
            <ArrowLeft className="w-4 h-4" />
            <span>Leçon précédente</span>
          </button>
        ) : (
          <div />
        )}

        {nextLessonId ? (
          <button
            type="button"
            onClick={() => navigate(`/student/lessons/${nextLessonId}`)}
            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] cursor-pointer"
          >
            <span>Leçon suivante</span>
            <ArrowRight className="w-4 h-4" />
          </button>
        ) : (
          <button
            type="button"
            onClick={() =>
              navigate(`/student/courses/${course.idCours}/chapters/${chapter.idChapitre}`)
            }
            className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] cursor-pointer"
          >
            <span>Terminer le chapitre</span>
            <CheckCircle2 className="w-4 h-4" />
          </button>
        )}
      </div>
    </div>
  )
}
