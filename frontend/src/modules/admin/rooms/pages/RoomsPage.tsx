import React, { useEffect, useState } from 'react'
import { Plus, Pencil, Trash2, DoorOpen, RefreshCw, ArrowUp, ArrowDown } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { roomService, type GameRoom, type RoomPayload } from '../services/RoomService'
import { courseApi } from '@/features/admin/courses/services/courseApi'

type Option = { id: number; titre: string }

const missingChallenges = (room: GameRoom) => [
  ['QCM', 'QCM'], ['VIDEO_INTERACTIVE', 'vidéo'],
].filter(([type]) => !room.typesDefisActifs?.includes(type)).map(([, label]) => label)

const emptyForm: RoomPayload = {
  nomSalle: '',
  descriptionSalleJeu: '',
  ordreSalleJeu: 1,
  typeSalle: 'NIVEAU',
  idChapitre: undefined,
  scoreMinimumSalle: null,
  nbActivitesObligatoires: null,
  activitesIndispensablesJson: [],
  deblocageSequentielDefis: false,
  cleRequiseCode: null,
}

export const RoomsPage: React.FC = () => {
  const [rooms, setRooms] = useState<GameRoom[]>([])
  const [form, setForm] = useState<RoomPayload>(emptyForm)
  const [editingId, setEditingId] = useState<number | null>(null)
  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  const load = async () => {
    setLoading(true); setError('')
    try { setRooms(await roomService.getAll()) }
    catch (e) { setError(e instanceof Error ? e.message : 'Erreur de chargement') }
    finally { setLoading(false) }
  }
  useEffect(() => { void load() }, [])

  const [courses, setCourses] = useState<Option[]>([])
  const [chapters, setChapters] = useState<Option[]>([])
  const [courseId, setCourseId] = useState<number | ''>('')

  useEffect(() => {
    courseApi.listCourses()
      .then(list => setCourses(list.map(c => ({ id: c.idCours, titre: c.titreCours }))))
      .catch(() => setError('Impossible de charger les cours.'))
  }, [])
  useEffect(() => {
    setChapters([])
    if (courseId === '') return
    let active = true
    courseApi.getChapters(courseId)
      .then(list => { if (active) setChapters(list.map(c => ({ id: c.idChapitre, titre: c.titreChapitre }))) })
      .catch(() => { if (active) setError('Impossible de charger les chapitres.') })
    return () => { active = false }
  }, [courseId])

  // Un chapitre ne peut appartenir qu’à une seule salle.
  const takenChapters = new Set(rooms.filter(r => r.idSalle !== editingId).map(r => r.idChapitre))

  const changeType = (typeSalle: RoomPayload['typeSalle']) =>
    setForm(prev => ({ ...prev, typeSalle, idChapitre: typeSalle === 'TEST_FINAL' ? null : prev.idChapitre }))

  const submit = async (e: React.FormEvent) => {
    e.preventDefault(); setSaving(true); setError(''); setSuccess('')
    try {
      const payload = { ...form, idChapitre: form.typeSalle === 'TEST_FINAL' ? null : Number(form.idChapitre) }
      if (editingId) await roomService.update(editingId, payload)
      else await roomService.create(payload)
      setSuccess(editingId ? 'Salle modifiée avec succès.' : 'Salle créée avec succès.')
      setForm(emptyForm); setEditingId(null); setCourseId(''); await load()
    } catch (e) { setError(e instanceof Error ? e.message : 'Une erreur est survenue.') }
    finally { setSaving(false) }
  }

  const toggleIndispensable = (defiId: number) => {
    setForm((f) => {
      const current = Array.isArray(f.activitesIndispensablesJson) ? f.activitesIndispensablesJson : []
      const exists = current.includes(defiId)
      return { ...f, activitesIndispensablesJson: exists ? current.filter((id) => id !== defiId) : [...current, defiId] }
    })
  }
  const edit = (room: GameRoom) => {
    setEditingId(room.idSalle)
    setCourseId(room.chapitre?.idCours ?? '')
    setForm({
      nomSalle: room.nomSalle,
      descriptionSalleJeu: room.descriptionSalleJeu || '',
      ordreSalleJeu: room.ordreSalleJeu,
      typeSalle: room.typeSalle,
      idChapitre: room.idChapitre ?? undefined,
      scoreMinimumSalle: room.scoreMinimumSalle ?? null,
      nbActivitesObligatoires: room.nbActivitesObligatoires ?? null,
      activitesIndispensablesJson: Array.isArray(room.activitesIndispensablesJson) ? room.activitesIndispensablesJson : [],
      deblocageSequentielDefis: Boolean(room.deblocageSequentielDefis),
      cleRequiseCode: room.cleRequiseCode ?? null,
    })
    setSuccess(''); setError('')
    window.scrollTo({ top: 0, behavior: 'smooth' })
  }

  // Défis validés de la salle en cours d'édition, configurables comme indispensables.
  const salleEditee = editingId != null ? rooms.find((r) => r.idSalle === editingId) : undefined
  const defisEdites = salleEditee?.defis ?? []
  const defisConfigurables = defisEdites.filter(
    (d) => d.statutValidation === 'VALIDE' && !d.dateRetrait,
  )

  const deplacerDefi = async (index: number, direction: 'up' | 'down') => {
    if (!salleEditee || defisEdites.length < 2) return
    const cible = direction === 'up' ? index - 1 : index + 1
    if (cible < 0 || cible >= defisEdites.length) return
    const ids = defisEdites.map((d) => d.idDefi)
    ;[ids[index], ids[cible]] = [ids[cible], ids[index]]
    setError('')
    try {
      await roomService.reordonnerDefis(salleEditee.idSalle, ids)
      await load()
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Réordonnancement impossible.')
    }
  }

  const basculerOptionDefi = async (idDefi: number, champ: 'estObligatoire' | 'estCollaboratif', valeur: boolean) => {
    setError('')
    try {
      await roomService.updateDefi(idDefi, { [champ]: valeur })
      await load()
    } catch (e) {
      setError(e instanceof Error ? e.message : 'Mise à jour du défi impossible.')
    }
  }

  const remove = async (room: GameRoom) => {
    if (!window.confirm(`Supprimer la salle « ${room.nomSalle} » ?`)) return
    try { await roomService.remove(room.idSalle); setSuccess('Salle supprimée.'); await load() }
    catch (e) { setError(e instanceof Error ? e.message : 'Suppression impossible.') }
  }

  const inputClass = 'w-full rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3.5 py-2.5 text-sm text-gray-900 dark:text-white'
  return <div className="max-w-6xl mx-auto space-y-6">
    <div className="flex items-center justify-between gap-3">
      <div><h1 className="text-2xl font-black text-gray-900 dark:text-white">Gestion des salles</h1>
        <p className="text-sm text-gray-500 mt-1">Créez les salles de jeu auxquelles vous associerez les défis.</p></div>
      <Button variant="outline" onClick={() => void load()} leftIcon={<RefreshCw className="w-4 h-4" />}>Actualiser</Button>
    </div>
    {(error || success) && <div className={`rounded-xl p-3 text-sm ${error ? 'bg-rose-500/10 text-rose-500' : 'bg-emerald-500/10 text-emerald-500'}`}>{error || success}</div>}
    <form onSubmit={submit} className="rounded-2xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] p-6 space-y-4">
      <h2 className="font-bold text-gray-900 dark:text-white">{editingId ? 'Modifier une salle' : 'Ajouter une salle'}</h2>
      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        <label className="text-xs font-semibold text-gray-600 dark:text-gray-300">Nom de la salle *
          <input required maxLength={150} className={`${inputClass} mt-1`} value={form.nomSalle} onChange={e => setForm(p => ({...p, nomSalle:e.target.value}))} placeholder="Ex. Salle des défis XSS" /></label>
        <label className="text-xs font-semibold text-gray-600 dark:text-gray-300">Type de salle *
          <select className={`${inputClass} mt-1`} value={form.typeSalle} onChange={e => changeType(e.target.value as RoomPayload['typeSalle'])}>
            <option value="NIVEAU">Niveau</option><option value="TEST_FINAL">Test final</option></select></label>
        {form.typeSalle === 'NIVEAU' && <>
          <label className="text-xs font-semibold text-gray-600 dark:text-gray-300">Cours *
            <select required className={`${inputClass} mt-1`} value={courseId} onChange={e => { setCourseId(e.target.value ? Number(e.target.value) : ''); setForm(p => ({...p, idChapitre: undefined})) }}>
              <option value="">Sélectionner un cours</option>
              {courses.map(c => <option key={c.id} value={c.id}>{c.titre}</option>)}
            </select></label>
          <label className="text-xs font-semibold text-gray-600 dark:text-gray-300">Chapitre *
            <select required disabled={courseId === ''} className={`${inputClass} mt-1`} value={form.idChapitre ?? ''} onChange={e => setForm(p => ({...p, idChapitre: e.target.value ? Number(e.target.value) : undefined}))}>
              <option value="">Sélectionner un chapitre</option>
              {chapters.map(c => <option key={c.id} value={c.id} disabled={takenChapters.has(c.id)}>{c.titre}{takenChapters.has(c.id) ? ' (déjà utilisé)' : ''}</option>)}
            </select></label>
        </>}
        <label className="text-xs font-semibold text-gray-600 dark:text-gray-300">Ordre d'affichage *
          <input required type="number" min="1" className={`${inputClass} mt-1`} value={form.ordreSalleJeu} onChange={e => setForm(p => ({...p, ordreSalleJeu:Number(e.target.value)}))} /></label>
        <label className="text-xs font-semibold text-gray-600 dark:text-gray-300">Score minimum salle (/10)
          <input type="number" min="0" max="10" step="0.5" className={`${inputClass} mt-1`} value={form.scoreMinimumSalle ?? ''} onChange={e => setForm(p => ({...p, scoreMinimumSalle: e.target.value === '' ? null : Number(e.target.value)}))} placeholder="ex: 7" /></label>
        <label className="text-xs font-semibold text-gray-600 dark:text-gray-300">Nb activités obligatoires
          <input type="number" min="1" className={`${inputClass} mt-1`} value={form.nbActivitesObligatoires ?? ''} onChange={e => setForm(p => ({...p, nbActivitesObligatoires: e.target.value === '' ? null : Number(e.target.value)}))} placeholder="ex: 2" /></label>
        <div className="md:col-span-2 space-y-2">
          <span className="text-xs font-semibold text-gray-600 dark:text-gray-300">Activités indispensables</span>
          {salleEditee && defisConfigurables.length > 0 ? (
            <div className="flex flex-wrap gap-2">
              {defisConfigurables.map((defi) => {
                const checked = (form.activitesIndispensablesJson || []).includes(defi.idDefi)
                return (
                  <label key={defi.idDefi} className={`inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold cursor-pointer transition-colors ${checked ? 'border-indigo-400 bg-indigo-500/10 text-indigo-600 dark:text-indigo-300' : 'border-gray-200 dark:border-white/10 text-gray-600 dark:text-gray-300'}`}>
                    <input type="checkbox" className="accent-indigo-500" checked={checked} onChange={() => toggleIndispensable(defi.idDefi)} />
                    <span>{defi.titreDefi || `Défi #${defi.idDefi}`} <span className="opacity-60">({defi.typeDefi})</span></span>
                  </label>
                )
              })}
            </div>
          ) : (
            <p className="text-[11px] text-gray-500">
              {editingId
                ? 'Aucun défi validé dans cette salle : ajoutez et validez des défis pour les rendre indispensables.'
                : 'Enregistrez la salle puis modifiez-la pour choisir des activités indispensables.'}
            </p>
          )}
          <p className="text-[11px] text-gray-500">Ces activités doivent être réussies pour valider la salle.</p>
        </div>
        {editingId && defisEdites.length > 0 && (
          <div className="md:col-span-2 space-y-2">
            <span className="text-xs font-semibold text-gray-600 dark:text-gray-300">Ordre et options des défis</span>
            <div className="space-y-1.5">
              {defisEdites.map((defi, index) => (
                <div key={defi.idDefi} className="flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 dark:border-white/10 px-2.5 py-2 text-xs">
                  <span className="w-5 text-center font-black text-[#6C63FF]">{index + 1}</span>
                  <span className="min-w-40 flex-1 truncate font-semibold text-gray-800 dark:text-gray-100">
                    {defi.titreDefi || `Défi #${defi.idDefi}`} <span className="font-normal text-gray-400">({defi.typeDefi})</span>
                  </span>
                  <label className="inline-flex items-center gap-1">
                    <input type="checkbox" className="accent-indigo-500" checked={Boolean(defi.estObligatoire ?? true)} onChange={e => void basculerOptionDefi(defi.idDefi, 'estObligatoire', e.target.checked)} />
                    Obligatoire
                  </label>
                  <label className="inline-flex items-center gap-1">
                    <input type="checkbox" className="accent-indigo-500" checked={Boolean(defi.estCollaboratif)} onChange={e => void basculerOptionDefi(defi.idDefi, 'estCollaboratif', e.target.checked)} />
                    Collaboratif
                  </label>
                  <button type="button" aria-label="Monter le défi" disabled={index === 0} onClick={() => void deplacerDefi(index, 'up')} className="rounded p-1 text-gray-500 hover:bg-gray-100 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer">
                    <ArrowUp className="w-3.5 h-3.5" />
                  </button>
                  <button type="button" aria-label="Descendre le défi" disabled={index === defisEdites.length - 1} onClick={() => void deplacerDefi(index, 'down')} className="rounded p-1 text-gray-500 hover:bg-gray-100 disabled:opacity-30 disabled:cursor-not-allowed cursor-pointer">
                    <ArrowDown className="w-3.5 h-3.5" />
                  </button>
                </div>
              ))}
            </div>
            <span className="text-[11px] text-gray-500">L’ordre est gelé dès qu’une tentative existe. Un défi facultatif ne bloque pas la validation de la salle.</span>
          </div>
        )}
        <label className="flex items-center gap-2 text-xs font-semibold text-gray-600 dark:text-gray-300 md:col-span-2">
          <input type="checkbox" className="accent-indigo-500" checked={Boolean(form.deblocageSequentielDefis)} onChange={e => setForm(p => ({ ...p, deblocageSequentielDefis: e.target.checked }))} />
          Débloquer les défis un par un (dans l’ordre configuré)
        </label>
        <label className="text-xs font-semibold text-gray-600 dark:text-gray-300 md:col-span-2">Clé requise pour ouvrir la salle (code, optionnel)
          <input className={`${inputClass} mt-1`} value={form.cleRequiseCode ?? ''} onChange={e => setForm(p => ({ ...p, cleRequiseCode: e.target.value.trim() || null }))} placeholder="ex: CLE_SALLE_1" />
          <span className="text-[11px] text-gray-500">La clé doit exister dans le catalogue admin et être consommée par l’étudiant.</span></label>
        <label className="text-xs font-semibold text-gray-600 dark:text-gray-300 md:col-span-2">Description
          <textarea rows={3} className={`${inputClass} mt-1`} value={form.descriptionSalleJeu || ''} onChange={e => setForm(p => ({...p, descriptionSalleJeu:e.target.value}))} placeholder="Description de la salle..." /></label>
      </div>
      <div className="flex gap-2"><Button type="submit" disabled={saving} leftIcon={<Plus className="w-4 h-4" />}>{saving ? 'Enregistrement...' : editingId ? 'Enregistrer les modifications' : 'Créer la salle'}</Button>
        {editingId && <Button type="button" variant="outline" onClick={() => {setEditingId(null);setForm(emptyForm);setCourseId('')}}>Annuler</Button>}</div>
    </form>
    <section className="rounded-2xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] p-6">
      <h2 className="font-bold text-gray-900 dark:text-white mb-4">Salles enregistrées ({rooms.length})</h2>
      {loading ? <p className="text-sm text-gray-500">Chargement...</p> : rooms.length === 0 ? <p className="text-sm text-gray-500">Aucune salle enregistrée.</p> :
        <div className="space-y-3">{rooms.map(room => <div key={room.idSalle} className="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200 dark:border-white/10 p-4">
          <div className="flex items-center gap-3"><div className="rounded-lg bg-indigo-500/10 p-2 text-indigo-500"><DoorOpen className="w-5 h-5" /></div>
            <div><p className="font-semibold text-sm text-gray-900 dark:text-white">{room.nomSalle}</p><p className="text-xs text-gray-500">Salle #{room.idSalle} · {room.typeSalle === 'NIVEAU' ? room.chapitre?.titreChapitre ?? `Chapitre ${room.idChapitre}` : 'Test final'} · Ordre {room.ordreSalleJeu}</p>
              {(room.scoreMinimumSalle != null || room.nbActivitesObligatoires != null || (room.activitesIndispensablesJson?.length ?? 0) > 0) && (
                <p className="text-xs text-gray-500">
                  Règles :{room.scoreMinimumSalle != null ? ` score ≥ ${room.scoreMinimumSalle}/10` : ''}
                  {room.nbActivitesObligatoires != null ? ` · ${room.nbActivitesObligatoires} activité(s) obligatoire(s)` : ''}
                  {(room.activitesIndispensablesJson?.length ?? 0) > 0 ? ` · ${room.activitesIndispensablesJson!.length} indispensable(s)` : ''}
                </p>
              )}
              {room.typeSalle === 'NIVEAU' && missingChallenges(room).length > 0 && <p className="text-xs font-semibold text-amber-500">Incomplète : {missingChallenges(room).join(' et ')} à ajouter et valider</p>}</div></div>
          <div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => edit(room)} leftIcon={<Pencil className="w-3.5 h-3.5" />}>Modifier</Button>
            <Button size="sm" variant="danger" onClick={() => void remove(room)} leftIcon={<Trash2 className="w-3.5 h-3.5" />}>Supprimer</Button></div>
        </div>)}</div>}
    </section>
  </div>
}
