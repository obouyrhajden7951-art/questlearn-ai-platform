import React, { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { ArrowLeft } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { ChallengeForm } from '../forms/ChallengeForm'
import { challengeService } from '../services/ChallengeService'
import type { ChallengeFormData } from '../types/challenges.types'

export const ChallengeFormPage: React.FC = () => {
  const { id } = useParams<{ id: string }>()
  const navigate = useNavigate()
  const isEditing = Boolean(id)

  const [initialData, setInitialData] = useState<ChallengeFormData | undefined>(undefined)
  const [loading, setLoading] = useState(isEditing)
  const [isSubmitting, setIsSubmitting] = useState(false)

  useEffect(() => {
    if (!id) return
    const load = async () => {
      setLoading(true)
      const challenge = await challengeService.getById(Number(id))
      if (challenge) {
        setInitialData({
          titreDefi: challenge.titreDefi,
          descriptionCourte: challenge.descriptionCourte,
          consigne: challenge.consigne,
          objectifPedagogique: challenge.objectifPedagogique,
          typeDefi: challenge.typeDefi,
          difficulte: challenge.difficulte,
          dureeEstimeeMinutes: challenge.dureeEstimeeMinutes,
          dureeMaximaleMinutes: challenge.dureeMaximaleMinutes,
          tentativesMax: challenge.tentativesMax,
          scoreMinimum: challenge.scoreMinimum,
          pointsRecompense: challenge.pointsRecompense,
          criteresReussite: challenge.criteresReussite,
          statut: challenge.statut,
          idCours: challenge.idCours,
          idChapitre: challenge.idChapitre,
          notions: challenge.notions,
          idSalle: challenge.idSalle,
        })
      }
      setLoading(false)
    }
    load()
  }, [id])

  const handleSubmit = async (data: ChallengeFormData) => {
    try {
      setIsSubmitting(true)
      if (isEditing && id) {
        await challengeService.update(Number(id), data)
        navigate(`/admin/challenges/${id}`)
      } else {
        const created = await challengeService.create(data)
        navigate(`/admin/challenges/${created.idDefi}`)
      }
    } finally {
      setIsSubmitting(false)
    }
  }

  return (
    <div className="max-w-4xl mx-auto space-y-6">
      <div className="flex items-center gap-3">
        <Button
          variant="ghost"
          size="sm"
          onClick={() => navigate('/admin/challenges')}
          leftIcon={<ArrowLeft className="w-4 h-4" />}
        >
          Retour
        </Button>
        <div>
          <h1 className="text-2xl font-black text-gray-900 dark:text-white">
            {isEditing ? 'Modifier le défi pédagogique' : 'Créer un nouveau défi'}
          </h1>
          <p className="text-xs text-gray-500">
            Configurez les consignes, l’association cours/chapitre et les critères de réussite.
          </p>
        </div>
      </div>

      {loading ? (
        <div className="h-96 rounded-2xl bg-white/5 border border-white/10 animate-pulse" />
      ) : (
        <ChallengeForm
          initialData={initialData}
          onSubmit={handleSubmit}
          onCancel={() => navigate('/admin/challenges')}
          isSubmitting={isSubmitting}
          submitLabel={isEditing ? 'Enregistrer les modifications' : 'Créer et configurer'}
        />
      )}
    </div>
  )
}
