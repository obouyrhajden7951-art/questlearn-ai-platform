import React, { useEffect, useState } from 'react'
import { Button } from '@/components/ui/Button'
import { Save, X, BookOpen, Sliders, Info } from 'lucide-react'
import type {
  ChallengeDifficulty,
  ChallengeFormData,
  ChallengeStatus,
  ChallengeType,
} from '../types/challenges.types'
import { validateChallengeForm, SCORE_SCALE_MAX } from '../utils/challengeRules'
import { roomService, type GameRoom } from '@/modules/admin/rooms/services/RoomService'

interface ChallengeFormProps {
  initialData?: ChallengeFormData
  onSubmit: (data: ChallengeFormData) => Promise<void>
  onCancel: () => void
  isSubmitting?: boolean
  submitLabel?: string
}

const DEFAULT_DATA: ChallengeFormData = {
  titreDefi: '',
  descriptionCourte: '',
  consigne: '',
  objectifPedagogique: '',
  typeDefi: 'QCM',
  difficulte: 'MOYEN',
  dureeEstimeeMinutes: 15,
  dureeMaximaleMinutes: 30,
  tentativesMax: 3,
  scoreMinimum: 6,
  pointsRecompense: 100,
  criteresReussite: 'Obtenir au moins 6/10.',
  statut: 'BROUILLON',
  idCours: 1,
  idChapitre: 1,
  notions: [],
  idSalle: undefined,
}

const COURSES_OPTIONS = [
  { id: 1, label: 'Sécurité Web & OWASP Top 10' },
  { id: 2, label: 'Cryptographie Appliquée & PKI' },
  { id: 3, label: 'Algorithmique & Structures Python' },
]

const CHAPTERS_BY_COURSE: Record<number, Array<{ id: number; label: string }>> = {
  1: [
    { id: 1, label: 'Chapitre 1 : Injections & XSS' },
    { id: 2, label: 'Chapitre 2 : Requêtes Préparées & SQLi' },
  ],
  2: [
    { id: 4, label: 'Chapitre 2 : Chiffrement RSA & Signatures' },
    { id: 5, label: 'Chapitre 3 : Handshake TLS 1.3' },
  ],
  3: [
    { id: 7, label: 'Chapitre 1 : Complexité & Boucles' },
  ],
}

export const ChallengeForm: React.FC<ChallengeFormProps> = ({
  initialData,
  onSubmit,
  onCancel,
  isSubmitting = false,
  submitLabel = 'Enregistrer le défi',
}) => {
  const [form, setForm] = useState<ChallengeFormData>(initialData || DEFAULT_DATA)
  const [notionsInput, setNotionsInput] = useState((initialData?.notions || []).join(', '))
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [rooms, setRooms] = useState<GameRoom[]>([])
  const [roomsError, setRoomsError] = useState('')

  useEffect(() => {
    roomService.getAll()
      .then(setRooms)
      .catch(() => setRoomsError('Impossible de charger les salles. Vérifiez la connexion à l’API.'))
  }, [])

  const handleFieldChange = <K extends keyof ChallengeFormData>(
    key: K,
    value: ChallengeFormData[K]
  ) => {
    setForm((prev) => ({ ...prev, [key]: value }))
    if (errors[key]) {
      setErrors((prev) => {
        const next = { ...prev }
        delete next[key]
        return next
      })
    }
  }

  const handleCourseChange = (idCours: number) => {
    const firstChapter = CHAPTERS_BY_COURSE[idCours]?.[0]?.id || 1
    setForm((prev) => ({ ...prev, idCours, idChapitre: firstChapter }))
  }

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault()
    const payload: ChallengeFormData = {
      ...form,
      notions: notionsInput
        .split(',')
        .map((n) => n.trim())
        .filter(Boolean),
    }

    const validationErrors = validateChallengeForm(payload)
    if (!payload.idSalle) validationErrors.idSalle = 'Veuillez sélectionner une salle.'
    if (Object.keys(validationErrors).length > 0) {
      setErrors(validationErrors)
      return
    }

    await onSubmit(payload)
  }

  const chapters = CHAPTERS_BY_COURSE[form.idCours] || [{ id: 1, label: 'Chapitre 1' }]

  return (
    <form onSubmit={handleSubmit} className="space-y-6">
      {/* Section 1 : Informations générales */}
      <div className="p-6 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 shadow-sm space-y-4">
        <h3 className="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2 pb-3 border-b border-gray-100 dark:border-white/10">
          <Info className="w-4 h-4 text-indigo-500" /> 1. Informations générales
        </h3>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div className="md:col-span-2">
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Titre du défi *
            </label>
            <input
              type="text"
              value={form.titreDefi}
              onChange={(e) => handleFieldChange('titreDefi', e.target.value)}
              placeholder="Ex: Diagnostic des Failles XSS Réfléchies"
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            />
            {errors.titreDefi && <p className="text-xs text-rose-500 mt-1">{errors.titreDefi}</p>}
          </div>

          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Type de défi *
            </label>
            <select
              value={form.typeDefi}
              onChange={(e) => handleFieldChange('typeDefi', e.target.value as ChallengeType)}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            >
              <option value="QCM">QCM</option>
              <option value="TEXTE_COURT">Question à réponse courte</option>
              <option value="VIDEO_INTERACTIVE">Vidéo interactive</option>
              <option value="EXERCICE_PRATIQUE">Exercice pratique</option>
              <option value="DEFI_GROUPE">Défi de groupe</option>
            </select>
          </div>

          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Difficulté *
            </label>
            <select
              value={form.difficulte}
              onChange={(e) =>
                handleFieldChange('difficulte', e.target.value as ChallengeDifficulty)
              }
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            >
              <option value="FACILE">Facile</option>
              <option value="MOYEN">Moyen</option>
              <option value="DIFFICILE">Difficile</option>
              <option value="EXPERT">Expert</option>
            </select>
          </div>

          <div className="md:col-span-2">
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Description courte *
            </label>
            <input
              type="text"
              value={form.descriptionCourte}
              onChange={(e) => handleFieldChange('descriptionCourte', e.target.value)}
              placeholder="Résumé visible dans le catalogue des défis..."
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            />
            {errors.descriptionCourte && (
              <p className="text-xs text-rose-500 mt-1">{errors.descriptionCourte}</p>
            )}
          </div>

          <div className="md:col-span-2">
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Consignes détaillées *
            </label>
            <textarea
              rows={3}
              value={form.consigne}
              onChange={(e) => handleFieldChange('consigne', e.target.value)}
              placeholder="Instructions étape par étape destinées à l'étudiant..."
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] p-3.5 text-sm"
            />
            {errors.consigne && <p className="text-xs text-rose-500 mt-1">{errors.consigne}</p>}
          </div>

          <div className="md:col-span-2">
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Objectif pédagogique *
            </label>
            <input
              type="text"
              value={form.objectifPedagogique}
              onChange={(e) => handleFieldChange('objectifPedagogique', e.target.value)}
              placeholder="Compétence visée à l'issue du défi..."
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            />
            {errors.objectifPedagogique && (
              <p className="text-xs text-rose-500 mt-1">{errors.objectifPedagogique}</p>
            )}
          </div>
        </div>
      </div>

      {/* Section 2 : Association pédagogique */}
      <div className="p-6 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 shadow-sm space-y-4">
        <h3 className="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2 pb-3 border-b border-gray-100 dark:border-white/10">
          <BookOpen className="w-4 h-4 text-cyan-500" /> 2. Association pédagogique
        </h3>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Cours associé *
            </label>
            <select
              value={form.idCours}
              onChange={(e) => handleCourseChange(Number(e.target.value))}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            >
              {COURSES_OPTIONS.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.label}
                </option>
              ))}
            </select>
            {errors.idCours && <p className="text-xs text-rose-500 mt-1">{errors.idCours}</p>}
          </div>

          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Chapitre associé *
            </label>
            <select
              value={form.idChapitre}
              onChange={(e) => handleFieldChange('idChapitre', Number(e.target.value))}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            >
              {chapters.map((ch) => (
                <option key={ch.id} value={ch.id}>
                  {ch.label}
                </option>
              ))}
            </select>
            {errors.idChapitre && (
              <p className="text-xs text-rose-500 mt-1">{errors.idChapitre}</p>
            )}
          </div>

          <div className="md:col-span-2">
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Salle associée *
            </label>
            <select
              required
              value={form.idSalle ?? ''}
              onChange={(e) => handleFieldChange('idSalle', e.target.value ? Number(e.target.value) : undefined)}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            >
              <option value="">Sélectionner une salle</option>
              {rooms.map((room) => (
                <option key={room.idSalle} value={room.idSalle}>
                  {room.nomSalle} {room.typeSalle === 'TEST_FINAL' ? '(Test final)' : ''}
                </option>
              ))}
            </select>
            {roomsError && <p className="text-xs text-rose-500 mt-1">{roomsError}</p>}
            {!roomsError && rooms.length === 0 && <p className="text-xs text-amber-500 mt-1">Aucune salle disponible. Créez d'abord une salle.</p>}
            {errors.idSalle && <p className="text-xs text-rose-500 mt-1">{errors.idSalle}</p>}
          </div>

          <div className="md:col-span-2">
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Notions concernées (séparées par des virgules)
            </label>
            <input
              type="text"
              value={notionsInput}
              onChange={(e) => setNotionsInput(e.target.value)}
              placeholder="Ex: XSS Réfléchie, CSP, Encodage HTML"
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm"
            />
          </div>
        </div>
      </div>

      {/* Section 3 : Paramètres & Publication */}
      <div className="p-6 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 shadow-sm space-y-4">
        <h3 className="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2 pb-3 border-b border-gray-100 dark:border-white/10">
          <Sliders className="w-4 h-4 text-emerald-500" /> 3. Paramètres & Barème
        </h3>

        <div className="grid grid-cols-2 md:grid-cols-3 gap-4">
          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Durée estimée (min)
            </label>
            <input
              type="number"
              min={1}
              value={form.dureeEstimeeMinutes}
              onChange={(e) => handleFieldChange('dureeEstimeeMinutes', Number(e.target.value))}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-sm"
            />
            {errors.dureeEstimeeMinutes && (
              <p className="text-xs text-rose-500 mt-1">{errors.dureeEstimeeMinutes}</p>
            )}
          </div>

          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Durée maximale (min)
            </label>
            <input
              type="number"
              min={1}
              value={form.dureeMaximaleMinutes}
              onChange={(e) => handleFieldChange('dureeMaximaleMinutes', Number(e.target.value))}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-sm"
            />
            {errors.dureeMaximaleMinutes && (
              <p className="text-xs text-rose-500 mt-1">{errors.dureeMaximaleMinutes}</p>
            )}
          </div>

          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Tentatives autorisées
            </label>
            <input
              type="number"
              min={1}
              value={form.tentativesMax}
              onChange={(e) => handleFieldChange('tentativesMax', Number(e.target.value))}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-sm"
            />
            {errors.tentativesMax && (
              <p className="text-xs text-rose-500 mt-1">{errors.tentativesMax}</p>
            )}
          </div>

          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Score minimum (/{SCORE_SCALE_MAX})
            </label>
            <input
              type="number"
              min={0}
              max={SCORE_SCALE_MAX}
              step={0.5}
              value={form.scoreMinimum}
              onChange={(e) => handleFieldChange('scoreMinimum', Number(e.target.value))}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-sm"
            />
            {errors.scoreMinimum && (
              <p className="text-xs text-rose-500 mt-1">{errors.scoreMinimum}</p>
            )}
          </div>

          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Points de récompense (XP)
            </label>
            <input
              type="number"
              min={0}
              step={10}
              value={form.pointsRecompense}
              onChange={(e) => handleFieldChange('pointsRecompense', Number(e.target.value))}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-sm"
            />
          </div>

          <div>
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Statut
            </label>
            <select
              value={form.statut}
              onChange={(e) => handleFieldChange('statut', e.target.value as ChallengeStatus)}
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-sm"
            >
              <option value="BROUILLON">Brouillon</option>
              <option value="A_VALIDER">En attente de validation</option>
              <option value="PUBLIE">Publié</option>
              <option value="ARCHIVE">Archivé</option>
            </select>
          </div>

          <div className="col-span-2 md:col-span-3">
            <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
              Critères de réussite
            </label>
            <input
              type="text"
              value={form.criteresReussite}
              onChange={(e) => handleFieldChange('criteresReussite', e.target.value)}
              placeholder="Conditions d'obtention du défi..."
              className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2 text-sm"
            />
          </div>
        </div>
      </div>

      <div className="flex items-center justify-end gap-3">
        <Button type="button" variant="ghost" onClick={onCancel} leftIcon={<X className="w-4 h-4" />}>
          Annuler
        </Button>
        <Button
          type="submit"
          variant="primary"
          isLoading={isSubmitting}
          leftIcon={<Save className="w-4 h-4" />}
        >
          {submitLabel}
        </Button>
      </div>
    </form>
  )
}
