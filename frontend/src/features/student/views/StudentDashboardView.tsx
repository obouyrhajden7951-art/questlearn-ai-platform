import { useAuthStore } from '@/stores/useAuthStore'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { StatCard } from '@/components/ui/StatCard'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { MissionCard } from '@/components/gamification/MissionCard'
import { AIMessage } from '@/components/ai/AIMessage'
import {
  Gamepad2,
  Star,
  Swords,
  BookOpen,
  Sparkles,
  ArrowRight,
  Play,
  Award,
} from 'lucide-react'
import { Link } from 'react-router-dom'

export const StudentDashboardView = () => {
  const { user } = useAuthStore()

  return (
    <div className="space-y-8">
      {/* Motivating Hero Welcome Banner */}
      <div className="relative overflow-hidden rounded-3xl bg-gradient-to-r from-[#6366F1]/20 via-[#06B6D4]/15 to-[#0C1739] border border-[#6366F1]/30 p-6 sm:p-8">
        <div className="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
          <div className="space-y-2">
            <div className="flex items-center gap-2">
              <Badge variant="accent" size="sm">
                <Sparkles className="w-3 h-3 mr-1" /> Explorateur Niveau 1
              </Badge>
              <Badge variant="warning" size="sm">
                <Star className="w-3 h-3 fill-[#F59E0B] mr-1" /> {user?.soldeEtoiles ?? 5} Étoiles
              </Badge>
            </div>
            <h1 className="text-2xl sm:text-3xl font-black text-[#0F172A] dark:text-white tracking-tight">
              Ravi de vous revoir, {user?.prenom} !
            </h1>
            <p className="text-sm text-gray-600 dark:text-gray-300 max-w-xl">
              Votre prochaine mission vous attend dans la <strong className="text-[#06B6D4]">Salle 01 : Crypte Numérique</strong>.
              Conservez vos étoiles en évitant les erreurs répétées !
            </p>
          </div>

          <div className="flex flex-col sm:flex-row items-center gap-3 w-full lg:w-auto">
            <Link to="/student/game" className="w-full sm:w-auto">
              <Button
                variant="accent"
                size="lg"
                leftIcon={<Play className="w-5 h-5 text-gray-950" />}
                className="w-full font-black"
              >
                Entrer dans l'Escape Game
              </Button>
            </Link>
            <Link to="/student/learning-path" className="w-full sm:w-auto">
              <Button variant="secondary" size="lg" className="w-full">
                Voir mon parcours
              </Button>
            </Link>
          </div>
        </div>
      </div>

      {/* Gamification KPI Grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard
          title="Solde d'Étoiles"
          value={`${user?.soldeEtoiles ?? 5} ⭐`}
          subtitle="Capital d'indices disponible"
          icon={<Star className="w-5 h-5 text-[#F59E0B]" />}
          glow="warning"
        />
        <StatCard
          title="Salle Active"
          value="Salle 01"
          subtitle="La Crypte Numérique"
          icon={<Gamepad2 className="w-5 h-5 text-[#06B6D4]" />}
          glow="accent"
        />
        <StatCard
          title="Score Moyen"
          value="8.5 / 10"
          subtitle="Sur les quiz passés"
          icon={<Award className="w-5 h-5 text-[#10B981]" />}
        />
        <StatCard
          title="Progression Globale"
          value="35%"
          subtitle="Étape 2 sur 5 complétée"
          icon={<Swords className="w-5 h-5 text-[#8B5CF6]" />}
          glow="primary"
        />
      </div>

      {/* Next Action & AI Dialogue Section */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div className="lg:col-span-2 space-y-6">
          <Card className="space-y-4">
            <CardHeader className="p-0">
              <div className="flex items-center justify-between">
                <CardTitle className="flex items-center gap-2">
                  <Swords className="w-5 h-5 text-[#6366F1]" />
                  <span>Mission Prioritaire du Jour</span>
                </CardTitle>
                <Badge variant="primary">En cours</Badge>
              </div>
              <CardDescription>
                Résolvez l'énigme du certificat corrompu pour obtenir la clé de sortie de la Salle 1.
              </CardDescription>
            </CardHeader>
            <CardContent className="space-y-4 p-0">
              <MissionCard
                title="L'Énigme du Protocole Perdu"
                description="Inspectez les indices dissimulés et validez le QCM d'entrée avec au moins 7/10."
                progress={50}
                rewardStars={2}
                rewardXP={150}
                onStart={() => {}}
              />
            </CardContent>
          </Card>

          {/* Quick Enrolled Courses Preview */}
          <Card className="space-y-4">
            <CardHeader className="flex flex-row items-center justify-between p-0">
              <CardTitle className="text-base flex items-center gap-2">
                <BookOpen className="w-4 h-4 text-[#06B6D4]" />
                <span>Mes Cours en Cours d'Étude</span>
              </CardTitle>
              <Link to="/student/courses">
                <Button variant="ghost" size="sm">Consulter tous les cours</Button>
              </Link>
            </CardHeader>
            <CardContent className="p-0 space-y-3">
              <div className="p-4 rounded-xl border border-[#E2E8F0] dark:border-[#1B2B5E] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                  <h4 className="text-sm font-bold text-[#0F172A] dark:text-white">Sécurité des Applications Web</h4>
                  <p className="text-xs text-gray-500">Chapitre 2 : Modélisation des menaces • 3 leçons restantes</p>
                  <ProgressBar value={60} size="sm" className="w-48 mt-2" />
                </div>
                <Link to="/student/courses">
                  <Button variant="outline" size="sm" rightIcon={<ArrowRight className="w-3.5 h-3.5" />}>
                    Reprendre
                  </Button>
                </Link>
              </div>
            </CardContent>
          </Card>
        </div>

        {/* AI Companion Section */}
        <div className="space-y-6">
          <Card className="space-y-4">
            <CardHeader className="p-0">
              <CardTitle className="flex items-center gap-2">
                <Sparkles className="w-4 h-4 text-[#06B6D4]" />
                <span>Ada — Votre Compagnon IA</span>
              </CardTitle>
              <CardDescription>Conseil personnalisé en temps réel</CardDescription>
            </CardHeader>
            <CardContent className="space-y-3 p-0">
              <AIMessage
                sender="ai"
                content="Astuce pour la Salle 1 : n'oubliez pas que les certificats auto-signés déclenchent une alerte de navigateur. Pensez à vérifier l'autorité de certification (CA) !"
              />
              <div className="pt-2">
                <Link to="/student/challenges">
                  <Button variant="secondary" size="sm" className="w-full">
                    Poser une question à Ada
                  </Button>
                </Link>
              </div>
            </CardContent>
          </Card>

          <Card className="space-y-3">
            <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Mon Groupe d'Étude</h4>
            <div className="text-xs space-y-2">
              <div className="flex justify-between border-b border-[#E2E8F0] dark:border-[#1B2B5E] pb-2">
                <span className="text-gray-500">Promotion :</span>
                <span className="font-bold text-[#0F172A] dark:text-white">{user?.nomGroupe || 'Promo Cyber 2026'}</span>
              </div>
              <div className="flex justify-between border-b border-[#E2E8F0] dark:border-[#1B2B5E] pb-2">
                <span className="text-gray-500">Statut d'accès :</span>
                <Badge variant="success" size="sm">ACTIF</Badge>
              </div>
            </div>
          </Card>
        </div>
      </div>
    </div>
  )
}
