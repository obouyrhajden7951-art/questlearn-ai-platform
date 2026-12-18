import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { Modal } from '@/components/ui/Modal'
import { ProgressBar } from '@/components/ui/ProgressBar'
import {
  ArrowLeft,
  CheckCircle2,
  XCircle,
  MessageSquareWarning,
  Users,
  FileText,
  Info,
} from 'lucide-react'
import { challengeValidationService } from '../services/ChallengeValidationService'
import type {
  GroupChallengeSubmission,
  GroupValidationStatus,
} from '../types/challenges.types'

export const ChallengeValidationPage: React.FC = () => {
  const navigate = useNavigate()
  const [submissions, setSubmissions] = useState<GroupChallengeSubmission[]>([])
  const [loading, setLoading] = useState(true)

  // Modal de confirmation d'action
  const [pendingAction, setPendingAction] = useState<{
    submission: GroupChallengeSubmission
    decision: GroupValidationStatus
  } | null>(null)
  const [comment, setComment] = useState('')
  const [processing, setProcessing] = useState(false)

  const load = async () => {
    setLoading(true)
    const data = await challengeValidationService.getGroupSubmissions()
    setSubmissions(data)
    setLoading(false)
  }

  useEffect(() => {
    load()
  }, [])

  const openActionModal = (
    submission: GroupChallengeSubmission,
    decision: GroupValidationStatus
  ) => {
    setPendingAction({ submission, decision })
    setComment('')
  }

  const handleConfirmDecision = async () => {
    if (!pendingAction) return
    setProcessing(true)
    await challengeValidationService.decideGroupSubmission(
      pendingAction.submission.idSoumission,
      pendingAction.decision,
      comment.trim() || undefined
    )
    setProcessing(false)
    setPendingAction(null)
    await load()
  }

  const getStatusBadge = (status: GroupValidationStatus) => {
    switch (status) {
      case 'VALIDE':
        return <Badge variant="success" size="sm">Validé</Badge>
      case 'REFUSE':
        return <Badge variant="danger" size="sm">Refusé</Badge>
      case 'CORRECTION_DEMANDEE':
        return <Badge variant="warning" size="sm">Correction demandée</Badge>
      case 'EN_ATTENTE':
      default:
        return <Badge variant="primary" size="sm">En attente</Badge>
    }
  }

  const getDecisionLabel = (decision: GroupValidationStatus) => {
    switch (decision) {
      case 'VALIDE':
        return 'Valider la soumission'
      case 'REFUSE':
        return 'Refuser la soumission'
      case 'CORRECTION_DEMANDEE':
        return 'Demander une correction'
      default:
        return 'Confirmer'
    }
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center gap-3">
        <Button
          variant="ghost"
          size="sm"
          onClick={() => navigate('/admin/challenges')}
          leftIcon={<ArrowLeft className="w-4 h-4" />}
        >
          Défis
        </Button>
        <div>
          <h1 className="text-2xl font-black text-gray-900 dark:text-white">
            Validation des Challenges de Groupe
          </h1>
          <p className="text-xs text-gray-500">
            Revue des livrables collectifs, validation, refus ou demande de correction.
          </p>
        </div>
      </div>

      {/* Transparence backend */}
      <div className="p-4 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-start gap-3 text-xs text-amber-700 dark:text-amber-300">
        <Info className="w-4 h-4 shrink-0 mt-0.5" />
        <div>
          <strong>Mode Simulé (Endpoint backend absent) :</strong> Le backend PHP dispose de{' '}
          <code>POST /api/admin/defis/{'{id}'}/valider</code> pour valider la définition d’un défi,
          mais aucun endpoint n’existe encore dans <code>routes/api.php</code> pour les soumissions de
          livrables de groupe. Les décisions ci-dessous s’exécutent donc via le service Mock isolé.
        </div>
      </div>

      {loading ? (
        <div className="space-y-4">
          {[1, 2].map((i) => (
            <div key={i} className="h-40 rounded-2xl bg-white/5 animate-pulse" />
          ))}
        </div>
      ) : (
        <div className="space-y-4">
          {submissions.map((sub) => (
            <div
              key={sub.idSoumission}
              className="p-6 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 shadow-sm space-y-4"
            >
              <div className="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-gray-100 dark:border-white/10">
                <div>
                  <div className="flex items-center gap-2">
                    <h3 className="text-base font-bold text-gray-900 dark:text-white">
                      {sub.groupeNom}
                    </h3>
                    {getStatusBadge(sub.statutValidation)}
                    {sub.isSimulated && (
                      <span className="text-[10px] px-2 py-0.5 rounded bg-gray-100 dark:bg-white/10 text-gray-500 font-mono">
                        SIMULÉ
                      </span>
                    )}
                  </div>
                  <p className="text-xs text-indigo-500 font-semibold mt-0.5">{sub.defiTitre}</p>
                </div>

                <span className="text-xs text-gray-400">
                  Soumis le {new Date(sub.dateSoumission).toLocaleString('fr-FR')}
                </span>
              </div>

              <div className="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                <div>
                  <span className="text-gray-400 font-semibold flex items-center gap-1.5 mb-1">
                    <Users className="w-3.5 h-3.5" /> Participants ({sub.participants.length})
                  </span>
                  <div className="flex flex-wrap gap-1">
                    {sub.participants.map((p) => (
                      <span
                        key={p}
                        className="px-2 py-0.5 rounded-md bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300"
                      >
                        {p}
                      </span>
                    ))}
                  </div>
                </div>

                <div>
                  <span className="text-gray-400 font-semibold flex items-center gap-1.5 mb-1">
                    <FileText className="w-3.5 h-3.5" /> Livrables
                  </span>
                  <p className="font-mono text-gray-800 dark:text-gray-200">{sub.livrables}</p>
                </div>

                <div>
                  <div className="flex justify-between mb-1">
                    <span className="text-gray-400 font-semibold">Progression</span>
                    <span className="font-bold">{sub.progressionPourcentage}%</span>
                  </div>
                  <ProgressBar
                    value={sub.progressionPourcentage}
                    variant={sub.progressionPourcentage === 100 ? 'success' : 'primary'}
                    size="sm"
                  />
                </div>
              </div>

              <div className="p-3.5 rounded-xl bg-gray-50 dark:bg-white/5 text-xs text-gray-700 dark:text-gray-300">
                <strong>Résumé du groupe :</strong> {sub.reponsesResume}
              </div>

              {sub.commentaireAdmin && (
                <div className="p-3 rounded-xl bg-indigo-500/10 border border-indigo-500/20 text-xs text-indigo-600 dark:text-indigo-300">
                  <strong>Commentaire administratif :</strong> {sub.commentaireAdmin}
                </div>
              )}

              <div className="flex flex-wrap items-center justify-end gap-2 pt-2">
                <Button
                  variant="outline"
                  size="sm"
                  onClick={() => openActionModal(sub, 'CORRECTION_DEMANDEE')}
                  leftIcon={<MessageSquareWarning className="w-4 h-4 text-amber-500" />}
                >
                  Demander une correction
                </Button>
                <Button
                  variant="danger"
                  size="sm"
                  onClick={() => openActionModal(sub, 'REFUSE')}
                  leftIcon={<XCircle className="w-4 h-4" />}
                >
                  Refuser
                </Button>
                <Button
                  variant="primary"
                  size="sm"
                  onClick={() => openActionModal(sub, 'VALIDE')}
                  leftIcon={<CheckCircle2 className="w-4 h-4" />}
                >
                  Valider
                </Button>
              </div>
            </div>
          ))}
        </div>
      )}

      {/* Modal de confirmation */}
      <Modal
        isOpen={Boolean(pendingAction)}
        onClose={() => !processing && setPendingAction(null)}
        title={pendingAction ? getDecisionLabel(pendingAction.decision) : 'Confirmation'}
        size="md"
      >
        {pendingAction && (
          <div className="space-y-4">
            <p className="text-xs text-gray-600 dark:text-gray-300">
              Confirmez-vous cette décision pour le groupe{' '}
              <strong>{pendingAction.submission.groupeNom}</strong> ?
            </p>
            <div>
              <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                Commentaire pédagogique (optionnel)
              </label>
              <textarea
                rows={3}
                value={comment}
                onChange={(e) => setComment(e.target.value)}
                placeholder="Précisez les points forts ou les corrections attendues..."
                className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] p-3 text-xs"
              />
            </div>
            <div className="flex justify-end gap-2">
              <Button
                variant="ghost"
                size="sm"
                onClick={() => setPendingAction(null)}
                disabled={processing}
              >
                Annuler
              </Button>
              <Button
                variant={pendingAction.decision === 'REFUSE' ? 'danger' : 'primary'}
                size="sm"
                onClick={handleConfirmDecision}
                isLoading={processing}
              >
                Confirmer la décision
              </Button>
            </div>
          </div>
        )}
      </Modal>
    </div>
  )
}
