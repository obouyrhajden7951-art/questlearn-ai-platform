import React, { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import {
  ArrowLeft,
  Award,
  ClipboardList,
  Play,
  CheckCircle2,
  Clock,
  BookOpen,
  Gamepad2,
  Lock,
  Target,
  Layers,
  ChevronRight,
  Bot,
  KeyRound,
} from 'lucide-react'
import { studentLearningService } from '../services/StudentLearningService'
import { studentPositioningApi } from '../../positioning/services/studentPositioningApi'
import { studentGameService } from '../../game/services/StudentGameService'
import type { CourseGateStatus } from '../../positioning/types/studentPositioning.types'
import type { StudentCourse } from '../types/learning.types'

const NIVEAU_LABELS: Record<string, string> = {
  DEBUTANT: 'Débutant',
  INTERMEDIAIRE: 'Intermédiaire',
  AVANCE: 'Avancé',
}

export const StudentCourseDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const [course, setCourse] = useState<StudentCourse | null>(null)
  const [loading, setLoading] = useState(true)
  const [gate, setGate] = useState<CourseGateStatus | null>(null)
  const [salleByChapitre, setSalleByChapitre] = useState<Record<number, { statut: string; nomSalle: string }>>({})
  const [salleHint, setSalleHint] = useState<string | null>(null)
  const [accessCodeInput, setAccessCodeInput] = useState('')
  const [accessCodeLoading, setAccessCodeLoading] = useState(false)
  const [accessCodeError, setAccessCodeError] = useState<string | null>(null)
  const [accessCodeSuccess, setAccessCodeSuccess] = useState<string | null>(null)

  const reloadCourse = async () => {
    if (!id) return
    setLoading(true)
    const data = await studentLearningService.getCourseById(Number(id))
    setCourse(data)
    setLoading(false)
  }

  useEffect(() => {
    void reloadCourse()
  }, [id])

  const handleUnlockWithCode = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!course || !accessCodeInput.trim() || accessCodeLoading) return
    setAccessCodeLoading(true)
    setAccessCodeError(null)
    setAccessCodeSuccess(null)
    try {
      const res = await studentLearningService.submitAccessCode(course.idCours, accessCodeInput.trim())
      setAccessCodeSuccess(res.message)
      setAccessCodeInput('')
      await reloadCourse()
    } catch (err: any) {
      const msg = err?.response?.data?.message || err?.message || 'Code d’accès invalide.'
      setAccessCodeError(msg)
    } finally {
      setAccessCodeLoading(false)
    }
  }

  // Verrou « test de positionnement avant le cours » (fail-open si indisponible).
  useEffect(() => {
    let cancelled = false
    studentPositioningApi
      .getCourseGate()
      .then((status) => { if (!cancelled) setGate(status) })
      .catch(() => { if (!cancelled) setGate(null) })
    return () => { cancelled = true }
  }, [])

  const locked = Boolean(gate?.requis && !gate.dejaPasse)

  // Statut de la salle de jeu de chaque chapitre (conditions de passage).
  useEffect(() => {
    let cancelled = false
    studentGameService
      .getGameWorld()
      .then((world) => {
        if (cancelled) return
        const map: Record<number, { statut: string; nomSalle: string }> = {}
        for (const room of world.salles ?? []) {
          const chapitreId = room.chapitreAssocie?.idChapitre
          if (chapitreId) map[chapitreId] = { statut: room.statut, nomSalle: room.nomSalle }
        }
        setSalleByChapitre(map)
      })
      .catch(() => { /* pas de chip salle si l'univers de jeu est indisponible */ })
    return () => { cancelled = true }
  }, [])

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
    if (locked) {
      navigate('/student/positioning')
      return
    }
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
              {gate?.dejaPasse && gate.niveau && (
                <Badge variant="success" size="sm">
                  <Award className="w-3.5 h-3.5 mr-1 inline" />
                  Ton niveau estimé : {NIVEAU_LABELS[gate.niveau] ?? gate.niveau}
                </Badge>
              )}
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

          <button
            type="button"
            onClick={handleStartOrContinue}
            className="inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all shadow-lg shrink-0 w-full lg:w-auto cursor-pointer"
          >
            {locked ? (
              <ClipboardList className="w-4 h-4" />
            ) : (
              <Play className="w-4 h-4 fill-current" />
            )}
            <span>
              {locked
                ? 'Passer le test pour commencer'
                : course.progressionPourcentage > 0 ? 'Continuer le cours' : 'Commencer le cours'}
            </span>
          </button>
        </div>
      </div>

      {/* Verrou catalogue (hors groupe ou code d'accès requis) */}
      {course.verrouille && (
        <div className="p-6 rounded-3xl border border-amber-400/40 bg-amber-400/10 space-y-4">
          <div className="flex items-start gap-3">
            {course.estDansGroupe && course.codeRequis ? (
              <KeyRound className="w-6 h-6 text-amber-300 shrink-0 mt-0.5" />
            ) : (
              <Lock className="w-6 h-6 text-amber-300 shrink-0 mt-0.5" />
            )}
            <div className="space-y-1">
              <h3 className="text-base font-black text-amber-200">
                {course.estDansGroupe && course.codeRequis
                  ? 'Code d’accès requis pour débloquer ce cours'
                  : 'Cours réservé aux groupes autorisés'}
              </h3>
              <p className="text-xs sm:text-sm text-slate-200">
                {course.motifVerrouillage || 'Vous ne pouvez consulter que la présentation de ce cours pour le moment.'}
              </p>
            </div>
          </div>

          {course.estDansGroupe && course.codeRequis && !course.codeValide && (
            <form onSubmit={(e) => void handleUnlockWithCode(e)} className="flex flex-col sm:flex-row gap-3 pt-1">
              <input
                type="text"
                value={accessCodeInput}
                onChange={(e) => setAccessCodeInput(e.target.value)}
                placeholder="Saisis ton code d’accès (ex: QL-XXXX-XXXX)"
                className="flex-1 rounded-xl border border-white/20 bg-[#070C1F] px-4 py-2.5 text-sm text-white placeholder:text-slate-500 outline-none focus:border-[#22D3EE]"
              />
              <button
                type="submit"
                disabled={accessCodeLoading || !accessCodeInput.trim()}
                className="px-5 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] disabled:opacity-50 cursor-pointer"
              >
                {accessCodeLoading ? 'Vérification...' : 'Débloquer le cours'}
              </button>
            </form>
          )}

          {accessCodeError && <p role="alert" className="text-xs font-bold text-rose-300">{accessCodeError}</p>}
          {accessCodeSuccess && <p role="status" className="text-xs font-bold text-emerald-300">{accessCodeSuccess}</p>}
        </div>
      )}

      {/* Verrou test de positionnement : le cours s'ouvre après le test */}
      {!course.verrouille && locked && (
        <div className="p-6 rounded-3xl border border-amber-400/40 bg-amber-400/10 space-y-3">
          <h3 className="flex items-center gap-2 text-base font-black text-amber-200">
            <ClipboardList className="w-5 h-5" />
            Test de positionnement requis avant de commencer
          </h3>
          <p className="text-sm text-slate-200 leading-relaxed">
            Avant d’ouvrir les chapitres de « {course.titre} », passe le test de positionnement
            {gate?.titreTest ? ` « ${gate.titreTest} »` : ''} : il détermine ton niveau estimé
            (débutant, intermédiaire ou avancé) et débloque l’accès au cours.
          </p>
          <button
            type="button"
            onClick={() => navigate('/student/positioning')}
            className="inline-flex items-center gap-2 px-5 py-3 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all cursor-pointer"
          >
            <ClipboardList className="w-4 h-4" />
            <span>Passer le test de positionnement</span>
          </button>
        </div>
      )}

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

      {/* Chapitres (masqués tant que verrouillé ou test de positionnement non passé) */}
      {!course.verrouille && !locked ? (
      <div className="space-y-4">
        <h2 className="text-base font-black text-white flex items-center gap-2">
          <BookOpen className="w-5 h-5 text-[#22D3EE]" />
          <span>Chapitres du cours ({course.chapitres.length})</span>
        </h2>

        {salleHint && (
          <p role="alert" className="p-3.5 rounded-xl bg-amber-400/10 border border-amber-400/35 text-xs font-semibold text-amber-200 flex items-center gap-2">
            <Lock className="w-4 h-4 shrink-0" />
            <span>{salleHint}</span>
          </p>
        )}

        {course.chapitres.length === 0 ? (
          <div className="p-8 rounded-2xl ql-card text-center text-xs text-slate-400">
            Les chapitres de ce cours seront bientôt publiés.
          </div>
        ) : (
          <div className="space-y-3">
            {course.chapitres.map((ch, idx) => {
              const prevChapter = idx > 0 ? course.chapitres[idx - 1] : null
              const prevSalle = prevChapter ? salleByChapitre[prevChapter.idChapitre] : undefined
              const lockedBySalle = Boolean(prevSalle && prevSalle.statut !== 'COMPLETED')
              return (
              <div
                key={ch.idChapitre}
                onClick={() => {
                  if (lockedBySalle && prevSalle) {
                    setSalleHint(`Termine d’abord la salle « ${prevSalle.nomSalle} » du chapitre précédent pour débloquer « ${ch.titre} ».`)
                    return
                  }
                  setSalleHint(null)
                  navigate(`/student/courses/${course.idCours}/chapters/${ch.idChapitre}`)
                }}
                className={`p-5 rounded-3xl ql-card hover:border-[#22D3EE]/40 transition-all flex flex-col md:flex-row md:items-center justify-between gap-4 ${lockedBySalle ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'}`}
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
                      {salleByChapitre[ch.idChapitre] && (
                        <span className={`inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold border ${
                          salleByChapitre[ch.idChapitre].statut === 'COMPLETED'
                            ? 'bg-emerald-500/15 text-emerald-300 border-emerald-400/40'
                            : salleByChapitre[ch.idChapitre].statut === 'LOCKED'
                              ? 'bg-white/5 text-slate-400 border-white/10'
                              : 'bg-cyan-500/15 text-cyan-300 border-cyan-400/40'
                        }`}>
                          {salleByChapitre[ch.idChapitre].statut === 'COMPLETED' ? (
                            <CheckCircle2 className="w-3 h-3" />
                          ) : salleByChapitre[ch.idChapitre].statut === 'LOCKED' ? (
                            <Lock className="w-3 h-3" />
                          ) : (
                            <Gamepad2 className="w-3 h-3" />
                          )}
                          Salle : {salleByChapitre[ch.idChapitre].statut === 'COMPLETED' ? 'terminée' : salleByChapitre[ch.idChapitre].statut === 'LOCKED' ? 'verrouillée' : 'débloquée'}
                        </span>
                      )}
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
                  {lockedBySalle ? (
                    <span className="inline-flex items-center gap-1 text-xs font-bold text-slate-400">
                      <Lock className="w-4 h-4" /> Verrouillé
                    </span>
                  ) : (
                    <span className="inline-flex items-center gap-1 text-xs font-bold text-[#22D3EE]">
                      Ouvrir <ChevronRight className="w-4 h-4" />
                    </span>
                  )}
                </div>
              </div>
              )
            })}
          </div>
        )}
      </div>
      ) : (
        <div className="p-8 rounded-2xl ql-card text-center text-xs text-slate-400 space-y-3">
          <p>Les chapitres de ce cours seront débloqués dès que ton test de positionnement sera terminé.</p>
          <button
            type="button"
            onClick={() => navigate('/student/positioning')}
            className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] cursor-pointer"
          >
            <ClipboardList className="w-3.5 h-3.5" />
            <span>Passer le test maintenant</span>
          </button>
        </div>
      )}
    </div>
  )
}
