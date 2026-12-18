import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { ArrowDown, ArrowUp, ChevronDown, ChevronUp, Edit, FileText, Gamepad2, Layers, Plus, Sparkles, Trash2, Target } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { FilePicker } from '@/components/ui/FilePicker'
import { Input } from '@/components/ui/Input'
import { Textarea } from '@/components/ui/Textarea'
import { Badge } from '@/components/ui/Badge'
import { Modal } from '@/components/ui/Modal'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { LessonManager } from './LessonManager'
import { CloudflareGeneratorModal } from '../../ai/CloudflareGeneratorModal'
import { courseApi, courseApiErrorMessage, type SalleBrief } from '../services/courseApi'
import type { ChapterExtended, ResourceExtended } from '../types/courses.types'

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
  const navigate = useNavigate()
  // Salle de jeu par chapitre (1 salle NIVEAU/chapitre) + génération IA de défis
  const [sallesByChapitre, setSallesByChapitre] = useState<Record<number, SalleBrief | null>>({})
  const [sallesLoaded, setSallesLoaded] = useState(false)
  const [creatingSalleId, setCreatingSalleId] = useState<number | null>(null)
  const [genUiBySalle, setGenUiBySalle] = useState<Record<number, { types: string[]; nombreDefis: number; difficulte: string; videoUrl: string }>>({})
  const [genBusySalleId, setGenBusySalleId] = useState<number | null>(null)
  const [genMsgBySalle, setGenMsgBySalle] = useState<Record<number, string>>({})
  const [genErrBySalle, setGenErrBySalle] = useState<Record<number, string>>({})
  const [lessonGen, setLessonGen] = useState<{ chapterId: number; titre: string; busy: boolean; saving: boolean; error: string; draft: any | null } | null>(null)
  // PDF joint directement au chapitre : source des leçons générées page par page.
  const [chapterDocsByChapter, setChapterDocsByChapter] = useState<Record<number, ResourceExtended[]>>({})
  const [chapterDocFileByChapter, setChapterDocFileByChapter] = useState<Record<number, File | null>>({})
  const [chapterDocBusyId, setChapterDocBusyId] = useState<number | null>(null)
  const [chapterDocErrorByChapter, setChapterDocErrorByChapter] = useState<Record<number, string>>({})
  const [pdfLessonGen, setPdfLessonGen] = useState<{ chapterId: number; busy: boolean; saving: boolean; error: string; drafts: any[] | null; errors: string[] } | null>(null)
  // Copies Supabase Storage des PDF du chapitre (via l'API admin Laravel).
  const [supabaseByChapter, setSupabaseByChapter] = useState<Record<number, { key: string; name: string; size: number | null }[]>>({})
  const [supabaseBusyRessourceId, setSupabaseBusyRessourceId] = useState<number | null>(null)
  const [supabaseErrorByChapter, setSupabaseErrorByChapter] = useState<Record<number, string>>({})
  const [cfModalChapterId, setCfModalChapterId] = useState<number | null>(null)

  const loadChapterDocs = async (chapterId: number) => {
    try {
      const docs = await courseApi.getChapterResources(chapterId)
      setChapterDocsByChapter((current) => ({ ...current, [chapterId]: docs }))
    } catch (error: unknown) {
      setChapterDocErrorByChapter((current) => ({ ...current, [chapterId]: courseApiErrorMessage(error, 'Impossible de charger les documents du chapitre.') }))
    }
  }

  const uploadChapterDoc = async (chapter: ChapterExtended, file: File) => {
    if (chapterDocBusyId !== null) return
    setChapterDocBusyId(chapter.idChapitre)
    setChapterDocErrorByChapter((current) => ({ ...current, [chapter.idChapitre]: '' }))
    try {
      const titre = file.name.replace(/\.pdf$/i, '').trim().slice(0, 200) || 'Document du chapitre'
      await courseApi.uploadChapterResource(chapter.idChapitre, { titreRessource: titre, typeRessource: 'PDF', fichier: file })
      setChapterDocFileByChapter((current) => ({ ...current, [chapter.idChapitre]: null }))
      await loadChapterDocs(chapter.idChapitre)
    } catch (error: unknown) {
      setChapterDocErrorByChapter((current) => ({ ...current, [chapter.idChapitre]: courseApiErrorMessage(error, 'L’envoi du PDF du chapitre a échoué.') }))
    } finally {
      setChapterDocBusyId(null)
    }
  }

  const deleteChapterDoc = async (chapter: ChapterExtended, doc: ResourceExtended) => {
    if (chapterDocBusyId !== null) return
    setChapterDocBusyId(chapter.idChapitre)
    setChapterDocErrorByChapter((current) => ({ ...current, [chapter.idChapitre]: '' }))
    try {
      await courseApi.deleteResource(doc.idRessource)
      setPdfLessonGen((current) => (current?.chapterId === chapter.idChapitre ? null : current))
      await loadChapterDocs(chapter.idChapitre)
    } catch (error: unknown) {
      setChapterDocErrorByChapter((current) => ({ ...current, [chapter.idChapitre]: courseApiErrorMessage(error, 'La suppression du document a échoué.') }))
    } finally {
      setChapterDocBusyId(null)
    }
  }

  const loadSupabaseDocs = async (chapterId: number) => {
    try {
      const objects = await courseApi.getSupabaseStorageObjects(`chapitre-${chapterId}`)
      setSupabaseByChapter((current) => ({ ...current, [chapterId]: objects }))
    } catch (error: unknown) {
      setSupabaseErrorByChapter((current) => ({ ...current, [chapterId]: courseApiErrorMessage(error, 'Impossible de lister les copies Supabase de ce chapitre.') }))
    }
  }

  const copyDocToSupabase = async (chapter: ChapterExtended, doc: ResourceExtended) => {
    if (supabaseBusyRessourceId !== null) return
    setSupabaseBusyRessourceId(doc.idRessource)
    setSupabaseErrorByChapter((current) => ({ ...current, [chapter.idChapitre]: '' }))
    try {
      await courseApi.copyResourceToSupabase(doc.idRessource)
      await loadSupabaseDocs(chapter.idChapitre)
    } catch (error: unknown) {
      setSupabaseErrorByChapter((current) => ({ ...current, [chapter.idChapitre]: courseApiErrorMessage(error, 'La copie vers Supabase a échoué.') }))
    } finally {
      setSupabaseBusyRessourceId(null)
    }
  }

  const runPdfLessonGeneration = async () => {
    if (!pdfLessonGen || pdfLessonGen.busy || pdfLessonGen.saving) return
    setPdfLessonGen((c) => c ? { ...c, busy: true, error: '' } : c)
    try {
      const result = await courseApi.generateLessonsFromChapterPdf(pdfLessonGen.chapterId, {})
      setPdfLessonGen((c) => c ? { ...c, busy: false, drafts: result.lessons ?? [], errors: result.errors ?? [] } : c)
    } catch (error: unknown) {
      setPdfLessonGen((c) => c ? { ...c, busy: false, error: courseApiErrorMessage(error, 'La génération des leçons depuis le PDF a échoué.') } : c)
    }
  }

  const savePdfLessons = async () => {
    if (!pdfLessonGen?.drafts || pdfLessonGen.saving) return
    setPdfLessonGen((c) => c ? { ...c, saving: true, error: '' } : c)
    try {
      await courseApi.generateLessonsFromChapterPdf(pdfLessonGen.chapterId, {
        save: true,
        lessons: pdfLessonGen.drafts.map((d: any) => ({
          titreLecon: d.titreLecon,
          contenuLecon: d.contenuLecon,
          pagesLecon: d.pagesLecon,
          pdfPage: d.pdfPage,
          titreRessource: d.titreRessource,
        })),
      })
      setPdfLessonGen(null)
      onUpdate()
    } catch (error: unknown) {
      setPdfLessonGen((c) => c ? { ...c, saving: false, error: courseApiErrorMessage(error, 'L’enregistrement des leçons générées a échoué.') } : c)
    }
  }

  const genUiFor = (salleId: number) => genUiBySalle[salleId] ?? { types: ['QCM', 'ENIGME'], nombreDefis: 2, difficulte: 'MOYENNE', videoUrl: '' }
  const setGenUi = (salleId: number, patch: Partial<{ types: string[]; nombreDefis: number; difficulte: string; videoUrl: string }>) =>
    setGenUiBySalle((current) => ({ ...current, [salleId]: { ...genUiFor(salleId), ...patch } }))

  const loadSalles = async () => {
    try {
      const all = await courseApi.listSalles()
      const map: Record<number, SalleBrief | null> = {}
      for (const salle of all) {
        if (salle.typeSalle === 'NIVEAU' && salle.idChapitre !== null) map[salle.idChapitre] = salle
      }
      setSallesByChapitre(map)
    } catch {
      /* le bloc salle reste en état « non chargée » sans bloquer les chapitres */
    } finally {
      setSallesLoaded(true)
    }
  }

  useEffect(() => { void loadSalles() }, [courseId])

  // Documents (PDF) des chapitres dépliés : chargement paresseux à l'ouverture.
  useEffect(() => {
    expandedIds.forEach((id) => {
      if (chapterDocsByChapter[id] === undefined) void loadChapterDocs(id)
      if (supabaseByChapter[id] === undefined) void loadSupabaseDocs(id)
    })
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [expandedIds])

  const createSalleForChapter = async (chapter: ChapterExtended) => {
    if (creatingSalleId !== null) return
    setCreatingSalleId(chapter.idChapitre); setErrorMessage('')
    try {
      const salle = await courseApi.createSalle({
        idChapitre: chapter.idChapitre,
        nomSalle: `Salle — ${chapter.titreChapitre}`.slice(0, 150),
        descriptionSalleJeu: chapter.descriptionChapitre?.slice(0, 500) || null,
        ordreSalleJeu: chapter.ordreChapitre,
        typeSalle: 'NIVEAU',
      })
      setSallesByChapitre((current) => ({ ...current, [chapter.idChapitre]: salle }))
    } catch (error: unknown) {
      setErrorMessage(courseApiErrorMessage(error, 'Impossible de créer la salle du chapitre.'))
    } finally { setCreatingSalleId(null) }
  }

  const generateDefisForSalle = async (salle: SalleBrief) => {
    if (genBusySalleId !== null) return
    const ui = genUiFor(salle.idSalle)
    setGenBusySalleId(salle.idSalle)
    setGenErrBySalle((c) => ({ ...c, [salle.idSalle]: '' }))
    setGenMsgBySalle((c) => ({ ...c, [salle.idSalle]: '' }))
    try {
      const result = await courseApi.generateSalleDefis(salle.idSalle, { ...ui, videoUrl: ui.videoUrl || undefined })
      const titres = result.defis.map((d: any) => d.titreDefi || d.titre || 'Défi').join(', ')
      setGenMsgBySalle((c) => ({
        ...c,
        [salle.idSalle]: `${result.defis.length} défi(s) créé(s) en brouillon (à valider) : ${titres}.${result.errors.length ? ` Alertes : ${result.errors.join(' ')}` : ''}`,
      }))
    } catch (error: unknown) {
      setGenErrBySalle((c) => ({ ...c, [salle.idSalle]: courseApiErrorMessage(error, 'La génération IA (Cloudflare) a échoué.') }))
    } finally { setGenBusySalleId(null) }
  }

  const runLessonGeneration = async () => {
    if (!lessonGen || lessonGen.busy || lessonGen.saving) return
    setLessonGen((c) => c ? { ...c, busy: true, error: '' } : c)
    try {
      const draft = await courseApi.generateLesson(lessonGen.chapterId, { titreLecon: lessonGen.titre.trim() || undefined })
      setLessonGen((c) => c ? { ...c, busy: false, draft } : c)
    } catch (error: unknown) {
      setLessonGen((c) => c ? { ...c, busy: false, error: courseApiErrorMessage(error, 'La génération IA de la leçon a échoué.') } : c)
    }
  }

  const saveGeneratedLesson = async () => {
    if (!lessonGen?.draft || lessonGen.saving) return
    setLessonGen((c) => c ? { ...c, saving: true, error: '' } : c)
    try {
      await courseApi.generateLesson(lessonGen.chapterId, {
        save: true,
        titreLecon: lessonGen.draft.titreLecon,
        contenuLecon: lessonGen.draft.contenuLecon,
        pagesLecon: lessonGen.draft.pagesLecon,
      })
      setLessonGen(null)
      onUpdate()
    } catch (error: unknown) {
      setLessonGen((c) => c ? { ...c, saving: false, error: courseApiErrorMessage(error, 'L’enregistrement de la leçon générée a échoué.') } : c)
    }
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
        <div className="flex items-center gap-2"><Layers className="h-5 w-5 text-[#2F6BFF]" /><h3 className="text-base font-bold text-[#20243A] dark:text-[#F1F3F9]">Programme & chapitres ({chapters.length})</h3></div>
        <Button variant="primary" size="sm" onClick={openCreate} leftIcon={<Plus className="h-4 w-4" />}>Ajouter un chapitre</Button>
      </div>

      {chapters.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-[#E2E6F0] bg-white p-8 text-center dark:border-[#1F3068] dark:bg-[#101D45]">
          <h4 className="text-sm font-bold text-[#20243A] dark:text-[#F1F3F9]">Aucun chapitre créé</h4>
          <p className="mx-auto mt-1 max-w-sm text-xs text-gray-500 dark:text-gray-400">Ajoutez un chapitre pour structurer les leçons du cours.</p>
          <Button variant="outline" size="sm" onClick={openCreate} leftIcon={<Plus className="h-4 w-4" />} className="mt-4">Créer le premier chapitre</Button>
        </div>
      ) : chapters.map((chapter, index) => {
        const expanded = expandedIds.includes(chapter.idChapitre)
        return (
          <section key={chapter.idChapitre} className="overflow-hidden rounded-2xl border border-[#E2E6F0] bg-white shadow-xs dark:border-[#1F3068] dark:bg-[#101D45]">
            <div className="flex flex-col gap-3 bg-gray-50/50 p-4 sm:flex-row sm:items-center sm:justify-between dark:bg-[#0F1B42]/50">
              <div className="flex items-center gap-3">
                <div className="flex flex-col gap-0.5">
                  <button type="button" onClick={() => void moveChapter(index, 'up')} disabled={index === 0 || isSaving} aria-label="Monter le chapitre" className="cursor-pointer rounded p-1 text-gray-500 hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-20"><ArrowUp className="h-3.5 w-3.5" /></button>
                  <button type="button" onClick={() => void moveChapter(index, 'down')} disabled={index === chapters.length - 1 || isSaving} aria-label="Descendre le chapitre" className="cursor-pointer rounded p-1 text-gray-500 hover:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-20"><ArrowDown className="h-3.5 w-3.5" /></button>
                </div>
                <span className="flex h-7 w-7 items-center justify-center rounded-xl bg-[#2F6BFF]/15 text-xs font-bold text-[#2F6BFF]">{chapter.ordreChapitre}</span>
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
            {expanded && <div className="space-y-4 border-t border-[#E2E6F0] p-4 dark:border-[#1F3068]">
              {chapter.descriptionChapitre && <p className="text-xs leading-relaxed text-gray-600 dark:text-gray-300">{chapter.descriptionChapitre}</p>}
              {chapter.objectifsPedagogiques && chapter.objectifsPedagogiques.length > 0 && <ul className="list-disc space-y-1 pl-5 text-xs text-gray-700 dark:text-gray-300">{chapter.objectifsPedagogiques.map((objective, objectiveIndex) => <li key={`${chapter.idChapitre}-${objectiveIndex}`}>{objective}</li>)}</ul>}
              <div className="space-y-2 rounded-xl border border-amber-500/30 bg-amber-500/5 p-3">
                <p className="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-amber-600"><FileText className="h-4 w-4" /> Document du chapitre (PDF)</p>
                <p className="text-[11px] text-gray-500">Ajoutez le PDF de ce chapitre : l’IA Cloudflare génère ensuite <strong>une leçon par page</strong> du PDF (brouillons relus ci-dessous avant enregistrement).</p>
                {(() => {
                  const docs = chapterDocsByChapter[chapter.idChapitre]
                  const supabaseDocs = supabaseByChapter[chapter.idChapitre]
                  return (
                    <div className="space-y-2">
                      {docs === undefined ? (
                        <p className="text-[11px] text-gray-500">Chargement des documents…</p>
                      ) : docs.length === 0 ? (
                        <p className="text-[11px] text-gray-500">Aucun PDF dans ce chapitre pour le moment.</p>
                      ) : (
                        <ul className="space-y-1">
                          {docs.map((doc) => (
                            <li key={doc.idRessource} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-3 py-2 text-xs">
                              <span className="flex items-center gap-2 font-semibold"><FileText className="h-3.5 w-3.5" />{doc.titreRessource}<Badge variant="accent" size="sm">PDF</Badge></span>
                              <span className="flex items-center gap-1">
                                {(supabaseDocs ?? []).some((o) => o.key.includes(`ressource-${doc.idRessource}-`)) ? (
                                  <Badge variant="cyan" size="sm">Supabase ✓</Badge>
                                ) : (
                                  <Button size="sm" variant="outline" disabled={supabaseBusyRessourceId === doc.idRessource} onClick={() => void copyDocToSupabase(chapter, doc)}>{supabaseBusyRessourceId === doc.idRessource ? 'Copie…' : 'Copier vers Supabase'}</Button>
                                )}
                                <Button variant="ghost" size="sm" isIconOnly title="Supprimer ce document" disabled={chapterDocBusyId !== null} onClick={() => void deleteChapterDoc(chapter, doc)}><Trash2 className="h-4 w-4 text-[#EF4444]" /></Button>
                              </span>
                            </li>
                          ))}
                        </ul>
                      )}
                      {chapterDocErrorByChapter[chapter.idChapitre] && <p role="alert" className="text-[11px] font-semibold text-red-600">{chapterDocErrorByChapter[chapter.idChapitre]}</p>}
                      {supabaseErrorByChapter[chapter.idChapitre] && <p role="alert" className="text-[11px] font-semibold text-red-600">{supabaseErrorByChapter[chapter.idChapitre]}</p>}
                      {supabaseDocs === undefined ? (
                        <p className="text-[11px] text-gray-500">Chargement des copies Supabase…</p>
                      ) : supabaseDocs.length === 0 ? (
                        <p className="text-[11px] text-gray-500">Aucune copie Supabase pour ce chapitre.</p>
                      ) : (
                        <div className="space-y-1">
                          <p className="text-[11px] font-bold">Copies Supabase (bucket cours-pdf)</p>
                          <ul className="space-y-1">
                            {supabaseDocs.map((object) => (
                              <li key={object.key} className="flex items-center justify-between gap-2 rounded-lg border px-3 py-1.5 text-[11px]">
                                <span>{object.name}</span>
                                <span className="text-gray-500">{object.size !== null ? `${Math.max(1, Math.round(object.size / 1024))} Ko` : ''}</span>
                              </li>
                            ))}
                          </ul>
                        </div>
                      )}
                      <FilePicker
                        key={`chapter-pdf-${chapter.idChapitre}-${docs?.length ?? 0}`}
                        accept=".pdf,application/pdf"
                        file={chapterDocFileByChapter[chapter.idChapitre] ?? null}
                        onFile={(f) => { if (f) { setChapterDocFileByChapter((current) => ({ ...current, [chapter.idChapitre]: f })); void uploadChapterDoc(chapter, f) } }}
                        title={chapterDocBusyId === chapter.idChapitre ? 'Téléversement du PDF…' : 'Ajouter le PDF du chapitre'}
                        subtitle="PDF — 20 Mo maximum"
                      />
                      {pdfLessonGen?.chapterId === chapter.idChapitre ? (
                        <div className="space-y-2">
                          <div className="flex flex-wrap gap-2">
                            <Button size="sm" variant="outline" onClick={() => void runPdfLessonGeneration()} isLoading={pdfLessonGen.busy} disabled={pdfLessonGen.busy || pdfLessonGen.saving} leftIcon={<Sparkles className="h-3.5 w-3.5" />}>{pdfLessonGen.busy ? 'Génération page par page…' : pdfLessonGen.drafts ? 'Régénérer' : 'Générer les leçons depuis le PDF'}</Button>
                            <Button size="sm" variant="ghost" onClick={() => setPdfLessonGen(null)} disabled={pdfLessonGen.busy || pdfLessonGen.saving}>Fermer</Button>
                          </div>
                          {pdfLessonGen.error && <p role="alert" className="text-[11px] font-semibold text-red-600">{pdfLessonGen.error}</p>}
                          {pdfLessonGen.errors.length > 0 && <p className="text-[11px] text-amber-700 dark:text-amber-300">{pdfLessonGen.errors.join(' ')}</p>}
                          {pdfLessonGen.drafts && (
                            <div className="space-y-2">
                              <p className="text-[11px] text-gray-500">{pdfLessonGen.drafts.length} leçon(s) générée(s) (une par page du PDF) — relisez puis enregistrez-les dans le chapitre.</p>
                              {pdfLessonGen.drafts.map((draft: any, i: number) => (
                                <div key={i} className="rounded-lg border px-3 py-2 text-xs">
                                  <p className="font-bold">Page {draft.pdfPage} — {draft.titreLecon}</p>
                                  {draft.pagesLecon?.[0]?.resume && <p className="text-gray-500 mt-0.5">{draft.pagesLecon[0].resume}</p>}
                                  <p className="text-[10px] text-gray-400">Source : {draft.titreRessource} · page {draft.pdfPage}</p>
                                </div>
                              ))}
                              <Button size="sm" onClick={() => void savePdfLessons()} isLoading={pdfLessonGen.saving} disabled={pdfLessonGen.saving || pdfLessonGen.busy}>Enregistrer ces {pdfLessonGen.drafts.length} leçons dans le chapitre</Button>
                            </div>
                          )}
                        </div>
                      ) : (
                        <div className="flex flex-wrap items-center justify-between gap-2">
                          <p className="text-[11px] text-gray-500">Génère une leçon par page du PDF ci-dessus via Cloudflare.</p>
                          <Button size="sm" variant="outline" disabled={!(docs && docs.length > 0)} onClick={() => setPdfLessonGen({ chapterId: chapter.idChapitre, busy: false, saving: false, error: '', drafts: null, errors: [] })} leftIcon={<Sparkles className="h-3.5 w-3.5" />}>Générer les leçons du PDF (IA)</Button>
                        </div>
                      )}
                    </div>
                  )
                })()}
              </div>
              <div className="space-y-2 rounded-xl border border-[#6C63FF]/25 bg-[#6C63FF]/5 p-3">
                <p className="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#6C63FF]"><Sparkles className="h-4 w-4" /> Leçon générée par IA (optionnel)</p>
                {lessonGen?.chapterId === chapter.idChapitre ? (
                  <div className="space-y-2">
                    <Input label="Titre de la leçon" maxLength={200} value={lessonGen.titre} onChange={(e) => setLessonGen((c) => c ? { ...c, titre: e.target.value } : c)} />
                    <div className="flex flex-wrap gap-2">
                      <Button size="sm" variant="outline" onClick={() => void runLessonGeneration()} isLoading={lessonGen.busy} disabled={lessonGen.busy || lessonGen.saving} leftIcon={<Sparkles className="h-3.5 w-3.5" />}>
                        {lessonGen.busy ? 'Génération…' : lessonGen.draft ? 'Régénérer' : 'Générer la leçon paginée'}
                      </Button>
                      <Button size="sm" variant="ghost" onClick={() => setLessonGen(null)} disabled={lessonGen.busy || lessonGen.saving}>Fermer</Button>
                    </div>
                    {lessonGen.error && <p role="alert" className="text-[11px] font-semibold text-red-600">{lessonGen.error}</p>}
                    {lessonGen.draft && (
                      <div className="space-y-2">
                        <p className="text-[11px] text-gray-500">
                          Brouillon : {lessonGen.draft.pagesCount ?? lessonGen.draft.pagesLecon?.length ?? 0} page(s)
                          {(lessonGen.draft.sources?.length ?? 0) > 0 ? ` — sources : ${lessonGen.draft.sources.map((s: any) => s.title).filter(Boolean).join(', ')}` : ''}.
                          Relisez puis enregistrez comme leçon du chapitre.
                        </p>
                        {(lessonGen.draft.pagesLecon ?? []).map((page: any, i: number) => (
                          <div key={i} className="rounded-lg border px-3 py-2 text-xs">
                            <p className="font-bold">Page {i + 1} — {page.titre}</p>
                            {page.resume && <p className="text-gray-500 mt-0.5">{page.resume}</p>}
                          </div>
                        ))}
                        <Button size="sm" onClick={() => void saveGeneratedLesson()} isLoading={lessonGen.saving} disabled={lessonGen.saving || lessonGen.busy}>Enregistrer cette leçon dans le chapitre</Button>
                      </div>
                    )}
                  </div>
                ) : (
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <p className="text-[11px] text-gray-500">Génère une leçon en pages (sections, exemples, points clés, résumé) à partir du PDF du chapitre en priorité, sinon du contexte du chapitre et des extraits RAG.</p>
                    <Button size="sm" variant="outline" onClick={() => setLessonGen({ chapterId: chapter.idChapitre, titre: chapter.titreChapitre, busy: false, saving: false, error: '', draft: null })} leftIcon={<Sparkles className="h-3.5 w-3.5" />}>Générer la leçon (IA)</Button>
                  </div>
                )}
              </div>
              <div className="space-y-2 rounded-xl border border-[#06B6D4]/25 bg-[#06B6D4]/5 p-3">
                <p className="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-[#0891B2]"><Gamepad2 className="h-4 w-4" /> Salle de jeu du chapitre</p>
                {(() => {
                  const salle = (sallesByChapitre[chapter.idChapitre] ?? null) as SalleBrief | null
                  if (!sallesLoaded) return <p className="text-[11px] text-gray-500">Chargement de la salle…</p>
                  if (!salle) return (
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <p className="text-[11px] text-gray-500">Aucune salle pour ce chapitre : les étudiants ne peuvent pas y jouer.</p>
                      <Button size="sm" variant="outline" onClick={() => void createSalleForChapter(chapter)} isLoading={creatingSalleId === chapter.idChapitre} disabled={creatingSalleId !== null} leftIcon={<Gamepad2 className="h-3.5 w-3.5" />}>Créer la salle du chapitre</Button>
                    </div>
                  )
                  const ui = genUiFor(salle.idSalle)
                  return (
                    <div className="space-y-2">
                      <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-xs font-bold text-gray-700 dark:text-gray-200">{salle.nomSalle} <Badge variant="cyan" size="sm" className="ml-1">{salle.typeSalle}</Badge></p>
                        <div className="flex items-center gap-2">
                          <Button size="sm" variant="secondary" onClick={() => setCfModalChapterId(chapter.idChapitre)} leftIcon={<Sparkles className="h-3.5 w-3.5" />}>
                            Studio Cloudflare + RAG
                          </Button>
                          <Button size="sm" variant="ghost" onClick={() => navigate('/admin/challenges')}>Gérer / valider les défis</Button>
                        </div>
                      </div>
                      <p className="text-[11px] text-gray-500">Condition de passage : l’étudiant doit réussir **tous les défis validés** de cette salle pour débloquer le chapitre suivant (et le bonus de parcours à la fin).</p>
                      <div className="flex flex-wrap items-end gap-2">
                        {([['QCM', 'QCM'], ['ENIGME', 'Énigme'], ['VRAI_FAUX', 'Vrai/Faux'], ['OUVERTE', 'Question ouverte'], ['VIDEO_INTERACTIVE', 'Vidéo interactive'], ['LIAISON', 'Liaison']] as const).map(([value, label]) => (
                          <label key={value} className="flex items-center gap-1 text-[11px] font-semibold">
                            <input type="checkbox" checked={ui.types.includes(value)} onChange={(e) => setGenUi(salle.idSalle, { types: e.target.checked ? [...ui.types, value] : ui.types.filter((t) => t !== value) })} /> {label}
                          </label>
                        ))}
                        {ui.types.includes('VIDEO_INTERACTIVE') && (
                          <Input label="URL de la vidéo" placeholder="https://…" value={ui.videoUrl} onChange={(e) => setGenUi(salle.idSalle, { videoUrl: e.target.value })} />
                        )}
                        <label className="text-[11px] font-semibold">Nombre
                          <select className="ml-1 rounded-lg border p-1.5 text-xs" value={ui.nombreDefis} onChange={(e) => setGenUi(salle.idSalle, { nombreDefis: Number(e.target.value) })}>
                            <option value={1}>1 défi</option><option value={2}>2 défis</option><option value={3}>3 défis</option>
                          </select>
                        </label>
                        <label className="text-[11px] font-semibold">Difficulté
                          <select className="ml-1 rounded-lg border p-1.5 text-xs" value={ui.difficulte} onChange={(e) => setGenUi(salle.idSalle, { difficulte: e.target.value })}>
                            <option value="FACILE">Facile</option><option value="MOYENNE">Moyenne</option><option value="DIFFICILE">Difficile</option>
                          </select>
                        </label>
                        <Button size="sm" variant="outline" onClick={() => void generateDefisForSalle(salle)} isLoading={genBusySalleId === salle.idSalle} disabled={genBusySalleId !== null || ui.types.length === 0} leftIcon={<Sparkles className="h-3.5 w-3.5" />}>
                          {genBusySalleId === salle.idSalle ? 'Génération…' : 'Générer les défis (IA Cloudflare)'}
                        </Button>
                      </div>
                      {genMsgBySalle[salle.idSalle] && <p role="status" className="text-[11px] font-semibold text-emerald-600">{genMsgBySalle[salle.idSalle]}</p>}
                      {genErrBySalle[salle.idSalle] && <p role="alert" className="text-[11px] font-semibold text-red-600">{genErrBySalle[salle.idSalle]}</p>}
                    </div>
                  )
                })()}
              </div>
              <LessonManager chapterId={chapter.idChapitre} lessons={chapter.lecons ?? []} onUpdate={onUpdate} />
            </div>}
          </section>
        )
      })}
      <CloudflareGeneratorModal
        isOpen={cfModalChapterId !== null}
        onClose={() => setCfModalChapterId(null)}
        initialChapterId={cfModalChapterId ?? undefined}
        chapters={chapters.map((c) => ({ idChapitre: c.idChapitre, titreChapitre: c.titreChapitre }))}
        onGenerated={onUpdate}
      />
    </div>
  )
}
