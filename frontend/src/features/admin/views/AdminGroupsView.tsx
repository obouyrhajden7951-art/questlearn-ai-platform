import { useEffect, useState } from 'react'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Skeleton } from '@/components/ui/Skeleton'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { Toast } from '@/components/ui/Toast'
import {
  GraduationCap,
  Users,
  PlusCircle,
  BookOpen,
  Layers,
  Edit,
  UserMinus,
  Archive,
  BarChart3,
  Trash2,
} from 'lucide-react'
import {
  listGroups,
  getGroup,
  createGroup,
  updateGroup,
  archiverGroup,
  associerCoursGroupe,
  retirerCoursGroupe,
  getGroupStatistics,
  affecterEtudiant,
  retirerEtudiant,
  listStudents,
  listParcours,
  courseApiErrorMessage,
  type AdminGroup,
  type AdminParcoursOption,
  type GroupStatistics,
} from '../people/services/adminPeopleApi'
import { courseApi } from '../courses/services/courseApi'

interface GroupForm {
  nomGroupe: string
  descriptionGroupe: string
  idCours: string
  idParcours: string
  statutGroupe: string
  idCoursMultiples: number[]
}

const emptyForm: GroupForm = {
  nomGroupe: '',
  descriptionGroupe: '',
  idCours: '',
  idParcours: '',
  statutGroupe: 'ACTIF',
  idCoursMultiples: [],
}

export const AdminGroupsView = () => {
  const [groups, setGroups] = useState<AdminGroup[]>([])
  const [coursOptions, setCoursOptions] = useState<Array<{ idCours: number; titreCours: string }>>([])
  const [parcours, setParcours] = useState<AdminParcoursOption[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [saving, setSaving] = useState(false)
  const [toast, setToast] = useState<{ title: string; message: string; variant: 'success' | 'error' } | null>(null)

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<AdminGroup | null>(null)
  const [form, setForm] = useState<GroupForm>(emptyForm)

  const [cohortGroup, setCohortGroup] = useState<AdminGroup | null>(null)
  const [cohortTab, setCohortTab] = useState<'students' | 'courses' | 'stats'>('students')
  const [cohortStats, setCohortStats] = useState<GroupStatistics | null>(null)
  const [cohortStudents, setCohortStudents] = useState<Array<{ idUtilisateur: number; label: string }>>([])
  const [selectedStudentId, setSelectedStudentId] = useState('')
  const [allowMultiGroup, setAllowMultiGroup] = useState(true)
  const [selectedExtraCourseId, setSelectedExtraCourseId] = useState('')
  const [removingStudent, setRemovingStudent] = useState<{ idUtilisateur: number; label: string } | null>(null)
  const [archivingGroup, setArchivingGroup] = useState<AdminGroup | null>(null)

  const load = async () => {
    setLoading(true)
    setError('')
    try {
      const [gs, cs, ps] = await Promise.all([listGroups(), courseApi.listCourses(), listParcours()])
      setGroups(gs)
      setCoursOptions(cs.map((c: any) => ({ idCours: c.idCours, titreCours: c.titreCours })))
      setParcours(ps)
    } catch (cause) {
      setGroups([])
      setError(courseApiErrorMessage(cause, 'Impossible de charger les groupes.'))
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void load()
  }, [])

  const notify = (message: string) => setToast({ title: 'Groupes', message, variant: 'success' })

  const parcoursForCours = form.idCours ? parcours.filter((p) => String(p.idCours) === form.idCours) : parcours

  const openCreate = () => {
    setEditing(null)
    setForm(emptyForm)
    setError('')
    setFormOpen(true)
  }

  const openEdit = (g: AdminGroup) => {
    setEditing(g)
    setForm({
      nomGroupe: g.nomGroupe,
      descriptionGroupe: g.descriptionGroupe ?? '',
      idCours: g.cours ? String(g.cours.idCours) : '',
      idParcours: g.parcours ? String(g.parcours.idParcours) : '',
      statutGroupe: g.statutGroupe,
      idCoursMultiples: (g.coursAssocies ?? []).map((c) => c.idCours),
    })
    setError('')
    setFormOpen(true)
  }

  const toggleExtraCourse = (idCours: number) => {
    setForm((prev) => ({
      ...prev,
      idCoursMultiples: prev.idCoursMultiples.includes(idCours)
        ? prev.idCoursMultiples.filter((id) => id !== idCours)
        : [...prev.idCoursMultiples, idCours],
    }))
  }

  const submitForm = async () => {
    if (saving) return
    setSaving(true)
    setError('')
    try {
      if (editing) {
        await updateGroup(editing.idGroupe, {
          nomGroupe: form.nomGroupe.trim(),
          descriptionGroupe: form.descriptionGroupe.trim() || null,
          statutGroupe: form.statutGroupe,
          idCours: Number(form.idCours),
          idParcours: Number(form.idParcours),
          idCoursMultiples: form.idCoursMultiples,
        })
        notify('Groupe mis à jour.')
      } else {
        await createGroup({
          nomGroupe: form.nomGroupe.trim(),
          descriptionGroupe: form.descriptionGroupe.trim() || null,
          idCours: Number(form.idCours),
          idParcours: Number(form.idParcours),
          idCoursMultiples: form.idCoursMultiples,
        })
        notify('Groupe créé.')
      }
      setFormOpen(false)
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’enregistrer le groupe.'))
    } finally {
      setSaving(false)
    }
  }

  const openCohort = async (g: AdminGroup, tab: 'students' | 'courses' | 'stats' = 'students') => {
    setError('')
    setCohortTab(tab)
    try {
      const [full, allStudents, stats] = await Promise.all([
        getGroup(g.idGroupe),
        listStudents({ per_page: 200 }),
        getGroupStatistics(g.idGroupe).catch(() => null),
      ])
      setCohortGroup(full)
      setCohortStats(stats)
      setCohortStudents(
        allStudents.students.map((s) => ({
          idUtilisateur: s.idUtilisateur,
          label: `${s.prenomUtilisateur} ${s.nomUtilisateur} — ${s.email}`,
        }))
      )
      setSelectedStudentId('')
      setSelectedExtraCourseId('')
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de charger les détails du groupe.'))
    }
  }

  const refreshCohort = async () => {
    if (!cohortGroup) return
    try {
      const [full, stats] = await Promise.all([
        getGroup(cohortGroup.idGroupe),
        getGroupStatistics(cohortGroup.idGroupe).catch(() => null),
      ])
      setCohortGroup(full)
      setCohortStats(stats)
      await load()
    } catch {
      /* rafraîchissement best-effort */
    }
  }

  const submitAffecter = async () => {
    if (!cohortGroup || !selectedStudentId || saving) return
    setSaving(true)
    setError('')
    try {
      await affecterEtudiant(cohortGroup.idGroupe, Number(selectedStudentId), allowMultiGroup)
      notify('Étudiant ajouté au groupe.')
      setSelectedStudentId('')
      await refreshCohort()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’affecter cet étudiant.'))
    } finally {
      setSaving(false)
    }
  }

  const submitAddCourse = async () => {
    if (!cohortGroup || !selectedExtraCourseId || saving) return
    setSaving(true)
    setError('')
    try {
      await associerCoursGroupe(cohortGroup.idGroupe, [Number(selectedExtraCourseId)])
      notify('Cours associé au groupe.')
      setSelectedExtraCourseId('')
      await refreshCohort()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’associer ce cours.'))
    } finally {
      setSaving(false)
    }
  }

  const handleRemoveCourse = async (idCours: number) => {
    if (!cohortGroup || saving) return
    setSaving(true)
    setError('')
    try {
      await retirerCoursGroupe(cohortGroup.idGroupe, idCours)
      notify('Cours retiré du groupe.')
      await refreshCohort()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de retirer ce cours.'))
    } finally {
      setSaving(false)
    }
  }

  const confirmRemove = async () => {
    if (!cohortGroup || !removingStudent || saving) return
    setSaving(true)
    try {
      await retirerEtudiant(cohortGroup.idGroupe, removingStudent.idUtilisateur)
      setRemovingStudent(null)
      notify('Étudiant retiré du groupe (historique conservé).')
      await refreshCohort()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de retirer cet étudiant.'))
      setRemovingStudent(null)
    } finally {
      setSaving(false)
    }
  }

  const confirmArchive = async () => {
    if (!archivingGroup || saving) return
    setSaving(true)
    try {
      await archiverGroup(archivingGroup.idGroupe)
      setArchivingGroup(null)
      notify('Groupe archivé.')
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’archiver le groupe.'))
      setArchivingGroup(null)
    } finally {
      setSaving(false)
    }
  }

  const coursSelectOptions = coursOptions.map((c) => ({ value: String(c.idCours), label: c.titreCours }))

  return (
    <div className="space-y-6">
      {toast && (
        <div className="fixed bottom-6 right-6 z-50">
          <Toast id="groups-toast" {...toast} onClose={() => setToast(null)} />
        </div>
      )}

      <ConfirmationDialog
        isOpen={removingStudent !== null}
        onClose={() => setRemovingStudent(null)}
        onConfirm={() => void confirmRemove()}
        title="Retirer du groupe ?"
        message={
          removingStudent
            ? `${removingStudent.label} perdra l’accès aux cours de ce groupe. L’historique d’appartenance est conservé.`
            : ''
        }
        confirmText="Retirer"
        cancelText="Annuler"
        variant="danger"
        isLoading={saving}
      />

      <ConfirmationDialog
        isOpen={archivingGroup !== null}
        onClose={() => setArchivingGroup(null)}
        onConfirm={() => void confirmArchive()}
        title="Archiver ce groupe ?"
        message={
          archivingGroup
            ? `Le groupe « ${archivingGroup.nomGroupe} » sera archivé et ses membres ne pourront plus accéder aux cours via ce groupe.`
            : ''
        }
        confirmText="Archiver"
        cancelText="Annuler"
        variant="danger"
        isLoading={saving}
      />

      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Groupes Pédagogiques</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Groupes multi-cours, cohortes multi-groupes, progressions individuelles et statistiques.
          </p>
        </div>
        <Button variant="primary" size="sm" leftIcon={<PlusCircle className="w-4 h-4" />} onClick={openCreate}>
          Créer un groupe
        </Button>
      </div>

      {error && (
        <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">
          {error}
        </p>
      )}

      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {[1, 2, 3].map((n) => (
            <Skeleton key={n} className="h-48 rounded-2xl" />
          ))}
        </div>
      ) : groups.length === 0 ? (
        <EmptyState
          title="Aucun groupe"
          description="Créez un premier groupe (un cours et un parcours sont requis)."
          icon={<Users className="h-10 w-10 text-gray-400" />}
        />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {groups.map((group) => (
            <Card key={group.idGroupe} hoverEffect className="space-y-4">
              <div className="flex items-start justify-between gap-3">
                <div className="p-2.5 rounded-xl bg-[#6366F1]/10 text-[#6366F1]">
                  <GraduationCap className="w-5 h-5" />
                </div>
                <Badge
                  variant={group.statutGroupe === 'ACTIF' ? 'success' : group.statutGroupe === 'ARCHIVE' ? 'warning' : 'default'}
                  size="sm"
                >
                  {group.statutGroupe}
                </Badge>
              </div>

              <div>
                <h3 className="font-bold text-base text-[#0F172A] dark:text-white">{group.nomGroupe}</h3>
                <p className="text-xs text-gray-500 mt-1 flex items-center gap-1.5">
                  <Users className="w-3.5 h-3.5" />
                  <span>{group.nombreEtudiantsActifs} étudiant(s) actif(s)</span>
                </p>
                {group.descriptionGroupe && <p className="text-xs text-gray-500 mt-1">{group.descriptionGroupe}</p>}
              </div>

              <div className="pt-2 border-t border-[#E2E8F0] dark:border-[#1F2937] space-y-1.5">
                <p className="text-[11px] font-bold text-gray-400 uppercase tracking-wider flex items-center gap-1.5">
                  <BookOpen className="w-3.5 h-3.5" /> Cours associés ({group.coursAssocies?.length || (group.cours ? 1 : 0)})
                </p>
                <div className="flex flex-wrap gap-1">
                  {(group.coursAssocies && group.coursAssocies.length > 0
                    ? group.coursAssocies
                    : group.cours
                      ? [group.cours]
                      : []
                  ).map((c) => (
                    <Badge key={c.idCours} variant="default" size="sm">
                      {c.titreCours}
                    </Badge>
                  ))}
                </div>
                <p className="text-[11px] text-gray-500 flex items-center gap-1.5">
                  <Layers className="w-3.5 h-3.5" /> Parcours : {group.parcours?.nomParcours ?? '—'}
                </p>
              </div>

              <div className="pt-2 flex flex-wrap justify-end gap-2">
                <Button variant="outline" size="sm" leftIcon={<Edit className="w-3.5 h-3.5" />} onClick={() => openEdit(group)}>
                  Modifier
                </Button>
                <Button variant="outline" size="sm" leftIcon={<BarChart3 className="w-3.5 h-3.5" />} onClick={() => void openCohort(group, 'stats')}>
                  Stats
                </Button>
                <Button variant="primary" size="sm" leftIcon={<Users className="w-3.5 h-3.5" />} onClick={() => void openCohort(group, 'students')}>
                  Gérer
                </Button>
                {group.statutGroupe !== 'ARCHIVE' && (
                  <Button variant="ghost" size="sm" isIconOnly title="Archiver le groupe" onClick={() => setArchivingGroup(group)}>
                    <Archive className="w-4 h-4 text-amber-500" />
                  </Button>
                )}
              </div>
            </Card>
          ))}
        </div>
      )}

      {/* Modal création/édition */}
      <Modal
        isOpen={formOpen}
        onClose={() => !saving && setFormOpen(false)}
        title={editing ? 'Modifier le groupe' : 'Créer un groupe'}
        description="Associez le cours principal, le parcours RPG et éventuellement des cours complémentaires."
        size="lg"
        footer={
          <>
            <Button variant="ghost" onClick={() => setFormOpen(false)} disabled={saving}>
              Annuler
            </Button>
            <Button
              variant="primary"
              onClick={() => void submitForm()}
              isLoading={saving}
              disabled={!form.nomGroupe.trim() || !form.idCours || !form.idParcours}
            >
              {editing ? 'Enregistrer' : 'Créer'}
            </Button>
          </>
        }
      >
        <div className="space-y-4">
          <Input label="Nom du groupe" required maxLength={100} value={form.nomGroupe} onChange={(e) => setForm({ ...form, nomGroupe: e.target.value })} />
          <Input label="Description (optionnel)" value={form.descriptionGroupe} onChange={(e) => setForm({ ...form, descriptionGroupe: e.target.value })} />
          <label className="block text-xs font-bold text-gray-500">
            Cours principal
            <div className="mt-1">
              <Select
                options={[{ value: '', label: 'Choisir un cours' }, ...coursSelectOptions]}
                value={form.idCours}
                onChange={(e) => {
                  const idCours = e.target.value
                  const firstParcours = parcours.find((p) => String(p.idCours) === idCours)
                  setForm({
                    ...form,
                    idCours,
                    idParcours: firstParcours ? String(firstParcours.idParcours) : '',
                  })
                }}
              />
            </div>
          </label>
          <label className="block text-xs font-bold text-gray-500">
            Parcours associé (du même cours)
            <div className="mt-1">
              <Select
                options={[
                  { value: '', label: form.idCours ? 'Choisir un parcours' : 'Sélectionnez d’abord un cours' },
                  ...parcoursForCours.map((p) => ({ value: String(p.idParcours), label: p.nomParcours })),
                ]}
                value={form.idParcours}
                onChange={(e) => setForm({ ...form, idParcours: e.target.value })}
              />
            </div>
          </label>

          {coursOptions.length > 0 && (
            <div>
              <p className="text-xs font-bold text-gray-500 mb-2">Cours complémentaires autorisés (multi-cours)</p>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-40 overflow-y-auto border rounded-xl p-2">
                {coursOptions.map((c) => {
                  const isMain = String(c.idCours) === form.idCours
                  const checked = isMain || form.idCoursMultiples.includes(c.idCours)
                  return (
                    <label key={c.idCours} className="flex items-center gap-2 text-xs p-1.5 rounded hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer">
                      <input
                        type="checkbox"
                        checked={checked}
                        disabled={isMain}
                        onChange={() => toggleExtraCourse(c.idCours)}
                      />
                      <span className="truncate">{c.titreCours}{isMain ? ' (principal)' : ''}</span>
                    </label>
                  )
                })}
              </div>
            </div>
          )}

          {editing && (
            <label className="block text-xs font-bold text-gray-500">
              Statut
              <div className="mt-1">
                <Select
                  options={[
                    { value: 'ACTIF', label: 'ACTIF' },
                    { value: 'INACTIF', label: 'INACTIF' },
                    { value: 'ARCHIVE', label: 'ARCHIVE' },
                  ]}
                  value={form.statutGroupe}
                  onChange={(e) => setForm({ ...form, statutGroupe: e.target.value })}
                />
              </div>
            </label>
          )}
        </div>
      </Modal>

      {/* Modal gestion cohorte + multi-cours + stats */}
      <Modal
        isOpen={cohortGroup !== null}
        onClose={() => setCohortGroup(null)}
        title={cohortGroup ? `Gestion — ${cohortGroup.nomGroupe}` : ''}
        description={cohortGroup ? `${cohortGroup.nombreEtudiantsActifs} étudiant(s) · Statut ${cohortGroup.statutGroupe}` : ''}
        size="lg"
        footer={<Button variant="ghost" onClick={() => setCohortGroup(null)}>Fermer</Button>}
      >
        {cohortGroup && (
          <div className="space-y-4">
            <div className="flex flex-wrap gap-2 border-b pb-2">
              <Button size="sm" variant={cohortTab === 'students' ? 'primary' : 'ghost'} onClick={() => setCohortTab('students')}>
                Étudiants ({cohortGroup.etudiantsActifs?.length ?? 0})
              </Button>
              <Button size="sm" variant={cohortTab === 'courses' ? 'primary' : 'ghost'} onClick={() => setCohortTab('courses')}>
                Cours associés ({cohortGroup.coursAssocies?.length ?? 0})
              </Button>
              <Button size="sm" variant={cohortTab === 'stats' ? 'primary' : 'ghost'} onClick={() => setCohortTab('stats')}>
                Progressions & Stats
              </Button>
            </div>

            {cohortTab === 'students' && (
              <div className="space-y-4">
                <div className="space-y-2">
                  <div className="flex gap-2">
                    <div className="flex-1">
                      <Select
                        options={[{ value: '', label: 'Sélectionner un étudiant à affecter' }, ...cohortStudents.map((s) => ({ value: String(s.idUtilisateur), label: s.label }))]}
                        value={selectedStudentId}
                        onChange={(e) => setSelectedStudentId(e.target.value)}
                      />
                    </div>
                    <Button size="sm" onClick={() => void submitAffecter()} isLoading={saving} disabled={!selectedStudentId}>
                      Ajouter
                    </Button>
                  </div>
                  <label className="flex items-center gap-2 text-xs text-gray-500 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={allowMultiGroup}
                      onChange={(e) => setAllowMultiGroup(e.target.checked)}
                    />
                    <span>Autoriser l'appartenance à plusieurs groupes simultanément</span>
                  </label>
                </div>

                {(cohortGroup.etudiantsActifs?.length ?? 0) === 0 ? (
                  <p className="text-sm text-gray-500">Aucun étudiant actif dans ce groupe.</p>
                ) : (
                  <ul className="space-y-2 max-h-64 overflow-y-auto">
                    {cohortGroup.etudiantsActifs!.map((s) => (
                      <li key={s.idUtilisateur} className="flex items-center justify-between border rounded-xl px-3 py-2 text-sm">
                        <div>
                          <p className="font-semibold">{s.prenomUtilisateur} {s.nomUtilisateur}</p>
                          <p className="text-xs text-gray-500">{s.email}</p>
                        </div>
                        <Button
                          variant="ghost"
                          size="sm"
                          isIconOnly
                          title="Retirer du groupe"
                          onClick={() => setRemovingStudent({ idUtilisateur: s.idUtilisateur, label: `${s.prenomUtilisateur} ${s.nomUtilisateur}` })}
                        >
                          <UserMinus className="w-4 h-4 text-red-500" />
                        </Button>
                      </li>
                    ))}
                  </ul>
                )}
              </div>
            )}

            {cohortTab === 'courses' && (
              <div className="space-y-4">
                <div className="flex gap-2">
                  <div className="flex-1">
                    <Select
                      options={[{ value: '', label: 'Associer un cours supplémentaire...' }, ...coursSelectOptions]}
                      value={selectedExtraCourseId}
                      onChange={(e) => setSelectedExtraCourseId(e.target.value)}
                    />
                  </div>
                  <Button size="sm" onClick={() => void submitAddCourse()} isLoading={saving} disabled={!selectedExtraCourseId}>
                    Associer
                  </Button>
                </div>

                <ul className="space-y-2">
                  {(cohortGroup.coursAssocies ?? []).map((c) => (
                    <li key={c.idCours} className="flex items-center justify-between border rounded-xl px-3 py-2 text-sm">
                      <div>
                        <p className="font-semibold">{c.titreCours}</p>
                        <p className="text-xs text-gray-500">
                          {c.statutCours}
                          {c.estPrincipal ? ' · Cours principal' : ''}
                          {c.dateAssociation ? ` · Associé le ${String(c.dateAssociation).slice(0, 10)}` : ''}
                        </p>
                      </div>
                      {!c.estPrincipal && (
                        <Button variant="ghost" size="sm" isIconOnly title="Retirer ce cours" onClick={() => void handleRemoveCourse(c.idCours)}>
                          <Trash2 className="w-4 h-4 text-red-500" />
                        </Button>
                      )}
                    </li>
                  ))}
                </ul>
              </div>
            )}

            {cohortTab === 'stats' && cohortStats && (
              <div className="space-y-4">
                <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                  <div className="rounded-xl border p-3">
                    <p className="text-lg font-black">{cohortStats.nombreEtudiantsActifs}</p>
                    <p className="text-[11px] text-gray-500">Étudiants actifs</p>
                  </div>
                  <div className="rounded-xl border p-3">
                    <p className="text-lg font-black">{cohortStats.progressionMoyennePourcent}%</p>
                    <p className="text-[11px] text-gray-500">Progression moy.</p>
                  </div>
                  <div className="rounded-xl border p-3">
                    <p className="text-lg font-black">{cohortStats.scoreMoyen} / 10</p>
                    <p className="text-[11px] text-gray-500">Score moyen</p>
                  </div>
                  <div className="rounded-xl border p-3">
                    <p className="text-lg font-black">{cohortStats.tauxReussitePourcent}%</p>
                    <p className="text-[11px] text-gray-500">Taux de réussite</p>
                  </div>
                </div>

                {cohortStats.progressionsIndividuelles.length === 0 ? (
                  <p className="text-xs text-gray-500">Aucune progression individuelle enregistrée.</p>
                ) : (
                  <div className="overflow-x-auto">
                    <table className="w-full text-xs">
                      <thead>
                        <tr className="border-b text-left text-gray-500">
                          <th className="py-2 pr-2">Étudiant</th>
                          <th className="py-2 pr-2">Progression</th>
                          <th className="py-2 pr-2">Score moy.</th>
                          <th className="py-2 pr-2">Étoiles</th>
                          <th className="py-2">XP</th>
                        </tr>
                      </thead>
                      <tbody>
                        {cohortStats.progressionsIndividuelles.map((p) => (
                          <tr key={p.idUtilisateur} className="border-b last:border-0">
                            <td className="py-2 pr-2 font-semibold">{p.nomComplet}</td>
                            <td className="py-2 pr-2">{p.sallesTerminees}/{p.totalSalles} ({p.pourcentageProgression}%)</td>
                            <td className="py-2 pr-2">{p.scoreMoyen}/10</td>
                            <td className="py-2 pr-2">{p.soldeEtoiles}</td>
                            <td className="py-2">{p.xpTotal}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>
            )}
          </div>
        )}
      </Modal>
    </div>
  )
}
