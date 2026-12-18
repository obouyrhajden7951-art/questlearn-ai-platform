import React, { useCallback, useEffect, useState } from 'react'
import { Bell, CheckCheck, Gavel, Loader2 } from 'lucide-react'
import { Alert } from '@/components/ui/Alert'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card'
import { Select } from '@/components/ui/Select'
import { Textarea } from '@/components/ui/Textarea'
import { notificationsApi, type AdminNotification, type DecisionType } from '../services/notificationsApi'

/**
 * Centre de notifications administratives (alertes d'échecs répétés et décisions).
 * Données réelles uniquement via /api/admin/notifications.
 */

const DECISION_LABELS: Record<string, string> = {
  NOUVELLE_TENTATIVE: 'Nouvelle tentative',
  DEBLOCAGE: 'Déblocage',
}

function statutVariant(statut?: string): 'success' | 'warning' | 'default' {
  if (statut && statut.includes('TRAIT')) return 'success'
  if (statut && statut.includes('LUE')) return 'default'
  return 'warning'
}

export const AdminNotificationsPage: React.FC = () => {
  const [items, setItems] = useState<AdminNotification[]>([])
  const [page, setPage] = useState(1)
  const [lastPage, setLastPage] = useState(1)
  const [total, setTotal] = useState(0)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [pageError, setPageError] = useState<string | null>(null)
  const [selected, setSelected] = useState<AdminNotification | null>(null)

  const [decisionType, setDecisionType] = useState<DecisionType>('NOUVELLE_TENTATIVE')
  const [justification, setJustification] = useState('')

  const load = useCallback(async (targetPage: number) => {
    setLoading(true)
    setPageError(null)
    try {
      const result = await notificationsApi.listNotifications(targetPage, 20)
      setItems(result.items)
      setPage(result.currentPage)
      setLastPage(result.lastPage)
      setTotal(result.total)
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de charger les notifications.')
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void load(1)
  }, [load])

  const openDetail = async (notification: AdminNotification) => {
    setPageError(null)
    try {
      setSelected(await notificationsApi.getNotification(notification.idNotification))
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de charger le détail de la notification.')
    }
  }

  const handleMarkRead = async () => {
    if (selected === null || saving) return
    setSaving(true)
    setPageError(null)
    try {
      const updated = await notificationsApi.markAsRead(selected.idNotification)
      setSelected(updated)
      setItems((prev) => prev.map((n) => (n.idNotification === updated.idNotification ? updated : n)))
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible de marquer la notification comme lue.')
    } finally {
      setSaving(false)
    }
  }

  const handleDecision = async () => {
    if (selected === null || justification.trim().length < 5 || saving) return
    setSaving(true)
    setPageError(null)
    try {
      await notificationsApi.createDecision({
        idNotification: selected.idNotification,
        typeDecision: decisionType,
        justification: justification.trim(),
      })
      setJustification('')
      setSelected(await notificationsApi.getNotification(selected.idNotification))
      await load(page)
    } catch (err) {
      setPageError(err instanceof Error ? err.message : 'Impossible d\'enregistrer la décision administrative.')
    } finally {
      setSaving(false)
    }
  }

  const isTraitee = (n?: AdminNotification | null): boolean => Boolean(n?.decision) || Boolean(n?.statutNotificationAdmin?.includes('TRAIT'))

  return (
    <div className="space-y-6 animate-fadeIn">
      <div>
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2F6BFF]/15 border border-[#2F6BFF]/30 text-[#2F6BFF] dark:text-[#A5B4FC] text-xs font-bold mb-2">
          <Bell className="w-3.5 h-3.5" />
          Supervision
        </div>
        <h1 className="text-2xl font-extrabold tracking-tight text-[#0F172A] dark:text-white">Notifications administratives</h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Alertes liées aux étudiants (notamment les échecs répétés) et décisions prises par l'administration.
        </p>
      </div>

      {pageError && (
        <Alert variant="error" title="Action impossible">
          {pageError}
        </Alert>
      )}

      <div className="grid gap-6 xl:grid-cols-2 items-start">
        <Card>
          <CardHeader>
            <CardTitle>Liste des notifications</CardTitle>
            <CardDescription>{total} notification(s) au total</CardDescription>
          </CardHeader>
          {loading ? (
            <p className="flex items-center gap-2 text-sm text-gray-500"><Loader2 className="w-4 h-4 animate-spin" /> Chargement des notifications…</p>
          ) : items.length === 0 ? (
            <p className="text-sm text-gray-500 dark:text-gray-400">Aucune notification pour le moment.</p>
          ) : (
            <div className="space-y-2">
              {items.map((notification) => (
                <button
                  key={notification.idNotification}
                  type="button"
                  onClick={() => void openDetail(notification)}
                  className={`w-full text-left rounded-xl border px-3 py-2.5 text-xs transition hover:border-[#2F6BFF]/50 ${
                    selected?.idNotification === notification.idNotification
                      ? 'border-[#2F6BFF]/60 bg-[#2F6BFF]/10'
                      : 'border-[#E2E6F0] dark:border-[#1F3068] bg-white/5'
                  }`}
                >
                  <span className="flex flex-wrap items-center justify-between gap-2">
                    <span className="font-semibold text-[#0F172A] dark:text-white">
                      {notification.etudiant?.nomComplet ?? `Étudiant #${notification.idUtilisateurEtudiant}`}
                    </span>
                    <Badge size="sm" variant={statutVariant(notification.statutNotificationAdmin)}>
                      {notification.statutNotificationAdmin}
                    </Badge>
                  </span>
                  <span className="mt-1 block text-gray-500 dark:text-gray-400 line-clamp-2">{notification.message}</span>
                  <span className="mt-1 block text-gray-400">
                    {notification.dateCreationNotificationAdmin
                      ? new Date(notification.dateCreationNotificationAdmin).toLocaleString('fr-FR')
                      : '—'}
                    {notification.decision ? ` · Décision : ${DECISION_LABELS[notification.decision.typeDecision] ?? notification.decision.typeDecision}` : ''}
                  </span>
                </button>
              ))}
              <div className="flex items-center justify-between pt-2">
                <Button size="sm" variant="outline" disabled={page <= 1 || loading} onClick={() => void load(page - 1)}>
                  Précédent
                </Button>
                <span className="text-xs text-gray-500">Page {page} / {lastPage}</span>
                <Button size="sm" variant="outline" disabled={page >= lastPage || loading} onClick={() => void load(page + 1)}>
                  Suivant
                </Button>
              </div>
            </div>
          )}
        </Card>

        <Card glow="primary">
          <CardHeader>
            <CardTitle>Détail de la notification</CardTitle>
            <CardDescription>Marquage comme lue et décision administrative tracée côté serveur.</CardDescription>
          </CardHeader>
          {selected === null ? (
            <p className="text-sm text-gray-500 dark:text-gray-400">Sélectionnez une notification pour voir son détail.</p>
          ) : (
            <div className="space-y-4 text-sm">
              <div className="flex flex-wrap items-center gap-2">
                <Badge variant={statutVariant(selected.statutNotificationAdmin)}>{selected.statutNotificationAdmin}</Badge>
                {selected.defi && <Badge variant="accent">Défi : {selected.defi.titreDefi}</Badge>}
              </div>
              <p className="whitespace-pre-wrap text-[#0F172A] dark:text-[#F1F3F9]">{selected.message}</p>
              <div className="grid gap-1 text-xs text-gray-500 dark:text-gray-400">
                <p>Étudiant : {selected.etudiant ? `${selected.etudiant.nomComplet} (${selected.etudiant.email})` : `#${selected.idUtilisateurEtudiant}`}</p>
                <p>Créée le : {selected.dateCreationNotificationAdmin ? new Date(selected.dateCreationNotificationAdmin).toLocaleString('fr-FR') : '—'}</p>
                {selected.decision && (
                  <p>
                    Décision existante : <strong>{DECISION_LABELS[selected.decision.typeDecision] ?? selected.decision.typeDecision}</strong>
                    {selected.decision.dateDecision ? ` le ${new Date(selected.decision.dateDecision).toLocaleDateString('fr-FR')}` : ''}
                    <br />« {selected.decision.justification} »
                  </p>
                )}
              </div>

              {!isTraitee(selected) ? (
                <div className="space-y-3 rounded-xl border border-[#2F6BFF]/30 bg-[#2F6BFF]/5 p-3">
                  <p className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-gray-500">
                    <Gavel className="w-4 h-4" /> Prendre une décision
                  </p>
                  <Select
                    label="Type de décision"
                    options={[
                      { value: 'NOUVELLE_TENTATIVE', label: 'Autoriser une nouvelle tentative' },
                      { value: 'DEBLOCAGE', label: 'Débloquer l\'étudiant' },
                    ]}
                    value={decisionType}
                    onChange={(e) => setDecisionType(e.target.value as DecisionType)}
                  />
                  <Textarea
                    label="Justification (5 caractères minimum)"
                    required
                    rows={3}
                    maxLength={2000}
                    value={justification}
                    onChange={(e) => setJustification(e.target.value)}
                  />
                  <div className="flex flex-wrap gap-2">
                    <Button size="sm" onClick={() => void handleDecision()} isLoading={saving} disabled={justification.trim().length < 5}>
                      Enregistrer la décision
                    </Button>
                    <Button size="sm" variant="outline" onClick={() => void handleMarkRead()} disabled={saving} leftIcon={<CheckCheck className="w-4 h-4" />}>
                      Marquer comme lue
                    </Button>
                  </div>
                </div>
              ) : (
                <Alert variant="success" title="Traitée">
                  Cette notification a déjà fait l'objet d'une décision administrative.
                </Alert>
              )}
            </div>
          )}
        </Card>
      </div>
    </div>
  )
}

export default AdminNotificationsPage
