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
import { GraduationCap, Users, PlusCircle, BookOpen, Layers, Edit, UserMinus } from 'lucide-react'
import {
  listGroups,
  getGroup,
  createGroup,
  updateGroup,
  affecterEtudiant,
  retirerEtudiant,
  listStudents,
  listParcours,
  courseApiErrorMessage,
  type AdminGroup,
  type AdminParcoursOption,
} from '../people/services/adminPeopleApi'
import { courseApi } from '../courses/services/courseApi'

interface GroupForm {
  nomGroupe: string
  descriptionGroupe: string
  idCours: string
  idParcours: string
  statutGroupe: string
}

const emptyForm: GroupForm = { nomGroupe: '', descriptionGroupe: '', idCours: '', idParcours: '', statutGroupe: 'ACTIF' }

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
  const [cohortStudents, setCohortStudents] = useState<Array<{ idUtilisateur: number; label: string }>>([])
  const [selectedStudentId, setSelectedStudentId] = useState('')
  const [removingStudent, setRemovingStudent] = useState<{ idUtilisateur: number; label: string } | null>(null)

  const load = async () => {
    setLoading(true)
    setError('')
    try {
      const [gs, cs, ps] = await Promise.all([
        listGroups(),
        courseApi.listCourses(),
        listParcours(),
      ])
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

  useEffect(() => { void load() }, [])

  const notify = (message: string) => setToast({ title: 'Groupes', message, variant: 'success' })

  const parcoursForCours = form.idCours
    ? parcours.filter((p) => String(p.idCours) === form.idCours)
    : parcours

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
    })
    setError('')
    setFormOpen(true)
  }

  const submitForm = async () => {
    if (saving) return
    setSaving(true); setError('')
    try {
      if (editing) {
        await updateGroup(editing.idGroupe, {
          nomGroupe: form.nomGroupe.trim(),
          descriptionGroupe: form.descriptionGroupe.trim() || null,
          statutGroupe: form.statutGroupe,
          idCours: Number(form.idCours),
          idParcours: Number(form.idParcours),
        })
        notify('Groupe mis à jour.')
      } else {
        await createGroup({
          nomGroupe: form.nomGroupe.trim(),
          descriptionGroupe: form.descriptionGroupe.trim() || null,
          idCours: Number(form.idCours),
          idParcours: Number(form.idParcours),
        })
        notify('Groupe créé.')
      }
      setFormOpen(false)
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’enregistrer le groupe.'))
    } finally { setSaving(false) }
  }

  const openCohort = async (g: AdminGroup) => {
    setError('')
    try {
      const [full, allStudents] = await Promise.all([
        getGroup(g.idGroupe),
        listStudents({ per_page: 100 }),
      ])
      setCohortGroup(full)
      setCohortStudents(allStudents.students.map((s) => ({
        idUtilisateur: s.idUtilisateur,
        label: `${s.prenomUtilisateur} ${s.nomUtilisateur} — ${s.email}`,
      })))
      setSelectedStudentId('')
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de charger la cohorte du groupe.'))
    }
  }

  const refreshCohort = async () => {
    if (!cohortGroup) return
    try {
      setCohortGroup(await getGroup(cohortGroup.idGroupe))
      await load()
    } catch { /* l'erreur s'affichera à la prochaine ouverture */ }
  }

  const submitAffecter = async () => {
    if (!cohortGroup || !selectedStudentId || saving) return
    setSaving(true); setError('')
    try {
      await affecterEtudiant(cohortGroup.idGroupe, Number(selectedStudentId))
      notify('Étudiant ajouté au groupe.')
      setSelectedStudentId('')
      await refreshCohort()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’affecter cet étudiant (déjà membre actif d’un groupe ?).'))
    } finally { setSaving(false) }
  }

  const confirmRemove = async () => {
    if (!cohortGroup || !removingStudent || saving) return
    setSaving(true)
    try {
      await retirerEtudiant(cohortGroup.idGroupe, removingStudent.idUtilisateur)
      setRemovingStudent(null)
      notify('Étudiant retiré du groupe.')
      await refreshCohort()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de retirer cet étudiant.'))
      setRemovingStudent(null)
    } finally { setSaving(false) }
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
        message={removingStudent ? `${removingStudent.label} perdra l’accès aux cours de ce groupe. L’historique d’appartenance est conservé.` : ''}
        confirmText="Retirer"
        cancelText="Annuler"
        variant="danger"
        isLoading={saving}
      />

      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Groupes Pédagogiques</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Groupes réels, cours et parcours associés, cohortes — synchronisés avec l’API Laravel.
          </p>
        </div>
        <Button variant="primary" size="sm" leftIcon={<PlusCircle className="w-4 h-4" />} onClick={openCreate}>
          Créer un groupe
        </Button>
      </div>

      {error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}

      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {[1, 2, 3].map((n) => <Skeleton key={n} className="h-48 rounded-2xl" />)}
        </div>
      ) : groups.length === 0 ? (
        <EmptyState title="Aucun groupe" description="Créez un premier groupe (un cours et un parcours sont requis)." icon={<Users className="h-10 w-10 text-gray-400" />} />
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {groups.map((group) => (
            <Card key={group.idGroupe} hoverEffect className="space-y-4">
              <div className="flex items-start justify-between gap-3">
                <div className="p-2.5 rounded-xl bg-[#2F6BFF]/10 text-[#2F6BFF]">
                  <GraduationCap className="w-5 h-5" />
                </div>
                <Badge variant={group.statutGroupe === 'ACTIF' ? 'success' : 'default'} size="sm">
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

              <div className="pt-2 border-t border-[#E2E8F0] dark:border-[#1B2B5E] space-y-1.5">
                <p className="text-[11px] font-bold text-gray-400 uppercase tracking-wider flex items-center gap-1.5">
                  <BookOpen className="w-3.5 h-3.5" /> Cours associé
                </p>
                <p className="text-xs text-gray-600 dark:text-gray-300 truncate">
                  {group.cours ? `${group.cours.titreCours} (${group.cours.statutCours})` : 'Aucun'}
                </p>
                <p className="text-[11px] font-bold text-gray-400 uppercase tracking-wider flex items-center gap-1.5 pt-1">
                  <Layers className="w-3.5 h-3.5" /> Parcours
                </p>
                <p className="text-xs text-gray-600 dark:text-gray-300 truncate">
                  {group.parcours ? `${group.parcours.nomParcours} (${group.parcours.statutParcours})` : 'Aucun'}
                </p>
              </div>

              <div className="flex gap-2">
                <Button variant="outline" size="sm" className="flex-1" onClick={() => void openCohort(group)}>
                  Gérer la cohorte
                </Button>
                <Button variant="ghost" size="sm" isIconOnly title="Modifier le groupe" onClick={() => openEdit(group)}>
                  <Edit className="w-4 h-4" />
                </Button>
              </div>
            </Card>
          ))}
        </div>
      )}

      {/* Création / édition */}
      <Modal
        isOpen={formOpen}
        onClose={() => !saving && setFormOpen(false)}
        title={editing ? 'Modifier le groupe' : 'Créer un groupe'}
        description="Un groupe est lié à un cours publié et à son parcours pédagogique."
        footer={<>
          <Button variant="ghost" onClick={() => setFormOpen(false)} disabled={saving}>Annuler</Button>
          <Button variant="primary" onClick={() => void submitForm()} isLoading={saving} disabled={!form.nomGroupe.trim() || !form.idCours || !form.idParcours}>Enregistrer</Button>
        </>}
      >
        <div className="space-y-4">
          <Input label="Nom du groupe" required maxLength={100} value={form.nomGroupe} onChange={(e) => setForm({ ...form, nomGroupe: e.target.value })} />
          <Input label="Description (optionnel)" value={form.descriptionGroupe} onChange={(e) => setForm({ ...form, descriptionGroupe: e.target.value })} />
          <label className="block text-xs font-bold text-gray-500">Cours associé *
            <div className="mt-1">
              <Select
                options={[{ value: '', label: 'Sélectionner un cours…' }, ...coursSelectOptions]}
                value={form.idCours}
                onChange={(e) => setForm({ ...form, idCours: e.target.value, idParcours: '' })}
              />
            </div>
          </label>
          <label className="block text-xs font-bold text-gray-500">Parcours associé *
            <div className="mt-1">
              <Select
                options={[{ value: '', label: parcoursForCours.length === 0 ? 'Aucun parcours pour ce cours' : 'Sélectionner un parcours…' }, ...parcoursForCours.map((p) => ({ value: String(p.idParcours), label: p.nomParcours }))]}
                value={form.idParcours}
                onChange={(e) => setForm({ ...form, idParcours: e.target.value })}
              />
            </div>
          </label>
          {editing && (
            <label className="block text-xs font-bold text-gray-500">Statut
              <div className="mt-1">
                <Select
                  options={[{ value: 'ACTIF', label: 'ACTIF' }, { value: 'INACTIF', label: 'INACTIF' }]}
                  value={form.statutGroupe}
                  onChange={(e) => setForm({ ...form, statutGroupe: e.target.value })}
                />
              </div>
            </label>
          )}
          {parcoursForCours.length === 0 && form.idCours && (
            <p className="text-xs text-amber-600">Aucun parcours n’est associé à ce cours : créez-le d’abord (API `/admin/parcours`).</p>
          )}
        </div>
      </Modal>

      {/* Cohorte */}
      <Modal
        isOpen={cohortGroup !== null}
        onClose={() => setCohortGroup(null)}
        title={cohortGroup ? `Cohorte — ${cohortGroup.nomGroupe}` : ''}
        description={cohortGroup?.cours ? `Cours : ${cohortGroup.cours.titreCours}` : undefined}
        size="lg"
        footer={<Button variant="ghost" onClick={() => setCohortGroup(null)}>Fermer</Button>}
      >
        {cohortGroup && (
          <div className="space-y-5">
            <div>
              <p className="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">
                Membres actifs ({cohortGroup.etudiantsActifs?.length ?? cohortGroup.nombreEtudiantsActifs})
              </p>
              {(cohortGroup.etudiantsActifs?.length ?? 0) === 0 ? (
                <p className="text-sm text-gray-500">Aucun étudiant actif dans ce groupe.</p>
              ) : (
                <ul className="space-y-1.5">
                  {cohortGroup.etudiantsActifs!.map((s) => (
                    <li key={s.idUtilisateur} className="flex items-center justify-between border rounded-lg px-3 py-2">
                      <span className="text-sm">
                        <strong>{s.prenomUtilisateur} {s.nomUtilisateur}</strong>{' '}
                        <span className="text-xs text-gray-500">{s.email}</span>
                      </span>
                      <Button variant="ghost" size="sm" isIconOnly title="Retirer du groupe" className="text-red-500" onClick={() => setRemovingStudent({ idUtilisateur: s.idUtilisateur, label: `${s.prenomUtilisateur} ${s.nomUtilisateur}` })}>
                        <UserMinus className="w-4 h-4" />
                      </Button>
                    </li>
                  ))}
                </ul>
              )}
            </div>
            <div>
              <label className="block text-xs font-bold text-gray-500 mb-1">Ajouter un étudiant</label>
              <div className="flex gap-2">
                <div className="flex-1">
                  <Select
                    options={[{ value: '', label: 'Sélectionner un étudiant…' }, ...cohortStudents.map((s) => ({ value: String(s.idUtilisateur), label: s.label }))]}
                    value={selectedStudentId}
                    onChange={(e) => setSelectedStudentId(e.target.value)}
                  />
                </div>
                <Button size="sm" onClick={() => void submitAffecter()} isLoading={saving} disabled={!selectedStudentId}>
                  Ajouter
                </Button>
              </div>
              <p className="mt-1 text-[11px] text-gray-400">Un étudiant déjà membre actif d’un autre groupe sera refusé par le serveur.</p>
            </div>
          </div>
        )}
      </Modal>
    </div>
  )
}
