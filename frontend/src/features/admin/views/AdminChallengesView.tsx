import { ChallengeCard } from '@/components/gamification/ChallengeCard'
import { Button } from '@/components/ui/Button'
import { PlusCircle, Filter } from 'lucide-react'

export const AdminChallengesView = () => {
  const challenges = [
    { title: 'Diagnostic des Failles XSS Réfléchies', type: 'QCM' as const, points: 10, minScore: 7 },
    { title: 'Association : Algorithmes & Tailles de Clés', type: 'ASSOCIATION' as const, points: 15, minScore: 8 },
    { title: 'Correction de Script Python Vulnérable', type: 'DEBUG' as const, points: 20, minScore: 10 },
    { title: 'Injection SQL & Bypass d’Authentification', type: 'CODE' as const, points: 25, minScore: 10 },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Banque de Défis & Énigmes</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Configuration des questions, barèmes sur 10, indices gradués et validation administrative.
          </p>
        </div>

        <div className="flex items-center gap-3">
          <Button variant="secondary" size="sm" leftIcon={<Filter className="w-4 h-4" />}>
            Filtrer par type
          </Button>
          <Button variant="primary" size="sm" leftIcon={<PlusCircle className="w-4 h-4" />}>
            Créer un Défi
          </Button>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        {challenges.map((c, i) => (
          <ChallengeCard
            key={i}
            title={c.title}
            type={c.type}
            points={c.points}
            minScore={c.minScore}
          />
        ))}
      </div>
    </div>
  )
}
