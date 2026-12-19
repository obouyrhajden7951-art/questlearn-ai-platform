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
  Sparkles,
} from 'lucide-react'
import { studentLearningService } from '../services/StudentLearningService'
import { ParcoursMap } from '../components/ParcoursMap'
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
  const [parcours, setParcours] = useState<any>(null)
  const [recommandations, setRecommandations] = useState<any>(null)
  const [salleHint, setSalleHint] = useState<string | null>(null)
  const [accessCodeInput, setAccessCodeInput] = useState('')
  const [accessCodeLoading, setAccessCodeLoading] = useState(false)
  const [accessCodeError, setAccessCodeError] = useState<string | null>(null)
  const [accessCodeSuccess, setAccessCodeSuccess] = useState<string | null>(null)

  const reloadCourse = async () => {
    if (!id) return
    setLoading(true)
    const courseId = Number(id)
    const [data, parcoursData] = await Promise.all([
      studentLearningService.getCourseById(courseId),
      studentLearningService.getCourseParcours(courseId).catch(() => null),
    ])
    setCourse(data)
    setParcours(parcoursData)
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

  // Recommandations adaptatives calculées par le backend (lecture seule).
  useEffect(() => {
    if (!course || course.verrouille) return
    let cancelled = false
    studentLearningService
      .getAdaptiveRecommendations(course.idCours)
      .then((data) => { if (!cancelled) setRecommandations(data) })
      .catch(() => { /* recommandations optionnelles */ })
    return () => { cancelled = true }
  }, [course?.idCours, course?.verrouille])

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
                <span className="text-[#22D3EE]">{Math.round(Number(parcours?.progressionGlobale ?? course.progressionPourcentage ?? 0))}%</span>
              </div>
              <ProgressBar value={Math.round(Number(parcours?.progressionGlobale ?? course.progressionPourcentage ?? 0))} variant="accent" size="md" />
              {parcours?.examenFinalDebloque && <p className="text-[11px] text-emerald-300 font-semibold">Examen final d?bloqu?.</p>}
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

      {/* Carte interactive du parcours (chapitres + salles + prochaine destination) */}
      {!course.verrouille && !locked && (
        <ParcoursMap
          chapitres={Array.isArray(parcours?.chapitres) ? parcours.chapitres : []}
          examenFinalDebloque={Boolean(parcours?.examenFinalDebloque)}
          onOpenChapter={(idChapitre) => navigate(`/student/courses/${course.idCours}/chapters/${idChapitre}`)}
        />
      )}

      {/* Recommandations adaptatives (lecture seule, jamais de modification des règles) */}
      {recommandations && ((recommandations.exercicesRevision?.length ?? 0) > 0 || (recommandations.defisRecommandes?.length ?? 0) > 0) && (
        <section className="p-6 rounded-3xl ql-card space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h2 className="text-base font-black text-white flex items-center gap-2">
              <Sparkles className="w-5 h-5 text-[#FBBF24]" />
              <span>Parcours adaptatif</span>
            </h2>
            <Badge variant="cyan" size="sm">
              Niveau estimé : {NIVEAU_LABELS[recommandations.niveauEstime] ?? recommandations.niveauEstime}
            </Badge>
          </div>

          {(recommandations.notionsFaibles?.length ?? 0) > 0 && (
            <div className="flex flex-wrap gap-2">
              {recommandations.notionsFaibles.slice(0, 4).map((notion: any, i: number) => (
                <span key={i} className="text-[11px] font-semibold rounded-full border border-amber-400/30 bg-amber-400/10 px-2.5 py-1 text-amber-200">
                  {notion.notion} · {notion.erreurs} erreur(s)
                </span>
              ))}
            </div>
          )}

          {(recommandations.defisRecommandes?.length ?? 0) > 0 && (
            <div className="space-y-2">
              <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300">Défis recommandés</h3>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
                {recommandations.defisRecommandes.slice(0, 4).map((defi: any) => (
                  <button
                    key={defi.idDefi}
                    type="button"
                    onClick={() => defi.idChapitre && navigate(`/student/courses/${course.idCours}/chapters/${defi.idChapitre}`)}
                    className="text-left p-3 rounded-2xl bg-white/5 border border-white/10 hover:border-[#22D3EE]/40 transition-colors cursor-pointer"
                  >
                    <div className="flex items-center justify-between gap-2">
                      <span className="text-xs font-bold text-white truncate">{defi.titreDefi}</span>
                      <Badge variant="cyan" size="sm">{defi.niveauDifficulte}</Badge>
                    </div>
                    <p className="text-[11px] text-slate-400 mt-0.5 truncate">
                      {defi.titreChapitre}{defi.notions?.length ? ` · ${defi.notions.join(', ')}` : ''}
                    </p>
                  </button>
                ))}
              </div>
            </div>
          )}

          {(recommandations.exercicesRevision?.length ?? 0) > 0 && (
            <div className="space-y-2">
              <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300">Révisions ciblées</h3>
              {recommandations.exercicesRevision.slice(0, 3).map((exercice: any) => (
                <div key={exercice.idQuestion} className="p-3 rounded-2xl bg-amber-400/5 border border-amber-400/20 text-xs space-y-0.5">
                  <p className="font-semibold text-amber-200">
                    {exercice.notion || 'Notion à revoir'} · {exercice.titreDefi}
                  </p>
                  <p className="text-slate-300 line-clamp-2">{exercice.enonce}</p>
                  {exercice.ressourceRevision && (
                    <p className="text-[11px] text-[#22D3EE]">Ressource : {exercice.ressourceRevision.titreRessource}</p>
                  )}
                </div>
              ))}
            </div>
          )}
        </section>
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
            Les chapitres de ce cours seront bient?t publi?s.
          </div>
        ) : (
          <div className="space-y-3">
            {course.chapitres.map((ch, idx) => {
              const prevChapter = idx > 0 ? course.chapitres[idx - 1] : null
              const prevSalle = prevChapter ? salleByChapitre[prevChapter.idChapitre] : undefined
              const pathRow = Array.isArray(parcours?.chapitres) ? parcours.chapitres.find((p: any) => Number(p.idChapitre) === Number(ch.idChapitre)) : null
              const lockedByServer = pathRow ? Boolean(pathRow.verrouille) : null
              const lockedBySalle = lockedByServer !== null ? lockedByServer : Boolean(prevSalle && prevSalle.statut !== 'COMPLETED')
              const motif = pathRow?.raisonVerrouillage || (lockedBySalle && prevSalle ? `Validez d'abord la salle de jeu du chapitre pr?c?dent pour d?bloquer ? ${ch.titre} ?.` : null)
              const roomStatus = pathRow?.escapeGame?.statut || (salleByChapitre[ch.idChapitre]?.statut ?? null)
              const roomScore = pathRow?.escapeGame?.scoreSalle
              const chapterStatus = pathRow?.statutProgression || (lockedBySalle ? 'VERROUILLEE' : 'DEBLOQUEE')
              const progression = Math.round(Number(pathRow?.progressionPourcentage ?? ch.progressionPourcentage ?? 0))
              const action = pathRow?.actionDisponible
              const actionText = action === 'commencer_chapitre' ? 'Commencer le chapitre'
                : action === 'continuer_chapitre' ? 'Continuer le chapitre'
                : action === 'passer_evaluation' ? "Passer l'?valuation"
                : action === 'acceder_salle_jeu' ? 'Acc?der ? la salle de jeu'
                : action === 'reprendre_salle' ? 'Reprendre la salle'
                : action === 'chapitre_suivant' ? 'Chapitre suivant d?bloqu?'
                : 'Ouvrir'
              const roomLabel = roomStatus === 'COMPLETED' ? 'valid?e' : roomStatus === 'IN_PROGRESS' ? 'en cours' : roomStatus === 'AVAILABLE' ? 'disponible' : roomStatus === 'LOCKED' ? 'verrouill?e' : null
              const roomId = pathRow?.escapeGame?.idSalle
              return (
              <div
                key={ch.idChapitre}
                onClick={() => {
                  if (lockedBySalle) {
                    setSalleHint(motif || `Ce chapitre est verrouill?.`)
                    return
                  }
                  setSalleHint(null)
                  if ((action === 'acceder_salle_jeu' || action === 'reprendre_salle') && roomId) {
                    navigate(`/student/game/rooms/${roomId}`)
                    return
                  }
                  navigate(`/student/courses/${course.idCours}/chapters/${ch.idChapitre}`)
                }}
                className={`p-5 rounded-3xl ql-card hover:border-[#22D3EE]/40 transition-all flex flex-col md:flex-row md:items-center justify-between gap-4 ${lockedBySalle ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'}`}
              >
                <div className="flex items-start gap-4">
                  <div className="w-10 h-10 rounded-xl bg-[#06B6D4]/15 border border-[#22D3EE]/30 text-[#22D3EE] font-black text-sm flex items-center justify-center shrink-0">
                    {idx + 1}
                  </div>
                  <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-2">
                      <h4 className="text-sm font-bold text-white">{ch.titre}</h4>
                      <span className={`text-[10px] font-bold px-2 py-0.5 rounded-full border ${chapterStatus === 'TERMINEE' ? 'bg-emerald-500/15 text-emerald-300 border-emerald-400/40' : chapterStatus === 'EN_COURS' ? 'bg-amber-500/15 text-amber-300 border-amber-400/40' : chapterStatus === 'DEBLOQUEE' ? 'bg-cyan-500/15 text-cyan-300 border-cyan-400/40' : 'bg-white/5 text-slate-400 border-white/10'}`}>
                        {chapterStatus === 'TERMINEE' ? 'Termin?' : chapterStatus === 'EN_COURS' ? 'En cours' : chapterStatus === 'DEBLOQUEE' ? 'Disponible' : 'Verrouill?'}
                      </span>
                    </div>
                    <p className="text-xs text-slate-400 line-clamp-1">{ch.description}</p>
                    <div className="flex flex-wrap items-center gap-3 text-[11px] text-slate-400">
                      <span className="flex items-center gap-1">
                        <Clock className="w-3 h-3" /> ~{ch.dureeEstimeeMinutes} min
                      </span>
                      <span>?</span>
                      <span>{ch.lecons.length} le?on(s)</span>
                      {roomLabel && (
                        <span className={`inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-bold border ${
                          roomStatus === 'COMPLETED'
                            ? 'bg-emerald-500/15 text-emerald-300 border-emerald-400/40'
                            : roomStatus === 'LOCKED'
                              ? 'bg-white/5 text-slate-400 border-white/10'
                              : 'bg-cyan-500/15 text-cyan-300 border-cyan-400/40'
                        }`}>
                          {roomStatus === 'COMPLETED' ? <CheckCircle2 className="w-3 h-3" /> : roomStatus === 'LOCKED' ? <Lock className="w-3 h-3" /> : <Gamepad2 className="w-3 h-3" />}
                          Salle : {roomLabel}{typeof roomScore === 'number' ? ` ? ${roomScore}/10` : ''}
                        </span>
                      )}
                    </div>
                    {lockedBySalle && motif && <p className="text-[11px] text-amber-300/90 mt-1">{motif}</p>}
                  </div>
                </div>

                <div className="flex items-center gap-4 shrink-0">
                  <div className="w-24 text-right hidden sm:block">
                    <span className="text-[11px] font-bold text-slate-300 block mb-1">
                      {progression}%
                    </span>
                    <ProgressBar
                      value={progression}
                      variant={progression === 100 ? 'success' : 'accent'}
                      size="sm"
                    />
                  </div>
                  {lockedBySalle ? (
                    <span className="inline-flex items-center gap-1 text-xs font-bold text-slate-400">
                      <Lock className="w-4 h-4" /> Verrouill?
                    </span>
                  ) : (
                    <span className="inline-flex items-center gap-1 text-xs font-bold text-[#22D3EE]">
                      {actionText} <ChevronRight className="w-4 h-4" />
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
