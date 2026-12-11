import { useEffect, useState } from 'react'
import { Card, CardHeader, CardContent } from '@/components/ui/Card'
import { DataTable, TableActions } from '@/components/ui/DataTable'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { SearchInput } from '@/components/ui/SearchInput'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Modal } from '@/components/ui/Modal'
import { Skeleton } from '@/components/ui/Skeleton'
import { EmptyState } from '@/components/ui/EmptyState'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { Toast } from '@/components/ui/Toast'
import { UserPlus, UserCheck, UserX, Edit, Eye, Users } from 'lucide-react'
import {
  listStudents,
  getStudent,
  createStudent,
  updateStudent,
  setStudentStatut,
  changerGroupeEtudiant,
  getStudentStats,
  listGroups,
  courseApiErrorMessage,
  type AdminStudent,
  type AdminGroup,
} from '../people/services/adminPeopleApi'

const emptyForm = { nomUtilisateur: '', prenomUtilisateur: '', email: '', motDePasse: '' }

export const AdminStudentsView = () => {
  const [students, setStudents] = useState<AdminStudent[]>([])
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
  const [detailGroupeId, setDetailGroupeId] = useState('')
  const [toggling, setToggling] = useState<AdminStudent | null>(null)
  const [saving, setSaving] = useState(false)
  const [toast, setToast] = useState<{ title: string; message: string; variant: 'success' | 'error' } | null>(null)

  useEffect(() => {
    const t = setTimeout(() => setDebouncedSearch(searchTerm.trim()), 400)
    return () => clearTimeout(t)
  }, [searchTerm])

  const load = async () => {
    setLoading(true)
    setError('')
    try {
      const res = await listStudents({
        search: debouncedSearch || undefined,
        statut: statutFilter || undefined,
        idGroupe: groupeFilter || undefined,
        page,
        per_page: 15,
      })
      setStudents(res.students)
      setMeta(res.meta)
    } catch (cause) {
      setStudents([])
      setError(courseApiErrorMessage(cause, 'Impossible de charger les étudiants.'))
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => { void load() }, [debouncedSearch, statutFilter, groupeFilter, page])
  useEffect(() => {
    listGroups().then(setGroups).catch(() => setGroups([]))
  }, [])

  const notify = (message: string) => setToast({ title: 'Étudiants', message, variant: 'success' })

  const submitCreate = async () => {
    if (saving) return
    setSaving(true); setError('')
    try {
      const created = await createStudent(createForm)
      if (createGroupeId) {
        await changerGroupeEtudiant(created.idUtilisateur, Number(createGroupeId))
      }
      setCreateOpen(false); setCreateForm(emptyForm); setCreateGroupeId('')
      notify('Étudiant créé avec succès.')
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de créer l’étudiant.'))
    } finally { setSaving(false) }
  }

  const submitEdit = async () => {
    if (!editing || saving) return
    setSaving(true); setError('')
    try {
      await updateStudent(editing.idUtilisateur, editForm)
      setEditing(null)
      notify('Étudiant mis à jour.')
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de mettre à jour l’étudiant.'))
    } finally { setSaving(false) }
  }

  const confirmToggle = async () => {
    if (!toggling || saving) return
    setSaving(true)
    try {
      const targetActive = !toggling.statutUtilisateur
      await setStudentStatut(toggling.idUtilisateur, targetActive)
      setToggling(null)
      notify(targetActive ? 'Compte activé.' : 'Compte désactivé.')
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de changer le statut.'))
      setToggling(null)
    } finally { setSaving(false) }
  }

  const openDetail = async (student: AdminStudent) => {
    setError('')
    try {
      const [full, stats] = await Promise.all([
        getStudent(student.idUtilisateur),
        getStudentStats(student.idUtilisateur).catch(() => null),
      ])
      setDetail(full)
      setDetailStats(stats)
      setDetailGroupeId(full.groupeActuel ? String(full.groupeActuel.idGroupe) : '')
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de charger le détail de l’étudiant.'))
    }
  }

  const submitChangerGroupe = async () => {
    if (!detail || !detailGroupeId || saving) return
    setSaving(true); setError('')
    try {
      await changerGroupeEtudiant(detail.idUtilisateur, Number(detailGroupeId))
      notify('Groupe mis à jour.')
      setDetail(null)
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de changer le groupe.'))
    } finally { setSaving(false) }
  }

  const statutOptions = [
    { value: '', label: 'Tous les statuts' },
    { value: '1', label: 'Actifs' },
    { value: '0', label: 'Inactifs' },
  ]
  const groupeOptions = [
    { value: '', label: 'Tous les groupes' },
    ...groups.map((g) => ({ value: String(g.idGroupe), label: g.nomGroupe })),
  ]

  return (
    <div className="space-y-6">
      {toast && (
        <div className="fixed bottom-6 right-6 z-50">
          <Toast id="students-toast" {...toast} onClose={() => setToast(null)} />
        </div>
      )}
      <ConfirmationDialog
        isOpen={toggling !== null}
        onClose={() => setToggling(null)}
        onConfirm={() => void confirmToggle()}
        title={toggling?.statutUtilisateur ? 'Désactiver ce compte ?' : 'Activer ce compte ?'}
        message={toggling?.statutUtilisateur
          ? 'L’étudiant ne pourra plus se connecter ni accéder à ses cours jusqu’à réactivation.'
          : 'L’étudiant retrouvera immédiatement l’accès à la plateforme.'}
        confirmText={toggling?.statutUtilisateur ? 'Désactiver' : 'Activer'}
        cancelText="Annuler"
        variant={toggling?.statutUtilisateur ? 'danger' : 'primary'}
        isLoading={saving}
      />

      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Gestion des Étudiants</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Comptes réels, affectations de groupes et suivi — données servies par l’API Laravel.
          </p>
        </div>
        <Button variant="primary" size="sm" leftIcon={<UserPlus className="w-4 h-4" />} onClick={() => { setCreateForm(emptyForm); setCreateGroupeId(''); setCreateOpen(true) }}>
          Ajouter un étudiant
        </Button>
      </div>

      {error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}

      <Card>
        <CardHeader className="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-4">
          <div className="w-full xl:w-80">
            <SearchInput
              value={searchTerm}
              onChange={(e) => { setSearchTerm(e.target.value); setPage(1) }}
              onClear={() => { setSearchTerm(''); setPage(1) }}
              placeholder="Rechercher par nom, prénom, email..."
            />
          </div>
          <div className="flex flex-wrap items-center gap-2">
            <div className="w-44">
              <Select options={statutOptions} value={statutFilter} onChange={(e) => { setStatutFilter(e.target.value); setPage(1) }} />
            </div>
            <div className="w-52">
              <Select options={groupeOptions} value={groupeFilter} onChange={(e) => { setGroupeFilter(e.target.value); setPage(1) }} />
            </div>
            <Badge variant="primary">{meta.total} étudiant(s)</Badge>
          </div>
        </CardHeader>
        <CardContent className="p-0">
          {loading ? (
            <div className="space-y-3 p-4">{[1, 2, 3].map((n) => <Skeleton key={n} className="h-14 rounded-xl" />)}</div>
          ) : students.length === 0 ? (
            <EmptyState title="Aucun étudiant" description="Aucun compte ne correspond à ces filtres." icon={<Users className="h-10 w-10 text-gray-400" />} />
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
                        {s.prenomUtilisateur?.[0] ?? ''}{s.nomUtilisateur?.[0] ?? ''}
                      </div>
                      <div>
                        <p className="font-bold text-sm text-[#0F172A] dark:text-white">{s.prenomUtilisateur} {s.nomUtilisateur}</p>
                        <p className="text-xs text-gray-500">{s.email}</p>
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
                  accessor: (s: AdminStudent) => (
                    <Badge variant={s.statutUtilisateur ? 'success' : 'danger'} size="sm">
                      {s.statutUtilisateur ? 'ACTIF' : 'INACTIF'}
                    </Badge>
                  ),
                },
                {
                  header: 'Actions',
                  align: 'right',
                  accessor: (s: AdminStudent) => (
                    <TableActions>
                      <Button variant="ghost" size="sm" isIconOnly aria-label="Voir le détail" title="Voir la fiche" onClick={() => void openDetail(s)}>
                        <Eye className="w-4 h-4" />
                      </Button>
                      <Button variant="ghost" size="sm" isIconOnly aria-label="Modifier" title="Modifier" onClick={() => { setEditing(s); setEditForm({ nomUtilisateur: s.nomUtilisateur, prenomUtilisateur: s.prenomUtilisateur, email: s.email }) }}>
                        <Edit className="w-4 h-4" />
                      </Button>
                      <Button
                        variant="ghost" size="sm" isIconOnly
                        aria-label={s.statutUtilisateur ? 'Désactiver' : 'Activer'}
                        title={s.statutUtilisateur ? 'Désactiver le compte' : 'Activer le compte'}
                        className={s.statutUtilisateur ? 'text-[#EF4444]' : 'text-[#10B981]'}
                        onClick={() => setToggling(s)}
                      >
                        {s.statutUtilisateur ? <UserX className="w-4 h-4" /> : <UserCheck className="w-4 h-4" />}
                      </Button>
                    </TableActions>
                  ),
                },
              ]}
            />
          )}
          {meta.last_page > 1 && (
            <div className="flex items-center justify-between p-4 border-t">
              <span className="text-xs text-gray-500">Page {meta.current_page} / {meta.last_page}</span>
              <div className="flex gap-2">
                <Button size="sm" variant="outline" disabled={page <= 1} onClick={() => setPage((p) => Math.max(1, p - 1))}>Précédent</Button>
                <Button size="sm" variant="outline" disabled={page >= meta.last_page} onClick={() => setPage((p) => p + 1)}>Suivant</Button>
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
        description="Le compte est créé actif (rôle Étudiant forcé par le serveur)."
        footer={<>
          <Button variant="ghost" onClick={() => setCreateOpen(false)} disabled={saving}>Annuler</Button>
          <Button variant="primary" onClick={() => void submitCreate()} isLoading={saving} disabled={!createForm.nomUtilisateur.trim() || !createForm.prenomUtilisateur.trim() || !createForm.email.trim() || createForm.motDePasse.length < 8}>Créer</Button>
        </>}
      >
        <div className="space-y-4">
          <Input label="Nom" required value={createForm.nomUtilisateur} onChange={(e) => setCreateForm({ ...createForm, nomUtilisateur: e.target.value })} />
          <Input label="Prénom" required value={createForm.prenomUtilisateur} onChange={(e) => setCreateForm({ ...createForm, prenomUtilisateur: e.target.value })} />
          <Input label="Adresse e-mail" required type="email" value={createForm.email} onChange={(e) => setCreateForm({ ...createForm, email: e.target.value })} />
          <Input label="Mot de passe (8 caractères min.)" required type="password" value={createForm.motDePasse} onChange={(e) => setCreateForm({ ...createForm, motDePasse: e.target.value })} />
          <label className="block text-xs font-bold text-gray-500">Groupe initial (optionnel)
            <div className="mt-1"><Select options={[{ value: '', label: 'Aucun (à affecter plus tard)' }, ...groups.map((g) => ({ value: String(g.idGroupe), label: g.nomGroupe }))]} value={createGroupeId} onChange={(e) => setCreateGroupeId(e.target.value)} /></div>
          </label>
        </div>
      </Modal>

      {/* Édition */}
      <Modal
        isOpen={editing !== null}
        onClose={() => !saving && setEditing(null)}
        title="Modifier l’étudiant"
        description="Le rôle et le mot de passe ne sont pas modifiables ici."
        footer={<>
          <Button variant="ghost" onClick={() => setEditing(null)} disabled={saving}>Annuler</Button>
          <Button variant="primary" onClick={() => void submitEdit()} isLoading={saving} disabled={!editForm.nomUtilisateur.trim() || !editForm.prenomUtilisateur.trim() || !editForm.email.trim()}>Enregistrer</Button>
        </>}
      >
        <div className="space-y-4">
          <Input label="Nom" required value={editForm.nomUtilisateur} onChange={(e) => setEditForm({ ...editForm, nomUtilisateur: e.target.value })} />
          <Input label="Prénom" required value={editForm.prenomUtilisateur} onChange={(e) => setEditForm({ ...editForm, prenomUtilisateur: e.target.value })} />
          <Input label="Adresse e-mail" required type="email" value={editForm.email} onChange={(e) => setEditForm({ ...editForm, email: e.target.value })} />
        </div>
      </Modal>

      {/* Fiche détail */}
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
            <div className="flex flex-wrap gap-2">
              <Badge variant={detail.statutUtilisateur ? 'success' : 'danger'}>{detail.statutUtilisateur ? 'Compte ACTIF' : 'Compte INACTIF'}</Badge>
              <Badge variant="default">{detail.groupeActuel?.nomGroupe ?? 'Non affecté'}</Badge>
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
              <label className="block text-xs font-bold text-gray-500 mb-1">Changer de groupe</label>
              <div className="flex gap-2">
                <div className="flex-1">
                  <Select options={groups.map((g) => ({ value: String(g.idGroupe), label: g.nomGroupe }))} value={detailGroupeId} onChange={(e) => setDetailGroupeId(e.target.value)} />
                </div>
                <Button size="sm" onClick={() => void submitChangerGroupe()} isLoading={saving} disabled={!detailGroupeId || String(detail.groupeActuel?.idGroupe ?? '') === detailGroupeId}>
                  Affecter
                </Button>
              </div>
              <p className="mt-1 text-[11px] text-gray-400">L’historique d’appartenance est conservé côté serveur.</p>
            </div>
            {(detail.historiqueAppartenances?.length ?? 0) > 0 && (
              <div>
                <p className="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Historique d’appartenance</p>
                <ul className="space-y-1 text-sm">
                  {detail.historiqueAppartenances!.map((a) => (
                    <li key={a.idAppartenance} className="flex justify-between border rounded-lg px-3 py-2">
                      <span>{a.groupe?.nomGroupe ?? `Groupe #${a.idGroupe}`}</span>
                      <span className="text-xs text-gray-500">{a.statutAppartenanceGroupe} · {a.dateDebutAppartenanceGroupe?.slice(0, 10) ?? '—'}</span>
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
