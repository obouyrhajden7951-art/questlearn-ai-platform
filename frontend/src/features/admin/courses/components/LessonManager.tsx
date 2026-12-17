import React, { useState } from 'react'
import { ArrowDown, ArrowUp, Edit, Eye, FileText, Globe, EyeOff, Plus, Sparkles, Trash2, Upload } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { Input } from '@/components/ui/Input'
import { Textarea } from '@/components/ui/Textarea'
import { Modal } from '@/components/ui/Modal'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { InteractiveLessonEditor } from './InteractiveLessonEditor'
import { InteractiveLessonRenderer } from '@/modules/student/learning/components/InteractiveLessonRenderer'
import { courseApi, courseApiErrorMessage } from '../services/courseApi'
import type { LessonBlock } from '@/types/lessonBlocks.types'
import type { LessonExtended, ResourceExtended } from '../types/courses.types'

export interface LessonManagerProps {
  chapterId: number
  lessons: LessonExtended[]
  onUpdate: () => void
}

export const LessonManager: React.FC<LessonManagerProps> = ({ chapterId, lessons, onUpdate }) => {
  const [open, setOpen] = useState(false)
  const [editing, setEditing] = useState<LessonExtended | null>(null)
  const [previewLesson, setPreviewLesson] = useState<LessonExtended | null>(null)
  const [deletingId, setDeletingId] = useState<number | null>(null)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [title, setTitle] = useState('')
  const [content, setContent] = useState('')
  const [blocks, setBlocks] = useState<LessonBlock[]>([])
  const [statutPublication, setStatutPublication] = useState<'BROUILLON' | 'PUBLIE'>('PUBLIE')
  const [dureeMinutes, setDureeMinutes] = useState(15)
  const [aiSourceId, setAiSourceId] = useState('')
  const [generating, setGenerating] = useState(false)
  const [aiNote, setAiNote] = useState('')

  const [resourceLesson, setResourceLesson] = useState<number | null>(null)
  const [resourceTitle, setResourceTitle] = useState('')
  const [resourceType, setResourceType] = useState('PDF')
  const [resourceDescription, setResourceDescription] = useState('')
  const [resourceFile, setResourceFile] = useState<File | null>(null)

  const MAX_FILE_SIZE = 20 * 1024 * 1024
  const ACCEPT_BY_TYPE: Record<string, string> = {
    PDF: '.pdf',
    VIDEO: '.mp4,.mov,.avi,.webm,.mkv',
    IMAGE: '.jpg,.jpeg,.png,.webp,.gif',
    SCHEMA: '.png,.jpg,.jpeg,.drawio,.json,.xml,.pdf',
    AUTRE: '.txt,.zip,.docx,.xlsx,.pptx,.csv,.md,.tar,.gz',
  }
  const detectType = (file: File): string => {
    const ext = file.name.split('.').pop()?.toLowerCase() ?? ''
    if (ext === 'pdf') return 'PDF'
    if (['mp4', 'mov', 'avi', 'webm', 'mkv'].includes(ext)) return 'VIDEO'
    if (['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext)) return 'IMAGE'
    return 'AUTRE'
  }
  const formatSize = (bytes: number) =>
    bytes < 1024
      ? `${bytes} o`
      : bytes < 1024 * 1024
        ? `${Math.round(bytes / 1024)} Ko`
        : `${(bytes / 1024 / 1024).toFixed(1)} Mo`

  const openResourceForm = (lessonId: number) => {
    setResourceLesson(lessonId)
    setResourceTitle('')
    setResourceType('PDF')
    setResourceDescription('')
    setResourceFile(null)
    setError('')
  }

  const onPickFile = (file: File | null) => {
    setResourceFile(file)
    if (!file) return
    if (!resourceTitle.trim()) setResourceTitle(file.name.replace(/\.[^.]+$/, ''))
    setResourceType(detectType(file))
  }
  const resourceFileTooLarge = resourceFile !== null && resourceFile.size > MAX_FILE_SIZE

  const openForm = (lesson?: LessonExtended) => {
    setEditing(lesson ?? null)
    setTitle(lesson?.titreLecon ?? '')
    setContent(lesson?.contenuLecon ?? '')
    setBlocks(Array.isArray(lesson?.blocsInteractifs) ? lesson!.blocsInteractifs : [])
    setStatutPublication(lesson?.statutPublication ?? 'PUBLIE')
    setDureeMinutes(lesson?.dureeEstimeeMinutes ?? 15)
    const firstPdf = lesson?.ressources?.find(
      (r) => !r.urlExterne && (r.typeRessource === 'PDF' || /\.pdf$/i.test(r.cheminFichier ?? ''))
    )
    setAiSourceId(firstPdf ? String(firstPdf.idRessource) : '')
    setAiNote('')
    setGenerating(false)
    setError('')
    setOpen(true)
  }

  const generateContent = async () => {
    if (!editing || generating) return
    setGenerating(true)
    setError('')
    setAiNote('')
    try {
      const result = await courseApi.generateLessonContent(editing.idLecon, {
        ressourceId: aiSourceId ? Number(aiSourceId) : undefined,
        titreLecon: title.trim() || undefined,
      })
      setContent(result.contenuLecon)
      setAiNote(
        `Contenu généré depuis « ${result.titreRessource} » (IA locale). Relisez-le, ajustez si besoin, puis cliquez Enregistrer.`
      )
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'La génération IA a échoué (Ollama doit être démarré sur le serveur).'))
    } finally {
      setGenerating(false)
    }
  }

  const moveLesson = async (index: number, direction: 'up' | 'down') => {
    const target = direction === 'up' ? index - 1 : index + 1
    if (target < 0 || target >= lessons.length || saving) return
    const reordered = [...lessons]
    ;[reordered[index], reordered[target]] = [reordered[target], reordered[index]]
    setSaving(true)
    setError('')
    try {
      await courseApi.reorderLessons(chapterId, reordered.map((lesson) => lesson.idLecon))
      onUpdate()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de réordonner les leçons.'))
    } finally {
      setSaving(false)
    }
  }

  const togglePublish = async (lesson: LessonExtended) => {
    if (saving) return
    setSaving(true)
    setError('')
    try {
      const nextStatus = lesson.statutPublication === 'BROUILLON' ? 'PUBLIE' : 'BROUILLON'
      await courseApi.publishLesson(lesson.idLecon, nextStatus)
      onUpdate()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de modifier le statut de publication.'))
    } finally {
      setSaving(false)
    }
  }

  const save = async () => {
    if (!title.trim() || saving) return
    setSaving(true)
    setError('')
    try {
      const data = {
        titreLecon: title.trim(),
        contenuLecon: content.trim() || null,
        statutPublication,
        dureeEstimeeMinutes: Math.max(1, dureeMinutes),
        blocsInteractifs: blocks,
      }
      if (editing) await courseApi.updateLesson(editing.idLecon, data)
      else await courseApi.createLesson(chapterId, data)
      setOpen(false)
      onUpdate()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible d’enregistrer la leçon.'))
    } finally {
      setSaving(false)
    }
  }

  const remove = async () => {
    if (deletingId === null || saving) return
    setSaving(true)
    setError('')
    try {
      await courseApi.deleteLesson(deletingId)
      setDeletingId(null)
      onUpdate()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de supprimer la leçon.'))
      setDeletingId(null)
    } finally {
      setSaving(false)
    }
  }

  const upload = async () => {
    if (!resourceLesson || !resourceTitle.trim() || !resourceFile || resourceFileTooLarge || saving) return
    setSaving(true)
    setError('')
    try {
      await courseApi.uploadResource(resourceLesson, {
        titreRessource: resourceTitle.trim(),
        typeRessource: resourceType,
        descriptionRessource: resourceDescription.trim() || undefined,
        fichier: resourceFile,
      })
      setResourceLesson(null)
      setResourceTitle('')
      setResourceDescription('')
      setResourceFile(null)
      onUpdate()
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de téléverser la ressource.'))
    } finally {
      setSaving(false)
    }
  }

  const download = async (resource: ResourceExtended) => {
    try {
      const blob = await courseApi.downloadResource(resource.idRessource)
      const url = URL.createObjectURL(blob)
      const anchor = document.createElement('a')
      anchor.href = url
      anchor.download = resource.titreRessource
      anchor.click()
      URL.revokeObjectURL(url)
    } catch (cause) {
      setError(courseApiErrorMessage(cause, 'Impossible de télécharger la ressource.'))
    }
  }

  return (
    <div className="space-y-3 pt-2">
      <ConfirmationDialog
        isOpen={deletingId !== null}
        onClose={() => setDeletingId(null)}
        onConfirm={remove}
        title="Supprimer cette leçon ?"
        message="La suppression suit les règles du serveur et retire les ressources associées."
        confirmText="Supprimer"
        cancelText="Annuler"
        variant="danger"
        isLoading={saving}
      />

      {/* Modal prévisualisation avant publication */}
      <Modal
        isOpen={previewLesson !== null}
        onClose={() => setPreviewLesson(null)}
        title={previewLesson ? `Prévisualisation — ${previewLesson.titreLecon}` : ''}
        description="Aperçu du rendu étudiant avant publication"
        size="lg"
        footer={<Button variant="ghost" onClick={() => setPreviewLesson(null)}>Fermer</Button>}
      >
        {previewLesson && (
          <div className="p-5 rounded-2xl bg-[#070C1F] text-white space-y-4">
            {previewLesson.contenuLecon && (
              <p className="text-sm text-slate-200 whitespace-pre-line">{previewLesson.contenuLecon}</p>
            )}
            {previewLesson.blocsInteractifs && previewLesson.blocsInteractifs.length > 0 && (
              <InteractiveLessonRenderer blocks={previewLesson.blocsInteractifs} ressources={[]} />
            )}
          </div>
        )}
      </Modal>

      <Modal
        isOpen={open}
        onClose={() => !saving && !generating && setOpen(false)}
        title={editing ? 'Éditeur de leçon interactive' : 'Ajouter une leçon interactive'}
        description="Combinez texte, blocs interactifs, exercices, extraits de code et ressources."
        size="lg"
        footer={
          <>
            <Button variant="ghost" onClick={() => setOpen(false)} disabled={saving || generating}>
              Annuler
            </Button>
            <Button
              variant="primary"
              onClick={() => void save()}
              isLoading={saving}
              disabled={!title.trim() || generating}
            >
              Enregistrer
            </Button>
          </>
        }
      >
        <div className="space-y-4">
          {error && (
            <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700">
              {error}
            </p>
          )}
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div className="sm:col-span-2">
              <Input label="Titre de la leçon" required maxLength={200} value={title} onChange={(e) => setTitle(e.target.value)} />
            </div>
            <Input
              label="Durée estimée (min)"
              type="number"
              min={1}
              max={600}
              value={String(dureeMinutes)}
              onChange={(e) => setDureeMinutes(Number(e.target.value) || 15)}
            />
          </div>

          <label className="block text-xs font-bold text-gray-500">
            Statut de publication
            <select
              className="mt-1 block w-full rounded-lg border p-2 text-xs"
              value={statutPublication}
              onChange={(e) => setStatutPublication(e.target.value as 'BROUILLON' | 'PUBLIE')}
            >
              <option value="PUBLIE">Publiée (visible aux étudiants autorisés)</option>
              <option value="BROUILLON">Brouillon (masquée aux étudiants)</option>
            </select>
          </label>

          <div className="space-y-2 rounded-xl border border-[#6C63FF]/25 bg-[#6C63FF]/5 p-3">
            <p className="flex items-center gap-1.5 text-xs font-bold text-[#6C63FF]">
              <Sparkles className="h-3.5 w-3.5" /> Génération IA depuis un document (optionnel)
            </p>
            {editing ? (
              (editing.ressources ?? []).filter(
                (r) => !r.urlExterne && (r.typeRessource === 'PDF' || /\.pdf$/i.test(r.cheminFichier ?? '') || /\.txt$/i.test(r.cheminFichier ?? ''))
              ).length > 0 ? (
                <>
                  <label className="block text-xs">
                    Document source (PDF/TXT joint à la leçon)
                    <select className="mt-1 block w-full rounded-lg border p-2 text-xs" value={aiSourceId} onChange={(e) => setAiSourceId(e.target.value)}>
                      {(editing.ressources ?? [])
                        .filter((r) => !r.urlExterne && (r.typeRessource === 'PDF' || /\.pdf$/i.test(r.cheminFichier ?? '') || /\.txt$/i.test(r.cheminFichier ?? '')))
                        .map((r) => (
                          <option key={r.idRessource} value={String(r.idRessource)}>
                            {r.titreRessource}
                          </option>
                        ))}
                    </select>
                  </label>
                  <Button size="sm" variant="outline" onClick={() => void generateContent()} isLoading={generating} disabled={generating} leftIcon={<Sparkles className="h-3.5 w-3.5" />}>
                    {generating ? 'Génération en cours…' : 'Générer le contenu depuis le document'}
                  </Button>
                </>
              ) : (
                <p className="text-[11px] text-gray-500">Aucun PDF/TXT joint à cette leçon pour le moment.</p>
              )
            ) : (
              <p className="text-[11px] text-gray-500">Ajoutez d’abord la leçon et un PDF pour utiliser la génération assistée.</p>
            )}
            {aiNote && <p role="status" className="text-[11px] font-semibold text-emerald-600">{aiNote}</p>}
          </div>

          <Textarea label="Introduction / Texte principal" rows={5} value={content} onChange={(e) => setContent(e.target.value)} />

          <InteractiveLessonEditor blocks={blocks} resources={editing?.ressources ?? []} onChange={setBlocks} />
        </div>
      </Modal>

      {error && !open && (
        <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700">
          {error}
        </p>
      )}
      {lessons.length === 0 && (
        <p className="rounded-xl border border-dashed p-4 text-center text-xs text-gray-500">Ce chapitre ne comporte aucune leçon.</p>
      )}
      {lessons.map((lesson) => (
        <article
          key={lesson.idLecon}
          className="flex flex-col gap-3 rounded-xl border border-[#E2E6F0] bg-white p-3 dark:border-[#252D4A] dark:bg-[#191F35] sm:flex-row sm:items-start sm:justify-between"
        >
          <div className="min-w-0 flex-1">
            <div className="flex flex-wrap items-center gap-2">
              <h4 className="text-sm font-semibold">
                {lesson.ordreLecon}. {lesson.titreLecon}
              </h4>
              <Badge variant={lesson.statutPublication === 'BROUILLON' ? 'warning' : 'success'} size="sm">
                {lesson.statutPublication === 'BROUILLON' ? 'Brouillon' : 'Publiée'}
              </Badge>
              {(lesson.blocsInteractifs?.length ?? 0) > 0 && (
                <Badge variant="cyan" size="sm">
                  {lesson.blocsInteractifs!.length} bloc(s) interactif(s)
                </Badge>
              )}
            </div>
            {lesson.contenuLecon && <p className="mt-1 line-clamp-3 whitespace-pre-wrap text-xs text-gray-500">{lesson.contenuLecon}</p>}
            <div className="mt-2 flex flex-wrap gap-2">
              {lesson.ressources?.map((resource) => (
                <span key={resource.idRessource} className="inline-flex items-center gap-1 text-xs text-[#6C63FF]">
                  <FileText className="h-3 w-3" />
                  {resource.titreRessource}
                  <button type="button" onClick={() => void download(resource)} className="underline">
                    Télécharger
                  </button>
                  <button
                    type="button"
                    onClick={async () => {
                      setSaving(true)
                      try {
                        await courseApi.deleteResource(resource.idRessource)
                        onUpdate()
                      } catch (cause) {
                        setError(courseApiErrorMessage(cause))
                      } finally {
                        setSaving(false)
                      }
                    }}
                    className="text-red-500"
                  >
                    Supprimer
                  </button>
                </span>
              ))}
            </div>

            {resourceLesson === lesson.idLecon && (
              <div className="mt-3 grid gap-2 rounded-xl border border-[#6C63FF]/30 bg-[#6C63FF]/5 p-3 sm:grid-cols-2">
                <Input label="Titre de la ressource" value={resourceTitle} onChange={(e) => setResourceTitle(e.target.value)} />
                <label className="text-xs">
                  Type
                  <select className="mt-1 block w-full rounded-lg border p-2" value={resourceType} onChange={(e) => setResourceType(e.target.value)}>
                    {['PDF', 'VIDEO', 'IMAGE', 'SCHEMA', 'AUTRE'].map((type) => (
                      <option key={type}>{type}</option>
                    ))}
                  </select>
                </label>
                <Input label="Description (optionnel)" value={resourceDescription} onChange={(e) => setResourceDescription(e.target.value)} />
                <label className="text-xs">
                  Fichier depuis votre ordinateur
                  <input type="file" accept={ACCEPT_BY_TYPE[resourceType]} className="mt-1 block w-full" onChange={(e) => onPickFile(e.target.files?.[0] ?? null)} />
                </label>
                {resourceFile && (
                  <p className="text-xs text-gray-600 sm:col-span-2">
                    {resourceFile.name} · {formatSize(resourceFile.size)}
                    {resourceFileTooLarge ? ' · Fichier trop volumineux (20 Mo maximum)' : ''}
                  </p>
                )}
                {resourceFileTooLarge && (
                  <p role="alert" className="text-xs font-bold text-red-600 sm:col-span-2">
                    Ce fichier dépasse la limite de 20 Mo autorisée par le serveur.
                  </p>
                )}
                <div className="flex items-end gap-2 sm:col-span-2">
                  <Button size="sm" onClick={() => void upload()} isLoading={saving} disabled={!resourceTitle.trim() || !resourceFile || resourceFileTooLarge}>
                    Téléverser le fichier
                  </Button>
                  <Button variant="ghost" size="sm" onClick={() => setResourceLesson(null)} disabled={saving}>
                    Annuler
                  </Button>
                </div>
              </div>
            )}
          </div>

          <div className="flex flex-wrap gap-1">
            <Button variant="ghost" size="sm" isIconOnly title="Prévisualiser" onClick={() => setPreviewLesson(lesson)}>
              <Eye className="h-4 w-4" />
            </Button>
            <Button
              variant="ghost"
              size="sm"
              isIconOnly
              title={lesson.statutPublication === 'BROUILLON' ? 'Publier' : 'Dépublier'}
              onClick={() => void togglePublish(lesson)}
            >
              {lesson.statutPublication === 'BROUILLON' ? <Globe className="h-4 w-4 text-emerald-500" /> : <EyeOff className="h-4 w-4 text-amber-500" />}
            </Button>
            <Button variant="ghost" size="sm" isIconOnly title="Monter la leçon" disabled={lessons.indexOf(lesson) === 0 || saving} onClick={() => void moveLesson(lessons.indexOf(lesson), 'up')}>
              <ArrowUp className="h-4 w-4" />
            </Button>
            <Button variant="ghost" size="sm" isIconOnly title="Descendre la leçon" disabled={lessons.indexOf(lesson) === lessons.length - 1 || saving} onClick={() => void moveLesson(lessons.indexOf(lesson), 'down')}>
              <ArrowDown className="h-4 w-4" />
            </Button>
            <Button variant="ghost" size="sm" isIconOnly title="Modifier la leçon" onClick={() => openForm(lesson)}>
              <Edit className="h-4 w-4" />
            </Button>
            <Button variant="outline" size="sm" title="Importer un fichier dans cette leçon" onClick={() => (resourceLesson === lesson.idLecon ? setResourceLesson(null) : openResourceForm(lesson.idLecon))} leftIcon={<Upload className="w-3.5 h-3.5" />}>
              Importer
            </Button>
            <Button variant="ghost" size="sm" isIconOnly title="Supprimer la leçon" onClick={() => setDeletingId(lesson.idLecon)}>
              <Trash2 className="h-4 w-4 text-red-500" />
            </Button>
          </div>
        </article>
      ))}
      <div className="flex gap-2">
        <Button variant="outline" size="sm" onClick={() => openForm()} leftIcon={<Plus className="h-4 w-4" />}>
          Ajouter une leçon
        </Button>
      </div>
    </div>
  )
}
