import React from 'react'
import { Archive, ArrowRight, BookOpen, Edit, Layers } from 'lucide-react'
import { Card } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { CourseCoverImage } from '@/components/learning/CourseCoverImage'
import type { CourseExtended } from '../types/courses.types'

export interface AdminCourseCardProps {
  course: CourseExtended
  onView: (id: number) => void
  onEdit: (id: number) => void
  onArchive: (id: number) => void
}

export const AdminCourseCard: React.FC<AdminCourseCardProps> = ({ course, onView, onEdit, onArchive }) => {
  const status = {
    PUBLIE: <Badge variant="success" size="sm">Publié</Badge>,
    BROUILLON: <Badge variant="warning" size="sm">Brouillon</Badge>,
    ARCHIVE: <Badge variant="danger" size="sm">Archivé</Badge>,
  }[course.statutCours]

  return (
    <Card hoverEffect className="relative flex flex-col justify-between space-y-4">
      <div className="space-y-3">
        {course.imageCouvertureUrl && (
          <CourseCoverImage
            courseId={course.idCours}
            hasCover
            alt={`Couverture du cours ${course.titreCours}`}
            className="h-36 w-full rounded-xl object-cover"
            fallback={<div className="flex h-36 w-full items-center justify-center rounded-xl bg-[#6C63FF]/10 text-[#6C63FF]"><BookOpen className="h-10 w-10" /></div>}
          />
        )}
        <div className="flex items-start justify-between gap-3">
          {!course.imageCouvertureUrl && <span className="rounded-xl bg-[#6C63FF]/15 p-2.5 text-[#6C63FF]"><BookOpen className="h-5 w-5" /></span>}
          {status}
        </div>
        <div>
          <h2 onClick={() => onView(course.idCours)} className="line-clamp-1 cursor-pointer text-base font-bold text-[#20243A] hover:text-[#6C63FF] dark:text-[#F1F3F9]">{course.titreCours}</h2>
          <p className="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500 dark:text-gray-400">{course.descriptionCours || 'Aucune description fournie.'}</p>
        </div>
        <div className="flex items-center justify-between border-t border-[#E2E6F0] pt-3 text-xs text-gray-500 dark:border-[#252D4A] dark:text-gray-400">
          <span className="flex items-center gap-1.5"><Layers className="h-3.5 w-3.5 text-[#6C63FF]" />{course.totalChapitres} chapitre{course.totalChapitres === 1 ? '' : 's'} · {course.totalLecons ?? '—'} leçon{course.totalLecons === 1 ? '' : 's'}</span>
          <span>{course.dateCreationCours ? new Date(course.dateCreationCours).toLocaleDateString() : 'Date indisponible'}</span>
        </div>
      </div>
      <div className="flex items-center justify-between gap-2 border-t border-[#E2E6F0] pt-3 dark:border-[#252D4A]">
        <Button variant="outline" size="sm" className="flex-1" onClick={() => onView(course.idCours)} rightIcon={<ArrowRight className="h-3.5 w-3.5" />}>Gérer</Button>
        <Button variant="ghost" size="sm" isIconOnly onClick={() => onEdit(course.idCours)} title="Modifier le cours" aria-label="Modifier"><Edit className="h-4 w-4 text-gray-600 dark:text-gray-300" /></Button>
        {course.statutCours !== 'ARCHIVE' && <Button variant="ghost" size="sm" isIconOnly onClick={() => onArchive(course.idCours)} title="Archiver le cours" aria-label="Archiver"><Archive className="h-4 w-4 text-[#EF4444]" /></Button>}
      </div>
    </Card>
  )
}
