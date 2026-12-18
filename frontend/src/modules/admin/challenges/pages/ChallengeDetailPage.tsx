import React, { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { Button } from '@/components/ui/Button'
import {
  ArrowLeft,
  Edit3,
  Save,
  CheckCircle2,
  XCircle,
  Clock,
  Award,
  BookOpen,
  HelpCircle,
  Lightbulb,
} from 'lucide-react'
import { challengeService } from '../services/ChallengeService'
import { challengeQuestionService } from '../services/ChallengeQuestionService'
import { challengeValidationService } from '../services/ChallengeValidationService'
import { DifficultyBadge, StatusBadge, TypeBadge } from '../components/ChallengeStatusBadge'
import { QCMEditor } from '../components/QCMEditor'
import { HintsManager } from '../components/HintsManager'
import type { Challenge, ChallengeHint, ChallengeQuestion } from '../types/challenges.types'

export const ChallengeDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()

  const [challenge, setChallenge] = useState<Challenge | null>(null)
  const [questions, setQuestions] = useState<ChallengeQuestion[]>([])
  const [hints, setHints] = useState<ChallengeHint[]>([])
  const [activeTab, setActiveTab] = useState<'overview' | 'questions' | 'hints'>('overview')
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [feedback, setFeedback] = useState<string | null>(null)

  const load = async () => {
    if (!id) return
    setLoading(true)
    const data = await challengeService.getById(Number(id))
    setChallenge(data)
    if (data) {
      setQuestions(data.questions || [])
      setHints(data.indices || [])
    }
    setLoading(false)
  }

  useEffect(() => {
    load()
  }, [id])

  const showFeedback = (msg: string) => {
    setFeedback(msg)
    setTimeout(() => setFeedback(null), 4000)
  }

  const handleSaveQuestions = async () => {
    if (!challenge) return
    setSaving(true)
    const saved = await challengeQuestionService.saveQuestions(challenge.idDefi, questions)
    setQuestions(saved)
    setSaving(false)
    showFeedback('Questions et options enregistrées avec succès.')
  }

  const handleSaveHints = async () => {
    if (!challenge) return
    try {
      setSaving(true)
      const saved = await challengeQuestionService.saveHints(challenge.idDefi, hints)
      setHints(saved)
      showFeedback('Indices enregistrés (règle des 3 indices validée).')
    } catch (err: any) {
      showFeedback(err.message || 'Erreur lors de la sauvegarde des indices.')
    } finally {
      setSaving(false)
    }
  }

  const handleValidationDecision = async (decision: 'VALIDE' | 'REFUSE') => {
    if (!challenge) return
    await challengeValidationService.validateChallengeDefinition(challenge.idDefi, decision)
    await load()
    showFeedback(decision === 'VALIDE' ? 'Défi validé et publié.' : 'Défi refusé.')
  }

  if (loading) {
    return <div className="h-96 rounded-2xl bg-white/5 animate-pulse" />
  }

  if (!challenge) {
    return (
      <div className="p-8 text-center">
        <p className="text-sm text-gray-400">Défi introuvable.</p>
        <Button className="mt-4" onClick={() => navigate('/admin/challenges')}>
          Retour à la liste
        </Button>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div className="flex items-start gap-3">
          <Button
            variant="ghost"
            size="sm"
            onClick={() => navigate('/admin/challenges')}
            leftIcon={<ArrowLeft className="w-4 h-4" />}
          >
            Défis
          </Button>
          <div>
            <div className="flex flex-wrap items-center gap-2 mb-1">
              <TypeBadge type={challenge.typeDefi} />
              <DifficultyBadge difficulty={challenge.difficulte} />
              <StatusBadge status={challenge.statut} />
            </div>
            <h1 className="text-2xl font-black text-gray-900 dark:text-white">
              {challenge.titreDefi}
            </h1>
            <p className="text-xs text-gray-500 mt-0.5">
              {challenge.coursTitre} • {challenge.chapitreTitre}
            </p>
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-2">
          {challenge.statut === 'A_VALIDER' && (
            <>
              <Button
                variant="primary"
                size="sm"
                onClick={() => handleValidationDecision('VALIDE')}
                leftIcon={<CheckCircle2 className="w-4 h-4" />}
              >
                Valider & Publier
              </Button>
              <Button
                variant="danger"
                size="sm"
                onClick={() => handleValidationDecision('REFUSE')}
                leftIcon={<XCircle className="w-4 h-4" />}
              >
                Refuser
              </Button>
            </>
          )}
          <Button
            variant="outline"
            size="sm"
            onClick={() => navigate(`/admin/challenges/${challenge.idDefi}/edit`)}
            leftIcon={<Edit3 className="w-4 h-4" />}
          >
            Modifier
          </Button>
        </div>
      </div>

      {feedback && (
        <div className="p-3.5 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
          {feedback}
        </div>
      )}

      {/* Navigation par onglets */}
      <div className="flex border-b border-gray-200 dark:border-white/10 gap-2">
        <button
          onClick={() => setActiveTab('overview')}
          className={`pb-3 px-4 text-xs font-bold uppercase tracking-wider flex items-center gap-2 border-b-2 ${
            activeTab === 'overview'
              ? 'border-indigo-500 text-indigo-500'
              : 'border-transparent text-gray-500'
          }`}
        >
          <BookOpen className="w-4 h-4" /> Aperçu & Paramètres
        </button>
        <button
          onClick={() => setActiveTab('questions')}
          className={`pb-3 px-4 text-xs font-bold uppercase tracking-wider flex items-center gap-2 border-b-2 ${
            activeTab === 'questions'
              ? 'border-indigo-500 text-indigo-500'
              : 'border-transparent text-gray-500'
          }`}
        >
          <HelpCircle className="w-4 h-4" /> Éditeur QCM ({questions.length})
        </button>
        <button
          onClick={() => setActiveTab('hints')}
          className={`pb-3 px-4 text-xs font-bold uppercase tracking-wider flex items-center gap-2 border-b-2 ${
            activeTab === 'hints'
              ? 'border-indigo-500 text-indigo-500'
              : 'border-transparent text-gray-500'
          }`}
        >
          <Lightbulb className="w-4 h-4" /> Indices ({hints.length}/3)
        </button>
      </div>

      {activeTab === 'overview' && (
        <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <div className="lg:col-span-2 p-6 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 space-y-4">
            <div>
              <h3 className="text-xs font-bold uppercase text-gray-400 mb-1">Description</h3>
              <p className="text-sm text-gray-700 dark:text-gray-200">{challenge.descriptionCourte}</p>
            </div>
            <div>
              <h3 className="text-xs font-bold uppercase text-gray-400 mb-1">Consignes</h3>
              <p className="text-sm text-gray-700 dark:text-gray-200 whitespace-pre-line">
                {challenge.consigne}
              </p>
            </div>
            <div>
              <h3 className="text-xs font-bold uppercase text-gray-400 mb-1">
                Objectif Pédagogique
              </h3>
              <p className="text-sm text-gray-700 dark:text-gray-200">
                {challenge.objectifPedagogique}
              </p>
            </div>
            {challenge.notions.length > 0 && (
              <div>
                <h3 className="text-xs font-bold uppercase text-gray-400 mb-2">Notions</h3>
                <div className="flex flex-wrap gap-1.5">
                  {challenge.notions.map((n) => (
                    <span
                      key={n}
                      className="px-2.5 py-1 rounded-lg bg-indigo-500/10 text-indigo-500 text-xs font-medium"
                    >
                      {n}
                    </span>
                  ))}
                </div>
              </div>
            )}
          </div>

          <div className="p-6 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 space-y-3 text-xs">
            <h3 className="text-xs font-bold uppercase text-gray-400 pb-2 border-b border-gray-100 dark:border-white/10">
              Configuration & Métriques
            </h3>
            <div className="flex justify-between">
              <span className="text-gray-500 flex items-center gap-1.5">
                <Clock className="w-3.5 h-3.5" /> Durée estimée / max
              </span>
              <span className="font-bold">
                {challenge.dureeEstimeeMinutes} / {challenge.dureeMaximaleMinutes} min
              </span>
            </div>
            <div className="flex justify-between">
              <span className="text-gray-500">Tentatives autorisées</span>
              <span className="font-bold">{challenge.tentativesMax}</span>
            </div>
            <div className="flex justify-between">
              <span className="text-gray-500">Score minimum</span>
              <span className="font-bold">{challenge.scoreMinimum} / 10</span>
            </div>
            <div className="flex justify-between">
              <span className="text-gray-500 flex items-center gap-1.5">
                <Award className="w-3.5 h-3.5 text-amber-500" /> Récompense
              </span>
              <span className="font-bold text-amber-500">{challenge.pointsRecompense} XP</span>
            </div>
            <div className="flex justify-between">
              <span className="text-gray-500">Taux de réussite</span>
              <span className="font-bold text-emerald-500">{challenge.tauxReussite}%</span>
            </div>
          </div>
        </div>
      )}

      {activeTab === 'questions' && (
        <div className="p-6 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 space-y-4">
          <QCMEditor defiId={challenge.idDefi} questions={questions} onChange={setQuestions} />
          <div className="flex justify-end pt-3 border-t border-gray-100 dark:border-white/10">
            <Button
              variant="primary"
              onClick={handleSaveQuestions}
              isLoading={saving}
              leftIcon={<Save className="w-4 h-4" />}
            >
              Enregistrer le QCM
            </Button>
          </div>
        </div>
      )}

      {activeTab === 'hints' && (
        <div className="p-6 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 space-y-4">
          <HintsManager defiId={challenge.idDefi} hints={hints} onChange={setHints} />
          <div className="flex justify-end pt-3 border-t border-gray-100 dark:border-white/10">
            <Button
              variant="primary"
              onClick={handleSaveHints}
              isLoading={saving}
              leftIcon={<Save className="w-4 h-4" />}
            >
              Enregistrer les indices
            </Button>
          </div>
        </div>
      )}
    </div>
  )
}
