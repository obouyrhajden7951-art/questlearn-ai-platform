import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Compass, CheckCircle2, Lock, ArrowRight, Play, Star, Map } from 'lucide-react'
import { Link } from 'react-router-dom'

export const StudentLearningPathView = () => {
  const steps = [
    {
      salleNumber: 1,
      title: 'Salle 01 : La Crypte Numérique',
      desc: 'Bases de la sécurité de l’information, analyse des clés cryptographiques et découverte du premier personnage IA.',
      status: 'ACTIF',
      starsRequired: 0,
      rewardStars: 2,
    },
    {
      salleNumber: 2,
      title: 'Salle 02 : La Chambre Forte Chiffrée',
      desc: 'Défis d’injection SQL, inspection de trafic réseau et résolution de puzzles d’association.',
      status: 'VERROUILLE',
      starsRequired: 5,
      rewardStars: 3,
    },
    {
      salleNumber: 3,
      title: 'Salle 03 : Le Réacteur Central IA',
      desc: 'Épreuve finale d’évasion : diagnostic d’un modèle corrompu et prise de décision définitive sous tension.',
      status: 'VERROUILLE',
      starsRequired: 7,
      rewardStars: 5,
    },
  ]

  return (
    <div className="space-y-8">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#6366F1]/15 text-[#6366F1] text-xs font-bold uppercase tracking-wider mb-2">
            <Compass className="w-3.5 h-3.5" /> Progression Séquentielle RG-59
          </div>
          <h1 className="text-2xl sm:text-3xl font-black text-[#0F172A] dark:text-white">
            Mon Parcours d'Évasion Pédagogique
          </h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Les salles se débloquent les unes après les autres. Chaque étape validée vous rapproche de la certification finale.
          </p>
        </div>

        <Link to="/student/game">
          <Button variant="accent" size="sm" leftIcon={<Play className="w-4 h-4 text-gray-950" />}>
            Continuer la Salle 1
          </Button>
        </Link>
      </div>

      <div className="space-y-6 max-w-4xl relative">
        <div className="space-y-6">
          {steps.map((step, idx) => {
            const isActive = step.status === 'ACTIF'
            return (
              <Card
                key={idx}
                glow={isActive ? 'accent' : 'none'}
                hoverEffect={isActive}
                className={!isActive ? 'opacity-70 bg-gray-50/50 dark:bg-[#111827]/50 border-dashed' : ''}
              >
                <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                  <div className="flex items-start gap-4">
                    <div
                      className={`w-12 h-12 rounded-2xl flex items-center justify-center font-black text-base shrink-0 ${
                        isActive
                          ? 'bg-[#06B6D4]/15 text-[#06B6D4] border border-[#06B6D4]/30'
                          : 'bg-gray-200 dark:bg-[#1F2937] text-gray-400'
                      }`}
                    >
                      {isActive ? <Map className="w-6 h-6" /> : <Lock className="w-5 h-5" />}
                    </div>

                    <div className="space-y-1">
                      <div className="flex items-center gap-2">
                        <Badge variant={isActive ? 'accent' : 'default'} size="sm">
                          {isActive ? 'Salle Déverrouillée' : 'Verrouillée'}
                        </Badge>
                        <span className="text-xs font-bold text-[#F59E0B] inline-flex items-center gap-1">
                          <Star className="w-3.5 h-3.5 fill-[#F59E0B]" /> +{step.rewardStars} ⭐ à gagner
                        </span>
                      </div>
                      <h3 className="font-bold text-base text-[#0F172A] dark:text-white">{step.title}</h3>
                      <p className="text-xs text-gray-500 dark:text-gray-400 max-w-xl">{step.desc}</p>
                    </div>
                  </div>

                  <div className="sm:self-center shrink-0">
                    {isActive ? (
                      <Link to="/student/game">
                        <Button variant="accent" size="sm" rightIcon={<ArrowRight className="w-3.5 h-3.5" />}>
                          Entrer dans la salle
                        </Button>
                      </Link>
                    ) : (
                      <span className="text-xs font-semibold text-gray-400 flex items-center gap-1">
                        <Lock className="w-3.5 h-3.5" /> Débloquez la salle 1
                      </span>
                    )}
                  </div>
                </div>
              </Card>
            )
          })}
        </div>
      </div>
    </div>
  )
}
