import { useEffect, useState } from 'react'
import { Card, CardHeader, CardContent } from '@/components/ui/Card'
import { DataTable, TableActions } from '@/components/ui/DataTable'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { SearchInput } from '@/components/ui/SearchInput'
import { Input } from '@/components/ui/Input'
import { Textarea } from '@/components/ui/Textarea'
import { Select } from '@/components/ui/Select'
import { Modal } from '@/components/ui/Modal'
import { Skeleton } from '@/components/ui/Skeleton'
import { EmptyState } from '@/components/ui/EmptyState'
import { Toast } from '@/components/ui/Toast'
import {
  UserPlus,
  UserCheck,
  UserX,
  Edit,
  Eye,
  Users,
  Clock,
  ShieldAlert,
  RotateCcw,
  History,
} from 'lucide-react'
import {
  listStudents,
  listInscriptions,
  getStudent,
  createStudent,
  updateStudent,
  validerCompteEtudiant,
  refuserCompteEtudiant,
  suspendreCompteEtudiant,
  reactiverCompteEtudiant,
  getDecisionsCompte,
  changerGroupeEtudiant,
  getStudentStats,
  listGroups,
  courseApiErrorMessage,
  type AccountDecisionHistoryItem,
  type AccountStatus,
  type AdminStudent,
  type AdminGroup,
} from '../people/services/adminPeopleApi'

const emptyForm = { nomUtilisateur: '', prenomUtilisateur: '', email: '', motDePasse: '' }

type DecisionModalAction = 'valider' | 'refuser' | 'suspendre' | 'reactiver'

const STATUS_BADGE: Record<AccountStatus, { label: string; variant: 'warning' | 'success' | 'danger' | 'default' }> = {
  EN_ATTENTE: { label: 'EN ATTENTE', variant: 'warning' },
  VALIDE: { label: 'VALIDÉ', variant: 'success' },
  REFUSE: { label: 'REFUSÉ', variant: 'danger' },
  SUSPENDU: { label: 'SUSPENDU', variant: 'danger' },
}

export const AdminStudentsView = () => {
  const [activeTab, setActiveTab] = useState<'ALL' | 'PENDING'>('ALL')
  const [students, setStudents] = useState<AdminStudent[]>([])
  const [pendingCount, setPendingCount] = useState(0)
  const [meta, setMeta] = useState({ current_page: 1, last_page: 1, total: 0 })
  const [groups, setGroups] = useState<AdminGroup[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [searchTerm, setSearchTerm] = useState('')
  const [debouncedSearch, setDebouncedSearch] = useState('')
  const [statutFilter, setStatutFilter] = useState('')
  const [groupeFilter, setGroupeFilter] = useState('')
  const [page, setPage] = useState(1)

  const [createOpen, setCreateOpen] = useState(false)
  const [createForm, setCreateForm] = useState(emptyForm)
  const [createGroupeId, setCreateGroupeId] = useState('')
  const [editing, setEditing] = useState<AdminStudent | null>(null)
  const [editForm, setEditForm] = useState({ nomUtilisateur: '', prenomUtilisateur: '', email: '' })
  const [detail, setDetail] = useState<AdminStudent | null>(null)
  const [detailStats, setDetailStats] = useState<Record<string, unknown> | null>(null)
  const [detailDecisions, setDetailDecisions] = useState<AccountDecisionHistoryItem[]>([])
  const [detailGroupeId, setDetailGroupeId] = useState('')

  const [decisionTarget, setDecisionTarget] = useState<{
    student: AdminStudent
    action: DecisionModalAction
  } | null>(null)
  const [decisionMotif, setDecisionMotif] = useState('')

  const [saving, setSaving] = useState(false)
  const [toast, setToast] = useState<{ title: string; message: string; variant: 'success' | 'error' } | null>(null)

  useEffect(() => {
    const t = setTimeout(() => setDebouncedSearch(searchTerm.trim()), 400)
    return () => clearTimeout(t)
  }, [searchTerm])

  const loadPendingBadge = async () => {
    try {
      const res = await listInscriptions({ statutCompte: 'EN_ATTENTE', per_page: 1 })
      setPendingCount(res.meta.total)
    } catch {
      /* compteur best-effort */
    }
  }

  const load = async () => {
    setLoading(true)
    setError('')
    try {
      const res =
        activeTab === 'PENDING'
          ? await listInscriptions({
              search: debouncedSearch || undefined,
              statutCompte: 'EN_ATTENTE',
              page,
              per_page: 15,
            })
          : await listStudents({
              search: debouncedSearch || undefined,
              statutCompte: statutFilter || undefined,
              idGroupe: groupeFilter || undefined,
              page,
              per_page: 15,
            })
      setStudents(res.students)
      setMeta(res.meta)
      void loadPendingBadge()
    } catch (cause) {
      setStudents([])
      setError(courseApiErrorMessage(cause, 'Impossible de charger les étudiants.'))
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [activeTab, debouncedSearch, statutFilter, groupeFilter, page])

  useEffect(() => {
    listGroups().then(setGroups).catch(() => setGroups([]))
  }, [])

  const notify = (message: string) => setToast({ title: 'Comptes étudiants', message, variant: 'success' })

  const submitCreate = async () => {
    if (saving) return
    setSaving(true)
    setError('')
    try {
      const created = await createStudent(createForm)
      if (createGroupeId) {
        await changerGroupeEtudiant(created.idUtilisateur, Number(createGroupeId))
      }
      setCreateOpen(false)
      setCreateForm(emptyForm)
      setCreateGroupeId('')
      notify('Étudiant créé avec succès.')
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de créer l’étudiant.'))
    } finally {
      setSaving(false)
    }
  }

  const submitEdit = async () => {
    if (!editing || saving) return
    setSaving(true)
    setError('')
    try {
      await updateStudent(editing.idUtilisateur, editForm)
      setEditing(null)
      notify('Étudiant mis à jour.')
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de mettre à jour l’étudiant.'))
    } finally {
      setSaving(false)
    }
  }

  const openDecisionModal = (student: AdminStudent, action: DecisionModalAction) => {
    setDecisionTarget({ student, action })
    setDecisionMotif('')
    setError('')
  }

  const submitDecision = async () => {
    if (!decisionTarget || saving) return
    const { student, action } = decisionTarget
    if ((action === 'refuser' || action === 'suspendre') && decisionMotif.trim().length < 3) {
      setError('Veuillez saisir un motif explicite (3 caractères minimum).')
      return
    }
    setSaving(true)
    setError('')
    try {
      if (action === 'valider') {
        await validerCompteEtudiant(student.idUtilisateur, decisionMotif.trim() || undefined)
        notify(`Compte de ${student.prenomUtilisateur} ${student.nomUtilisateur} validé.`)
      } else if (action === 'refuser') {
        await refuserCompteEtudiant(student.idUtilisateur, decisionMotif.trim())
        notify(`Demande de ${student.prenomUtilisateur} ${student.nomUtilisateur} refusée.`)
      } else if (action === 'suspendre') {
        await suspendreCompteEtudiant(student.idUtilisateur, decisionMotif.trim())
        notify(`Compte de ${student.prenomUtilisateur} ${student.nomUtilisateur} suspendu.`)
      } else {
        await reactiverCompteEtudiant(student.idUtilisateur, decisionMotif.trim() || undefined)
        notify(`Compte de ${student.prenomUtilisateur} ${student.nomUtilisateur} réactivé.`)
      }
      setDecisionTarget(null)
      setDecisionMotif('')
      await load()
      if (detail && detail.idUtilisateur === student.idUtilisateur) {
        void openDetail(student)
      }
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’enregistrer la décision.'))
    } finally {
      setSaving(false)
    }
  }

  const openDetail = async (student: AdminStudent) => {
    setError('')
    try {
      const [full, stats, decisions] = await Promise.all([
        getStudent(student.idUtilisateur),
        getStudentStats(student.idUtilisateur).catch(() => null),
        getDecisionsCompte(student.idUtilisateur).catch(() => []),
      ])
      setDetail(full)
      setDetailStats(stats)
      setDetailDecisions(decisions)
      setDetailGroupeId(full.groupeActuel ? String(full.groupeActuel.idGroupe) : '')
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de charger le détail de l’étudiant.'))
    }
  }

  const submitChangerGroupe = async () => {
    if (!detail || !detailGroupeId || saving) return
    setSaving(true)
    setError('')
    try {
      await changerGroupeEtudiant(detail.idUtilisateur, Number(detailGroupeId))
      notify('Groupe mis à jour.')
      setDetail(null)
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de changer le groupe.'))
    } finally {
      setSaving(false)
    }
  }

  const statusOf = (s: AdminStudent): AccountStatus =>
    s.statutCompte ?? (s.statutUtilisateur ? 'VALIDE' : 'SUSPENDU')

  const statutOptions = [
    { value: '', label: 'Tous les statuts' },
    { value: 'EN_ATTENTE', label: 'En attente' },
    { value: 'VALIDE', label: 'Validés' },
    { value: 'REFUSE', label: 'Refusés' },
    { value: 'SUSPENDU', label: 'Suspendus' },
  ]
  const groupeOptions = [
    { value: '', label: 'Tous les groupes' },
    ...groups.map((g) => ({ value: String(g.idGroupe), label: g.nomGroupe })),
  ]

  const decisionModalTitle: Record<DecisionModalAction, string> = {
    valider: 'Valider le compte étudiant',
    refuser: 'Refuser la demande d’inscription',
    suspendre: 'Suspendre le compte étudiant',
    reactiver: 'Réactiver le compte étudiant',
  }

  return (
    <div className="space-y-6">
      {toast && (
        <div className="fixed bottom-6 right-6 z-50">
          <Toast id="students-toast" {...toast} onClose={() => setToast(null)} />
        </div>
      )}

      {/* Modal décision administrative sur compte */}
      <Modal
        isOpen={decisionTarget !== null}
        onClose={() => !saving && setDecisionTarget(null)}
        title={decisionTarget ? decisionModalTitle[decisionTarget.action] : ''}
        description={
          decisionTarget
            ? `${decisionTarget.student.prenomUtilisateur} ${decisionTarget.student.nomUtilisateur} (${decisionTarget.student.email})`
            : ''
        }
        footer={
          <>
            <Button variant="ghost" onClick={() => setDecisionTarget(null)} disabled={saving}>
              Annuler
            </Button>
            <Button
              variant={
                decisionTarget?.action === 'refuser' || decisionTarget?.action === 'suspendre'
                  ? 'danger'
                  : 'primary'
              }
              onClick={() => void submitDecision()}
              isLoading={saving}
            >
              Confirmer la décision
            </Button>
          </>
        }
      >
        <div className="space-y-4">
          <p className="text-xs text-gray-500">
            Cette décision sera enregistrée dans l’historique de conformité et notifiée à l’étudiant.
          </p>
          <Textarea
            label={
              decisionTarget?.action === 'refuser' || decisionTarget?.action === 'suspendre'
                ? 'Motif obligatoire'
                : 'Commentaire / motif (optionnel)'
            }
            required={decisionTarget?.action === 'refuser' || decisionTarget?.action === 'suspendre'}
            rows={3}
            value={decisionMotif}
            onChange={(e) => setDecisionMotif(e.target.value)}
            placeholder="Précisez la raison de cette décision administrative..."
          />
        </div>
      </Modal>

      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">
            Gestion des Étudiants & Validations
          </h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Validation des inscriptions, contrôle des statuts, affectations de groupes et historique des décisions.
          </p>
        </div>
        <Button
          variant="primary"
          size="sm"
          leftIcon={<UserPlus className="w-4 h-4" />}
          onClick={() => {
            setCreateForm(emptyForm)
            setCreateGroupeId('')
            setCreateOpen(true)
          }}
        >
          Ajouter un étudiant
        </Button>
      </div>

      {/* Onglets Tous vs Demandes en attente */}
      <div className="flex flex-wrap gap-2">
        <Button
          size="sm"
          variant={activeTab === 'ALL' ? 'primary' : 'outline'}
          onClick={() => {
            setActiveTab('ALL')
            setPage(1)
          }}
          leftIcon={<Users className="w-4 h-4" />}
        >
          Tous les comptes
        </Button>
        <Button
          size="sm"
          variant={activeTab === 'PENDING' ? 'primary' : 'outline'}
          onClick={() => {
            setActiveTab('PENDING')
            setPage(1)
          }}
          leftIcon={<Clock className="w-4 h-4" />}
        >
          Demandes d’inscription
          {pendingCount > 0 && (
            <span className="ml-2 px-1.5 py-0.5 rounded-full text-[10px] font-black bg-amber-500 text-white">
              {pendingCount}
            </span>
          )}
        </Button>
      </div>

      {error && (
        <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">
          {error}
        </p>
      )}

      <Card>
        <CardHeader className="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-4">
          <div className="w-full xl:w-80">
            <SearchInput
              value={searchTerm}
              onChange={(e) => {
                setSearchTerm(e.target.value)
                setPage(1)
              }}
              onClear={() => {
                setSearchTerm('')
                setPage(1)
              }}
              placeholder="Rechercher par nom, prénom, email..."
            />
          </div>
          <div className="flex flex-wrap items-center gap-2">
            {activeTab === 'ALL' && (
              <>
                <div className="w-44">
                  <Select
                    options={statutOptions}
                    value={statutFilter}
                    onChange={(e) => {
                      setStatutFilter(e.target.value)
                      setPage(1)
                    }}
                  />
                </div>
                <div className="w-52">
                  <Select
                    options={groupeOptions}
                    value={groupeFilter}
                    onChange={(e) => {
                      setGroupeFilter(e.target.value)
                      setPage(1)
                    }}
                  />
                </div>
              </>
            )}
            <Badge variant="primary">{meta.total} compte(s)</Badge>
          </div>
        </CardHeader>
        <CardContent className="p-0">
          {loading ? (
            <div className="space-y-3 p-4">
              {[1, 2, 3].map((n) => (
                <Skeleton key={n} className="h-14 rounded-xl" />
              ))}
            </div>
          ) : students.length === 0 ? (
            <EmptyState
              title={activeTab === 'PENDING' ? 'Aucune demande en attente' : 'Aucun étudiant'}
              description={
                activeTab === 'PENDING'
                  ? 'Toutes les demandes d’inscription ont été traitées.'
                  : 'Aucun compte ne correspond à ces filtres.'
              }
              icon={<Users className="h-10 w-10 text-gray-400" />}
            />
          ) : (
            <DataTable
              keyExtractor={(s: AdminStudent) => s.idUtilisateur}
              data={students}
              columns={[
                {
                  header: 'Étudiant',
                  accessor: (s: AdminStudent) => (
                    <div className="flex items-center gap-3">
                      <div className="w-8 h-8 rounded-full bg-[#6366F1]/10 text-[#6366F1] font-bold text-xs flex items-center justify-center">
                        {s.prenomUtilisateur?.[0] ?? ''}
                        {s.nomUtilisateur?.[0] ?? ''}
                      </div>
                      <div>
                        <p className="font-bold text-sm text-[#0F172A] dark:text-white">
                          {s.prenomUtilisateur} {s.nomUtilisateur}
                        </p>
                        <p className="text-xs text-gray-500">{s.email}</p>
                        {(s.niveauEtude || s.etablissement) && (
                          <p className="text-[11px] text-gray-400">
                            {[s.niveauEtude, s.etablissement].filter(Boolean).join(' · ')}
                          </p>
                        )}
                      </div>
                    </div>
                  ),
                },
                {
                  header: 'Groupe',
                  accessor: (s: AdminStudent) => (
                    <Badge variant={s.groupeActuel ? 'default' : 'warning'} size="sm">
                      {s.groupeActuel?.nomGroupe ?? 'Non affecté'}
                    </Badge>
                  ),
                },
                {
                  header: 'Statut',
                  accessor: (s: AdminStudent) => {
                    const st = statusOf(s)
                    const badge = STATUS_BADGE[st] ?? STATUS_BADGE.SUSPENDU
                    return (
                      <Badge variant={badge.variant} size="sm">
                        {badge.label}
                      </Badge>
                    )
                  },
                },
                {
                  header: 'Actions',
                  align: 'right',
                  accessor: (s: AdminStudent) => {
                    const st = statusOf(s)
                    return (
                      <TableActions>
                        <Button
                          variant="ghost"
                          size="sm"
                          isIconOnly
                          aria-label="Voir le détail"
                          title="Voir la fiche et l'historique"
                          onClick={() => void openDetail(s)}
                        >
                          <Eye className="w-4 h-4" />
                        </Button>
                        {st === 'EN_ATTENTE' && (
                          <>
                            <Button
                              variant="ghost"
                              size="sm"
                              isIconOnly
                              aria-label="Valider"
                              title="Valider le compte"
                              className="text-[#10B981]"
                              onClick={() => openDecisionModal(s, 'valider')}
                            >
                              <UserCheck className="w-4 h-4" />
                            </Button>
                            <Button
                              variant="ghost"
                              size="sm"
                              isIconOnly
                              aria-label="Refuser"
                              title="Refuser la demande"
                              className="text-[#EF4444]"
                              onClick={() => openDecisionModal(s, 'refuser')}
                            >
                              <UserX className="w-4 h-4" />
                            </Button>
                          </>
                        )}
                        {st === 'VALIDE' && (
                          <Button
                            variant="ghost"
                            size="sm"
                            isIconOnly
                            aria-label="Suspendre"
                            title="Suspendre le compte"
                            className="text-[#EF4444]"
                            onClick={() => openDecisionModal(s, 'suspendre')}
                          >
                            <ShieldAlert className="w-4 h-4" />
                          </Button>
                        )}
                        {(st === 'SUSPENDU' || st === 'REFUSE') && (
                          <Button
                            variant="ghost"
                            size="sm"
                            isIconOnly
                            aria-label="Réactiver"
                            title="Réactiver / valider le compte"
                            className="text-[#10B981]"
                            onClick={() => openDecisionModal(s, 'reactiver')}
                          >
                            <RotateCcw className="w-4 h-4" />
                          </Button>
                        )}
                        <Button
                          variant="ghost"
                          size="sm"
                          isIconOnly
                          aria-label="Modifier"
                          title="Modifier"
                          onClick={() => {
                            setEditing(s)
                            setEditForm({
                              nomUtilisateur: s.nomUtilisateur,
                              prenomUtilisateur: s.prenomUtilisateur,
                              email: s.email,
                            })
                          }}
                        >
                          <Edit className="w-4 h-4" />
                        </Button>
                      </TableActions>
                    )
                  },
                },
              ]}
            />
          )}
          {meta.last_page > 1 && (
            <div className="flex items-center justify-between p-4 border-t">
              <span className="text-xs text-gray-500">
                Page {meta.current_page} / {meta.last_page}
              </span>
              <div className="flex gap-2">
                <Button size="sm" variant="outline" disabled={page <= 1} onClick={() => setPage((p) => Math.max(1, p - 1))}>
                  Précédent
                </Button>
                <Button size="sm" variant="outline" disabled={page >= meta.last_page} onClick={() => setPage((p) => p + 1)}>
                  Suivant
                </Button>
              </div>
            </div>
          )}
        </CardContent>
      </Card>

      {/* Création */}
      <Modal
        isOpen={createOpen}
        onClose={() => !saving && setCreateOpen(false)}
        title="Ajouter un étudiant"
        description="Le compte créé par l'administrateur est immédiatement validé."
        footer={
          <>
            <Button variant="ghost" onClick={() => setCreateOpen(false)} disabled={saving}>
              Annuler
            </Button>
            <Button
              variant="primary"
              onClick={() => void submitCreate()}
              isLoading={saving}
              disabled={
                !createForm.nomUtilisateur.trim() ||
                !createForm.prenomUtilisateur.trim() ||
                !createForm.email.trim() ||
                createForm.motDePasse.length < 8
              }
            >
              Créer
            </Button>
          </>
        }
      >
        <div className="space-y-4">
          <Input label="Nom" required value={createForm.nomUtilisateur} onChange={(e) => setCreateForm({ ...createForm, nomUtilisateur: e.target.value })} />
          <Input label="Prénom" required value={createForm.prenomUtilisateur} onChange={(e) => setCreateForm({ ...createForm, prenomUtilisateur: e.target.value })} />
          <Input label="Adresse e-mail" required type="email" value={createForm.email} onChange={(e) => setCreateForm({ ...createForm, email: e.target.value })} />
          <Input label="Mot de passe (8 caractères min.)" required type="password" value={createForm.motDePasse} onChange={(e) => setCreateForm({ ...createForm, motDePasse: e.target.value })} />
          <label className="block text-xs font-bold text-gray-500">
            Groupe initial (optionnel)
            <div className="mt-1">
              <Select
                options={[
                  { value: '', label: 'Aucun (à affecter plus tard)' },
                  ...groups.map((g) => ({ value: String(g.idGroupe), label: g.nomGroupe })),
                ]}
                value={createGroupeId}
                onChange={(e) => setCreateGroupeId(e.target.value)}
              />
            </div>
          </label>
        </div>
      </Modal>

      {/* Édition */}
      <Modal
        isOpen={editing !== null}
        onClose={() => !saving && setEditing(null)}
        title="Modifier l’étudiant"
        description="Le rôle et le mot de passe ne sont pas modifiables ici."
        footer={
          <>
            <Button variant="ghost" onClick={() => setEditing(null)} disabled={saving}>
              Annuler
            </Button>
            <Button
              variant="primary"
              onClick={() => void submitEdit()}
              isLoading={saving}
              disabled={!editForm.nomUtilisateur.trim() || !editForm.prenomUtilisateur.trim() || !editForm.email.trim()}
            >
              Enregistrer
            </Button>
          </>
        }
      >
        <div className="space-y-4">
          <Input label="Nom" required value={editForm.nomUtilisateur} onChange={(e) => setEditForm({ ...editForm, nomUtilisateur: e.target.value })} />
          <Input label="Prénom" required value={editForm.prenomUtilisateur} onChange={(e) => setEditForm({ ...editForm, prenomUtilisateur: e.target.value })} />
          <Input label="Adresse e-mail" required type="email" value={editForm.email} onChange={(e) => setEditForm({ ...editForm, email: e.target.value })} />
        </div>
      </Modal>

      {/* Fiche détail candidat/étudiant + historique décisions */}
      <Modal
        isOpen={detail !== null}
        onClose={() => setDetail(null)}
        title={detail ? `${detail.prenomUtilisateur} ${detail.nomUtilisateur}` : ''}
        description={detail?.email}
        size="lg"
        footer={<Button variant="ghost" onClick={() => setDetail(null)}>Fermer</Button>}
      >
        {detail && (
          <div className="space-y-5">
            <div className="flex flex-wrap items-center gap-2">
              <Badge variant={STATUS_BADGE[statusOf(detail)].variant}>
                {STATUS_BADGE[statusOf(detail)].label}
              </Badge>
              <Badge variant="default">{detail.groupeActuel?.nomGroupe ?? 'Non affecté'}</Badge>
              {detail.telephone && <Badge variant="default">Tél: {detail.telephone}</Badge>}
              {detail.niveauEtude && <Badge variant="default">{detail.niveauEtude}</Badge>}
              {detail.etablissement && <Badge variant="default">{detail.etablissement}</Badge>}
            </div>

            {detail.motifDecision && (
              <div className="p-3 rounded-xl bg-gray-50 dark:bg-gray-800/60 text-xs text-gray-600 dark:text-gray-300">
                <strong>Dernier motif :</strong> {detail.motifDecision}
              </div>
            )}

            <div className="flex flex-wrap gap-2">
              {statusOf(detail) === 'EN_ATTENTE' && (
                <>
                  <Button size="sm" variant="primary" onClick={() => openDecisionModal(detail, 'valider')}>
                    Valider le compte
                  </Button>
                  <Button size="sm" variant="danger" onClick={() => openDecisionModal(detail, 'refuser')}>
                    Refuser la demande
                  </Button>
                </>
              )}
              {statusOf(detail) === 'VALIDE' && (
                <Button size="sm" variant="danger" onClick={() => openDecisionModal(detail, 'suspendre')}>
                  Suspendre le compte
                </Button>
              )}
              {(statusOf(detail) === 'SUSPENDU' || statusOf(detail) === 'REFUSE') && (
                <Button size="sm" variant="primary" onClick={() => openDecisionModal(detail, 'reactiver')}>
                  Réactiver le compte
                </Button>
              )}
            </div>

            {detailStats && (
              <div className="grid grid-cols-2 sm:grid-cols-5 gap-3 text-center">
                {(
                  [
                    ['Défis réalisés', detailStats.defis_realises],
                    ['Score moyen', detailStats.score_moyen],
                    ['Réussite %', detailStats.taux_reussite],
                    ['Étoiles (solde)', detailStats.solde_etoiles],
                    ['Salles terminées', detailStats.salles_terminees],
                  ] as const
                ).map(([label, value]) => (
                  <div key={label} className="rounded-xl border p-3">
                    <p className="text-lg font-black">{String(value ?? '—')}</p>
                    <p className="text-[11px] text-gray-500">{label}</p>
                  </div>
                ))}
              </div>
            )}

            <div>
              <label className="block text-xs font-bold text-gray-500 mb-1">Affecter à un groupe</label>
              <div className="flex gap-2">
                <div className="flex-1">
                  <Select
                    options={groups.map((g) => ({ value: String(g.idGroupe), label: g.nomGroupe }))}
                    value={detailGroupeId}
                    onChange={(e) => setDetailGroupeId(e.target.value)}
                  />
                </div>
                <Button
                  size="sm"
                  onClick={() => void submitChangerGroupe()}
                  isLoading={saving}
                  disabled={!detailGroupeId || String(detail.groupeActuel?.idGroupe ?? '') === detailGroupeId}
                >
                  Affecter
                </Button>
              </div>
            </div>

            {detailDecisions.length > 0 && (
              <div>
                <p className="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                  <History className="w-3.5 h-3.5" /> Historique des décisions administratives
                </p>
                <ul className="space-y-1.5 text-xs">
                  {detailDecisions.map((d) => (
                    <li key={d.idDecisionCompte} className="flex flex-col sm:flex-row sm:justify-between gap-1 border rounded-lg px-3 py-2">
                      <div>
                        <span className="font-bold">
                          {d.ancienStatut} → {d.nouveauStatut}
                        </span>
                        {d.motif && <span className="text-gray-500"> · {d.motif}</span>}
                      </div>
                      <span className="text-gray-400">
                        {d.admin?.nomComplet ?? 'Admin'} · {d.dateDecision?.slice(0, 16).replace('T', ' ') ?? '—'}
                      </span>
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </div>
        )}
      </Modal>
    </div>
  )
}
