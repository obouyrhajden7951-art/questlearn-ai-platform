import React, { useCallback, useEffect, useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Archive, BookOpen, CheckCircle2, Clock, Filter, Plus } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { SearchInput } from '@/components/ui/SearchInput'
import { Select } from '@/components/ui/Select'
import { EmptyState } from '@/components/ui/EmptyState'
import { Skeleton } from '@/components/ui/Skeleton'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { Toast } from '@/components/ui/Toast'
import { AdminCourseCard } from '../components/AdminCourseCard'
import { courseApi, courseApiErrorMessage } from '../services/courseApi'
import type { CourseExtended, CourseSortKey } from '../types/courses.types'

export const CoursesListPage: React.FC = () => {
  const navigate = useNavigate()
  const [courses, setCourses] = useState<CourseExtended[]>([])
  const [isLoading, setIsLoading] = useState(true)
  const [searchQuery, setSearchQuery] = useState('')
  const [selectedStatus, setSelectedStatus] = useState('ALL')
  const [sortBy, setSortBy] = useState<CourseSortKey>('date')
  const [toastMessage, setToastMessage] = useState<{ title: string; message: string; variant: 'success' | 'error' } | null>(null)
  const [courseToArchive, setCourseToArchive] = useState<number | null>(null)
  const [isArchiving, setIsArchiving] = useState(false)

  const loadCourses = useCallback(async () => {
    setIsLoading(true)
    try {
      setCourses(await courseApi.listCourses())
    } catch (error: unknown) {
      setToastMessage({ title: 'Erreur de chargement', message: courseApiErrorMessage(error, 'Impossible de charger les cours.'), variant: 'error' })
    } finally {
      setIsLoading(false)
    }
  }, [])

  useEffect(() => { void loadCourses() }, [loadCourses])

  const stats = useMemo(() => ({
    total: courses.length,
    published: courses.filter((course) => course.statutCours === 'PUBLIE').length,
    drafts: courses.filter((course) => course.statutCours === 'BROUILLON').length,
    archived: courses.filter((course) => course.statutCours === 'ARCHIVE').length,
  }), [courses])

  const filteredCourses = useMemo(() => courses
    .filter((course) => {
      const query = searchQuery.trim().toLocaleLowerCase()
      const matchesSearch = !query || course.titreCours.toLocaleLowerCase().includes(query) ||
        (course.descriptionCours ?? '').toLocaleLowerCase().includes(query)
      return matchesSearch && (selectedStatus === 'ALL' || course.statutCours === selectedStatus)
    })
    .sort((a, b) => {
      if (sortBy === 'titre') return a.titreCours.localeCompare(b.titreCours)
      if (sortBy === 'chapitres') return b.totalChapitres - a.totalChapitres
      return new Date(b.dateCreationCours).getTime() - new Date(a.dateCreationCours).getTime()
    }), [courses, searchQuery, selectedStatus, sortBy])

  const handleArchiveConfirm = async () => {
    if (courseToArchive === null || isArchiving) return
    setIsArchiving(true)
    try {
      await courseApi.archiveCourse(courseToArchive)
      setToastMessage({ title: 'Cours archivé', message: 'Le cours a été archivé.', variant: 'success' })
      await loadCourses()
    } catch (error: unknown) {
      setToastMessage({ title: 'Archivage impossible', message: courseApiErrorMessage(error), variant: 'error' })
    } finally {
      setIsArchiving(false)
      setCourseToArchive(null)
    }
  }

  const statusOptions = [
    { value: 'ALL', label: 'Tous les statuts' },
    { value: 'PUBLIE', label: 'Publiés' },
    { value: 'BROUILLON', label: 'Brouillons' },
    { value: 'ARCHIVE', label: 'Archivés' },
  ]
  const sortOptions = [
    { value: 'date', label: 'Date de création' },
    { value: 'titre', label: 'Titre alphabétique' },
    { value: 'chapitres', label: 'Nombre de chapitres' },
  ]

  return (
    <div className="space-y-6">
      {toastMessage && <div className="fixed bottom-6 right-6 z-50"><Toast id="course-toast" title={toastMessage.title} message={toastMessage.message} variant={toastMessage.variant} onClose={() => setToastMessage(null)} /></div>}
      <ConfirmationDialog
        isOpen={courseToArchive !== null}
        onClose={() => setCourseToArchive(null)}
        onConfirm={handleArchiveConfirm}
        title="Archiver ce cours ?"
        message="Le cours ne sera plus visible par les étudiants. Ses chapitres et ressources seront conservés."
        confirmText="Archiver"
        cancelText="Annuler"
        variant="danger"
        isLoading={isArchiving}
      />

      <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="text-2xl font-bold tracking-tight text-[#20243A] dark:text-[#F1F3F9]">Gestion des cours & contenus</h1>
          <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Cours et contenus chargés depuis le service Laravel.</p>
        </div>
        <Button variant="primary" onClick={() => navigate('/admin/courses/new')} leftIcon={<Plus className="h-4 w-4" />}>Nouveau cours</Button>
      </div>

      <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
        {[
          { label: 'Total cours', value: stats.total, icon: <BookOpen className="h-5 w-5" />, color: 'text-[#2F6BFF]' },
          { label: 'Publiés', value: stats.published, icon: <CheckCircle2 className="h-5 w-5" />, color: 'text-[#22C55E]' },
          { label: 'Brouillons', value: stats.drafts, icon: <Clock className="h-5 w-5" />, color: 'text-[#F59E0B]' },
          { label: 'Archivés', value: stats.archived, icon: <Archive className="h-5 w-5" />, color: 'text-[#64748B]' },
        ].map((stat) => (
          <div key={stat.label} className="flex items-center gap-3.5 rounded-2xl border border-[#E2E6F0] bg-white p-4 shadow-sm dark:border-[#1F3068] dark:bg-[#101D45]">
            <div className={`${stat.color} rounded-xl bg-current/10 p-3`}>{stat.icon}</div>
            <div><p className="text-xs font-medium text-gray-500 dark:text-gray-400">{stat.label}</p><h3 className="mt-0.5 text-xl font-bold text-[#20243A] dark:text-[#F1F3F9]">{stat.value}</h3></div>
          </div>
        ))}
      </div>

      <div className="space-y-3 rounded-2xl border border-[#E2E6F0] bg-white p-4 shadow-sm dark:border-[#1F3068] dark:bg-[#101D45]">
        <div className="flex flex-col gap-3 md:flex-row">
          <div className="flex-1"><SearchInput value={searchQuery} onChange={(event) => setSearchQuery(event.target.value)} onClear={() => setSearchQuery('')} placeholder="Rechercher par titre ou description..." /></div>
          <div className="w-full md:w-48"><Select options={statusOptions} value={selectedStatus} onChange={(event) => setSelectedStatus(event.target.value)} /></div>
          <div className="w-full md:w-52"><Select options={sortOptions} value={sortBy} onChange={(event) => setSortBy(event.target.value as CourseSortKey)} /></div>
        </div>
        <div className="flex items-center justify-between pt-1 text-xs text-gray-500 dark:text-gray-400">
          <div className="flex items-center gap-2"><Filter className="h-3.5 w-3.5 text-[#2F6BFF]" /><span><strong>{filteredCourses.length}</strong> cours trouvé{filteredCourses.length === 1 ? '' : 's'} sur {courses.length}</span></div>
          {(searchQuery || selectedStatus !== 'ALL') && <button type="button" onClick={() => { setSearchQuery(''); setSelectedStatus('ALL') }} className="cursor-pointer font-medium text-[#2F6BFF] hover:underline">Réinitialiser les filtres</button>}
        </div>
      </div>

      {isLoading ? (
        <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">{Array.from({ length: 6 }, (_, index) => <Skeleton key={index} className="h-56 rounded-2xl" />)}</div>
      ) : filteredCourses.length === 0 ? (
        <EmptyState title="Aucun cours trouvé" description="Aucun cours ne correspond à vos critères. Modifiez les filtres ou créez un nouveau cours." icon={<BookOpen className="h-10 w-10 text-gray-400" />} action={<Button variant="outline" size="sm" onClick={() => { setSearchQuery(''); setSelectedStatus('ALL') }}>Réinitialiser les filtres</Button>} />
      ) : (
        <div className="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
          {filteredCourses.map((course) => <AdminCourseCard key={course.idCours} course={course} onView={(courseId) => navigate(`/admin/courses/${courseId}`)} onEdit={(courseId) => navigate(`/admin/courses/${courseId}/edit`)} onArchive={setCourseToArchive} />)}
        </div>
      )}
    </div>
  )
}
