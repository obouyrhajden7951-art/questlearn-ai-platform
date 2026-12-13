import React, { useEffect, useState } from 'react'
import { useLocation, useNavigate, useSearchParams } from 'react-router-dom'
import { isMockEnabled } from '@/services/api'
import {
  Swords,
  Lightbulb,
  CheckCircle2,
  AlertTriangle,
  Play,
  ArrowLeft,
  Send,
  ShieldAlert,
} from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { StarRating } from '@/components/gamification/StarRating'
import { MatchGame } from '@/modules/student/challenges/components/MatchGame'
import { Alert } from '@/components/ui/Alert'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import { studentChallengeService } from '@/modules/student/challenges/services/StudentChallengeService'
import type {
  StudentChallenge,
  StudentAttempt,
  StudentHintsState,
} from '@/modules/student/challenges/types/student-challenge.types'

export const StudentChallengesView: React.FC = () => {
  const navigate = useNavigate()
  const location = useLocation()
  const [searchParams] = useSearchParams()
  const [challenge, setChallenge] = useState<StudentChallenge | null>(null)
  const [attempt, setAttempt] = useState<StudentAttempt | null>(null)
  const [hintsState, setHintsState] = useState<StudentHintsState | null>(null)
  const [selectedAnswers, setSelectedAnswers] = useState<Record<number, number[]>>({})
  const [revealedHints, setRevealedHints] = useState<Record<number, string>>({})
  const [loading, setLoading] = useState(true)
  const [submitting, setSubmitting] = useState(false)
  const [errorMsg, setErrorMsg] = useState<string | null>(null)
  const stateChallengeId = (location.state as { challengeId?: number } | null)?.challengeId
  const paramDefiId = Number(searchParams.get('defiId')) || undefined

  useEffect(() => {
    const initChallenge = async () => {
      setLoading(true)
      setErrorMsg(null)
      try {
        // Défi demandé : état de navigation (page missions) > paramètre ?defiId= > premier défi accessible.
        let defiId = stateChallengeId ?? paramDefiId
        if (!defiId) {
          const list = await studentChallengeService.listChallenges()
          defiId = list[0]?.idDefi
        }
        if (!defiId) {
          if (!isMockEnabled()) {
            setErrorMsg('Aucun défi disponible pour votre parcours pour le moment.')
            return
          }
          defiId = 1
        }
        const [ch, hState] = await Promise.all([
          studentChallengeService.getChallenge(defiId),
          studentChallengeService.getHints(defiId),
        ])
        setChallenge(ch)
        setHintsState(hState)
      } catch (err) {
        setErrorMsg(err instanceof Error ? err.message : 'Impossible de charger le défi.')
      } finally {
        setLoading(false)
      }
    }
    initChallenge()
  }, [stateChallengeId, paramDefiId])

  const handleStart = async () => {
    if (!challenge) return
    setErrorMsg(null)
    try {
      const att = await studentChallengeService.startAttempt(challenge.idDefi)
      setAttempt(att)
    } catch (err) {
      setErrorMsg(err instanceof Error ? err.message : 'Impossible de démarrer la tentative.')
    }
  }

  const handleToggleOption = (questionId: number, optionId: number, isMultiple: boolean) => {
    setSelectedAnswers((prev) => {
      const current = prev[questionId] || []
      if (!isMultiple) {
        return { ...prev, [questionId]: [optionId] }
      }
      const next = current.includes(optionId)
        ? current.filter((id) => id !== optionId)
        : [...current, optionId]
      return { ...prev, [questionId]: next }
    })
  }

  const handleUseHint = async (hintId: number) => {
    if (!challenge) return
    setErrorMsg(null)
    try {
      const res = await studentChallengeService.useHint(challenge.idDefi, hintId)
      setRevealedHints((prev) => ({ ...prev, [hintId]: res.contenuIndice }))
      const refreshed = await studentChallengeService.getHints(challenge.idDefi)
      setHintsState(refreshed)
    } catch (err) {
      setErrorMsg(err instanceof Error ? err.message : 'Impossible de consulter cet indice.')
    }
  }

  const handleSubmit = async () => {
    if (!challenge || !attempt) return
    setSubmitting(true)
    setErrorMsg(null)
    try {
      const payload = challenge.questions.map((q) => ({
        idQuestion: q.idQuestion,
        selectedOptionIds: selectedAnswers[q.idQuestion] || [],
      }))
      const result = await studentChallengeService.submitAttempt(attempt.idTentative, payload)
      setAttempt(result)
    } catch (err) {
      setErrorMsg(err instanceof Error ? err.message : 'Erreur lors de la soumission.')
    } finally {
      setSubmitting(false)
    }
  }

  if (loading) {
    return <StudentLoadingScreen guide="male" message="Préparation du défi pédagogique..." />
  }

  if (!challenge) {
    return (
      <div className="p-8 rounded-3xl ql-card text-center space-y-4">
        <p className="text-sm text-slate-300">{errorMsg || 'Aucun défi disponible.'}</p>
        <button
          type="button"
          onClick={() => navigate('/student/missions')}
          className="px-4 py-2 rounded-xl bg-[#22D3EE] text-[#060918] text-xs font-extrabold cursor-pointer"
        >
          Retour aux missions
        </button>
      </div>
    )
  }

  const isSubmitted = attempt?.statutTentative === 'REUSSIE' || attempt?.statutTentative === 'ECHOUEE'

  return (
    <div className="space-y-6 animate-fadeIn max-w-5xl mx-auto">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <button
          type="button"
          onClick={() => navigate('/student/missions')}
          className="inline-flex items-center gap-2 text-xs font-bold text-slate-300 hover:text-white cursor-pointer"
        >
          <ArrowLeft className="w-4 h-4 text-[#22D3EE]" />
          <span>Retour au Journal de Quêtes</span>
        </button>

        <Badge variant="cyan" size="sm">
          Score minimum : {challenge.scoreMinimum} / 10
        </Badge>
      </div>

      {/* En-tête du défi */}
      <div className="p-6 sm:p-8 rounded-[2rem] ql-card-cyan space-y-4">
        <div className="flex flex-wrap items-center gap-2">
          <Badge variant="primary" size="sm">
            <Swords className="w-3 h-3 mr-1" /> {challenge.typeDefi}
          </Badge>
          {challenge.salle && (
            <Badge variant="cyan" size="sm">
              {challenge.salle.nomSalle}
            </Badge>
          )}
        </div>

        <h1 className="text-2xl sm:text-3xl font-black text-white">{challenge.titreDefi}</h1>
        <p className="text-xs sm:text-sm text-slate-200 whitespace-pre-line leading-relaxed">
          {challenge.consigne}
        </p>

        {!attempt && (
          <button
            type="button"
            onClick={handleStart}
            className="inline-flex items-center gap-2 px-6 py-3 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all cursor-pointer"
          >
            <Play className="w-4 h-4 fill-current" />
            <span>Démarrer la tentative</span>
          </button>
        )}
      </div>

      {errorMsg && (
        <Alert
          variant="error"
          title="Information"
          className="bg-red-950/50 border-red-500/40 text-red-200"
        >
          {errorMsg}
        </Alert>
      )}

      {/* Indices gradués (règle stricte des 3 indices ordonnés) */}
      {hintsState && (
        <div className="p-5 rounded-3xl ql-card space-y-3">
          <div className="flex flex-wrap items-center justify-between gap-2">
            <h3 className="text-xs font-bold uppercase tracking-wider text-[#FBBF24] flex items-center gap-2">
              <Lightbulb className="w-4 h-4" />
              <span>
                Indices disponibles ({hintsState.indicesRestants} / {hintsState.totalIndicesDisponibles})
              </span>
            </h3>
            {hintsState.bloqueApresTroisEchecs && (
              <span className="inline-flex items-center gap-1 text-xs text-rose-400 font-bold">
                <ShieldAlert className="w-3.5 h-3.5" /> Indices bloqués après 3 échecs
              </span>
            )}
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
            {hintsState.indices.map((hint) => {
              const content = revealedHints[hint.idIndice] || (hint.estConsulte ? hint.contenuIndice : null)
              return (
                <div
                  key={hint.idIndice}
                  className="p-3.5 rounded-2xl bg-white/5 border border-white/10 space-y-2"
                >
                  <div className="flex items-center justify-between">
                    <span className="text-xs font-bold text-white">Indice #{hint.ordreIndice}</span>
                    {!content && (
                      <button
                        type="button"
                        disabled={hintsState.bloqueApresTroisEchecs}
                        onClick={() => handleUseHint(hint.idIndice)}
                        className="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#F59E0B]/20 text-[#FBBF24] border border-[#F59E0B]/40 hover:bg-[#F59E0B]/30 disabled:opacity-40 cursor-pointer"
                      >
                        Débloquer
                      </button>
                    )}
                  </div>
                  {content ? (
                    <p className="text-xs text-slate-200 leading-relaxed">{content}</p>
                  ) : (
                    <p className="text-[11px] text-slate-500">
                      À consulter dans l'ordre (1 → 2 → 3).
                    </p>
                  )}
                </div>
              )
            })}
          </div>
        </div>
      )}

      {/* Questions interactives */}
      {attempt && !isSubmitted && (
        <div className="space-y-4">
          {challenge.contenuConfiguration?.jeu === 'association' ? (
            <MatchGame
              key={challenge.idDefi}
              challenge={challenge}
              answers={selectedAnswers}
              onMatch={(idQuestion, idOption) => {
                // Une définition ne sert qu'une fois : on la retire des autres concepts.
                const text = challenge.questions.find((q) => q.idQuestion === idQuestion)?.options.find((o) => o.idOption === idOption)?.texteOptionReponse
                challenge.questions.forEach((q) => {
                  const used = q.options.find((o) => o.texteOptionReponse === text)?.idOption
                  if (q.idQuestion !== idQuestion && used && selectedAnswers[q.idQuestion]?.includes(used)) {
                    handleToggleOption(q.idQuestion, used, true)
                  }
                })
                handleToggleOption(idQuestion, idOption, false)
              }}
            />
          ) : challenge.questions.map((q) => {
            const isMultiple = q.typeQuestionDefi === 'QCM_MULTIPLE'
            const chosen = selectedAnswers[q.idQuestion] || []

            return (
              <div key={q.idQuestion} className="p-6 rounded-3xl ql-card space-y-4">
                <div className="flex items-center justify-between gap-2">
                  <span className="text-xs font-bold text-[#22D3EE] uppercase">
                    Question #{q.ordreQuestionDefi} • {isMultiple ? 'Choix multiples' : 'Choix unique'}
                  </span>
                  <span className="text-xs font-bold text-slate-400">
                    {q.baremeQuestionDefi} pts
                  </span>
                </div>

                <h3 className="text-sm sm:text-base font-bold text-white">
                  {q.enonceQuestionDefi}
                </h3>

                <div className="space-y-2">
                  {q.options.map((opt) => {
                    const selected = chosen.includes(opt.idOption)
                    return (
                      <button
                        key={opt.idOption}
                        type="button"
                        onClick={() => handleToggleOption(q.idQuestion, opt.idOption, isMultiple)}
                        className={`w-full text-left p-3.5 rounded-2xl border text-xs sm:text-sm font-medium transition-all flex items-center gap-3 cursor-pointer ${
                          selected
                            ? 'bg-[#06B6D4]/20 border-[#22D3EE] text-white'
                            : 'bg-white/5 border-white/10 text-slate-300 hover:border-white/25'
                        }`}
                      >
                        <span
                          className={`w-4 h-4 rounded-${isMultiple ? 'md' : 'full'} border flex items-center justify-center shrink-0 ${
                            selected ? 'bg-[#22D3EE] border-[#22D3EE]' : 'border-slate-500'
                          }`}
                        >
                          {selected && <span className="w-1.5 h-1.5 rounded-full bg-[#060918]" />}
                        </span>
                        <span>{opt.texteOptionReponse}</span>
                      </button>
                    )
                  })}
                </div>
              </div>
            )
          })}

          <div className="flex justify-end">
            <button
              type="button"
              disabled={submitting}
              onClick={handleSubmit}
              className="inline-flex items-center gap-2 px-6 py-3 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all disabled:opacity-50 cursor-pointer"
            >
              <Send className="w-4 h-4" />
              <span>{submitting ? 'Correction en cours...' : 'Soumettre mes réponses'}</span>
            </button>
          </div>
        </div>
      )}

      {/* Résultat après soumission */}
      {attempt && isSubmitted && (
        <div
          className={`p-6 sm:p-8 rounded-3xl border space-y-4 ${
            attempt.statutTentative === 'REUSSIE'
              ? 'bg-[#10B981]/10 border-[#10B981]/40'
              : 'bg-rose-950/35 border-rose-500/40'
          }`}
        >
          <div className="flex items-center gap-3">
            {attempt.statutTentative === 'REUSSIE' ? (
              <CheckCircle2 className="w-7 h-7 text-[#10B981]" />
            ) : (
              <AlertTriangle className="w-7 h-7 text-rose-400" />
            )}
            <div>
              <h3 className="text-lg font-black text-white">
                {attempt.statutTentative === 'REUSSIE'
                  ? 'Bravo ! Défi validé avec succès !'
                  : 'Score insuffisant pour cette tentative'}
              </h3>
              <p className="text-xs text-slate-300">
                Score obtenu : <strong className="text-white">{attempt.scoreTentative} / 10</strong>
              </p>
            </div>
          </div>

          <StarRating stars={attempt.etoilesObtenues ?? 0} size="lg" />

          <div className="flex flex-wrap gap-3">
            {attempt.statutTentative === 'ECHOUEE' && (
              <button
                type="button"
                onClick={handleStart}
                className="px-4 py-2 rounded-xl text-xs font-extrabold text-[#060918] bg-[#22D3EE] cursor-pointer"
              >
                Nouvelle tentative
              </button>
            )}
            <button
              type="button"
              onClick={() => navigate('/student/results')}
              className="px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/10 hover:bg-white/15 cursor-pointer"
            >
              Voir mes résultats
            </button>
          </div>
        </div>
      )}
    </div>
  )
}
