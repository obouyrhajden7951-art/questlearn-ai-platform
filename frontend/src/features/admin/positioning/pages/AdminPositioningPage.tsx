import React, { useCallback, useEffect, useState } from 'react'
import { ClipboardList, Loader2, Pencil, Plus, Sparkles, Trash2 } from 'lucide-react'
import { Alert } from '@/components/ui/Alert'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Textarea } from '@/components/ui/Textarea'
import { apiClient } from '@/services/api'
import { courseApi } from '../../courses/services/courseApi'
import type { CourseExtended } from '../../courses/types/courses.types'
import { positioningApi, type AiDraftQuestion, type AiDraftSource } from '../services/positioningApi'
import type {
  AdminQuestionPayload,
  AdminResultatPositionnement,
  AdminTestPositionnement,
  DiagnosticStatut,
  QuestionType,
  TestStatut,
} from '../types/positioning.types'

/**
 * Administration des tests de positionnement et validation des diagnostics.
 * Le score calculé par le système n'est jamais modifié ici : seule la
 * validation admin (statut + commentaire) est enregistrée.
 */

interface GroupeOption {
  idGroupe: number
  nomGroupe: string
  idCours: number | null
}

const STATUT_LABELS: Record<string, string> = {
  BROUILLON: 'Brouillon',
  PUBLIE: 'Publié',
  DESACTIVE: 'Désactivé',
  EN_ATTENTE: 'En attente',
  VALIDE: 'Validé',
  REVISE: 'Révisé',
}

function statutVariant(statut?: string): 'success' | 'warning' | 'danger' | 'default' {
  if (statut === 'PUBLIE' || statut === 'VALIDE') return 'success'
  if (statut === 'BROUILLON' || statut === 'EN_ATTENTE') return 'warning'
  if (statut === 'DESACTIVE' || statut === 'REVISE') return 'danger'
  return 'default'
}

interface OptionDraft {
  texteOptionTest: string
  estCorrecteOptionTest: boolean
}

export const AdminPositioningPage: React.FC = () => {
  const [tests, setTests] = useState<AdminTestPositionnement[]>([])
  const [courses, setCourses] = useState<CourseExtended[]>([])
  const [groupes, setGroupes] = useState<GroupeOption[]>([])
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [pageError, setPageError] = useState<string | null>(null)

  // Formulaire test
  const [editingTestId, setEditingTestId] = useState<number | null>(null)
  const [titre, setTitre] = useState('')
  const [description, setDescription] = useState('')
  const [duree, setDuree] = useState('30')
  const [coursId, setCoursId] = useState<number | ''>('')
  const [groupeId, setGroupeId] = useState<number | ''>('')
  const [statut, setStatut] = useState<TestStatut>('BROUILLON')
  const [deletingTestId, setDeletingTestId] = useState<number | null>(null)

  // Panneaux questions / résultats du test sélectionné
  const [questionsTestId, setQuestionsTestId] = useState<number | null>(null)
  const [resultsTestId, setResultsTestId] = useState<number | null>(null)
  const [results, setResults] = useState<AdminResultatPositionnement[]>([])
  const [detailResultat, setDetailResultat] = useState<AdminResultatPositionnement | null>(null)
  const [validationStatut, setValidationStatut] = useState<Exclude<DiagnosticStatut, 'EN_ATTENTE'>>('VALIDE')
  const [validationComment, setValidationComment] = useState('')

  // Formulaire question
  const [editingQuestionId, setEditingQuestionId] = useState<number | null>(null)
  const [questionEnonce, setQuestionEnonce] = useState('')
  const [questionType, setQuestionType] = useState<QuestionType>('QCM')
  const [questionBareme, setQuestionBareme] = useState('10')
  const [questionOptions, setQuestionOptions] = useState<OptionDraft[]>([
    { texteOptionTest: '', estCorrecteOptionTest: true },
    { texteOptionTest: '', estCorrecteOptionTest: false },
  ])
  const [deletingQuestionId, setDeletingQuestionId] = useState<number | null>(null)

  // Génération IA de questions (brouillons relus avant ajout au test)
  const [aiTheme, setAiTheme] = useState('')
  const [aiNombre, setAiNombre] = useState('5')
  const [aiContexte, setAiContexte] = useState('')
  const [aiChapterId, setAiChapterId] = useState<number | ''>('')
  const [aiChapters, setAiChapters] = useState<Array<{ idChapitre: number; titreChapitre: string }>>([])
  const [aiDrafts, setAiDrafts] = useState<AiDraftQuestion[] | null>(null)
  const [aiSources, setAiSources] = useState<AiDraftSource[]>([])
  const [aiBusy, setAiBusy] = useState(false)
  const [aiError, setAiError] = useState<string | null>(null)
  const [aiAdded, setAiAdded] = useState<number[]>([])
  const [aiAddingIndex, setAiAddingIndex] = useState<number | null>(null)

  const loadAll = useCallback(async () => {
    setLoading(true)
    setPageError(null)
    try {
      const [testsList, coursesList] = await Promise.all([
        positioningApi.listTests(),
        courseApi.listCourses(),
      ])
      setTests(testsList)
      setCourses(coursesList)
      try {
        const res = await apiClient.get('/admin/groupes', { params: { per_page: 100 } })
        const raw = res.data?.data?.data ?? res.data?.data ?? res.data ?? []
        setGroupes(
          (Array.isArray(raw) ? raw : []).map((g: any) => ({
            idGroupe: Number(g.idGroupe),
            nomGroupe: String(g.nomGroupe ?? `Groupe ${g.idGroupe}`),
            idCours: g.idCours != null || g.cours?.idCours != null ? Number(g.idCours ?? g.cours?.idCours) : null,
          }))
        )
      } catch {
        setGroupes([])
      }
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de charger les tests de positionnement.')
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void loadAll()
  }, [loadAll])

  const resetTestForm = () => {
    setEditingTestId(null)
    setTitre('')
    setDescription('')
    setDuree('30')
    setCoursId('')
    setGroupeId('')
    setStatut('BROUILLON')
  }

  const startEditTest = (test: AdminTestPositionnement) => {
    setEditingTestId(test.idTest)
    setTitre(test.titreTestPositionnement)
    setDescription(test.descriptionTestPositionnement ?? '')
    setDuree(String(test.dureeMinutes))
    setCoursId(test.idCours)
    setGroupeId(test.idGroupe)
    setStatut((test.statutTestPositionnement as TestStatut) ?? 'BROUILLON')
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  const submitTest = async () => {
    if (!titre.trim() || coursId === '' || groupeId === '' || saving) return
    setSaving(true)
    setPageError(null)
    try {
      const payload = {
        idGroupe: Number(groupeId),
        idCours: Number(coursId),
        titreTestPositionnement: titre.trim(),
        descriptionTestPositionnement: description.trim() || null,
        dureeMinutes: Number(duree) || 30,
        statutTestPositionnement: statut,
      }
      if (editingTestId !== null) {
        await positioningApi.updateTest(editingTestId, payload)
      } else {
        await positioningApi.createTest(payload)
      }
      resetTestForm()
      await loadAll()
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible d\'enregistrer le test.')
    } finally {
      setSaving(false)
    }
  }

  const changeStatut = async (test: AdminTestPositionnement, next: TestStatut) => {
    setSaving(true)
    setPageError(null)
    try {
      await positioningApi.updateTest(test.idTest, { statutTestPositionnement: next })
      await loadAll()
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de changer le statut du test.')
    } finally {
      setSaving(false)
    }
  }

  const removeTest = async () => {
    if (deletingTestId === null) return
    setSaving(true)
    try {
      await positioningApi.deleteTest(deletingTestId)
      setDeletingTestId(null)
      if (questionsTestId === deletingTestId) setQuestionsTestId(null)
      if (resultsTestId === deletingTestId) setResultsTestId(null)
      await loadAll()
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de supprimer le test.')
      setDeletingTestId(null)
    } finally {
      setSaving(false)
    }
  }

  const openQuestions = async (test: AdminTestPositionnement) => {
    setQuestionsTestId(test.idTest === questionsTestId ? null : test.idTest)
    setResultsTestId(null)
    resetQuestionForm()
    setAiDrafts(null)
    setAiSources([])
    setAiAdded([])
    setAiError(null)
    setAiChapterId('')
    if (test.idTest !== questionsTestId) {
      try {
        const detailed = await positioningApi.getTest(test.idTest)
        setTests((prev) => prev.map((t) => (t.idTest === detailed.idTest ? detailed : t)))
        try {
          setAiChapters(await courseApi.getChapters(test.idCours))
        } catch {
          setAiChapters([])
        }
      } catch (err) {
        setPageError(err instanceof Error ? err.message : 'Impossible de charger les questions.')
      }
    }
  }

  const openResults = async (test: AdminTestPositionnement) => {
    const nextId = test.idTest === resultsTestId ? null : test.idTest
    setResultsTestId(nextId)
    setQuestionsTestId(null)
    setDetailResultat(null)
    if (nextId !== null) {
      try {
        setResults(await positioningApi.listResults(test.idTest))
      } catch (err) {
        setPageError(err instanceof Error ? err.message : 'Impossible de charger les résultats.')
      }
    }
  }

  const resetQuestionForm = () => {
    setEditingQuestionId(null)
    setQuestionEnonce('')
    setQuestionType('QCM')
    setQuestionBareme('10')
    setQuestionOptions([
      { texteOptionTest: '', estCorrecteOptionTest: true },
      { texteOptionTest: '', estCorrecteOptionTest: false },
    ])
  }

  const submitQuestion = async () => {
    if (questionsTestId === null || !questionEnonce.trim() || saving) return
    const payload: AdminQuestionPayload = {
      enonceQuestionTest: questionEnonce.trim(),
      typeQuestionTest: questionType,
      baremeQuestionTest: Number(questionBareme) || 10,
      options:
        questionType === 'QCM'
          ? questionOptions.filter((o) => o.texteOptionTest.trim() !== '')
          : undefined,
    }
    if (payload.options !== undefined) {
      if (payload.options.length < 2) {
        setPageError('Une question QCM doit comporter au moins deux options.')
        return
      }
      if (payload.options.filter((o) => o.estCorrecteOptionTest).length !== 1) {
        setPageError('Une question QCM doit comporter exactement une option correcte.')
        return
      }
    }
    setSaving(true)
    setPageError(null)
    try {
      if (editingQuestionId !== null) {
        await positioningApi.updateQuestion(questionsTestId, editingQuestionId, payload)
      } else {
        await positioningApi.addQuestion(questionsTestId, payload)
      }
      resetQuestionForm()
      const detailed = await positioningApi.getTest(questionsTestId)
      setTests((prev) => prev.map((t) => (t.idTest === detailed.idTest ? { ...t, questions: detailed.questions, nombreQuestions: detailed.questions?.length } : t)))
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible d\'enregistrer la question.')
    } finally {
      setSaving(false)
    }
  }

  const removeQuestion = async () => {
    if (questionsTestId === null || deletingQuestionId === null) return
    setSaving(true)
    try {
      await positioningApi.deleteQuestion(questionsTestId, deletingQuestionId)
      setDeletingQuestionId(null)
      const detailed = await positioningApi.getTest(questionsTestId)
      setTests((prev) => prev.map((t) => (t.idTest === detailed.idTest ? { ...t, questions: detailed.questions, nombreQuestions: detailed.questions?.length } : t)))
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de supprimer la question.')
      setDeletingQuestionId(null)
    } finally {
      setSaving(false)
    }
  }

  const openDiagnostic = async (resultat: AdminResultatPositionnement) => {
    if (resultsTestId === null) return
    setPageError(null)
    try {
      const detail = await positioningApi.getStudentResult(resultsTestId, resultat.idUtilisateur)
      setDetailResultat(detail)
      setValidationStatut(detail.statutValidation === 'REVISE' ? 'REVISE' : 'VALIDE')
      setValidationComment(detail.commentaireAdmin ?? '')
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de charger le diagnostic.')
    }
  }

  const submitValidation = async () => {
    if (resultsTestId === null || detailResultat === null || saving) return
    setSaving(true)
    setPageError(null)
    try {
      const updated = await positioningApi.validateDiagnostic(resultsTestId, detailResultat.idUtilisateur, {
        statutValidation: validationStatut,
        commentaireAdmin: validationComment.trim() || null,
      })
      setDetailResultat(updated)
      setResults(await positioningApi.listResults(resultsTestId))
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible d\'enregistrer la validation du diagnostic.')
    } finally {
      setSaving(false)
    }
  }

  const runAiGeneration = async () => {
    if (!aiTheme.trim() || aiBusy) return
    setAiBusy(true)
    setAiError(null)
    try {
      const result = await positioningApi.generateAiQuestions({
        theme: aiTheme.trim(),
        nombreQuestions: Number(aiNombre) || 5,
        contexte: aiContexte.trim() || undefined,
        idChapitre: aiChapterId === '' ? undefined : Number(aiChapterId),
      })
      setAiDrafts(result.questions)
      setAiSources(result.sources ?? [])
      setAiAdded([])
      if (result.questions.length === 0) {
        setAiError('Aucune question exploitable générée. Précisez le thème ou créez les questions manuellement ci-dessous.')
      }
    } catch (err) {
      setAiDrafts(null)
      setAiError(err instanceof Error ? err.message : 'La génération IA a échoué.')
    } finally {
      setAiBusy(false)
    }
  }

  const addAiDraft = async (index: number, draft: AiDraftQuestion) => {
    if (questionsTestId === null || aiAddingIndex !== null || aiAdded.includes(index)) return
    setAiAddingIndex(index)
    setAiError(null)
    try {
      await positioningApi.addQuestion(questionsTestId, {
        enonceQuestionTest: draft.enonceQuestionTest,
        typeQuestionTest: 'QCM',
        baremeQuestionTest: Number(questionBareme) || 10,
        options: draft.options,
      })
      setAiAdded((prev) => [...prev, index])
      const detailed = await positioningApi.getTest(questionsTestId)
      setTests((prev) => prev.map((t) => (t.idTest === detailed.idTest ? { ...t, questions: detailed.questions, nombreQuestions: detailed.questions?.length } : t)))
    } catch (err) {
      setAiError(err instanceof Error ? err.message : 'Impossible d\'ajouter la question générée.')
    } finally {
      setAiAddingIndex(null)
    }
  }

  const groupesForCours = coursId === '' ? groupes : groupes.filter((g) => g.idCours === null || g.idCours === Number(coursId))
  const selectedQuestionsTest = tests.find((t) => t.idTest === questionsTestId)

  return (
    <div className="space-y-6 animate-fadeIn">
      <ConfirmationDialog
        isOpen={deletingTestId !== null}
        onClose={() => setDeletingTestId(null)}
        onConfirm={() => void removeTest()}
        title="Supprimer ce test de positionnement ?"
        message="La suppression est impossible si des étudiants ont déjà passé ce test (le serveur refusera)."
        confirmText="Supprimer"
        cancelText="Annuler"
        variant="danger"
        isLoading={saving}
      />
      <ConfirmationDialog
        isOpen={deletingQuestionId !== null}
        onClose={() => setDeletingQuestionId(null)}
        onConfirm={() => void removeQuestion()}
        title="Supprimer cette question ?"
        message="La suppression est impossible si des réponses d'étudiants existent déjà pour cette question."
        confirmText="Supprimer"
        cancelText="Annuler"
        variant="danger"
        isLoading={saving}
      />

      <div>
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2F6BFF]/15 border border-[#2F6BFF]/30 text-[#2F6BFF] dark:text-[#A5B4FC] text-xs font-bold mb-2">
          <ClipboardList className="w-3.5 h-3.5" />
          Positionnement
        </div>
        <h1 className="text-2xl font-extrabold tracking-tight text-[#0F172A] dark:text-white">Tests de positionnement</h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Créez les tests, gérez les questions, publiez-les pour les groupes concernés, puis validez les diagnostics des étudiants.
        </p>
      </div>

      {pageError && (
        <Alert variant="error" title="Action impossible">
          {pageError}
        </Alert>
      )}

      <Card glow="primary">
        <CardHeader>
          <CardTitle>{editingTestId !== null ? 'Modifier le test' : 'Créer un test de positionnement'}</CardTitle>
          <CardDescription>Seuls les tests publiés sont visibles et passables par les étudiants de leur groupe.</CardDescription>
        </CardHeader>
        <div className="grid gap-3 sm:grid-cols-2">
          <Input label="Titre du test" required maxLength={200} value={titre} onChange={(e) => setTitre(e.target.value)} />
          <Input label="Durée (minutes)" required type="number" min={1} value={duree} onChange={(e) => setDuree(e.target.value)} />
          <Select
            label="Cours"
            required
            options={[
              { value: '', label: 'Sélectionner un cours…', disabled: true },
              ...courses.map((c) => ({ value: c.idCours, label: c.titreCours })),
            ]}
            value={coursId}
            onChange={(e) => {
              setCoursId(e.target.value === '' ? '' : Number(e.target.value))
              setGroupeId('')
            }}
          />
          <Select
            label="Groupe"
            required
            options={[
              { value: '', label: 'Sélectionner un groupe…', disabled: true },
              ...groupesForCours.map((g) => ({ value: g.idGroupe, label: g.nomGroupe })),
            ]}
            value={groupeId}
            onChange={(e) => setGroupeId(e.target.value === '' ? '' : Number(e.target.value))}
          />
          <Select
            label="Statut"
            options={[
              { value: 'BROUILLON', label: 'Brouillon (invisible étudiants)' },
              { value: 'PUBLIE', label: 'Publié' },
              { value: 'DESACTIVE', label: 'Désactivé' },
            ]}
            value={statut}
            onChange={(e) => setStatut(e.target.value as TestStatut)}
          />
          <Textarea
            label="Description (optionnel)"
            rows={2}
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            className="sm:col-span-2"
          />
        </div>
        <div className="mt-4 flex gap-2">
          <Button onClick={() => void submitTest()} isLoading={saving} disabled={!titre.trim() || coursId === '' || groupeId === '' || Number(duree) < 1} leftIcon={<Plus className="w-4 h-4" />}>
            {editingTestId !== null ? 'Enregistrer les modifications' : 'Créer le test'}
          </Button>
          {editingTestId !== null && (
            <Button variant="ghost" onClick={resetTestForm} disabled={saving}>
              Annuler l'édition
            </Button>
          )}
        </div>
      </Card>

      <Card>
        <CardHeader>
          <CardTitle>Tests existants</CardTitle>
          <CardDescription>Gérez les questions et consultez les résultats par test.</CardDescription>
        </CardHeader>
        {loading ? (
          <p className="flex items-center gap-2 text-sm text-gray-500"><Loader2 className="w-4 h-4 animate-spin" /> Chargement des tests…</p>
        ) : tests.length === 0 ? (
          <p className="text-sm text-gray-500 dark:text-gray-400">Aucun test de positionnement pour le moment.</p>
        ) : (
          <div className="space-y-3">
            {tests.map((test) => (
              <div key={test.idTest} className="rounded-xl border border-[#E2E6F0] dark:border-[#1F3068] p-4 space-y-3">
                <div className="flex flex-wrap items-start justify-between gap-3">
                  <div className="min-w-0">
                    <p className="font-bold text-[#0F172A] dark:text-white">{test.titreTestPositionnement}</p>
                    <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                      {test.cours?.titreCours ?? `Cours #${test.idCours}`} · {test.groupe?.nomGroupe ?? `Groupe #${test.idGroupe}`} · {test.nombreQuestions ?? test.questions?.length ?? 0} question(s) · barème {test.baremeTotal}
                    </p>
                  </div>
                  <Badge variant={statutVariant(test.statutTestPositionnement)}>
                    {STATUT_LABELS[test.statutTestPositionnement] ?? test.statutTestPositionnement}
                  </Badge>
                </div>
                <div className="flex flex-wrap gap-2">
                  <Button size="sm" variant="outline" onClick={() => openQuestions(test)}>Questions</Button>
                  <Button size="sm" variant="outline" onClick={() => void openResults(test)}>Résultats</Button>
                  <Button size="sm" variant="ghost" leftIcon={<Pencil className="w-3.5 h-3.5" />} onClick={() => startEditTest(test)}>Modifier</Button>
                  {test.statutTestPositionnement !== 'PUBLIE' && (
                    <Button size="sm" variant="accent" disabled={saving} onClick={() => void changeStatut(test, 'PUBLIE')}>Publier</Button>
                  )}
                  {test.statutTestPositionnement === 'PUBLIE' && (
                    <Button size="sm" variant="warning" disabled={saving} onClick={() => void changeStatut(test, 'DESACTIVE')}>Désactiver</Button>
                  )}
                  {test.statutTestPositionnement === 'DESACTIVE' && (
                    <Button size="sm" variant="outline" disabled={saving} onClick={() => void changeStatut(test, 'BROUILLON')}>Repasser en brouillon</Button>
                  )}
                  <Button size="sm" variant="ghost" leftIcon={<Trash2 className="w-3.5 h-3.5 text-red-500" />} onClick={() => setDeletingTestId(test.idTest)}>Supprimer</Button>
                </div>

                {questionsTestId === test.idTest && (
                  <div className="rounded-xl bg-[#2F6BFF]/5 border border-[#2F6BFF]/20 p-3 space-y-3">
                    {(selectedQuestionsTest?.questions ?? []).length === 0 ? (
                      <p className="text-xs text-gray-500">Aucune question pour ce test.</p>
                    ) : (
                      (selectedQuestionsTest?.questions ?? []).map((q) => (
                        <div key={q.idQuestionTest} className="rounded-lg bg-white dark:bg-[#0F1B42] border border-[#E2E6F0] dark:border-[#1F3068] p-3 text-xs space-y-1.5">
                          <p className="font-semibold text-sm text-[#0F172A] dark:text-white">{q.enonceQuestionTest}</p>
                          <p className="text-gray-500">{q.typeQuestionTest} · barème {q.baremeQuestionTest}</p>
                          {q.options && q.options.length > 0 && (
                            <ul className="list-disc pl-5 text-gray-600 dark:text-gray-300">
                              {q.options.map((o) => (
                                <li key={o.idOptionTest}>
                                  {o.texteOptionTest}
                                  {o.estCorrecteOptionTest ? <Badge size="sm" variant="success" className="ml-2">Bonne réponse</Badge> : null}
                                </li>
                              ))}
                            </ul>
                          )}
                          <div className="flex gap-2 pt-1">
                            <Button size="sm" variant="ghost" onClick={() => {
                              setEditingQuestionId(q.idQuestionTest)
                              setQuestionEnonce(q.enonceQuestionTest)
                              setQuestionType((q.typeQuestionTest as QuestionType) ?? 'QCM')
                              setQuestionBareme(String(q.baremeQuestionTest))
                              setQuestionOptions(
                                q.options && q.options.length > 0
                                  ? q.options.map((o) => ({ texteOptionTest: o.texteOptionTest, estCorrecteOptionTest: Boolean(o.estCorrecteOptionTest) }))
                                  : [{ texteOptionTest: '', estCorrecteOptionTest: true }, { texteOptionTest: '', estCorrecteOptionTest: false }]
                              )
                            }}>Modifier</Button>
                            <Button size="sm" variant="ghost" onClick={() => setDeletingQuestionId(q.idQuestionTest)}>Supprimer</Button>
                          </div>
                        </div>
                      ))
                    )}
                    <div className="space-y-2 rounded-lg border border-dashed border-[#2F6BFF]/40 p-3">
                      <p className="text-xs font-bold uppercase tracking-wider text-gray-500">
                        {editingQuestionId !== null ? 'Modifier la question' : 'Ajouter une question'}
                      </p>
                      <Textarea label="Énoncé" required rows={2} value={questionEnonce} onChange={(e) => setQuestionEnonce(e.target.value)} />
                      <div className="grid gap-2 sm:grid-cols-2">
                        <Select
                          label="Type"
                          options={[
                            { value: 'QCM', label: 'QCM' },
                            { value: 'TEXTE', label: 'Texte libre' },
                            { value: 'AUTRE', label: 'Autre' },
                          ]}
                          value={questionType}
                          onChange={(e) => setQuestionType(e.target.value as QuestionType)}
                        />
                        <Input label="Barème" type="number" min={0.1} step="0.1" value={questionBareme} onChange={(e) => setQuestionBareme(e.target.value)} />
                      </div>
                      {questionType === 'QCM' && (
                        <div className="space-y-2">
                          {questionOptions.map((option, index) => (
                            <div key={index} className="flex items-center gap-2">
                              <Input
                                placeholder={`Option ${index + 1}`}
                                value={option.texteOptionTest}
                                onChange={(e) => setQuestionOptions((prev) => prev.map((o, i) => (i === index ? { ...o, texteOptionTest: e.target.value } : o)))}
                              />
                              <label className="flex items-center gap-1.5 text-xs whitespace-nowrap">
                                <input
                                  type="checkbox"
                                  checked={option.estCorrecteOptionTest}
                                  onChange={(e) => setQuestionOptions((prev) => prev.map((o, i) => (i === index ? { ...o, estCorrecteOptionTest: e.target.checked } : o)))}
                                />
                                Bonne réponse
                              </label>
                              <Button size="sm" variant="ghost" isIconOnly title="Retirer l'option" disabled={questionOptions.length <= 2} onClick={() => setQuestionOptions((prev) => prev.filter((_, i) => i !== index))}>
                                <Trash2 className="w-3.5 h-3.5 text-red-500" />
                              </Button>
                            </div>
                          ))}
                          <Button size="sm" variant="outline" onClick={() => setQuestionOptions((prev) => [...prev, { texteOptionTest: '', estCorrecteOptionTest: false }])}>
                            Ajouter une option
                          </Button>
                        </div>
                      )}
                      <div className="flex gap-2">
                        <Button size="sm" onClick={() => void submitQuestion()} isLoading={saving} disabled={!questionEnonce.trim()}>{editingQuestionId !== null ? 'Enregistrer la question' : 'Ajouter la question'}</Button>
                        {editingQuestionId !== null && <Button size="sm" variant="ghost" onClick={resetQuestionForm}>Annuler</Button>}
                      </div>
                    </div>
                  </div>
                )}

                {resultsTestId === test.idTest && (
                  <div className="rounded-xl bg-[#06B6D4]/5 border border-[#06B6D4]/20 p-3 space-y-3">
                    {results.length === 0 ? (
                      <p className="text-xs text-gray-500">Aucun résultat pour ce test.</p>
                    ) : (
                      <div className="overflow-x-auto">
                        <table className="w-full text-xs">
                          <thead>
                            <tr className="text-left text-gray-500">
                              <th className="py-1 pr-2">Étudiant</th>
                              <th className="py-1 pr-2">Score</th>
                              <th className="py-1 pr-2">Niveau estimé</th>
                              <th className="py-1 pr-2">Date</th>
                              <th className="py-1 pr-2">Validation</th>
                              <th className="py-1">Diagnostic</th>
                            </tr>
                          </thead>
                          <tbody>
                            {results.map((r) => (
                              <tr key={r.idResultat} className="border-t border-[#E2E6F0] dark:border-[#1F3068]">
                                <td className="py-1.5 pr-2 font-medium">{r.utilisateur ? `${r.utilisateur.prenom} ${r.utilisateur.nom}` : `Étudiant #${r.idUtilisateur}`}</td>
                                <td className="py-1.5 pr-2">{r.scoreResultatPositionnement}/{r.baremeTotal} ({r.pourcentage}%)</td>
                                <td className="py-1.5 pr-2">{r.niveauEstime}</td>
                                <td className="py-1.5 pr-2">{r.datePassage ? new Date(r.datePassage).toLocaleDateString('fr-FR') : '—'}</td>
                                <td className="py-1.5 pr-2"><Badge size="sm" variant={statutVariant(r.statutValidation)}>{STATUT_LABELS[r.statutValidation] ?? r.statutValidation}</Badge></td>
                                <td className="py-1.5"><Button size="sm" variant="outline" onClick={() => void openDiagnostic(r)}>Voir</Button></td>
                              </tr>
                            ))}
                          </tbody>
                        </table>
                      </div>
                    )}

                    {detailResultat && (
                      <div className="rounded-lg bg-white dark:bg-[#0F1B42] border border-[#E2E6F0] dark:border-[#1F3068] p-3 space-y-3 text-xs">
                        <p className="font-bold text-sm text-[#0F172A] dark:text-white">
                          Diagnostic — {detailResultat.utilisateur ? `${detailResultat.utilisateur.prenom} ${detailResultat.utilisateur.nom}` : `Étudiant #${detailResultat.idUtilisateur}`}
                        </p>
                        <p className="text-gray-500 dark:text-gray-400">
                          Score <strong>{detailResultat.scoreResultatPositionnement}</strong>/{detailResultat.baremeTotal} ({detailResultat.pourcentage}%) · Niveau estimé (indicatif) : <strong>{detailResultat.niveauEstime}</strong>
                          {' '}· Validation : <strong>{STATUT_LABELS[detailResultat.statutValidation] ?? detailResultat.statutValidation}</strong>
                          {detailResultat.validateur ? ` par ${detailResultat.validateur.prenom} ${detailResultat.validateur.nom}` : ''}
                          {detailResultat.dateValidationDiagnostic ? ` le ${new Date(detailResultat.dateValidationDiagnostic).toLocaleDateString('fr-FR')}` : ''}
                        </p>
                        {detailResultat.commentaireAdmin && (
                          <p className="rounded-lg bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/30 p-2 text-amber-800 dark:text-amber-200">
                            Commentaire admin : {detailResultat.commentaireAdmin}
                          </p>
                        )}
                        <div className="space-y-2">
                          {(detailResultat.reponses ?? []).map((reponse) => (
                            <div key={reponse.idReponseTest} className="rounded-lg border border-[#E2E6F0] dark:border-[#1F3068] p-2.5">
                              <p className="font-semibold text-[#0F172A] dark:text-white">{reponse.question?.enonceQuestionTest ?? `Question #${reponse.idQuestionTest}`}</p>
                              <p className="mt-1 text-gray-600 dark:text-gray-300">
                                Réponse : {reponse.option?.texteOptionTest ?? reponse.contenuReponseTest ?? '—'}
                                {reponse.estCorrecteReponseTest === true && <Badge size="sm" variant="success" className="ml-2">Correcte</Badge>}
                                {reponse.estCorrecteReponseTest === false && <Badge size="sm" variant="danger" className="ml-2">Incorrecte</Badge>}
                              </p>
                            </div>
                          ))}
                          {(detailResultat.reponses ?? []).length === 0 && <p className="text-gray-500">Aucun détail de réponse disponible (diagnostic partiel).</p>}
                        </div>
                        <div className="grid gap-2 sm:grid-cols-2">
                          <Select
                            label="Statut de validation"
                            options={[
                              { value: 'VALIDE', label: 'Valider le diagnostic' },
                              { value: 'REVISE', label: 'Marquer comme révisé' },
                            ]}
                            value={validationStatut}
                            onChange={(e) => setValidationStatut(e.target.value as Exclude<DiagnosticStatut, 'EN_ATTENTE'>)}
                          />
                          <Textarea label="Commentaire admin (optionnel)" rows={2} maxLength={2000} value={validationComment} onChange={(e) => setValidationComment(e.target.value)} />
                        </div>
                        <p className="text-[11px] text-gray-400">Le score et le niveau estimés ne sont jamais modifiés par cette validation.</p>
                        <Button size="sm" onClick={() => void submitValidation()} isLoading={saving}>
                          Enregistrer la validation
                        </Button>
                      </div>
                    )}
                  </div>
                )}
              </div>
            ))}
          </div>
        )}
      </Card>
    </div>
  )
}

export default AdminPositioningPage
