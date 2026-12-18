import React, { useState } from 'react'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import {
  Plus,
  Trash2,
  Eye,
  Edit3,
  CheckCircle2,
  AlertCircle,
  ShieldCheck,
} from 'lucide-react'
import type { ChallengeQuestion, QuestionType } from '../types/challenges.types'
import {
  sanitizeQuestionsForStudentPreview,
  validateQuestionRule,
} from '../utils/challengeRules'

interface QCMEditorProps {
  defiId: number
  questions: ChallengeQuestion[]
  onChange: (questions: ChallengeQuestion[]) => void
}

export const QCMEditor: React.FC<QCMEditorProps> = ({ defiId, questions, onChange }) => {
  const [previewMode, setPreviewMode] = useState(false)
  const [validationErrors, setValidationErrors] = useState<Record<number, string[]>>({})

  const handleAddQuestion = () => {
    const tempId = -Date.now()
    const newQ: ChallengeQuestion = {
      idQuestion: tempId,
      idDefi: defiId,
      enonceQuestionDefi: '',
      typeQuestionDefi: 'QCM_UNIQUE',
      baremeQuestionDefi: 2,
      ordreQuestionDefi: questions.length + 1,
      explicationPedagogique: '',
      options: [
        { idOption: tempId - 1, idQuestion: tempId, texteOptionReponse: '', estCorrecteOptionReponse: true },
        { idOption: tempId - 2, idQuestion: tempId, texteOptionReponse: '', estCorrecteOptionReponse: false },
      ],
    }
    onChange([...questions, newQ])
  }

  const handleDeleteQuestion = (index: number) => {
    const updated = questions
      .filter((_, idx) => idx !== index)
      .map((q, idx) => ({ ...q, ordreQuestionDefi: idx + 1 }))
    onChange(updated)
  }

  const updateQuestion = (index: number, patch: Partial<ChallengeQuestion>) => {
    const updated = questions.map((q, idx) => (idx === index ? { ...q, ...patch } : q))
    const errs = validateQuestionRule(updated[index])
    setValidationErrors((prev) => ({ ...prev, [index]: errs }))
    onChange(updated)
  }

  const handleAddOption = (qIndex: number) => {
    const target = questions[qIndex]
    const newOpt = {
      idOption: -Date.now() - Math.floor(Math.random() * 1000),
      idQuestion: target.idQuestion,
      texteOptionReponse: '',
      estCorrecteOptionReponse: false,
    }
    updateQuestion(qIndex, { options: [...target.options, newOpt] })
  }

  const handleRemoveOption = (qIndex: number, optIndex: number) => {
    const target = questions[qIndex]
    updateQuestion(qIndex, {
      options: target.options.filter((_, idx) => idx !== optIndex),
    })
  }

  const handleToggleCorrect = (qIndex: number, optIndex: number) => {
    const target = questions[qIndex]
    const isSingle = target.typeQuestionDefi === 'QCM_UNIQUE'
    const updatedOptions = target.options.map((opt, idx) => {
      if (isSingle) {
        return { ...opt, estCorrecteOptionReponse: idx === optIndex }
      }
      return idx === optIndex
        ? { ...opt, estCorrecteOptionReponse: !opt.estCorrecteOptionReponse }
        : opt
    })
    updateQuestion(qIndex, { options: updatedOptions })
  }

  const studentSafeQuestions = sanitizeQuestionsForStudentPreview(questions)

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-200 dark:border-white/10">
        <div>
          <h3 className="text-sm font-bold text-gray-900 dark:text-white">
            Éditeur de Questions ({questions.length})
          </h3>
          <p className="text-xs text-gray-500">
            Configurez les questions, propositions, bonnes réponses et explications pédagogiques.
          </p>
        </div>

        <div className="flex items-center gap-2">
          <Button
            type="button"
            variant={previewMode ? 'primary' : 'outline'}
            size="sm"
            onClick={() => setPreviewMode(!previewMode)}
            leftIcon={previewMode ? <Edit3 className="w-3.5 h-3.5" /> : <Eye className="w-3.5 h-3.5" />}
          >
            {previewMode ? 'Retour à l’éditeur' : 'Aperçu étudiant'}
          </Button>
          {!previewMode && (
            <Button
              type="button"
              variant="primary"
              size="sm"
              onClick={handleAddQuestion}
              leftIcon={<Plus className="w-3.5 h-3.5" />}
            >
              Ajouter une question
            </Button>
          )}
        </div>
      </div>

      {previewMode ? (
        <div className="space-y-4">
          <div className="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center gap-2 text-xs text-emerald-600 dark:text-emerald-400 font-medium">
            <ShieldCheck className="w-4 h-4 shrink-0" />
            <span>
              Mode Aperçu Étudiant sécurisé : les bonnes réponses et explications post-correction sont strictement masquées.
            </span>
          </div>

          {studentSafeQuestions.length === 0 ? (
            <p className="text-xs text-gray-400 italic py-6 text-center">
              Aucune question configurée pour ce défi.
            </p>
          ) : (
            studentSafeQuestions.map((q) => (
              <div
                key={q.idQuestion}
                className="p-5 rounded-2xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 space-y-3"
              >
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold text-indigo-500">
                    Question {q.ordreQuestionDefi}
                  </span>
                  <Badge variant="default" size="sm">
                    {q.baremeQuestionDefi} pts
                  </Badge>
                </div>
                <p className="text-sm font-semibold text-gray-900 dark:text-white">
                  {q.enonceQuestionDefi || 'Énoncé non renseigné'}
                </p>

                {q.typeQuestionDefi === 'TEXTE' ? (
                  <textarea
                    disabled
                    placeholder="Zone de saisie de l'étudiant..."
                    className="w-full rounded-xl border border-gray-300 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] p-3 text-xs text-gray-400"
                    rows={2}
                  />
                ) : (
                  <div className="space-y-2">
                    {q.options.map((opt) => (
                      <label
                        key={opt.idOption}
                        className="flex items-center gap-3 p-3 rounded-xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-200 dark:border-white/10 text-xs text-gray-700 dark:text-gray-200"
                      >
                        <input
                          type={q.typeQuestionDefi === 'QCM_UNIQUE' ? 'radio' : 'checkbox'}
                          name={`preview-q-${q.idQuestion}`}
                          disabled
                        />
                        <span>{opt.texteOptionReponse || 'Proposition vide'}</span>
                      </label>
                    ))}
                  </div>
                )}
              </div>
            ))
          )}
        </div>
      ) : (
        <div className="space-y-4">
          {questions.length === 0 && (
            <div className="p-8 text-center rounded-2xl border border-dashed border-gray-300 dark:border-white/15 text-gray-400 text-xs">
              Aucune question pour le moment. Cliquez sur « Ajouter une question » pour commencer.
            </div>
          )}

          {questions.map((q, qIdx) => {
            const errs = validationErrors[qIdx] || []
            return (
              <div
                key={q.idQuestion}
                className="p-5 rounded-2xl bg-gray-50/70 dark:bg-white/5 border border-gray-200 dark:border-white/10 space-y-4"
              >
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <span className="px-2.5 py-1 rounded-lg bg-indigo-500/15 text-indigo-500 text-xs font-bold">
                      Q{q.ordreQuestionDefi}
                    </span>
                    <select
                      value={q.typeQuestionDefi}
                      onChange={(e) =>
                        updateQuestion(qIdx, { typeQuestionDefi: e.target.value as QuestionType })
                      }
                      className="rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] px-2.5 py-1 text-xs font-medium"
                    >
                      <option value="QCM_UNIQUE">QCM — Choix unique</option>
                      <option value="QCM_MULTIPLE">QCM — Choix multiples</option>
                      <option value="TEXTE">Réponse courte</option>
                    </select>
                  </div>

                  <div className="flex items-center gap-2">
                    <label className="text-xs text-gray-500 flex items-center gap-1.5">
                      Score :
                      <input
                        type="number"
                        min={0.5}
                        step={0.5}
                        value={q.baremeQuestionDefi}
                        onChange={(e) =>
                          updateQuestion(qIdx, { baremeQuestionDefi: Number(e.target.value) })
                        }
                        className="w-16 rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] px-2 py-1 text-xs font-bold text-center"
                      />
                    </label>
                    <Button
                      type="button"
                      variant="ghost"
                      size="sm"
                      onClick={() => handleDeleteQuestion(qIdx)}
                      leftIcon={<Trash2 className="w-3.5 h-3.5 text-rose-500" />}
                    >
                      Supprimer
                    </Button>
                  </div>
                </div>

                <div>
                  <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                    Énoncé de la question
                  </label>
                  <textarea
                    value={q.enonceQuestionDefi}
                    onChange={(e) => updateQuestion(qIdx, { enonceQuestionDefi: e.target.value })}
                    placeholder="Saisissez l'énoncé pédagogique..."
                    rows={2}
                    className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] p-3 text-xs"
                  />
                </div>

                {q.typeQuestionDefi !== 'TEXTE' && (
                  <div className="space-y-2">
                    <div className="flex items-center justify-between">
                      <span className="text-xs font-semibold text-gray-600 dark:text-gray-300">
                        Propositions ({q.options.length}) — Cochez la/les bonne(s) réponse(s)
                      </span>
                      <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() => handleAddOption(qIdx)}
                        leftIcon={<Plus className="w-3 h-3" />}
                      >
                        Proposition
                      </Button>
                    </div>

                    {q.options.map((opt, optIdx) => (
                      <div key={opt.idOption} className="flex items-center gap-2">
                        <button
                          type="button"
                          onClick={() => handleToggleCorrect(qIdx, optIdx)}
                          title="Définir comme bonne réponse"
                          className={`p-2 rounded-lg border transition-colors ${
                            opt.estCorrecteOptionReponse
                              ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-500'
                              : 'bg-white dark:bg-[var(--ql-surface-2)] border-gray-200 dark:border-white/10 text-gray-400'
                          }`}
                        >
                          <CheckCircle2 className="w-4 h-4" />
                        </button>
                        <input
                          type="text"
                          value={opt.texteOptionReponse}
                          onChange={(e) => {
                            const updatedOptions = q.options.map((o, i) =>
                              i === optIdx ? { ...o, texteOptionReponse: e.target.value } : o
                            )
                            updateQuestion(qIdx, { options: updatedOptions })
                          }}
                          placeholder={`Proposition #${optIdx + 1}`}
                          className="flex-1 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs"
                        />
                        {q.options.length > 2 && (
                          <button
                            type="button"
                            onClick={() => handleRemoveOption(qIdx, optIdx)}
                            className="p-2 text-gray-400 hover:text-rose-500"
                          >
                            <Trash2 className="w-4 h-4" />
                          </button>
                        )}
                      </div>
                    ))}
                  </div>
                )}

                <div>
                  <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                    Explication pédagogique (affichée uniquement après correction)
                  </label>
                  <input
                    type="text"
                    value={q.explicationPedagogique || ''}
                    onChange={(e) =>
                      updateQuestion(qIdx, { explicationPedagogique: e.target.value })
                    }
                    placeholder="Ex: htmlspecialchars() neutralise les balises <script>..."
                    className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs"
                  />
                </div>

                {errs.length > 0 && (
                  <div className="p-2.5 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-500 space-y-0.5">
                    {errs.map((err, i) => (
                      <div key={i} className="flex items-center gap-1.5">
                        <AlertCircle className="w-3.5 h-3.5 shrink-0" />
                        <span>{err}</span>
                      </div>
                    ))}
                  </div>
                )}
              </div>
            )
          })}
        </div>
      )}
    </div>
  )
}
