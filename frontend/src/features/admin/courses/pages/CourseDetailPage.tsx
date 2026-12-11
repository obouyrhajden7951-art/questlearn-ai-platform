import React, { useCallback, useEffect, useState } from 'react'
import { useLocation, useNavigate, useParams } from 'react-router-dom'
import { Archive, ArrowLeft, BookOpen, Edit, ImagePlus, Layers, Trash2, Upload } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { FilePicker } from '@/components/ui/FilePicker'
import { Badge } from '@/components/ui/Badge'
import { Skeleton } from '@/components/ui/Skeleton'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { Toast } from '@/components/ui/Toast'
import { CourseCoverImage } from '@/components/learning/CourseCoverImage'
import { ChapterManager } from '../components/ChapterManager'
import { courseApi, courseApiErrorMessage } from '../services/courseApi'
import type { CourseExtended } from '../types/courses.types'

export const CourseDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>(); const navigate = useNavigate(); const location = useLocation()
  const courseId = id && /^\d+$/.test(id) ? Number(id) : null
  const [course, setCourse] = useState<CourseExtended | null>(null); const [isLoading, setIsLoading] = useState(true)
  const [isActionLoading, setIsActionLoading] = useState(false); const [dialog, setDialog] = useState<'archive'|'publish'|'cover'|null>(null)
  const [coverFile, setCoverFile] = useState<File | null>(null); const [coverError, setCoverError] = useState(''); const [coverBusy, setCoverBusy] = useState(false); const [coverVersion, setCoverVersion] = useState(0)
  const [error, setError] = useState(''); const [toast, setToast] = useState<{title:string;message:string;variant:'success'|'error'|'warning'}|null>(null)
  const loadCourse = useCallback(async () => {
    if (!courseId) { setError('Identifiant de cours invalide.'); setIsLoading(false); return }
    setIsLoading(true); setError('')
    try { setCourse(await courseApi.getCourse(courseId)) }
    catch (cause) { setCourse(null); setError(courseApiErrorMessage(cause, 'Impossible de charger les détails du cours.')) }
    finally { setIsLoading(false) }
  }, [courseId])
  const uploadCover = async () => {
    if (!courseId || !coverFile || coverBusy) return
    if (coverFile.size > 5 * 1024 * 1024) { setCoverError('L’image dépasse la taille maximale de 5 Mo autorisée pour une couverture.'); return }
    setCoverBusy(true); setCoverError('')
    try {
      await courseApi.uploadCourseCover(courseId, coverFile)
      setCoverFile(null); setCoverVersion((version) => version + 1)
      setToast({title:'Image de couverture enregistrée',message:'La couverture a été téléversée sur le stockage privé.',variant:'success'})
      await loadCourse()
    } catch (cause) { setCoverError(courseApiErrorMessage(cause, 'Impossible de téléverser l’image de couverture.')) }
    finally { setCoverBusy(false) }
  }
  useEffect(() => { void loadCourse() }, [loadCourse])
  useEffect(() => {
    const message = (location.state as {successMessage?: string} | null)?.successMessage
    if (message) { setToast({title:'Cours enregistré', message, variant:'success'}); navigate(location.pathname, {replace:true, state:null}) }
  }, [location, navigate])
  const act = async () => {
    if (!courseId || !dialog || isActionLoading) return
    setIsActionLoading(true)
    try {
      if (dialog === 'cover') { await courseApi.deleteCourseCover(courseId); setCoverVersion((version) => version + 1); setToast({title:'Couverture supprimée',message:'L’image de couverture a été supprimée du stockage privé.',variant:'success'}) }
      else if (dialog === 'publish') { await courseApi.publishCourse(courseId); setToast({title:'Cours publié',message:'Le serveur a confirmé la publication.',variant:'success'}) }
      else { await courseApi.archiveCourse(courseId); setToast({title:'Cours archivé',message:'Le cours a été archivé.',variant:'success'}) }
      setDialog(null); await loadCourse()
    } catch (cause) { setError(courseApiErrorMessage(cause)); setDialog(null) }
    finally { setIsActionLoading(false) }
  }
  if (isLoading) return <div className="space-y-5"><Skeleton className="h-10 w-64 rounded-xl"/><Skeleton className="h-36 rounded-2xl"/><Skeleton className="h-64 rounded-2xl"/></div>
  if (!course) return <div className="space-y-4 p-10 text-center"><h2 className="text-lg font-bold">{error || 'Cours introuvable'}</h2><Button variant="primary" onClick={()=>navigate('/admin/courses')}>Retour aux cours</Button></div>
  return <div className="space-y-6 pb-12">
    {toast && <div className="fixed bottom-6 right-6 z-50"><Toast id="course-detail-toast" {...toast} onClose={()=>setToast(null)}/></div>}
    {error && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700">{error}</p>}
    <ConfirmationDialog isOpen={dialog!==null} onClose={()=>setDialog(null)} onConfirm={()=>void act()} title={dialog==='publish'?'Publier ce cours ?':dialog==='cover'?'Supprimer l’image de couverture ?':'Archiver ce cours ?'} message={dialog==='publish'?'Le statut sera modifié selon la règle actuelle du serveur.':dialog==='cover'?'Le fichier sera définitivement supprimé du stockage privé.':'Le cours sera archivé selon la règle actuelle du serveur.'} confirmText={dialog==='publish'?'Publier':dialog==='cover'?'Supprimer':'Archiver'} cancelText="Annuler" variant={dialog==='publish'?'primary':'danger'} isLoading={isActionLoading}/>
    <header className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><div className="flex flex-wrap items-center gap-3"><Button variant="ghost" size="sm" onClick={()=>navigate('/admin/courses')} leftIcon={<ArrowLeft className="h-4 w-4"/>}>Tous les cours</Button><Badge variant={course.statutCours==='PUBLIE'?'success':course.statutCours==='BROUILLON'?'warning':'default'}>{course.statutCours}</Badge></div><div className="flex flex-wrap gap-2"><Button variant="outline" size="sm" onClick={()=>navigate(`/admin/courses/${course.idCours}/edit`)} leftIcon={<Edit className="h-4 w-4"/>}>Modifier</Button>{course.statutCours==='BROUILLON'&&<Button variant="primary" size="sm" onClick={()=>setDialog('publish')}>Publier</Button>}{course.statutCours!=='ARCHIVE'&&<Button variant="ghost" size="sm" onClick={()=>setDialog('archive')} leftIcon={<Archive className="h-4 w-4"/>}>Archiver</Button>}</div></header>
    <section className="space-y-4 rounded-2xl border border-[#E2E6F0] bg-white p-6 dark:border-[#252D4A] dark:bg-[#191F35]"><div><h1 className="text-2xl font-bold">{course.titreCours}</h1><p className="mt-2 whitespace-pre-wrap text-sm text-gray-600 dark:text-gray-300">{course.descriptionCours || 'Aucune description renseignée.'}</p></div><div className="flex flex-wrap gap-6 border-t pt-4 text-sm"><span className="inline-flex items-center gap-2"><Layers className="h-4 w-4 text-[#6C63FF]"/>{course.totalChapitres} chapitres</span><span className="inline-flex items-center gap-2"><BookOpen className="h-4 w-4 text-[#06B6D4]"/>{course.totalLecons ?? course.chapitres?.reduce((n,c)=>n+c.totalLecons,0) ?? 0} leçons</span><span className="text-gray-500">Créé le {course.dateCreationCours || '—'}</span></div></section>
    <section className="space-y-4 rounded-2xl border border-[#E2E6F0] bg-white p-6 dark:border-[#252D4A] dark:bg-[#191F35]">
      <div><h2 className="flex items-center gap-2 text-base font-bold"><ImagePlus className="h-5 w-5 text-[#6C63FF]" />Image de couverture</h2><p className="mt-1 text-xs text-gray-500 dark:text-gray-400">JPEG, PNG ou WebP, 5 Mo maximum. L’image est stockée sur le disque privé et affichée uniquement aux utilisateurs autorisés à consulter ce cours.</p></div>
      <CourseCoverImage courseId={course.idCours} hasCover={Boolean(course.imageCouvertureUrl)} refreshKey={coverVersion} alt={`Couverture du cours ${course.titreCours}`} className="h-56 w-full rounded-xl object-cover" fallback={<div className="flex h-56 w-full flex-col items-center justify-center gap-2 rounded-xl bg-[#6C63FF]/10 text-sm text-gray-500 dark:text-gray-400"><BookOpen className="h-10 w-10 text-[#6C63FF]" />Aucune image de couverture pour ce cours.</div>} />
      <div className="flex flex-wrap items-end gap-3">
        <FilePicker
          accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
          file={coverFile}
          onFile={(f) => { setCoverFile(f); setCoverError('') }}
          title="Choisir une image de couverture sur l'ordinateur"
          subtitle="JPEG, PNG ou WebP — 5 Mo maximum"
        />
        <Button size="sm" onClick={() => void uploadCover()} isLoading={coverBusy} disabled={!coverFile} leftIcon={<Upload className="h-4 w-4" />}>{course.imageCouvertureUrl ? 'Remplacer l’image' : 'Ajouter l’image'}</Button>
        {course.imageCouvertureUrl && <Button size="sm" variant="outline" onClick={() => setDialog('cover')} disabled={coverBusy} leftIcon={<Trash2 className="h-4 w-4 text-red-500" />}>Supprimer la couverture</Button>}
      </div>
      {coverFile && coverFile.size > 5 * 1024 * 1024 && <p role="alert" className="text-xs text-red-600">L’image dépasse la taille maximale de 5 Mo autorisée pour une couverture.</p>}
      {coverError && <p role="alert" className="rounded-xl bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">{coverError}</p>}
    </section>
    <ChapterManager courseId={course.idCours} chapters={course.chapitres ?? []} onUpdate={()=>void loadCourse()}/>
  </div>
}
