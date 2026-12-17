import React, { useEffect, useMemo, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import {
  ArrowLeft,
  ArrowRight,
  BookOpen,
  CheckCircle2,
  ClipboardList,
  Clock,
  Download,
  ExternalLink,
  Gamepad2,
  Loader2,
  Bot,
  FileText,
  ListTree,
  Moon,
  Sun,
} from 'lucide-react'
import { studentLearningService } from '../services/StudentLearningService'
import { studentPositioningApi } from '../../positioning/services/studentPositioningApi'
import { studentGameService } from '../../game/services/StudentGameService'
import { PdfResourceViewer } from '../components/PdfResourceViewer'
import { InteractiveLessonRenderer } from '../components/InteractiveLessonRenderer'
import { apiClient } from '@/services/api'
import type { StudentChapter, StudentCourse, StudentLesson, StudentResource } from '../types/learning.types'

const isPdfResource = (res: StudentResource): boolean =>
  !res.urlExterne && (res.typeRessource === 'PDF' || /\.pdf($|\?)/i.test(res.urlOuFichier || ''))

export const LessonLearningPage: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()

  const [lessonData, setLessonData] = useState<{
    lesson: StudentLesson
    course: StudentCourse
    chapter: StudentChapter
    prevLessonId?: number
    nextLessonId?: number
    completedBlocks?: string[]
    progressionPourcentage?: number
  } | null>(null)
  const [chapterLessons, setChapterLessons] = useState<StudentLesson[]>([])
  const [completedBlocks, setCompletedBlocks] = useState<string[]>([])
  const [lessonProgressPct, setLessonProgressPct] = useState(0)

  const [loading, setLoading] = useState(true)
  const [isCompleted, setIsCompleted] = useState(false)
  const [feedback, setFeedback] = useState<string | null>(null)
  const [openPdfId, setOpenPdfId] = useState<number | null>(null)
  const [downloadingId, setDownloadingId] = useState<number | null>(null)
  const [resourceError, setResourceError] = useState<string | null>(null)
  const [gateBlocked, setGateBlocked] = useState(false)
  const [salleRoom, setSalleRoom] = useState<{ idSalle: number; statut: string } | null>(null)
  const [lessonPageIndex, setLessonPageIndex] = useState(0)
  const [lessonTheme, setLessonTheme] = useState<'dark' | 'light'>('dark')
  const [ragQuestion, setRagQuestion] = useState('')
  const [ragAnswer, setRagAnswer] = useState<string | null>(null)
  const [ragBusy, setRagBusy] = useState(false)

  const handleAskLessonRag = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!lessonData?.lesson || !ragQuestion.trim() || ragBusy) return
    setRagBusy(true)
    try {
      const res = await apiClient.post('/etudiant/ai/lesson-help', {
        idLecon: lessonData.lesson.idLecon,
        question: ragQuestion.trim(),
      })
      setRagAnswer(res.data?.data?.answer ?? 'Réponse indisponible.')
    } catch {
      setRagAnswer('Assistant RAG temporairement indisponible.')
    } finally {
      setRagBusy(false)
    }
  }

  useEffect(() => {
    if (!id) return
    const load = async () => {
      setLoading(true)
      setOpenPdfId(null)
      setResourceError(null)
      setLessonPageIndex(0)
      const data = await studentLearningService.getLessonById(Number(id))
      setLessonData(data)
      if (data) {
        setIsCompleted(data.lesson.statut === 'TERMINE')
        setCompletedBlocks(data.completedBlocks ?? [])
        setLessonProgressPct(data.lesson.statut === 'TERMINE' ? 100 : data.progressionPourcentage ?? 15)
        if (data.chapter.idChapitre) {
          studentLearningService
            .getChapterById(data.course.idCours, data.chapter.idChapitre)
            .then((ch) => setChapterLessons(ch?.lecons ?? []))
            .catch(() => setChapterLessons([]))
        }
      }
      setLoading(false)
    }
    void load()
  }, [id])

  useEffect(() => {
    if (!lessonData) return
    let cancelled = false
    studentPositioningApi
      .getCourseGate()
      .then((gate) => {
        if (!cancelled) setGateBlocked(gate.requis && !gate.dejaPasse)
      })
      .catch(() => {
        if (!cancelled) setGateBlocked(false)
      })
    return () => {
      cancelled = true
    }
  }, [lessonData?.course.idCours])

  useEffect(() => {
    if (!lessonData) return
    let cancelled = false
    const chapitreId = lessonData.chapter.idChapitre
    studentGameService
      .getGameWorld()
      .then((world) => {
        if (cancelled) return
        const room = (world.salles ?? []).find((r) => r.chapitreAssocie?.idChapitre === chapitreId)
        setSalleRoom(room ? { idSalle: room.idSalle, statut: room.statut } : null)
      })
      .catch(() => {
        if (!cancelled) setSalleRoom(null)
      })
    return () => {
      cancelled = true
    }
  }, [lessonData?.chapter.idChapitre])

  const { prevId, nextId } = useMemo(() => {
    if (!lessonData) return { prevId: undefined, nextId: undefined }
    if (lessonData.prevLessonId || lessonData.nextLessonId) {
      return { prevId: lessonData.prevLessonId, nextId: lessonData.nextLessonId }
    }
    const idx = chapterLessons.findIndex((l) => l.idLecon === lessonData.lesson.idLecon)
    return {
      prevId: idx > 0 ? chapterLessons[idx - 1].idLecon : undefined,
      nextId: idx >= 0 && idx < chapterLessons.length - 1 ? chapterLessons[idx + 1].idLecon : undefined,
    }
  }, [lessonData, chapterLessons])

  const tocEntries = useMemo(() => {
    if (!lessonData) return []
    const items: Array<{ id: string; label: string }> = []
    if (lessonData.lesson.blocsInteractifs?.length) {
      for (const b of lessonData.lesson.blocsInteractifs) {
        if (b.titre) items.push({ id: `block-${b.id}`, label: b.titre })
      }
    }
    if (lessonData.lesson.ressources.length > 0) {
      items.push({ id: 'lesson-resources', label: `Ressources (${lessonData.lesson.ressources.length})` })
    }
    return items
  }, [lessonData])

  const handleDownloadResource = async (res: StudentResource) => {
    if (downloadingId !== null) return
    setDownloadingId(res.idRessource)
    setResourceError(null)
    try {
      await studentLearningService.downloadRessource(res)
    } catch {
      setResourceError('Impossible de télécharger ce fichier pour le moment. Réessayez dans un instant.')
    } finally {
      setDownloadingId(null)
    }
  }

  const handleVerifyBlock = async (blockId: string, answer: string | number) => {
    if (!lessonData) return { estCorrecte: false, explication: null }
    const res = await studentLearningService.verifyLessonBlock(lessonData.lesson.idLecon, blockId, answer)
    setCompletedBlocks(res.blocsCompletes ?? [])
    return res
  }

  const handleToggleComplete = async () => {
    if (!lessonData) return
    await studentLearningService.markLessonCompleted(lessonData.lesson.idLecon)
    setIsCompleted(true)
    setLessonProgressPct(100)
    setFeedback('Leçon validée et enregistrée dans votre parcours serveur.')
    setTimeout(() => setFeedback(null), 4000)
  }

  if (loading) {
    return <StudentLoadingScreen guide="female" message="Préparation du contenu interactif de la leçon..." />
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

  const { lesson, course, chapter } = lessonData

  if (gateBlocked) {
    return (
      <div className="max-w-3xl mx-auto p-8 sm:p-10 rounded-3xl border border-amber-400/40 bg-amber-400/10 text-center space-y-4">
        <ClipboardList className="w-12 h-12 text-amber-300 mx-auto" />
        <h1 className="text-xl font-black text-white">Test de positionnement requis</h1>
        <p className="text-sm text-slate-300 leading-relaxed">
          Tu dois d’abord passer le test de positionnement de « {course.titre} » pour déterminer ton niveau estimé et débloquer l’accès aux leçons.
        </p>
        <button
          type="button"
          onClick={() => navigate('/student/positioning')}
          className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] cursor-pointer"
        >
          <ClipboardList className="w-4 h-4" />
          <span>Passer le test de positionnement</span>
        </button>
      </div>
    )
  }

  return (
    <div className="max-w-6xl mx-auto space-y-6 animate-fadeIn pb-12">
      {/* Navigation supérieure + indicateur de lecture */}
      <div className="p-4 rounded-2xl ql-card space-y-3">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div className="flex items-center gap-3 min-w-0">
            <button
              type="button"
              onClick={() => navigate(`/student/courses/${course.idCours}/chapters/${chapter.idChapitre}`)}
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
                  state: { idChapitre: chapter.idChapitre, chapterTitle: chapter.titre, lessonTitle: lesson.titre },
                })
              }
              className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-[#8B5CF6]/20 hover:bg-[#8B5CF6]/35 border border-[#A78BFA]/40 transition-colors cursor-pointer"
            >
              <Bot className="w-4 h-4 text-[#22D3EE]" />
              <span>Assistant IA</span>
            </button>

            <button
              type="button"
              onClick={() => void handleToggleComplete()}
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

        <div className="flex items-center gap-3">
          <span className="text-[11px] font-bold text-slate-400 shrink-0">Progression de la leçon</span>
          <div className="flex-1">
            <ProgressBar value={isCompleted ? 100 : lessonProgressPct} variant={isCompleted ? 'success' : 'accent'} size="sm" />
          </div>
          <span className="text-[11px] font-extrabold text-[#22D3EE]">{isCompleted ? 100 : lessonProgressPct}%</span>
        </div>
      </div>

      {feedback && (
        <div className="p-3.5 rounded-xl bg-[#10B981]/15 border border-[#10B981]/35 text-xs font-semibold text-[#10B981] flex items-center gap-2">
          <CheckCircle2 className="w-4 h-4 shrink-0" />
          <span>{feedback}</span>
        </div>
      )}

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {/* Table des matières (écran large) */}
        {(tocEntries.length > 0 || chapterLessons.length > 1) && (
          <aside className="lg:col-span-3 space-y-4 lg:sticky lg:top-6">
            {tocEntries.length > 0 && (
              <div className="p-4 rounded-2xl ql-card space-y-2.5">
                <p className="text-xs font-extrabold uppercase tracking-wider text-[#22D3EE] flex items-center gap-1.5">
                  <ListTree className="w-4 h-4" /> Table des matières
                </p>
                <ul className="space-y-1.5 text-xs">
                  {tocEntries.map((item) => (
                    <li key={item.id}>
                      <a
                        href={`#${item.id}`}
                        className="block py-1 px-2 rounded-lg text-slate-300 hover:text-white hover:bg-white/5 truncate"
                      >
                        {item.label}
                      </a>
                    </li>
                  ))}
                </ul>
              </div>
            )}

            {chapterLessons.length > 1 && (
              <div className="p-4 rounded-2xl ql-card space-y-2">
                <p className="text-xs font-extrabold uppercase tracking-wider text-slate-400">
                  Leçons du chapitre
                </p>
                <ul className="space-y-1 text-xs">
                  {chapterLessons.map((l) => (
                    <li key={l.idLecon}>
                      <button
                        type="button"
                        onClick={() => navigate(`/student/lessons/${l.idLecon}`)}
                        className={`w-full text-left px-2.5 py-1.5 rounded-lg truncate cursor-pointer ${
                          l.idLecon === lesson.idLecon
                            ? 'bg-[#22D3EE]/15 text-[#22D3EE] font-bold'
                            : 'text-slate-300 hover:bg-white/5'
                        }`}
                      >
                        {l.ordre}. {l.titre}
                      </button>
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </aside>
        )}

        {/* Contenu principal */}
        <div className={tocEntries.length > 0 || chapterLessons.length > 1 ? 'lg:col-span-9 space-y-6' : 'lg:col-span-12 space-y-6'}>
          <div className="p-6 sm:p-8 rounded-3xl ql-card space-y-6">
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
                {lesson.notions.map((notion) => (
                  <span
                    key={notion}
                    className="px-2.5 py-0.5 rounded-lg bg-[#6366F1]/20 border border-[#6366F1]/30 text-[#C7D2FE] text-xs font-medium"
                  >
                    {notion}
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

            {lesson.blocsInteractifs && lesson.blocsInteractifs.length > 0 && (
              <InteractiveLessonRenderer
                blocks={lesson.blocsInteractifs}
                ressources={lesson.ressources}
                completedBlockIds={completedBlocks}
                onVerifyBlock={handleVerifyBlock}
              />
            )}

            {lesson.pagesLecon && lesson.pagesLecon.length > 0 && (() => {
              const page = lesson.pagesLecon[Math.min(lessonPageIndex, lesson.pagesLecon.length - 1)]
              const progress = ((lessonPageIndex + 1) / lesson.pagesLecon.length) * 100
              const light = lessonTheme === 'light'
              const ink = light ? 'text-slate-800' : 'text-slate-200'
              const inkSoft = light ? 'text-slate-600' : 'text-slate-300'
              return (
                <div className="space-y-4">
                  <div className="flex items-center gap-3">
                    <div className={`h-1.5 flex-1 rounded-full overflow-hidden ${light ? 'bg-slate-200' : 'bg-white/10'}`}>
                      <div className="h-full bg-gradient-to-r from-[#22D3EE] to-[#6366F1] transition-all" style={{ width: `${progress}%` }} />
                    </div>
                    <span className={`text-xs font-bold ${light ? 'text-slate-500' : 'text-slate-400'}`}>
                      {lessonPageIndex + 1}/{lesson.pagesLecon.length}
                    </span>
                    <button
                      type="button"
                      onClick={() => setLessonTheme((t) => (t === 'dark' ? 'light' : 'dark'))}
                      className={`p-2 rounded-xl cursor-pointer ${light ? 'bg-slate-200 text-slate-700' : 'bg-white/10 text-slate-200'}`}
                      title={light ? 'Mode sombre' : 'Mode clair'}
                    >
                      {light ? <Moon className="w-4 h-4" /> : <Sun className="w-4 h-4" />}
                    </button>
                  </div>
                  <article className={`p-5 sm:p-7 rounded-2xl border space-y-5 transition-colors ${light ? 'bg-white border-slate-200 shadow-sm' : 'bg-[#070C1F]/80 border-white/10'}`}>
                    <h2 className={`text-xl sm:text-2xl font-black ${light ? 'text-slate-900' : 'text-white'}`}>{page.titre}</h2>
                    {page.sections.map((section, index) => (
                      <section key={`${section.titre}-${index}`} className="space-y-1.5">
                        <h3 className="text-sm font-bold text-[#6366F1]">{section.titre}</h3>
                        <p className={`text-sm leading-relaxed whitespace-pre-line ${ink}`}>{section.contenu}</p>
                      </section>
                    ))}
                    {page.exemples && page.exemples.length > 0 && (
                      <div className="p-4 rounded-xl bg-[#22D3EE]/10 border border-[#22D3EE]/20">
                        <p className="text-xs font-bold text-[#22D3EE] mb-2">Exemples</p>
                        <ul className={`list-disc pl-5 text-sm space-y-1 ${ink}`}>
                          {page.exemples.map((item, i) => <li key={i}>{item}</li>)}
                        </ul>
                      </div>
                    )}
                    {page.pointsCles && page.pointsCles.length > 0 && (
                      <div>
                        <p className={`text-xs font-bold mb-2 ${light ? 'text-amber-600' : 'text-amber-300'}`}>Points clés</p>
                        <ul className="grid gap-2">
                          {page.pointsCles.map((item, i) => <li key={i} className={`text-sm ${ink}`}>• {item}</li>)}
                        </ul>
                      </div>
                    )}
                    {page.resume && (
                      <p className={`text-sm font-semibold border-t pt-4 ${inkSoft} ${light ? 'border-slate-200' : 'border-white/10'}`}>
                        Résumé : {page.resume}
                      </p>
                    )}
                  </article>
                  <div className="flex justify-between">
                    <button
                      type="button"
                      disabled={lessonPageIndex === 0}
                      onClick={() => setLessonPageIndex((i) => Math.max(0, i - 1))}
                      className="px-4 py-2 rounded-xl bg-white/10 text-sm text-white disabled:opacity-40 cursor-pointer"
                    >
                      Précédente
                    </button>
                    <button
                      type="button"
                      disabled={lessonPageIndex >= lesson.pagesLecon.length - 1}
                      onClick={() => setLessonPageIndex((i) => Math.min(lesson.pagesLecon!.length - 1, i + 1))}
                      className="px-4 py-2 rounded-xl bg-[#22D3EE] text-sm font-bold text-[#060918] disabled:opacity-40 cursor-pointer"
                    >
                      Suivante
                    </button>
                  </div>
                </div>
              )
            })()}
          </div>

          {/* Ressources & Lecteur PDF intégré */}
          {lesson.ressources.length > 0 && (
            <div id="lesson-resources" className="p-6 rounded-3xl ql-card space-y-3">
              <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
                <FileText className="w-4 h-4 text-[#22D3EE]" /> Supports & Ressources ({lesson.ressources.length})
              </h3>
              {resourceError && (
                <p role="alert" className="p-3 rounded-xl bg-red-500/10 border border-red-400/30 text-xs font-semibold text-red-300">
                  {resourceError}
                </p>
              )}
              {(() => {
                const openPdf = lesson.ressources.find((r) => r.idRessource === openPdfId && isPdfResource(r))
                return openPdf ? (
                  <PdfResourceViewer
                    key={openPdf.idRessource}
                    ressource={openPdf}
                    onClose={() => setOpenPdfId(null)}
                  />
                ) : null
              })()}
              <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
                {lesson.ressources.map((res) => (
                  <div
                    key={res.idRessource}
                    className="p-3.5 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-3 text-xs"
                  >
                    <div className="min-w-0">
                      <div className="flex items-center gap-2">
                        <Badge variant="cyan" size="sm">{res.typeRessource}</Badge>
                        <span className="font-bold text-white truncate">{res.titre}</span>
                      </div>
                      {res.description && (
                        <p className="text-[11px] text-slate-400 line-clamp-1 mt-0.5">{res.description}</p>
                      )}
                    </div>

                    {!res.urlExterne && (
                      <div className="flex items-center gap-2 shrink-0">
                        {isPdfResource(res) && (
                          <button
                            type="button"
                            onClick={() => setOpenPdfId((current) => (current === res.idRessource ? null : res.idRessource))}
                            className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] text-[#060918] text-[11px] font-extrabold hover:opacity-90 transition-opacity cursor-pointer"
                          >
                            <BookOpen className="w-3.5 h-3.5" />
                            <span>{openPdfId === res.idRessource ? 'Fermer' : 'Lire PDF'}</span>
                          </button>
                        )}
                        {res.telechargeable && (
                          <button
                            type="button"
                            onClick={() => void handleDownloadResource(res)}
                            disabled={downloadingId === res.idRessource}
                            className="p-2 rounded-xl bg-white/10 text-slate-200 hover:text-[#22D3EE] disabled:opacity-50 cursor-pointer"
                            title="Télécharger"
                          >
                            {downloadingId === res.idRessource ? (
                              <Loader2 className="w-4 h-4 animate-spin" />
                            ) : (
                              <Download className="w-4 h-4" />
                            )}
                          </button>
                        )}
                      </div>
                    )}
                  </div>
                ))}
              </div>
            </div>
          )}

          {/* Aide RAG contextuelle pendant la leçon */}
          <form onSubmit={(e) => void handleAskLessonRag(e)} className="p-5 rounded-3xl ql-card space-y-3">
            <h3 className="text-xs font-bold uppercase tracking-wider text-[#A78BFA] flex items-center gap-2">
              <Bot className="w-4 h-4 text-[#22D3EE]" /> Aide pédagogique RAG sur cette leçon
            </h3>
            <div className="flex flex-col sm:flex-row gap-2">
              <input
                type="text"
                value={ragQuestion}
                onChange={(e) => setRagQuestion(e.target.value)}
                placeholder="Posez une question sur un concept ou PDF de cette leçon..."
                className="flex-1 rounded-xl border border-white/15 bg-black/30 px-3.5 py-2 text-xs text-white focus:border-[#22D3EE] focus:outline-none"
              />
              <button
                type="submit"
                disabled={ragBusy || !ragQuestion.trim()}
                className="px-4 py-2 rounded-xl bg-[#8B5CF6]/25 border border-[#A78BFA]/40 text-xs font-bold text-white hover:bg-[#8B5CF6]/35 disabled:opacity-50 cursor-pointer"
              >
                {ragBusy ? 'Recherche RAG...' : 'Demander au tuteur RAG'}
              </button>
            </div>
            {ragAnswer && (
              <div className="p-3.5 rounded-2xl bg-black/30 border border-white/10 text-xs text-slate-200 whitespace-pre-line leading-relaxed">
                {ragAnswer}
              </div>
            )}
          </form>

          {/* Navigation Précédente / Suivante */}
          <div className="flex items-center justify-between gap-3 pt-2">
            {prevId ? (
              <button
                type="button"
                onClick={() => navigate(`/student/lessons/${prevId}`)}
                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-slate-200 bg-white/5 hover:bg-white/10 border border-white/15 cursor-pointer"
              >
                <ArrowLeft className="w-4 h-4" />
                <span>Leçon précédente</span>
              </button>
            ) : (
              <div />
            )}

            {nextId ? (
              <button
                type="button"
                onClick={() => navigate(`/student/lessons/${nextId}`)}
                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] cursor-pointer"
              >
                <span>Leçon suivante</span>
                <ArrowRight className="w-4 h-4" />
              </button>
            ) : salleRoom && salleRoom.statut !== 'LOCKED' && salleRoom.statut !== 'COMPLETED' ? (
              <button
                type="button"
                onClick={() => navigate(`/student/game/rooms/${salleRoom.idSalle}`)}
                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] cursor-pointer"
              >
                <span>Entrer dans l’Escape Game</span>
                <Gamepad2 className="w-4 h-4" />
              </button>
            ) : (
              <button
                type="button"
                onClick={() => navigate(`/student/courses/${course.idCours}/chapters/${chapter.idChapitre}`)}
                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] cursor-pointer"
              >
                <span>Retour au chapitre</span>
                <ExternalLink className="w-4 h-4" />
              </button>
            )}
          </div>
        </div>
      </div>
    </div>
  )
}
