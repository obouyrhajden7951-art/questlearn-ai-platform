import { Card } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { BookOpen, ArrowRight, Layers } from 'lucide-react'

export interface CourseCardProps {
  title: string
  description?: string
  status: 'BROUILLON' | 'PUBLIE' | 'ARCHIVE'
  chaptersCount: number
  lessonsCount: number
  progress?: number
  onView?: () => void
}

export const CourseCard = ({
  title,
  description,
  status,
  chaptersCount,
  lessonsCount,
  progress,
  onView,
}: CourseCardProps) => {
  const statusBadges = {
    PUBLIE: <Badge variant="success" size="sm">Publié</Badge>,
    BROUILLON: <Badge variant="default" size="sm">Brouillon</Badge>,
    ARCHIVE: <Badge variant="danger" size="sm">Archivé</Badge>,
  }

  return (
    <Card hoverEffect className="space-y-4">
      <div className="flex items-start justify-between gap-3">
        <div className="p-2.5 rounded-xl bg-[#2F6BFF]/15 text-[#2F6BFF] dark:text-[#8B5CF6]">
          <BookOpen className="w-5 h-5" />
        </div>
        {statusBadges[status]}
      </div>

      <div>
        <h4 className="text-base font-bold text-[#20243A] dark:text-[#F1F3F9] line-clamp-1">
          {title}
        </h4>
        {description && (
          <p className="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2">
            {description}
          </p>
        )}
      </div>

      <div className="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
        <span className="flex items-center gap-1">
          <Layers className="w-3.5 h-3.5" /> {chaptersCount} Chapitres
        </span>
        <span>•</span>
        <span>{lessonsCount} Leçons</span>
      </div>

      {progress !== undefined && (
        <ProgressBar value={progress} showValue label="Progression globale" size="sm" />
      )}

      <Button
        variant="outline"
        size="sm"
        className="w-full"
        onClick={onView}
        rightIcon={<ArrowRight className="w-3.5 h-3.5" />}
      >
        Consulter le cours
      </Button>
    </Card>
  )
}
