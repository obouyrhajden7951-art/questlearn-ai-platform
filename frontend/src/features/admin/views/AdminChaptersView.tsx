import { ChapterCard } from '@/components/learning/ChapterCard'
import { LessonCard } from '@/components/learning/LessonCard'
import { Button } from '@/components/ui/Button'
import { PlusCircle, Layers } from 'lucide-react'

export const AdminChaptersView = () => {
  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Structure des Chapitres & Leçons</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Arborescence ordonnée des chapitres et respect des contraintes d'unicité (ordreChapitre).
          </p>
        </div>

        <Button variant="primary" size="sm" leftIcon={<PlusCircle className="w-4 h-4" />}>
          Nouveau Chapitre
        </Button>
      </div>

      <div className="space-y-6 max-w-4xl">
        <ChapterCard
          order={1}
          title="Chapitre 1 : Introduction aux Principes Fondamentaux"
          description="Bases de la sécurité de l'information et taxonomie des attaques"
          lessonsCount={3}
          objectivesCount={2}
        >
          <div className="space-y-2 mt-2">
            <LessonCard order={1} title="Concepts de Confidentialité, Intégrité et Disponibilité (CIA)" isCompleted resourcesCount={2} />
            <LessonCard order={2} title="Modélisation des menaces et vecteurs d'attaque" isActive resourcesCount={3} />
            <LessonCard order={3} title="Règlementation et normes ISO 27001" resourcesCount={1} />
          </div>
        </ChapterCard>

        <ChapterCard
          order={2}
          title="Chapitre 2 : Sécurité Réseau & Cryptographie"
          description="Chiffrement des canaux de communication et inspection des paquets"
          lessonsCount={2}
          objectivesCount={1}
        >
          <div className="space-y-2 mt-2">
            <LessonCard order={1} title="Chiffrement symétrique vs asymétrique" resourcesCount={2} />
            <LessonCard order={2} title="Certificats X.509 et chaîne de confiance" resourcesCount={2} />
          </div>
        </ChapterCard>
      </div>
    </div>
  )
}
