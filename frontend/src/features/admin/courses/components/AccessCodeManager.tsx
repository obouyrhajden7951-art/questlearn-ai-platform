import React, { useEffect, useState } from 'react'
import { KeyRound, RefreshCw, Ban, Users, Copy, Check, Plus } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { Input } from '@/components/ui/Input'
import { Card } from '@/components/ui/Card'
import { Modal } from '@/components/ui/Modal'
import { accessCodeApi, type AdminAccessCode, type AccessCodeUsage } from '../services/accessCodeApi'
import { courseApiErrorMessage } from '../services/courseApi'

interface AccessCodeManagerProps {
  idCours: number
}

export const AccessCodeManager: React.FC<AccessCodeManagerProps> = ({ idCours }) => {
  const [codes, setCodes] = useState<AdminAccessCode[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [revealedCode, setRevealedCode] = useState<string | null>(null)
  const [copied, setCopied] = useState(false)

  const [createOpen, setCreateOpen] = useState(false)
  const [libelle, setLibelle] = useState('')
  const [dateExpiration, setDateExpiration] = useState('')
  const [maxUtilisations, setMaxUtilisations] = useState('')
  const [saving, setSaving] = useState(false)

  const [usagesModal, setUsagesModal] = useState<{ code: AdminAccessCode; items: AccessCodeUsage[] } | null>(null)

  const load = async () => {
    setLoading(true)
    setError('')
    try {
      setCodes(await accessCodeApi.list({ idCours }))
    } catch (err) {
      setError(courseApiErrorMessage(err, 'Impossible de charger les codes d’accès.'))
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [idCours])

  const handleGenerate = async () => {
    setSaving(true)
    setError('')
    try {
      const res = await accessCodeApi.generate({
        idCours,
        libelle: libelle.trim() || undefined,
        dateExpiration: dateExpiration || null,
        maxUtilisations: maxUtilisations ? Number(maxUtilisations) : null,
        activerProtectionCours: true,
      })
      setRevealedCode(res.codeEnClair)
      setCreateOpen(false)
      setLibelle('')
      setDateExpiration('')
      setMaxUtilisations('')
      await load()
    } catch (err) {
      setError(courseApiErrorMessage(err, 'Erreur lors de la génération du code.'))
    } finally {
      setSaving(false)
    }
  }

  const handleRenew = async (id: number) => {
    setSaving(true)
    try {
      const res = await accessCodeApi.renew(id)
      setRevealedCode(res.codeEnClair)
      await load()
    } catch (err) {
      setError(courseApiErrorMessage(err, 'Impossible de renouveler le code.'))
    } finally {
      setSaving(false)
    }
  }

  const handleDeactivate = async (id: number) => {
    setSaving(true)
    try {
      await accessCodeApi.deactivate(id)
      await load()
    } catch (err) {
      setError(courseApiErrorMessage(err, 'Impossible de désactiver le code.'))
    } finally {
      setSaving(false)
    }
  }

  const openUsages = async (code: AdminAccessCode) => {
    try {
      const items = await accessCodeApi.usages(code.idCodeAcces)
      setUsagesModal({ code, items })
    } catch (err) {
      setError(courseApiErrorMessage(err, 'Impossible de charger les utilisations.'))
    }
  }

  const copyCode = async () => {
    if (!revealedCode) return
    await navigator.clipboard.writeText(revealedCode)
    setCopied(true)
    setTimeout(() => setCopied(false), 2000)
  }

  return (
    <Card className="p-5 space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h3 className="text-base font-bold flex items-center gap-2">
            <KeyRound className="w-4 h-4 text-[#6366F1]" /> Codes d’accès sécurisés au cours
          </h3>
          <p className="text-xs text-gray-500">
            Les codes sont hachés côté serveur. Un étudiant doit aussi appartenir à un groupe autorisé.
          </p>
        </div>
        <Button size="sm" variant="primary" leftIcon={<Plus className="w-4 h-4" />} onClick={() => setCreateOpen(true)}>
          Générer un code
        </Button>
      </div>

      {error && <p role="alert" className="text-xs text-red-600 bg-red-50 p-2.5 rounded-xl">{error}</p>}

      {revealedCode && (
        <div className="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-300 dark:border-emerald-700 flex flex-wrap items-center justify-between gap-3">
          <div>
            <p className="text-xs font-bold text-emerald-800 dark:text-emerald-300">
              Nouveau code d’accès généré (affiché une seule fois) :
            </p>
            <code className="text-base font-black tracking-wider text-emerald-900 dark:text-white">{revealedCode}</code>
          </div>
          <Button size="sm" variant="outline" leftIcon={copied ? <Check className="w-4 h-4" /> : <Copy className="w-4 h-4" />} onClick={() => void copyCode()}>
            {copied ? 'Copié' : 'Copier'}
          </Button>
        </div>
      )}

      {loading ? (
        <p className="text-xs text-gray-400">Chargement des codes...</p>
      ) : codes.length === 0 ? (
        <p className="text-xs text-gray-500">Aucun code d’accès généré pour ce cours.</p>
      ) : (
        <div className="space-y-2">
          {codes.map((c) => (
            <div key={c.idCodeAcces} className="flex flex-wrap items-center justify-between gap-3 border rounded-xl p-3 text-xs">
              <div className="space-y-0.5">
                <div className="flex items-center gap-2">
                  <code className="font-bold">{c.prefixeCode}</code>
                  <Badge variant={c.estActif && !c.estExpire ? 'success' : 'danger'} size="sm">
                    {!c.estActif ? 'DÉSACTIVÉ' : c.estExpire ? 'EXPIRÉ' : 'ACTIF'}
                  </Badge>
                  {c.libelle && <span className="font-semibold">{c.libelle}</span>}
                </div>
                <p className="text-gray-500">
                  Utilisations : {c.nbUtilisations}
                  {c.maxUtilisations ? ` / ${c.maxUtilisations}` : ' (illimité)'}
                  {c.dateExpiration ? ` · Expire le ${c.dateExpiration.slice(0, 10)}` : ''}
                </p>
              </div>
              <div className="flex items-center gap-1.5">
                <Button size="sm" variant="ghost" leftIcon={<Users className="w-3.5 h-3.5" />} onClick={() => void openUsages(c)}>
                  Utilisations
                </Button>
                <Button size="sm" variant="outline" leftIcon={<RefreshCw className="w-3.5 h-3.5" />} disabled={saving} onClick={() => void handleRenew(c.idCodeAcces)}>
                  Renouveler
                </Button>
                {c.estActif && (
                  <Button size="sm" variant="ghost" leftIcon={<Ban className="w-3.5 h-3.5 text-red-500" />} disabled={saving} onClick={() => void handleDeactivate(c.idCodeAcces)}>
                    Désactiver
                  </Button>
                )}
              </div>
            </div>
          ))}
        </div>
      )}

      <Modal
        isOpen={createOpen}
        onClose={() => !saving && setCreateOpen(false)}
        title="Générer un code d’accès"
        footer={
          <>
            <Button variant="ghost" onClick={() => setCreateOpen(false)} disabled={saving}>Annuler</Button>
            <Button variant="primary" onClick={() => void handleGenerate()} isLoading={saving}>Générer</Button>
          </>
        }
      >
        <div className="space-y-4">
          <Input label="Libellé (optionnel)" value={libelle} onChange={(e) => setLibelle(e.target.value)} placeholder="Ex: Session Automne 2026" />
          <Input label="Date d’expiration (optionnel)" type="datetime-local" value={dateExpiration} onChange={(e) => setDateExpiration(e.target.value)} />
          <Input label="Nombre maximal d’utilisations (optionnel)" type="number" min={1} value={maxUtilisations} onChange={(e) => setMaxUtilisations(e.target.value)} />
        </div>
      </Modal>

      <Modal
        isOpen={usagesModal !== null}
        onClose={() => setUsagesModal(null)}
        title={`Utilisations — ${usagesModal?.code.prefixeCode ?? ''}`}
        footer={<Button variant="ghost" onClick={() => setUsagesModal(null)}>Fermer</Button>}
      >
        {usagesModal && (
          usagesModal.items.length === 0 ? (
            <p className="text-xs text-gray-500">Aucune utilisation enregistrée pour ce code.</p>
          ) : (
            <ul className="space-y-2 text-xs">
              {usagesModal.items.map((u) => (
                <li key={u.idUtilisationCode} className="flex justify-between border rounded-lg p-2.5">
                  <span>
                    <strong>{u.etudiant?.nomComplet ?? 'Étudiant'}</strong> ({u.etudiant?.email})
                  </span>
                  <span className="text-gray-400">{u.dateUtilisation?.slice(0, 16).replace('T', ' ')}</span>
                </li>
              ))}
            </ul>
          )
        )}
      </Modal>
    </Card>
  )
}
