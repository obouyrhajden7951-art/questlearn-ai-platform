import React, { useCallback, useEffect, useMemo, useState } from 'react'
import { Award, ClipboardList, Loader2, Send } from 'lucide-react'
import { Alert } from '@/components/ui/Alert'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card'
import { Textarea } from '@/components/ui/Textarea'
import { studentPositioningApi } from '../services/studentPositioningApi'
import type {
  StudentPositioningResult,
  StudentPositioningTest,
} from '../types/studentPositioning.types'

/**
 * Passage du test de positionnement par l'étudiant.
 * Le test servi est celui du groupe actif de l'étudiant (backend) ;
 * la correction est calculée côté serveur, le score n'est jamais saisi ici.
 */

const NIVEAU_LABELS: Record<string, string> = {
  DEBUTANT: 'Débutant',
  INTERMEDIAIRE: 'Intermédiaire',
  AVANCE: 'Avancé',
}

const VALIDATION_LABELS: Record<string, string> = {
  EN_ATTENTE: 'Diagnostic en attente de validation',
  VALIDE: 'Diagnostic validé par un administrateur',
  REVISE: 'Diagnostic révisé par un administrateur',
}

function ResultDetail({ result, testTitre }: { result: StudentPositioningResult; testTitre?: string }) {
  return (
    <div className="space-y-4">
      <div className="rounded-2xl bg-[#6366F1]/10 border border-[#6366F1]/30 p-5 text-center space-y-2">
        <p className="text-xs font-bold uppercase tracking-wider text-gray-400">
          {testTitre ?? 'Test de positionnement'}
        </p>
        <p className="text-3xl font-extrabold text-[#0F172A] dark:text-white">
          {result.scoreResultatPositionnement}
          <span className="text-base text-gray-500"> / {result.baremeTotal}</span>
          <span className="text-base text-[#6366F1] dark:text-[#A5B4FC]"> · {result.pourcentage}%</span>
        </p>
        <div className="flex flex-wrap justify-center gap-2">
          <Badge variant="primary">
            Niveau estimé (indicatif) : {NIVEAU_LABELS[result.niveauEstime] ?? result.niveauEstime}
          </Badge>
          <Badge variant={result.statutValidation === 'VALIDE' ? 'success' : result.statutValidation === 'REVISE' ? 'warning' : 'default'}>
            {VALIDATION_LABELS[result.statutValidation] ?? result.statutValidation}
          </Badge>
          {result.datePassage && (
            <Badge variant="default">Passé le {new Date(result.datePassage).toLocaleDateString('fr-FR')}</Badge>
          )}
        </div>
        {result.commentaireAdmin && (
          <p className="text-xs text-gray-500 dark:text-gray-400">
            Commentaire de l'administrateur : {result.commentaireAdmin}
            {result.validateur ? ` — ${result.validateur.prenom} ${result.validateur.nom}` : ''}
          </p>
        )}
      </div>

      {(result.reponses ?? []).length > 0 && (
        <div className="space-y-2">
          <h3 className="text-sm font-bold text-[#0F172A] dark:text-white">Vos réponses</h3>
          {(result.reponses ?? []).map((reponse) => (
            <div
              key={reponse.idReponseTest}
              className="rounded-xl bg-white/5 border border-white/10 p-3 text-sm space-y-1"
            >
              <p className="font-semibold text-[#0F172A] dark:text-white">
                {reponse.question?.enonceQuestionTest ?? `Question #${reponse.idQuestionTest}`}
              </p>
              <p className="text-gray-500 dark:text-gray-300">
                Votre réponse : {reponse.option?.texteOptionTest ?? reponse.contenuReponseTest ?? '—'}
                {reponse.estCorrecteReponseTest === true && <Badge size="sm" variant="success" className="ml-2">Correcte</Badge>}
                {reponse.estCorrecteReponseTest === false && <Badge size="sm" variant="danger" className="ml-2">Incorrecte</Badge>}
              </p>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}

export const StudentPositioningPage: React.FC = () => {
  const [loading, setLoading] = useState(true)
  const [pageError, setPageError] = useState<string | null>(null)
  const [test, setTest] = useState<StudentPositioningTest | null>(null)
  const [existingResult, setExistingResult] = useState<StudentPositioningResult | null>(null)
  const [submittedResult, setSubmittedResult] = useState<StudentPositioningResult | null>(null)
  const [answers, setAnswers] = useState<Record<number, { optionId?: number; texte?: string }>>({})
  const [submitting, setSubmitting] = useState(false)
  const [previousResults, setPreviousResults] = useState<StudentPositioningResult[]>([])
  const [selectedPrevious, setSelectedPrevious] = useState<StudentPositioningResult | null>(null)

  const load = useCallback(async () => {
    setLoading(true)
    setPageError(null)
    try {
      const current = await studentPositioningApi.getCurrentTest()
      if (current === null) {
        setTest(null)
      } else {
        setTest(current.test)
        if (current.dejaPasse && current.dernierResultatId !== null) {
          setExistingResult(await studentPositioningApi.getMyResult(current.dernierResultatId))
        }
      }
      try {
        setPreviousResults(await studentPositioningApi.listMyResults())
      } catch {
        setPreviousResults([])
      }
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de charger le test de positionnement.')
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void load()
  }, [load])

  const questions = useMemo(() => test?.questions ?? [], [test])
  const answeredCount = useMemo(
    () =>
      questions.filter((q) => {
        const answer = answers[q.idQuestionTest]
        if (!answer) return false
        return q.typeQuestionTest === 'QCM' ? answer.optionId !== undefined : Boolean(answer.texte?.trim())
      }).length,
    [answers, questions]
  )

  const handleSubmit = async () => {
    if (test === null || submitting || answeredCount < questions.length) return
    setSubmitting(true)
    setPageError(null)
    try {
      const result = await studentPositioningApi.submitTest(
        test.idTest,
        questions.map((q) => ({
          idQuestionTest: q.idQuestionTest,
          idOptionTest: q.typeQuestionTest === 'QCM' ? answers[q.idQuestionTest]?.optionId ?? null : null,
          contenuReponseTest: q.typeQuestionTest === 'QCM' ? null : answers[q.idQuestionTest]?.texte?.trim() || null,
        }))
      )
      setSubmittedResult(result)
      setPreviousResults(await studentPositioningApi.listMyResults())
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de soumettre vos réponses.')
    } finally {
      setSubmitting(false)
    }
  }

  const displayedResult = selectedPrevious ?? submittedResult ?? existingResult

  return (
    <div className="space-y-6 animate-fadeIn">
      <div>
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#6366F1]/20 border border-[#6366F1]/40 text-[#C7D2FE] text-xs font-bold mb-2">
          <ClipboardList className="w-3.5 h-3.5 text-[#22D3EE]" />
          Positionnement
        </div>
        <h1 className="text-2xl font-extrabold tracking-tight text-white">Test de positionnement</h1>
        <p className="text-sm text-slate-400 mt-1">
          Ce test permet d'estimer votre niveau actuel. Il est corrigé automatiquement côté serveur.
        </p>
      </div>

      {pageError && (
        <Alert variant="error" title="Impossible de continuer">
          {pageError}
        </Alert>
      )}

      {loading ? (
        <p className="flex items-center gap-2 text-sm text-slate-400">
          <Loader2 className="w-4 h-4 animate-spin" /> Chargement de votre test…
        </p>
      ) : displayedResult ? (
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center gap-2">
              <Award className="w-5 h-5 text-[#22D3EE]" />
              Votre résultat
            </CardTitle>
            <CardDescription>Votre niveau estimé est indicatif, un administrateur peut le valider ou le réviser.</CardDescription>
          </CardHeader>
          <ResultDetail result={displayedResult} testTitre={test?.titreTestPositionnement} />
          {selectedPrevious && (
            <div className="mt-4">
              <Button variant="outline" size="sm" onClick={() => setSelectedPrevious(null)}>
                Revenir à mon test actuel
              </Button>
            </div>
          )}
        </Card>
      ) : test === null ? (
        <Alert variant="info" title="Aucun test disponible">
          Aucun test de positionnement publié n'est actuellement attribué à votre groupe.
          Si vous venez d'être affecté à un groupe, réessayez dans quelques instants.
        </Alert>
      ) : (
        <Card>
          <CardHeader>
            <CardTitle>{test.titreTestPositionnement}</CardTitle>
            <CardDescription>
              {test.descriptionTestPositionnement ?? 'Répondez à toutes les questions pour soumettre votre test.'}
              {' '}Durée indicative : {test.dureeMinutes} min · Barème total : {test.baremeTotal}
            </CardDescription>
          </CardHeader>

          <div className="space-y-4">
            {questions.map((question, index) => (
              <div key={question.idQuestionTest} className="rounded-2xl bg-white/5 border border-white/10 p-4 space-y-3">
                <p className="text-sm font-semibold text-white">
                  {index + 1}. {question.enonceQuestionTest}
                  <span className="ml-2 text-xs font-normal text-slate-400">({question.baremeQuestionTest} pts)</span>
                </p>
                {question.typeQuestionTest === 'QCM' ? (
                  <div className="space-y-2">
                    {(question.options ?? []).map((option) => (
                      <label
                        key={option.idOptionTest}
                        className="flex items-center gap-2.5 rounded-xl bg-white/5 border border-white/10 px-3 py-2 text-sm text-slate-200 cursor-pointer hover:border-[#6366F1]/50"
                      >
                        <input
                          type="radio"
                          name={`question-${question.idQuestionTest}`}
                          checked={answers[question.idQuestionTest]?.optionId === option.idOptionTest}
                          onChange={() =>
                            setAnswers((prev) => ({
                              ...prev,
                              [question.idQuestionTest]: { optionId: option.idOptionTest },
                            }))
                          }
                        />
                        {option.texteOptionTest}
                      </label>
                    ))}
                  </div>
                ) : (
                  <Textarea
                    rows={3}
                    value={answers[question.idQuestionTest]?.texte ?? ''}
                    onChange={(e) =>
                      setAnswers((prev) => ({
                        ...prev,
                        [question.idQuestionTest]: { texte: e.target.value },
                      }))
                    }
                    placeholder="Votre réponse…"
                    disabled={submitting}
                  />
                )}
              </div>
            ))}

            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
              <p className="text-xs text-slate-400">
                {answeredCount}/{questions.length} question(s) répondue(s)
              </p>
              <Button
                onClick={() => void handleSubmit()}
                isLoading={submitting}
                disabled={submitting || questions.length === 0 || answeredCount < questions.length}
                rightIcon={<Send className="w-4 h-4" />}
              >
                Soumettre mes réponses
              </Button>
            </div>
            {questions.length > 0 && answeredCount < questions.length && (
              <p className="text-xs text-slate-500">Répondez à toutes les questions pour pouvoir soumettre.</p>
            )}
          </div>
        </Card>
      )}

      {previousResults.length > 0 && !displayedResult && (
        <Card>
          <CardHeader>
            <CardTitle>Mes résultats précédents</CardTitle>
          </CardHeader>
          <div className="space-y-2">
            {previousResults.map((r) => (
              <button
                key={r.idResultat}
                type="button"
                onClick={() => {
                  void studentPositioningApi
                    .getMyResult(r.idResultat)
                    .then(setSelectedPrevious)
                    .catch(() => setSelectedPrevious(r))
                }}
                className="w-full flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white/5 border border-white/10 px-3 py-2 text-left text-xs text-slate-200 hover:border-[#6366F1]/50"
              >
                <span className="font-semibold">{r.test?.titreTestPositionnement ?? `Test #${r.idTest}`}</span>
                <span>
                  {r.scoreResultatPositionnement}/{r.baremeTotal} ({r.pourcentage}%) · {NIVEAU_LABELS[r.niveauEstime] ?? r.niveauEstime}
                </span>
                <Badge size="sm" variant={r.statutValidation === 'VALIDE' ? 'success' : r.statutValidation === 'REVISE' ? 'warning' : 'default'}>
                  {r.statutValidation}
                </Badge>
              </button>
            ))}
          </div>
        </Card>
      )}
    </div>
  )
}

export default StudentPositioningPage
