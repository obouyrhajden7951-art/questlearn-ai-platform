import React, { useEffect, useState } from 'react'
import { Plus, Pencil, Trash2, DoorOpen, RefreshCw } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { roomService, type GameRoom, type RoomPayload } from '../services/RoomService'
import { courseApi } from '@/features/admin/courses/services/courseApi'

type Option = { id: number; titre: string }

const missingChallenges = (room: GameRoom) => [
  ['QCM', 'QCM'], ['VIDEO_INTERACTIVE', 'vidéo'],
].filter(([type]) => !room.typesDefisActifs?.includes(type)).map(([, label]) => label)

const emptyForm: RoomPayload = { nomSalle: '', descriptionSalleJeu: '', ordreSalleJeu: 1, typeSalle: 'NIVEAU', idChapitre: undefined }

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
  const edit = (room: GameRoom) => {
    setEditingId(room.idSalle)
    setCourseId(room.chapitre?.idCours ?? '')
    setForm({ nomSalle: room.nomSalle, descriptionSalleJeu: room.descriptionSalleJeu || '', ordreSalleJeu: room.ordreSalleJeu, typeSalle: room.typeSalle, idChapitre: room.idChapitre ?? undefined })
    setSuccess(''); setError('')
    window.scrollTo({ top: 0, behavior: 'smooth' })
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
              {room.typeSalle === 'NIVEAU' && missingChallenges(room).length > 0 && <p className="text-xs font-semibold text-amber-500">Incomplète : {missingChallenges(room).join(' et ')} à ajouter et valider</p>}</div></div>
          <div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => edit(room)} leftIcon={<Pencil className="w-3.5 h-3.5" />}>Modifier</Button>
            <Button size="sm" variant="danger" onClick={() => void remove(room)} leftIcon={<Trash2 className="w-3.5 h-3.5" />}>Supprimer</Button></div>
        </div>)}</div>}
    </section>
  </div>
}
