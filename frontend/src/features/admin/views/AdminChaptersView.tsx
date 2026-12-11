import { useEffect, useState } from 'react'
import { Layers } from 'lucide-react'
import { Card, CardContent } from '@/components/ui/Card'
import { Select } from '@/components/ui/Select'
import { Skeleton } from '@/components/ui/Skeleton'
import { EmptyState } from '@/components/ui/EmptyState'
import { Alert } from '@/components/ui/Alert'
import { ChapterManager } from '../courses/components/ChapterManager'
import { courseApi, courseApiErrorMessage } from '../courses/services/courseApi'
import type { CourseExtended } from '../courses/types/courses.types'

/**
 * Gestion des chapitres & leçons — page réelle branchée sur l'API Laravel
 * (même composant ChapterManager que la page détail d'un cours).
 * L'administrateur choisit un cours, puis travaille :
 *  - par chapitres seuls (titre, description, ordre, objectifs), ou
 *  - en ajoutant des leçons (et leurs ressources) dans chaque chapitre déplié.
 */
export const AdminChaptersView = () => {
  const [courses, setCourses] = useState<Array<{ idCours: number; titreCours: string; statutCours?: string }>>([])
  const [selectedCourseId, setSelectedCourseId] = useState('')
  const [course, setCourse] = useState<CourseExtended | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')

  useEffect(() => {
    courseApi.listCourses()
      .then((cs: any[]) => {
        const options = cs.map((c) => ({ idCours: c.idCours, titreCours: c.titreCours, statutCours: c.statutCours }))
        setCourses(options)
        if (options.length > 0) setSelectedCourseId(String(options[0].idCours))
      })
      .catch((cause: unknown) => setError(courseApiErrorMessage(cause, 'Impossible de charger les cours.')))
      .finally(() => setLoading(false))
  }, [])

  const loadCourse = async (id: number) => {
    setError('')
    try {
      setCourse(await courseApi.getCourse(id))
    } catch (cause) {
      setCourse(null)
      setError(courseApiErrorMessage(cause, 'Impossible de charger les chapitres du cours.'))
    }
  }

  useEffect(() => {
    if (selectedCourseId) void loadCourse(Number(selectedCourseId))
  }, [selectedCourseId])

  return (
    <div className="space-y-6">
      <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Gestion des Chapitres &amp; Leçons</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Choisissez un cours, puis créez vos chapitres — avec ou sans leçons — et organisez-les dans l’ordre.
          </p>
        </div>
        <div className="w-full sm:w-80">
          <label htmlFor="chapters-course-select" className="text-xs font-bold uppercase tracking-wider text-gray-500">
            Cours
          </label>
          <div className="mt-1">
            <Select
              options={[
                { value: '', label: 'Sélectionner un cours…' },
                ...courses.map((c) => ({ value: String(c.idCours), label: `${c.titreCours}${c.statutCours ? ` (${c.statutCours})` : ''}` })),
              ]}
              value={selectedCourseId}
              onChange={(e) => setSelectedCourseId(e.target.value)}
            />
          </div>
        </div>
      </div>

      {error && (
        <Alert variant="error" title="Chargement impossible">
          <p className="text-xs">{error}</p>
        </Alert>
      )}

      {loading ? (
        <div className="space-y-3">
          <Skeleton className="h-12 w-72 rounded-xl" />
          <Skeleton className="h-48 rounded-2xl" />
          <Skeleton className="h-32 rounded-2xl" />
        </div>
      ) : courses.length === 0 ? (
        <EmptyState
          title="Aucun cours"
          description="Créez d’abord un cours (menu Cours), puis revenez ici pour structurer ses chapitres et ses leçons."
          icon={<Layers className="h-10 w-10 text-gray-400" />}
        />
      ) : !course ? (
        <Card>
          <CardContent className="p-6">
            <Skeleton className="h-24 w-full rounded-xl" />
          </CardContent>
        </Card>
      ) : (
        <Card>
          <CardContent className="p-4 sm:p-6">
            <p className="mb-4 text-sm text-gray-600 dark:text-gray-300">
              <strong>{course.titreCours}</strong> — {course.totalChapitres} chapitre(s),{' '}
              {course.totalLecons ?? course.chapitres?.reduce((n, c) => n + c.totalLecons, 0) ?? 0} leçon(s).
              Dépliez un chapitre pour ajouter ou modifier ses leçons et ses objectifs ; un chapitre peut aussi rester sans leçon.
            </p>
            <ChapterManager
              key={course.idCours}
              courseId={course.idCours}
              chapters={course.chapitres ?? []}
              onUpdate={() => void loadCourse(course.idCours)}
            />
          </CardContent>
        </Card>
      )}
    </div>
  )
}
