import React, { useEffect, useMemo, useState } from 'react'
import { Download, FileText, Filter, FolderOpen, Image as ImageIcon, Trash2, Upload, Video } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { SearchInput } from '@/components/ui/SearchInput'
import { Select } from '@/components/ui/Select'
import { Badge } from '@/components/ui/Badge'
import { EmptyState } from '@/components/ui/EmptyState'
import { Skeleton } from '@/components/ui/Skeleton'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { courseApi, courseApiErrorMessage } from '../services/courseApi'
import { FilePicker } from '@/components/ui/FilePicker'
import type { ResourceExtended } from '../types/courses.types'
import { RESOURCE_TYPE_LABELS } from '../types/courses.types'

const MAX_FILE_SIZE = 20 * 1024 * 1024
const ACCEPT_BY_TYPE: Record<string, string> = {
  PDF: '.pdf',
  VIDEO: '.mp4,.mov,.avi,.webm,.mkv',
  IMAGE: '.jpg,.jpeg,.png,.webp,.gif,.svg',
  SCHEMA: '.png,.jpg,.jpeg,.svg,.drawio,.json,.xml,.pdf',
  AUTRE: '.txt,.zip,.docx,.xlsx,.pptx,.csv,.md,.tar,.gz',
}
const detectType = (file: File): string => {
  const ext = file.name.split('.').pop()?.toLowerCase() ?? ''
  if (ext === 'pdf') return 'PDF'
  if (['mp4', 'mov', 'avi', 'webm', 'mkv'].includes(ext)) return 'VIDEO'
  if (['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'].includes(ext)) return 'IMAGE'
  return 'AUTRE'
}
const formatSize = (bytes: number) => bytes < 1024 ? `${bytes} o` : bytes < 1024 * 1024 ? `${Math.round(bytes / 1024)} Ko` : `${(bytes / 1024 / 1024).toFixed(1)} Mo`

export const ResourcesPage: React.FC = () => {
  const [resources, setResources] = useState<ResourceExtended[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')
  const [query, setQuery] = useState('')
  const [type, setType] = useState('ALL')
  const [deleting, setDeleting] = useState<number | null>(null)
  const [busy, setBusy] = useState(false)

  // Import global : cours → chapitre → leçon → fichier
  const [importOpen, setImportOpen] = useState(false)
  const [coursList, setCoursList] = useState<Array<{ idCours: number; titreCours: string }>>([])
  const [chapterOptions, setChapterOptions] = useState<Array<{ idChapitre: number; titreChapitre: string }>>([])
  const [lessonOptions, setLessonOptions] = useState<Array<{ idLecon: number; titreLecon: string }>>([])
  const [selCours, setSelCours] = useState('')
  const [selChapitre, setSelChapitre] = useState('')
  const [selLecon, setSelLecon] = useState('')
  const [upTitle, setUpTitle] = useState('')
  const [upType, setUpType] = useState('PDF')
  const [upDescription, setUpDescription] = useState('')
  const [upFile, setUpFile] = useState<File | null>(null)
  const upTooLarge = upFile !== null && upFile.size > MAX_FILE_SIZE

  const load = async () => {
    setLoading(true); setError('')
    try { setResources(await courseApi.listResources()) }
    catch (cause) { setError(courseApiErrorMessage(cause, 'Impossible de charger les ressources.')) }
    finally { setLoading(false) }
  }
  useEffect(() => { void load() }, [])

  useEffect(() => {
    if (!importOpen || coursList.length > 0) return
    courseApi.listCourses()
      .then((cs: any[]) => setCoursList(cs.map((c) => ({ idCours: c.idCours, titreCours: c.titreCours }))))
      .catch(() => setCoursList([]))
  }, [importOpen, coursList.length])

  useEffect(() => {
    setChapterOptions([]); setSelChapitre(''); setLessonOptions([]); setSelLecon('')
    if (!selCours) return
    courseApi.getChapters(Number(selCours))
      .then((chs: any[]) => setChapterOptions(chs.map((ch) => ({ idChapitre: ch.idChapitre, titreChapitre: ch.titreChapitre }))))
      .catch(() => setChapterOptions([]))
  }, [selCours])

  useEffect(() => {
    setLessonOptions([]); setSelLecon('')
    if (!selChapitre) return
    courseApi.getLessons(Number(selChapitre))
      .then((ls: any[]) => setLessonOptions(ls.map((l) => ({ idLecon: l.idLecon, titreLecon: l.titreLecon }))))
      .catch(() => setLessonOptions([]))
  }, [selChapitre])

  const onPickFile = (file: File | null) => {
    setUpFile(file)
    if (!file) return
    if (!upTitle.trim()) setUpTitle(file.name.replace(/\.[^.]+$/, ''))
    setUpType(detectType(file))
  }

  const submitImport = async () => {
    if (!selLecon || !upTitle.trim() || !upFile || upTooLarge || busy) return
    setBusy(true); setError(''); setSuccess('')
    try {
      await courseApi.uploadResource(Number(selLecon), {
        titreRessource: upTitle.trim(),
        typeRessource: upType,
        descriptionRessource: upDescription.trim() || undefined,
        fichier: upFile,
      })
      setSuccess('Fichier importé avec succès dans la leçon sélectionnée.')
      setImportOpen(false)
      setUpTitle(''); setUpDescription(''); setUpFile(null)
      await load()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’importer le fichier.'))
    } finally { setBusy(false) }
  }

  const visible = useMemo(
    () => resources.filter((r) => (type === 'ALL' || r.typeRessource === type) && [r.titreRessource, r.descriptionRessource ?? '', r.coursAssocie ?? '', r.leconAssociee ?? ''].some((s) => s.toLowerCase().includes(query.toLowerCase()))),
    [resources, type, query],
  )
  const remove = async () => {
    if (deleting === null || busy) return
    setBusy(true)
    try { await courseApi.deleteResource(deleting); setDeleting(null); await load() }
    catch (cause) { setError(courseApiErrorMessage(cause)); setDeleting(null) }
    finally { setBusy(false) }
  }
  const download = async (r: ResourceExtended) => {
    try {
      const blob = await courseApi.downloadResource(r.idRessource)
      const url = URL.createObjectURL(blob); const a = document.createElement('a')
      a.href = url; a.download = r.titreRessource; a.click(); URL.revokeObjectURL(url)
    } catch (cause) { setError(courseApiErrorMessage(cause)) }
  }
  const options = [{ value: 'ALL', label: 'Tous les formats' }, ...Object.entries(RESOURCE_TYPE_LABELS).map(([value, label]) => ({ value, label }))]
  const icon = (r: ResourceExtended) => r.typeRessource === 'VIDEO' ? <Video className="h-5 w-5 text-blue-500" /> : ['IMAGE', 'SCHEMA'].includes(r.typeRessource) ? <ImageIcon className="h-5 w-5 text-emerald-500" /> : <FileText className="h-5 w-5 text-violet-500" />

  return (
    <div className="space-y-6 pb-12">
      <header className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold">Médiathèque &amp; ressources pédagogiques</h1>
          <p className="mt-1 text-sm text-gray-500">Documents rattachés aux leçons des cours accessibles.</p>
        </div>
        <Button variant="primary" size="sm" leftIcon={<Upload className="w-4 h-4" />} onClick={() => setImportOpen((v) => !v)}>
          Importer un fichier
        </Button>
      </header>

      {error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}
      {success && <p role="status" className="rounded-xl bg-emerald-50 p-3 text-sm text-emerald-700">{success}</p>}
      <ConfirmationDialog isOpen={deleting !== null} onClose={() => setDeleting(null)} onConfirm={() => void remove()} title="Supprimer cette ressource ?" message="La suppression est effectuée par le service de cours." confirmText="Supprimer" cancelText="Annuler" variant="danger" isLoading={busy} />

      {importOpen && (
        <section className="space-y-3 rounded-2xl border border-[#6C63FF]/30 bg-[#6C63FF]/5 p-4">
          <h2 className="text-sm font-bold">Importer un fichier depuis votre ordinateur</h2>
          <div className="grid gap-3 sm:grid-cols-3">
            <label className="block text-xs">Cours
              <div className="mt-1"><Select options={[{ value: '', label: 'Sélectionner…' }, ...coursList.map((c) => ({ value: String(c.idCours), label: c.titreCours }))]} value={selCours} onChange={(e) => setSelCours(e.target.value)} /></div>
            </label>
            <label className="block text-xs">Chapitre
              <div className="mt-1"><Select options={[{ value: '', label: 'Sélectionner…' }, ...chapterOptions.map((c) => ({ value: String(c.idChapitre), label: c.titreChapitre }))]} value={selChapitre} onChange={(e) => setSelChapitre(e.target.value)} /></div>
            </label>
            <label className="block text-xs">Leçon
              <div className="mt-1"><Select options={[{ value: '', label: 'Sélectionner…' }, ...lessonOptions.map((l) => ({ value: String(l.idLecon), label: l.titreLecon }))]} value={selLecon} onChange={(e) => setSelLecon(e.target.value)} /></div>
            </label>
          </div>
          <div className="grid gap-3 sm:grid-cols-2">
            <Input label="Titre de la ressource" value={upTitle} onChange={(e) => setUpTitle(e.target.value)} />
            <label className="text-xs">Type
              <select className="mt-1 block w-full rounded-lg border p-2" value={upType} onChange={(e) => setUpType(e.target.value)}>
                {Object.keys(ACCEPT_BY_TYPE).map((t) => <option key={t}>{t}</option>)}
              </select>
            </label>
            <Input label="Description (optionnel)" value={upDescription} onChange={(e) => setUpDescription(e.target.value)} />
            <FilePicker
              accept={ACCEPT_BY_TYPE[upType]}
              file={upFile}
              onFile={onPickFile}
              title="Cliquer ou déposer un fichier depuis votre ordinateur"
              subtitle="Il sera lié à la leçon sélectionnée ci-dessus"
            />
          </div>
          {upFile && <p className="text-xs text-gray-600">{upFile.name} · {formatSize(upFile.size)}{upTooLarge ? ' · Fichier trop volumineux (20 Mo maximum)' : ''}</p>}
          {upTooLarge && <p role="alert" className="text-xs font-bold text-red-600">Ce fichier dépasse la limite de 20 Mo autorisée par le serveur.</p>}
          <div className="flex gap-2">
            <Button size="sm" onClick={() => void submitImport()} isLoading={busy} disabled={!selLecon || !upTitle.trim() || !upFile || upTooLarge}>Téléverser le fichier</Button>
            <Button variant="ghost" size="sm" onClick={() => setImportOpen(false)} disabled={busy}>Annuler</Button>
          </div>
        </section>
      )}

      <div className="flex flex-col gap-3 rounded-2xl border bg-white p-4 dark:bg-[#191F35] md:flex-row">
        <div className="flex-1"><SearchInput value={query} onChange={(e) => setQuery(e.target.value)} onClear={() => setQuery('')} placeholder="Rechercher une ressource, un cours ou une leçon" /></div>
        <div className="md:w-56"><Select options={options} value={type} onChange={(e) => setType(e.target.value)} /></div>
        <span className="self-center text-xs text-gray-500"><Filter className="mr-1 inline h-3 w-3" />{visible.length} résultat(s)</span>
      </div>

      {loading ? (
        <div className="space-y-3">{[1, 2, 3].map((n) => <Skeleton key={n} className="h-20 rounded-xl" />)}</div>
      ) : visible.length === 0 ? (
        <EmptyState title="Aucune ressource" description="Aucun fichier n’est disponible selon ces filtres." icon={<FolderOpen className="h-10 w-10 text-gray-400" />} />
      ) : (
        <div className="space-y-3">
          {visible.map((r) => (
            <article key={r.idRessource} className="flex flex-col gap-3 rounded-2xl border bg-white p-4 dark:bg-[#191F35] md:flex-row md:items-center md:justify-between">
              <div className="flex items-start gap-3">
                {icon(r)}
                <div>
                  <div className="flex items-center gap-2">
                    <h2 className="text-sm font-bold">{r.titreRessource}</h2>
                    <Badge>{RESOURCE_TYPE_LABELS[r.typeRessource] ?? r.typeRessource}</Badge>
                  </div>
                  <p className="mt-1 text-xs text-gray-500">{r.descriptionRessource || 'Sans description'} · {r.coursAssocie ?? 'Cours'} / {r.leconAssociee ?? 'Leçon'}</p>
                </div>
              </div>
              <div className="flex gap-2">
                <Button size="sm" variant="outline" onClick={() => void download(r)} leftIcon={<Download className="h-4 w-4" />}>Télécharger</Button>
                <Button size="sm" variant="ghost" isIconOnly title="Supprimer" onClick={() => setDeleting(r.idRessource)}><Trash2 className="h-4 w-4 text-red-500" /></Button>
              </div>
            </article>
          ))}
        </div>
      )}
    </div>
  )
}
