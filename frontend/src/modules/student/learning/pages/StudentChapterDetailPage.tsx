import React, { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import {
  ArrowLeft,
  Play,
  CheckCircle2,
  Clock,
  BookOpen,
  Target,
  FileText,
  Download,
  ExternalLink,
  ChevronRight,
  Bot,
} from 'lucide-react'
import { studentLearningService } from '../services/StudentLearningService'
import type { StudentChapter, StudentCourse } from '../types/learning.types'

export const StudentChapterDetailPage: React.FC = () => {
  const { id, chapterId } = useParams<{ id: string; chapterId: string }>()
  const navigate = useNavigate()
  const [course, setCourse] = useState<StudentCourse | null>(null)
  const [chapter, setChapter] = useState<StudentChapter | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    if (!id || !chapterId) return
    const load = async () => {
      setLoading(true)
      const [c, ch] = await Promise.all([
        studentLearningService.getCourseById(Number(id)),
        studentLearningService.getChapterById(Number(id), Number(chapterId)),
      ])
      setCourse(c)
      setChapter(ch)
      setLoading(false)
    }
    load()
  }, [id, chapterId])

  if (loading) {
    return <StudentLoadingScreen guide="male" message="Chargement des leçons du chapitre..." />
  }

  if (!chapter || !course) {
    return (
      <div className="p-12 text-center text-slate-400 ql-card rounded-3xl space-y-4">
        <p className="text-sm">Chapitre introuvable.</p>
        <button
          type="button"
          onClick={() => navigate(`/student/courses/${id}`)}
          className="px-4 py-2 rounded-xl bg-[#22D3EE] text-[#060918] text-xs font-extrabold cursor-pointer"
        >
          Retour au cours
        </button>
      </div>
    )
  }

  return (
    <div className="space-y-8 animate-fadeIn">
      {/* Header du Chapitre */}
      <div className="relative overflow-hidden rounded-[2rem] border border-[#22D3EE]/25 bg-gradient-to-br from-[#0F183D]/95 via-[#0B1128]/95 to-[#150E2E]/95 p-6 sm:p-8 shadow-xl space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <button
            type="button"
            onClick={() => navigate(`/student/courses/${course.idCours}`)}
            className="inline-flex items-center gap-2 text-xs font-bold text-slate-300 hover:text-white cursor-pointer"
          >
            <ArrowLeft className="w-4 h-4 text-[#22D3EE]" />
            <span>Retour au cours : {course.titre}</span>
          </button>

          <button
            type="button"
            onClick={() =>
              navigate('/student/ai-assistant', {
                state: { idChapitre: chapter.idChapitre, chapterTitle: chapter.titre },
              })
            }
            className="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#8B5CF6]/20 border border-[#A78BFA]/40 text-xs font-bold text-white hover:bg-[#8B5CF6]/30 transition-colors cursor-pointer"
          >
            <Bot className="w-3.5 h-3.5 text-[#22D3EE]" />
            <span>Aide IA sur ce chapitre</span>
          </button>
        </div>

        <div className="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
          <div className="space-y-2 max-w-2xl">
            <div className="flex items-center gap-2">
              <Badge variant="cyan" size="sm">
                Chapitre #{chapter.ordre}
              </Badge>
              <span className="text-xs text-slate-400 flex items-center gap-1">
                <Clock className="w-3.5 h-3.5" /> ~{chapter.dureeEstimeeMinutes} min
              </span>
            </div>

            <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
              {chapter.titre}
            </h1>
            <p className="text-xs sm:text-sm text-slate-300 leading-relaxed">
              {chapter.description}
            </p>
          </div>

          {chapter.lecons[0] && (
            <button
              type="button"
              onClick={() => navigate(`/student/lessons/${chapter.lecons[0].idLecon}`)}
              className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl text-xs sm:text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all shrink-0 cursor-pointer"
            >
              <Play className="w-4 h-4 fill-current" />
              <span>Lancer la 1ère leçon</span>
            </button>
          )}
        </div>
      </div>

      {/* Objectifs du chapitre */}
      {chapter.objectifsPedagogiques.length > 0 && (
        <div className="p-5 rounded-3xl ql-card space-y-3">
          <h3 className="text-xs font-bold uppercase tracking-wider text-[#10B981] flex items-center gap-2">
            <Target className="w-4 h-4" /> Objectifs de ce chapitre
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
            {chapter.objectifsPedagogiques.map((obj, i) => (
              <div
                key={i}
                className="flex items-start gap-2 text-xs text-slate-200 p-3 rounded-2xl bg-white/5 border border-white/10"
              >
                <CheckCircle2 className="w-3.5 h-3.5 text-[#10B981] shrink-0 mt-0.5" />
                <span>{obj}</span>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* Liste des leçons */}
      <div className="space-y-4">
        <h2 className="text-base font-black text-white flex items-center gap-2">
          <BookOpen className="w-5 h-5 text-[#22D3EE]" /> Leçons ({chapter.lecons.length})
        </h2>

        {chapter.lecons.length === 0 ? (
          <div className="p-8 text-center text-xs text-slate-400 ql-card rounded-2xl">
            Aucune leçon publiée dans ce chapitre pour le moment.
          </div>
        ) : (
          <div className="space-y-3">
            {chapter.lecons.map((lecon) => {
              const isDone = lecon.statut === 'TERMINE'
              const isInProgress = lecon.statut === 'EN_COURS'

              return (
                <div
                  key={lecon.idLecon}
                  onClick={() => navigate(`/student/lessons/${lecon.idLecon}`)}
                  className={`p-4 rounded-2xl transition-all cursor-pointer flex items-center justify-between gap-4 border ${
                    isInProgress
                      ? 'ql-card-cyan border-[#22D3EE]/45'
                      : isDone
                        ? 'ql-card border-[#10B981]/30'
                        : 'ql-card hover:border-[#22D3EE]/35'
                  }`}
                >
                  <div className="flex items-center gap-3 min-w-0">
                    <div
                      className={`w-9 h-9 rounded-xl flex items-center justify-center font-bold text-xs shrink-0 ${
                        isDone
                          ? 'bg-[#10B981]/20 text-[#10B981]'
                          : isInProgress
                            ? 'bg-[#06B6D4]/20 text-[#22D3EE]'
                            : 'bg-white/10 text-slate-300'
                      }`}
                    >
                      {isDone ? <CheckCircle2 className="w-4 h-4" /> : lecon.ordre}
                    </div>

                    <div className="min-w-0">
                      <div className="flex flex-wrap items-center gap-2">
                        <h4 className="text-xs sm:text-sm font-bold text-white truncate">
                          {lecon.titre}
                        </h4>
                        <Badge
                          variant={isDone ? 'success' : isInProgress ? 'cyan' : 'default'}
                          size="sm"
                        >
                          {isDone ? 'Terminée' : isInProgress ? 'En cours' : 'À faire'}
                        </Badge>
                      </div>
                      <div className="flex items-center gap-2 text-[11px] text-slate-400 mt-0.5">
                        <Clock className="w-3 h-3" />
                        <span>~{lecon.dureeMinutes} min</span>
                        <span>•</span>
                        <span>{lecon.typeContenu}</span>
                      </div>
                    </div>
                  </div>

                  <span className="inline-flex items-center gap-1 text-xs font-bold text-[#22D3EE] shrink-0">
                    {isDone ? 'Revoir' : isInProgress ? 'Reprendre' : 'Commencer'}
                    <ChevronRight className="w-4 h-4" />
                  </span>
                </div>
              )
            })}
          </div>
        )}
      </div>

      {/* Ressources */}
      {chapter.ressourcesAssociees.length > 0 && (
        <div className="p-6 rounded-3xl ql-card space-y-3">
          <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
            <FileText className="w-4 h-4 text-[#22D3EE]" /> Documents & Ressources (
            {chapter.ressourcesAssociees.length})
          </h3>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {chapter.ressourcesAssociees.map((res) => (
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
    </div>
  )
}
