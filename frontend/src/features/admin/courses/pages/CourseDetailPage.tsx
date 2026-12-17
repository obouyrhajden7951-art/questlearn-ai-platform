import React, { useCallback, useEffect, useState } from 'react'
import { useLocation, useNavigate, useParams } from 'react-router-dom'
import { Archive, ArrowLeft, BookOpen, Edit, Layers } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { Skeleton } from '@/components/ui/Skeleton'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { Toast } from '@/components/ui/Toast'
import { ChapterManager } from '../components/ChapterManager'
import { AccessCodeManager } from '../components/AccessCodeManager'
import { courseApi, courseApiErrorMessage } from '../services/courseApi'
import type { CourseExtended } from '../types/courses.types'

export const CourseDetailPage: React.FC = () => {
  const { id } = useParams<{ id: string }>(); const navigate = useNavigate(); const location = useLocation()
  const courseId = id && /^\d+$/.test(id) ? Number(id) : null
  const [course, setCourse] = useState<CourseExtended | null>(null); const [isLoading, setIsLoading] = useState(true)
  const [isActionLoading, setIsActionLoading] = useState(false); const [dialog, setDialog] = useState<'archive'|'publish'|null>(null)
  const [error, setError] = useState(''); const [toast, setToast] = useState<{title:string;message:string;variant:'success'|'error'|'warning'}|null>(null)
  const loadCourse = useCallback(async () => {
    if (!courseId) { setError('Identifiant de cours invalide.'); setIsLoading(false); return }
    setIsLoading(true); setError('')
    try { setCourse(await courseApi.getCourse(courseId)) }
    catch (cause) { setCourse(null); setError(courseApiErrorMessage(cause, 'Impossible de charger les détails du cours.')) }
    finally { setIsLoading(false) }
  }, [courseId])
  useEffect(() => { void loadCourse() }, [loadCourse])
  useEffect(() => {
    const message = (location.state as {successMessage?: string} | null)?.successMessage
    if (message) { setToast({title:'Cours enregistré', message, variant:'success'}); navigate(location.pathname, {replace:true, state:null}) }
  }, [location, navigate])
  const act = async () => {
    if (!courseId || !dialog || isActionLoading) return
    setIsActionLoading(true)
    try {
      if (dialog === 'publish') { await courseApi.publishCourse(courseId); setToast({title:'Cours publié',message:'Le serveur a confirmé la publication.',variant:'success'}) }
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
    <ConfirmationDialog isOpen={dialog!==null} onClose={()=>setDialog(null)} onConfirm={()=>void act()} title={dialog==='publish'?'Publier ce cours ?':'Archiver ce cours ?'} message={dialog==='publish'?'Le statut sera modifié selon la règle actuelle du serveur.':'Le cours sera archivé selon la règle actuelle du serveur.'} confirmText={dialog==='publish'?'Publier':'Archiver'} cancelText="Annuler" variant={dialog==='publish'?'primary':'danger'} isLoading={isActionLoading}/>
    <header className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"><div className="flex flex-wrap items-center gap-3"><Button variant="ghost" size="sm" onClick={()=>navigate('/admin/courses')} leftIcon={<ArrowLeft className="h-4 w-4"/>}>Tous les cours</Button><Badge variant={course.statutCours==='PUBLIE'?'success':course.statutCours==='BROUILLON'?'warning':'default'}>{course.statutCours}</Badge></div><div className="flex flex-wrap gap-2"><Button variant="outline" size="sm" onClick={()=>navigate(`/admin/courses/${course.idCours}/edit`)} leftIcon={<Edit className="h-4 w-4"/>}>Modifier</Button>{course.statutCours==='BROUILLON'&&<Button variant="primary" size="sm" onClick={()=>setDialog('publish')}>Publier</Button>}{course.statutCours!=='ARCHIVE'&&<Button variant="ghost" size="sm" onClick={()=>setDialog('archive')} leftIcon={<Archive className="h-4 w-4"/>}>Archiver</Button>}</div></header>
    <section className="space-y-4 rounded-2xl border border-[#E2E6F0] bg-white p-6 dark:border-[#252D4A] dark:bg-[#191F35]"><div><h1 className="text-2xl font-bold">{course.titreCours}</h1><p className="mt-2 whitespace-pre-wrap text-sm text-gray-600 dark:text-gray-300">{course.descriptionCours || 'Aucune description renseignée.'}</p></div><div className="flex flex-wrap gap-6 border-t pt-4 text-sm"><span className="inline-flex items-center gap-2"><Layers className="h-4 w-4 text-[#6C63FF]"/>{course.totalChapitres} chapitres</span><span className="inline-flex items-center gap-2"><BookOpen className="h-4 w-4 text-[#06B6D4]"/>{course.totalLecons ?? course.chapitres?.reduce((n,c)=>n+c.totalLecons,0) ?? 0} leçons</span><span className="text-gray-500">Créé le {course.dateCreationCours || '—'}</span></div></section>
    <AccessCodeManager idCours={course.idCours} />
    <ChapterManager courseId={course.idCours} chapters={course.chapitres ?? []} onUpdate={()=>void loadCourse()}/>
  </div>
}
