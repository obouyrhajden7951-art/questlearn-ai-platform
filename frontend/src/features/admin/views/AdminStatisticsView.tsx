import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { StatCard } from '@/components/ui/StatCard'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { CircularProgress } from '@/components/ui/CircularProgress'
import { BarChart3, TrendingUp, Users, Award } from 'lucide-react'

export const AdminStatisticsView = () => {
  return (
    <div className="space-y-8">
      <div>
        <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Statistiques & Métriques Globales</h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Rapports d'engagement, taux d'évasion dans l'Escape Game et scores moyens aux défis.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard
          title="Taux de Réussite Global"
          value="84.6%"
          subtitle="Sur l'ensemble des tentatives"
          icon={<TrendingUp className="w-5 h-5 text-[#10B981]" />}
          trend={{ value: '+3.1% vs moyenne', isPositive: true }}
          glow="primary"
        />
        <StatCard
          title="Score Moyen Défi"
          value="8.2 / 10"
          subtitle="Validation automatique"
          icon={<Award className="w-5 h-5 text-[#F59E0B]" />}
          glow="warning"
        />
        <StatCard
          title="Indices Consommés"
          value="1.4 / étudiant"
          subtitle="Solde moyen 3.6 ⭐"
          icon={<BarChart3 className="w-5 h-5 text-[#06B6D4]" />}
        />
        <StatCard
          title="Heures d'Apprentissage"
          value="342 h"
          subtitle="Cumulées ce semestre"
          icon={<Users className="w-5 h-5 text-[#8B5CF6]" />}
        />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card className="space-y-4">
          <CardHeader>
            <CardTitle>Progression par Salle d'Escape Game</CardTitle>
            <CardDescription>Pourcentage d'apprenants ayant franchi l'étape</CardDescription>
          </CardHeader>
          <CardContent className="space-y-4 p-0">
            <ProgressBar value={92} label="Salle 01 : Crypte Numérique" showValue variant="primary" />
            <ProgressBar value={68} label="Salle 02 : Chambre Forte Chiffrée" showValue variant="accent" />
            <ProgressBar value={35} label="Salle 03 : Réacteur Central IA" showValue variant="warning" />
          </CardContent>
        </Card>

        <Card className="space-y-4">
          <CardHeader>
            <CardTitle>Distribution des Résultats</CardTitle>
            <CardDescription>Répartition des scores de 0 à 10</CardDescription>
          </CardHeader>
          <CardContent className="flex items-center justify-around py-4">
            <div className="text-center space-y-2">
              <CircularProgress value={78} variant="primary" size={72} />
              <p className="text-xs font-bold text-gray-500">Scores &gt; 8/10</p>
            </div>
            <div className="text-center space-y-2">
              <CircularProgress value={16} variant="accent" size={72} />
              <p className="text-xs font-bold text-gray-500">Scores 6 à 7/10</p>
            </div>
            <div className="text-center space-y-2">
              <CircularProgress value={6} variant="warning" size={72} />
              <p className="text-xs font-bold text-gray-500">Rattrapage</p>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
