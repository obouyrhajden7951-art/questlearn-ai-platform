import { CourseCard } from '@/components/learning/CourseCard'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { SearchInput } from '@/components/ui/SearchInput'
import { useState } from 'react'

export const StudentCoursesView = () => {
  const [search, setSearch] = useState('')

  const courses = [
    {
      title: 'Sécurité des Applications Web & OWASP Top 10',
      description: 'Formation fondamentale sur les vulnérabilités applicatives courantes, injections, authentification et contrôle d’accès.',
      status: 'PUBLIE' as const,
      chaptersCount: 5,
      lessonsCount: 16,
      progress: 60,
    },
    {
      title: 'Introduction à la Cryptographie & Clés Asymétriques',
      description: 'Chiffrement RSA, courbes elliptiques, protocoles TLS et gestion des certificats pour architectures sécurisées.',
      status: 'PUBLIE' as const,
      chaptersCount: 4,
      lessonsCount: 12,
      progress: 25,
    },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Mes Cours</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Programmes académiques attribués à votre groupe d'étude. Consultez les chapitres et téléchargez les ressources.
          </p>
        </div>

        <div className="w-full sm:w-72">
          <SearchInput
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onClear={() => setSearch('')}
            placeholder="Filtrer mes cours..."
          />
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {courses.map((course, idx) => (
          <CourseCard
            key={idx}
            title={course.title}
            description={course.description}
            status={course.status}
            chaptersCount={course.chaptersCount}
            lessonsCount={course.lessonsCount}
            progress={course.progress}
          />
        ))}
      </div>
    </div>
  )
}
