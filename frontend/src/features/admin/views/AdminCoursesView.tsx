import { CourseCard } from '@/components/learning/CourseCard'
import { Button } from '@/components/ui/Button'
import { PlusCircle, Filter } from 'lucide-react'

export const AdminCoursesView = () => {
  const courses = [
    {
      title: 'Sécurité Applicative & Failles OWASP',
      description: 'Découvrez les vulnérabilités courantes (XSS, SQLi, CSRF) et apprenez à concevoir des architectures résilientes.',
      status: 'PUBLIE' as const,
      chaptersCount: 5,
      lessonsCount: 16,
    },
    {
      title: 'Cryptographie & Sécurisation des Données',
      description: 'Principes mathématiques, protocoles symétriques et asymétriques, implémentation de certificats TLS.',
      status: 'PUBLIE' as const,
      chaptersCount: 4,
      lessonsCount: 12,
    },
    {
      title: 'Intelligence Artificielle & Modèles Prédictifs',
      description: 'Concepts fondamentaux des réseaux de neurones, charge cognitive et remédiation personnalisée.',
      status: 'BROUILLON' as const,
      chaptersCount: 3,
      lessonsCount: 8,
    },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Gestion des Cours</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Créez, éditez, publiez ou archivez les programmes pédagogiques officiels de la plateforme.
          </p>
        </div>

        <div className="flex items-center gap-3">
          <Button variant="secondary" size="sm" leftIcon={<Filter className="w-4 h-4" />}>
            Filtrer
          </Button>
          <Button variant="primary" size="sm" leftIcon={<PlusCircle className="w-4 h-4" />}>
            Nouveau Cours
          </Button>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {courses.map((course, idx) => (
          <CourseCard
            key={idx}
            title={course.title}
            description={course.description}
            status={course.status}
            chaptersCount={course.chaptersCount}
            lessonsCount={course.lessonsCount}
          />
        ))}
      </div>
    </div>
  )
}
