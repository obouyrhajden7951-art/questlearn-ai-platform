import React, { useState } from 'react'
import { ArrowDown, ArrowUp, ChevronDown, ChevronUp, Edit, Layers, Plus, Trash2, Target } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { Textarea } from '@/components/ui/Textarea'
import { Badge } from '@/components/ui/Badge'
import { Modal } from '@/components/ui/Modal'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { LessonManager } from './LessonManager'
import { courseApi, courseApiErrorMessage } from '../services/courseApi'
import type { ChapterExtended } from '../types/courses.types'

export interface ChapterManagerProps {
  courseId: number
  chapters: ChapterExtended[]
  onUpdate: () => void
}

export const ChapterManager: React.FC<ChapterManagerProps> = ({ courseId, chapters, onUpdate }) => {
  const [expandedIds, setExpandedIds] = useState<number[]>(chapters[0] ? [chapters[0].idChapitre] : [])
  const [isModalOpen, setIsModalOpen] = useState(false)
  const [editingChapter, setEditingChapter] = useState<ChapterExtended | null>(null)
  const [chapterToDelete, setChapterToDelete] = useState<number | null>(null)
  const [formData, setFormData] = useState({ titreChapitre: '', descriptionChapitre: '' })
  const [isSaving, setIsSaving] = useState(false)
  const [errorMessage, setErrorMessage] = useState('')
  const [objDrafts, setObjDrafts] = useState<Record<number, { libelle: string; description: string }>>({})
  const [editingObj, setEditingObj] = useState<{ chapterId: number; idObjectif: number; libelle: string; description: string } | null>(null)
  const [objToDelete, setObjToDelete] = useState<{ idObjectif: number; libelle: string } | null>(null)

  const draftFor = (chapterId: number) => objDrafts[chapterId] ?? { libelle: '', description: '' }
  const setDraft = (chapterId: number, patch: Partial<{ libelle: string; description: string }>) =>
    setObjDrafts((current) => ({ ...current, [chapterId]: { ...draftFor(chapterId), ...patch } }))

  const submitObjectif = async (chapterId: number) => {
    const draft = draftFor(chapterId)
    if (isSaving || !draft.libelle.trim()) return
    setIsSaving(true); setErrorMessage('')
    try {
      await courseApi.createObjectif(chapterId, { libelle: draft.libelle.trim(), descriptionObjectifPedagogique: draft.description.trim() || null })
      setObjDrafts((current) => ({ ...current, [chapterId]: { libelle: '', description: '' } }))
      onUpdate()
    } catch (error: unknown) {
      setErrorMessage(courseApiErrorMessage(error, 'Impossible d’ajouter l’objectif.'))
    } finally { setIsSaving(false) }
  }

  const submitEditObjectif = async () => {
    if (!editingObj || isSaving || !editingObj.libelle.trim()) return
    setIsSaving(true); setErrorMessage('')
    try {
      await courseApi.updateObjectif(editingObj.idObjectif, { libelle: editingObj.libelle.trim(), descriptionObjectifPedagogique: editingObj.description.trim() || null })
      setEditingObj(null)
      onUpdate()
    } catch (error: unknown) {
      setErrorMessage(courseApiErrorMessage(error, 'Impossible de modifier l’objectif.'))
    } finally { setIsSaving(false) }
  }

  const confirmDeleteObjectif = async () => {
    if (!objToDelete || isSaving) return
    setIsSaving(true); setErrorMessage('')
    try {
      await courseApi.deleteObjectif(objToDelete.idObjectif)
      setObjToDelete(null)
      onUpdate()
    } catch (error: unknown) {
      setErrorMessage(courseApiErrorMessage(error, 'Impossible de supprimer l’objectif.'))
      setObjToDelete(null)
    } finally { setIsSaving(false) }
  }

  const closeModal = () => { if (!isSaving) setIsModalOpen(false) }
  const openCreate = () => {
    setEditingChapter(null)
    setFormData({ titreChapitre: '', descriptionChapitre: '' })
    setErrorMessage('')
    setIsModalOpen(true)
  }
  const openEdit = (chapter: ChapterExtended) => {
    setEditingChapter(chapter)
    setFormData({ titreChapitre: chapter.titreChapitre, descriptionChapitre: chapter.descriptionChapitre ?? '' })
    setErrorMessage('')
    setIsModalOpen(true)
  }

  const saveChapter = async () => {
    if (isSaving || !formData.titreChapitre.trim()) return
    setIsSaving(true)
    setErrorMessage('')
    try {
      const payload = { titreChapitre: formData.titreChapitre.trim(), descriptionChapitre: formData.descriptionChapitre.trim() }
      if (editingChapter) {
        await courseApi.updateChapter(editingChapter.idChapitre, payload)
      } else {
        const created = await courseApi.createChapter(courseId, payload)
        setExpandedIds((current) => [...new Set([...current, created.idChapitre])])
      }
      setIsModalOpen(false)
      onUpdate()
    } catch (error: unknown) {
      setErrorMessage(courseApiErrorMessage(error, 'Impossible d’enregistrer le chapitre.'))
    } finally {
      setIsSaving(false)
    }
  }

  const deleteChapter = async () => {
    if (chapterToDelete === null || isSaving) return
    setIsSaving(true)
    setErrorMessage('')
    try {
      await courseApi.deleteChapter(chapterToDelete)
      setChapterToDelete(null)
      onUpdate()
    } catch (error: unknown) {
      setErrorMessage(courseApiErrorMessage(error, 'Impossible de supprimer le chapitre.'))
      setChapterToDelete(null)
    } finally {
      setIsSaving(false)
    }
  }

  const moveChapter = async (index: number, direction: 'up' | 'down') => {
    const target = direction === 'up' ? index - 1 : index + 1
    if (target < 0 || target >= chapters.length || isSaving) return
    const reordered = [...chapters]
    ;[reordered[index], reordered[target]] = [reordered[target], reordered[index]]
    setIsSaving(true)
    setErrorMessage('')
    try {
      await courseApi.reorderChapters(courseId, reordered.map((chapter) => chapter.idChapitre))
      onUpdate()
    } catch (error: unknown) {
      setErrorMessage(courseApiErrorMessage(error, 'Impossible de réordonner les chapitres.'))
    } finally {
      setIsSaving(false)
    }
  }

  const toggleExpand = (id: number) => setExpandedIds((current) => current.includes(id) ? current.filter((item) => item !== id) : [...current, id])

  return (
    <div className="space-y-4">
      <ConfirmationDialog isOpen={chapterToDelete !== null} onClose={() => setChapterToDelete(null)} onConfirm={deleteChapter} title="Supprimer ce chapitre ?" message="Le chapitre et ses leçons seront supprimés selon les règles du serveur." confirmText="Supprimer" cancelText="Annuler" variant="danger" isLoading={isSaving} />
      <ConfirmationDialog isOpen={objToDelete !== null} onClose={() => setObjToDelete(null)} onConfirm={() => void confirmDeleteObjectif()} title="Supprimer cet objectif ?" message={objToDelete ? `« ${objToDelete.libelle} » sera définitivement supprimé du chapitre.` : ''} confirmText="Supprimer" cancelText="Annuler" variant="danger" isLoading={isSaving} />
      <Modal
        isOpen={isModalOpen}
        onClose={closeModal}
        title={editingChapter ? 'Modifier le chapitre' : 'Nouveau chapitre'}
        description="Les chapitres sont ordonnés automatiquement par le service."
        size="md"
        footer={<><Button variant="ghost" onClick={closeModal} disabled={isSaving}>Annuler</Button><Button variant="primary" onClick={saveChapter} isLoading={isSaving} disabled={isSaving || !formData.titreChapitre.trim()}>Enregistrer</Button></>}
      >
        <div className="space-y-4">
          {errorMessage && <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{errorMessage}</p>}
          <Input label="Titre du chapitre" required maxLength={200} value={formData.titreChapitre} onChange={(event) => setFormData((current) => ({ ...current, titreChapitre: event.target.value }))} />
          <Textarea label="Description" rows={4} value={formData.descriptionChapitre} onChange={(event) => setFormData((current) => ({ ...current, descriptionChapitre: event.target.value }))} />
        </div>
      </Modal>

      {errorMessage && !isModalOpen && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{errorMessage}</p>}
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-2"><Layers className="h-5 w-5 text-[#6C63FF]" /><h3 className="text-base font-bold text-[#20243A] dark:text-[#F1F3F9]">Programme & chapitres ({chapters.length})</h3></div>
        <Button variant="primary" size="sm" onClick={openCreate} leftIcon={<Plus className="h-4 w-4" />}>Ajouter un chapitre</Button>
      </div>

      {chapters.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-[#E2E6F0] bg-white p-8 text-center dark:border-[#252D4A] dark:bg-[#191F35]">
          <h4 className="text-sm font-bold text-[#20243A] dark:text-[#F1F3F9]">Aucun chapitre créé</h4>
          <p className="mx-auto mt-1 max-w-sm text-xs text-gray-500 dark:text-gray-400">Ajoutez un chapitre pour structurer les leçons du cours.</p>
          <Button variant="outline" size="sm" onClick={openCreate} leftIcon={<Plus className="h-4 w-4" />} className="mt-4">Créer le premier chapitre</Button>
        </div>
      ) : chapters.map((chapter, index) => {
        const expanded = expandedIds.includes(chapter.idChapitre)
        return (
          <section key={chapter.idChapitre} className="overflow-hidden rounded-2xl border border-[#E2E6F0] bg-white shadow-xs dark:border-[#252D4A] dark:bg-[#191F35]">
            <div className="flex flex-col gap-3 bg-gray-50/50 p-4 sm:flex-row sm:items-center sm:justify-between dark:bg-[#151A2E]/50">
              <div className="flex items-center gap-3">
                <div className="flex flex-col gap-0.5">
                  <button type="button" onClick={() => void moveChapter(index, 'up')} disabled={index === 0 || isSaving} aria-label="Monter le chapitre" className="cursor-pointer rounded p-1 text-gray-500 hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-20"><ArrowUp className="h-3.5 w-3.5" /></button>
                  <button type="button" onClick={() => void moveChapter(index, 'down')} disabled={index === chapters.length - 1 || isSaving} aria-label="Descendre le chapitre" className="cursor-pointer rounded p-1 text-gray-500 hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-20"><ArrowDown className="h-3.5 w-3.5" /></button>
                </div>
                <span className="flex h-7 w-7 items-center justify-center rounded-xl bg-[#6C63FF]/15 text-xs font-bold text-[#6C63FF]">{chapter.ordreChapitre}</span>
                <button type="button" onClick={() => toggleExpand(chapter.idChapitre)} className="text-left">
                  <span className="flex items-center gap-2"><strong className="text-sm text-[#20243A] dark:text-[#F1F3F9]">{chapter.titreChapitre}</strong><Badge variant="accent" size="sm">{chapter.totalLecons} leçons</Badge></span>
                </button>
              </div>
              <div className="flex items-center gap-1 self-end sm:self-center">
                <Button variant="ghost" size="sm" isIconOnly onClick={() => openEdit(chapter)} title="Modifier le chapitre"><Edit className="h-4 w-4" /></Button>
                <Button variant="ghost" size="sm" isIconOnly onClick={() => setChapterToDelete(chapter.idChapitre)} title="Supprimer le chapitre"><Trash2 className="h-4 w-4 text-[#EF4444]" /></Button>
                <button type="button" onClick={() => toggleExpand(chapter.idChapitre)} aria-label={expanded ? 'Réduire' : 'Déplier'} className="rounded-lg p-2 text-gray-500">{expanded ? <ChevronUp className="h-4 w-4" /> : <ChevronDown className="h-4 w-4" />}</button>
              </div>
            </div>
            {expanded && <div className="space-y-4 border-t border-[#E2E6F0] p-4 dark:border-[#252D4A]">
              {chapter.descriptionChapitre && <p className="text-xs leading-relaxed text-gray-600 dark:text-gray-300">{chapter.descriptionChapitre}</p>}
              <div className="space-y-2">
                <p className="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-gray-500"><Target className="h-3.5 w-3.5" /> Objectifs pédagogiques</p>
                {(chapter.objectifsDetails ?? []).map((obj) => (
                  editingObj?.idObjectif === obj.idObjectif ? (
                    <div key={obj.idObjectif} className="grid gap-2 rounded-lg border border-[#6C63FF]/30 bg-[#6C63FF]/5 p-2 sm:grid-cols-[1fr_1fr_auto]">
                      <Input label="Libellé" value={editingObj.libelle} onChange={(e) => setEditingObj({ ...editingObj, libelle: e.target.value })} />
                      <Input label="Description (optionnel)" value={editingObj.description} onChange={(e) => setEditingObj({ ...editingObj, description: e.target.value })} />
                      <div className="flex items-end gap-1">
                        <Button size="sm" onClick={() => void submitEditObjectif()} isLoading={isSaving} disabled={!editingObj.libelle.trim()}>Enregistrer</Button>
                        <Button variant="ghost" size="sm" onClick={() => setEditingObj(null)} disabled={isSaving}>Annuler</Button>
                      </div>
                    </div>
                  ) : (
                    <div key={obj.idObjectif} className="flex items-start justify-between gap-2 rounded-lg border px-3 py-2">
                      <div>
                        <p className="text-xs font-semibold text-gray-700 dark:text-gray-200">{obj.libelle}</p>
                        {obj.descriptionObjectifPedagogique && <p className="text-[11px] text-gray-500">{obj.descriptionObjectifPedagogique}</p>}
                      </div>
                      <div className="flex gap-1 shrink-0">
                        <Button variant="ghost" size="sm" isIconOnly title="Modifier l’objectif" onClick={() => setEditingObj({ chapterId: chapter.idChapitre, idObjectif: obj.idObjectif, libelle: obj.libelle, description: obj.descriptionObjectifPedagogique ?? '' })}><Edit className="h-3.5 w-3.5" /></Button>
                        <Button variant="ghost" size="sm" isIconOnly title="Supprimer l’objectif" className="text-red-500" onClick={() => setObjToDelete({ idObjectif: obj.idObjectif, libelle: obj.libelle })}><Trash2 className="h-3.5 w-3.5" /></Button>
                      </div>
                    </div>
                  )
                ))}
                {!chapter.objectifsDetails && (chapter.objectifsPedagogiques?.length ?? 0) > 0 && (
                  <ul className="list-disc space-y-1 pl-5 text-xs text-gray-700 dark:text-gray-300">{chapter.objectifsPedagogiques!.map((objective, objectiveIndex) => <li key={`${chapter.idChapitre}-${objectiveIndex}`}>{objective}</li>)}</ul>
                )}
                <div className="grid gap-2 rounded-lg border border-dashed p-2 sm:grid-cols-[1fr_1fr_auto]">
                  <Input label="Nouvel objectif" placeholder="Ex. Comprendre la volatilité de la RAM" value={draftFor(chapter.idChapitre).libelle} onChange={(e) => setDraft(chapter.idChapitre, { libelle: e.target.value })} />
                  <Input label="Description (optionnel)" value={draftFor(chapter.idChapitre).description} onChange={(e) => setDraft(chapter.idChapitre, { description: e.target.value })} />
                  <div className="flex items-end">
                    <Button size="sm" variant="outline" onClick={() => void submitObjectif(chapter.idChapitre)} isLoading={isSaving} disabled={!draftFor(chapter.idChapitre).libelle.trim()}>Ajouter l’objectif</Button>
                  </div>
                </div>
              </div>
              <LessonManager chapterId={chapter.idChapitre} lessons={chapter.lecons ?? []} onUpdate={onUpdate} />
            </div>}
          </section>
        )
      })}
    </div>
  )
}
