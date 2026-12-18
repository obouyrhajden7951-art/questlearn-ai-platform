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
  Gamepad2,
  Lock,
  Target,
  FileText,
  Download,
  ExternalLink,
  Loader2,
  ChevronRight,
  Bot,
} from 'lucide-react'
import { studentLearningService } from '../services/StudentLearningService'
import { studentGameService } from '../../game/services/StudentGameService'
import { PdfResourceViewer } from '../components/PdfResourceViewer'
import type { StudentChapter, StudentCourse, StudentResource } from '../types/learning.types'

const isPdfResource = (res: StudentResource): boolean =>
  !res.urlExterne && (res.typeRessource === 'PDF' || /\.pdf($|\?)/i.test(res.urlOuFichier || ''))

export const StudentChapterDetailPage: React.FC = () => {
  const { id, chapterId } = useParams<{ id: string; chapterId: string }>()
  const navigate = useNavigate()
  const [course, setCourse] = useState<StudentCourse | null>(null)
  const [chapter, setChapter] = useState<StudentChapter | null>(null)
  const [loading, setLoading] = useState(true)
  const [loadError, setLoadError] = useState<string | null>(null)
  const [openPdfId, setOpenPdfId] = useState<number | null>(null)
  const [downloadingId, setDownloadingId] = useState<number | null>(null)
  const [resourceError, setResourceError] = useState<string | null>(null)
  const [roomsByChapitre, setRoomsByChapitre] = useState<Record<number, { idSalle: number; nomSalle: string; statut: string }>>({})
  const [chapterPathInfo, setChapterPathInfo] = useState<any>(null)
  const [evaluationData, setEvaluationData] = useState<any>(null)
  const [evalAnswers, setEvalAnswers] = useState<Record<string, { optionId?: string | number; valeur?: string; texte?: string }>>({})
  const [evalResult, setEvalResult] = useState<any>(null)
  const [evalSubmitting, setEvalSubmitting] = useState(false)
  const [escapeError, setEscapeError] = useState<string | null>(null)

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

  useEffect(() => {
    if (!id || !chapterId) return
    const load = async () => {
      setLoading(true)
      setLoadError(null)
      try {
        const [c, ch] = await Promise.all([
          studentLearningService.getCourseById(Number(id)),
          studentLearningService.getChapterById(Number(id), Number(chapterId)),
        ])
        setCourse(c)
        setChapter(ch)
        try {
          const parcours = await studentLearningService.getCourseParcours(Number(id))
          const row = (parcours?.chapitres || []).find((p: any) => Number(p.idChapitre) === Number(chapterId))
          setChapterPathInfo(row ?? null)
          if (row?.evaluation?.disponible) {
            const ev = await studentLearningService.getChapterEvaluation(Number(chapterId))
            setEvaluationData(ev)
          }
        } catch {
          // Fallback silencieux si aucune évaluation configurée
        }
      } catch (err: any) {
        setLoadError(
          err?.response?.data?.message
            || 'Ce chapitre est inaccessible. Validez d’abord la salle de jeu du chapitre précédent.',
        )
      } finally {
        setLoading(false)
      }
    }
    load()
  }, [id, chapterId])

  const handleSubmitEvaluation = async () => {
    if (!chapterId || !evaluationData || evalSubmitting) return
    setEvalSubmitting(true)
    setEscapeError(null)
    try {
      const reponses = (evaluationData.questions || []).map((q: any) => {
        const ans = evalAnswers[String(q.id)] || {}
        return {
          questionId: q.id,
          optionId: ans.optionId,
          valeur: ans.valeur,
          texte: ans.texte,
        }
      })
      const res = await studentLearningService.submitChapterEvaluation(Number(chapterId), reponses)
      setEvalResult(res.resultat)
      const parcours = await studentLearningService.getCourseParcours(Number(id))
      const row = (parcours?.chapitres || []).find((p: any) => Number(p.idChapitre) === Number(chapterId))
      setChapterPathInfo(row ?? null)
    } catch (err: any) {
      setEscapeError(err?.response?.data?.message || 'Erreur lors de la soumission de l’évaluation.')
    } finally {
      setEvalSubmitting(false)
    }
  }

  const handleEnterEscapeGame = async () => {
    if (!chapterId) return
    setEscapeError(null)
    try {
      const data = await studentLearningService.enterChapterEscapeGame(Number(chapterId))
      const firstDefiId = data?.defis?.[0]?.idDefi
      if (firstDefiId) {
        navigate(`/student/challenges?defiId=${firstDefiId}`)
      } else if (data?.salle?.idSalle) {
        navigate(`/student/game/rooms/${data.salle.idSalle}`)
      }
    } catch (err: any) {
      setEscapeError(err?.response?.data?.message || 'Terminez les leçons et l’évaluation pour débloquer l’Escape Game.')
    }
  }

  // Salles de jeu par chapitre (chaîne : chapitre → salle/défis → chapitre suivant).
  useEffect(() => {
    let cancelled = false
    studentGameService
      .getGameWorld()
      .then((world) => {
        if (cancelled) return
        const map: Record<number, { idSalle: number; nomSalle: string; statut: string }> = {}
        for (const room of world.salles ?? []) {
          const chapitreId = room.chapitreAssocie?.idChapitre
          if (chapitreId) map[chapitreId] = { idSalle: room.idSalle, nomSalle: room.nomSalle, statut: room.statut }
        }
        setRoomsByChapitre(map)
      })
      .catch(() => { /* sans salle, le chapitre reste accessible normalement */ })
    return () => { cancelled = true }
  }, [])

  if (loading) {
    return <StudentLoadingScreen guide="male" message="Chargement des leçons du chapitre..." />
  }

  if (!chapter || !course) {
    return (
      <div className="p-12 text-center text-slate-400 ql-card rounded-3xl space-y-4">
        <p className="text-sm">{loadError ?? 'Chapitre introuvable.'}</p>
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

  // Chaîne de progression : chapitre → salle (défis) → chapitre suivant débloqué.
  const chapterIndex = course.chapitres.findIndex((c) => c.idChapitre === chapter.idChapitre)
  const prevChapter = chapterIndex > 0 ? course.chapitres[chapterIndex - 1] : null
  const nextChapter = chapterIndex >= 0 && chapterIndex < course.chapitres.length - 1 ? course.chapitres[chapterIndex + 1] : null
  const prevSalle = prevChapter ? roomsByChapitre[prevChapter.idChapitre] : undefined
  const lockedByPrevSalle = Boolean(prevSalle && prevSalle.statut !== 'COMPLETED')
  const salle = roomsByChapitre[chapter.idChapitre]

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

      {/* Résumé du chapitre (modèle Cours → Chapitres : le résumé tient lieu de contenu quand il n'y a pas de leçons) */}
      {chapter.lecons.length === 0 && chapter.description && (
        <div className="p-6 rounded-3xl ql-card space-y-3">
          <h3 className="text-xs font-bold uppercase tracking-wider text-[#22D3EE] flex items-center gap-2">
            <BookOpen className="w-4 h-4" /> Résumé du chapitre
          </h3>
          <p className="text-sm leading-relaxed text-slate-200 whitespace-pre-line">{chapter.description}</p>
        </div>
      )}

      {/* Salle du chapitre : fin de chapitre → défis de la salle → chapitre suivant */}
      {lockedByPrevSalle && prevSalle && prevChapter ? (
        <div className="p-6 rounded-3xl border border-amber-400/40 bg-amber-400/10 space-y-3">
          <h3 className="flex items-center gap-2 text-base font-black text-amber-200">
            <Lock className="w-5 h-5" /> Chapitre verrouillé
          </h3>
          <p className="text-sm text-slate-200 leading-relaxed">
            Termine d’abord la salle « {prevSalle.nomSalle} » du chapitre précédent (« {prevChapter.titre} »)
            en réussissant tous ses défis validés pour débloquer ce chapitre.
          </p>
          <button
            type="button"
            onClick={() => navigate(`/student/courses/${course.idCours}/chapters/${prevChapter.idChapitre}`)}
            className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all cursor-pointer"
          >
            <ArrowLeft className="w-4 h-4" />
            <span>Ouvrir le chapitre précédent</span>
          </button>
        </div>
      ) : salle ? (
        salle.statut === 'COMPLETED' ? (
          <div className="p-6 rounded-3xl border border-emerald-400/40 bg-emerald-400/10 space-y-3">
            <h3 className="flex items-center gap-2 text-base font-black text-emerald-200">
              <CheckCircle2 className="w-5 h-5" /> Salle terminée : {salle.nomSalle}
            </h3>
            <p className="text-sm text-slate-200 leading-relaxed">
              Bravo, tu as réussi tous les défis validés de cette salle{nextChapter ? ' : le chapitre suivant est débloqué.' : ' : tu as terminé ce cours, félicitations !'}
            </p>
            {nextChapter && (
              <button
                type="button"
                onClick={() => navigate(`/student/courses/${course.idCours}/chapters/${nextChapter.idChapitre}`)}
                className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] hover:brightness-110 transition-all cursor-pointer"
              >
                <span>Chapitre suivant : {nextChapter.titre}</span>
                <ChevronRight className="w-4 h-4" />
              </button>
            )}
          </div>
        ) : salle.statut === 'LOCKED' ? (
          <div className="p-6 rounded-3xl border border-white/10 bg-white/5 space-y-2">
            <h3 className="flex items-center gap-2 text-sm font-black text-slate-300">
              <Lock className="w-4 h-4" /> Salle verrouillée : {salle.nomSalle}
            </h3>
            <p className="text-xs text-slate-400">Termine la salle du chapitre précédent pour entrer ici.</p>
          </div>
        ) : (
          <div className="p-6 rounded-3xl border border-cyan-400/40 bg-cyan-400/10 space-y-3">
            <h3 className="flex items-center gap-2 text-base font-black text-cyan-200">
              <Gamepad2 className="w-5 h-5" /> Salle de jeu : {salle.nomSalle}
            </h3>
            <p className="text-sm text-slate-200 leading-relaxed">
              À la fin de ce chapitre, entre dans la salle et réussis **tous ses défis validés** pour débloquer la suite du parcours.
            </p>
            <button
              type="button"
              onClick={() => navigate(`/student/game/rooms/${salle.idSalle}`)}
              className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all cursor-pointer"
            >
              <Gamepad2 className="w-4 h-4" />
              <span>Entrer dans la salle et passer les défis</span>
            </button>
          </div>
        )
      ) : null}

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
      {!lockedByPrevSalle && (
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
      )}

      {/* Parcours du chapitre : progression + évaluation + accès direct Escape Game */}
      {chapterPathInfo && (
        <div className="p-6 rounded-3xl ql-card-cyan space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 className="text-sm font-black text-white">
                Progression du chapitre ({chapterPathInfo.pourcentageProgression ?? 0}%)
              </h3>
              <p className="text-xs text-slate-300 mt-0.5">
                Leçons terminées : {chapterPathInfo.leconsTerminees}/{chapterPathInfo.totalLecons}
                {chapterPathInfo.evaluation?.disponible && (
                  <> • Évaluation : {chapterPathInfo.evaluation.validee ? 'Validée' : 'À passer'}</>
                )}
              </p>
            </div>

            {chapterPathInfo.escapeGame?.disponible && (
              <button
                type="button"
                onClick={handleEnterEscapeGame}
                className={`inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer ${
                  chapterPathInfo.escapeGame.debloque
                    ? 'bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] text-[#060918] hover:brightness-110'
                    : 'bg-white/10 text-slate-300 border border-white/15'
                }`}
              >
                {chapterPathInfo.escapeGame.debloque ? <Gamepad2 className="w-4 h-4" /> : <Lock className="w-4 h-4" />}
                <span>
                  {chapterPathInfo.escapeGame.termine
                    ? 'Revoir l’Escape Game'
                    : chapterPathInfo.escapeGame.debloque
                      ? 'Accéder à l’Escape Game du chapitre'
                      : 'Escape Game verrouillé'}
                </span>
              </button>
            )}
          </div>

          {escapeError && (
            <p role="alert" className="p-3 rounded-xl bg-amber-500/15 border border-amber-400/30 text-xs text-amber-200">
              {escapeError}
            </p>
          )}
        </div>
      )}

      {/* Évaluation du chapitre (avant Escape Game) */}
      {evaluationData && (
        <div className="p-6 rounded-3xl ql-card space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 className="text-base font-black text-white">{evaluationData.titreEvaluation}</h3>
              {evaluationData.descriptionEvaluation && (
                <p className="text-xs text-slate-400 mt-0.5">{evaluationData.descriptionEvaluation}</p>
              )}
            </div>
            <Badge variant={chapterPathInfo?.evaluation?.validee ? 'success' : 'cyan'} size="sm">
              Seuil requis : {evaluationData.scoreMinimum} / 10
            </Badge>
          </div>

          <div className="space-y-4">
            {(evaluationData.questions || []).map((q: any, idx: number) => {
              const ans = evalAnswers[String(q.id)] || {}
              return (
                <div key={q.id} className="p-4 rounded-2xl bg-white/5 border border-white/10 space-y-2.5">
                  <div className="text-xs font-bold text-[#22D3EE]">
                    Question {idx + 1} • {q.type}
                  </div>
                  <p className="text-sm font-semibold text-white">{q.enonce}</p>

                  {q.type === 'QCM' && Array.isArray(q.options) && (
                    <div className="space-y-1.5">
                      {q.options.map((opt: any) => (
                        <button
                          key={opt.id}
                          type="button"
                          onClick={() =>
                            setEvalAnswers((prev) => ({ ...prev, [String(q.id)]: { optionId: opt.id } }))
                          }
                          className={`w-full text-left p-2.5 rounded-xl border text-xs cursor-pointer ${
                            ans.optionId === opt.id
                              ? 'bg-[#22D3EE]/20 border-[#22D3EE] text-white'
                              : 'bg-black/20 border-white/10 text-slate-300'
                          }`}
                        >
                          {opt.texte}
                        </button>
                      ))}
                    </div>
                  )}

                  {q.type === 'VRAI_FAUX' && (
                    <div className="grid grid-cols-2 gap-2">
                      {(['vrai', 'faux'] as const).map((v) => (
                        <button
                          key={v}
                          type="button"
                          onClick={() =>
                            setEvalAnswers((prev) => ({ ...prev, [String(q.id)]: { valeur: v } }))
                          }
                          className={`p-2.5 rounded-xl border text-xs font-bold cursor-pointer ${
                            ans.valeur === v
                              ? 'bg-[#22D3EE]/20 border-[#22D3EE] text-white'
                              : 'bg-black/20 border-white/10 text-slate-300'
                          }`}
                        >
                          {v === 'vrai' ? 'Vrai' : 'Faux'}
                        </button>
                      ))}
                    </div>
                  )}

                  {q.type === 'TEXTE' && (
                    <textarea
                      rows={3}
                      value={ans.texte || ''}
                      onChange={(e) =>
                        setEvalAnswers((prev) => ({ ...prev, [String(q.id)]: { texte: e.target.value } }))
                      }
                      placeholder="Votre réponse..."
                      className="w-full rounded-xl border border-white/15 bg-black/30 p-3 text-xs text-white"
                    />
                  )}
                </div>
              )
            })}
          </div>

          <div className="flex flex-wrap items-center justify-between gap-3">
            {evalResult ? (
              <div className="text-xs font-bold text-slate-200">
                Dernier score :{' '}
                <span className={evalResult.estReussi ? 'text-emerald-400' : 'text-amber-300'}>
                  {evalResult.scoreObtenu} / 10 ({evalResult.estReussi ? 'Validé' : 'Insuffisant'})
                </span>
              </div>
            ) : (
              <span />
            )}
            <button
              type="button"
              disabled={evalSubmitting}
              onClick={handleSubmitEvaluation}
              className="px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] text-[#060918] text-xs font-extrabold cursor-pointer disabled:opacity-50"
            >
              {evalSubmitting ? 'Correction...' : 'Soumettre l’évaluation du chapitre'}
            </button>
          </div>
        </div>
      )}

      {/* Ressources */}
      {chapter.ressourcesAssociees.length > 0 && (
        <div className="p-6 rounded-3xl ql-card space-y-3">
          <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
            <FileText className="w-4 h-4 text-[#22D3EE]" /> Documents & Ressources (
            {chapter.ressourcesAssociees.length})
          </h3>
          {resourceError && (
            <p role="alert" className="p-3 rounded-xl bg-red-500/10 border border-red-400/30 text-xs font-semibold text-red-300">
              {resourceError}
            </p>
          )}
          {(() => {
            const openPdf = chapter.ressourcesAssociees.find((r) => r.idRessource === openPdfId && isPdfResource(r))
            return openPdf ? (
              <PdfResourceViewer
                key={openPdf.idRessource}
                ressource={openPdf}
                onClose={() => setOpenPdfId(null)}
              />
            ) : null
          })()}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {chapter.ressourcesAssociees.map((res) => (
              <div
                key={res.idRessource}
                className="p-3.5 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-3 text-xs"
              >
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
                  <div className="flex items-center gap-2 shrink-0">
                    {isPdfResource(res) && (
                      <button
                        type="button"
                        onClick={() => setOpenPdfId((current) => (current === res.idRessource ? null : res.idRessource))}
                        className="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] text-[#060918] text-[11px] font-extrabold hover:opacity-90 transition-opacity cursor-pointer"
                        title="Lire le PDF dans le chapitre"
                      >
                        <BookOpen className="w-3.5 h-3.5" />
                        <span>{openPdfId === res.idRessource ? 'Fermer' : 'Lire'}</span>
                      </button>
                    )}
                    <button
                      type="button"
                      onClick={() => void handleDownloadResource(res)}
                      disabled={downloadingId === res.idRessource}
                      className="p-2 rounded-xl bg-white/10 text-slate-200 hover:text-[#22D3EE] disabled:opacity-50 cursor-pointer"
                      title={res.telechargeable ? 'Télécharger' : 'Télécharger le fichier'}
                    >
                      {downloadingId === res.idRessource ? (
                        <Loader2 className="w-4 h-4 animate-spin" />
                      ) : res.telechargeable ? (
                        <Download className="w-4 h-4" />
                      ) : (
                        <ExternalLink className="w-4 h-4" />
                      )}
                    </button>
                  </div>
                )}
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  )
}
