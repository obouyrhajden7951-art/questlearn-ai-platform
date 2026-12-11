import { useAuthStore } from '@/stores/useAuthStore'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { StatCard } from '@/components/ui/StatCard'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import {
  Star,
  Gamepad2,
  BookOpen,
  Award,
  Swords,
  Sparkles,
  Play,
  ArrowRight,
} from 'lucide-react'

export const StudentDashboardPage = () => {
  const { user } = useAuthStore()

  return (
    <div className="space-y-8">
      {/* Student Welcome Banner */}
      <div className="relative overflow-hidden rounded-3xl bg-gradient-to-r from-indigo-900/40 via-cyan-950/30 to-gray-900 border border-indigo-500/30 p-6 sm:p-8">
        <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
          <div>
            <div className="flex items-center gap-2 mb-2">
              <Badge variant="cyan" size="sm">
                <Sparkles className="w-3 h-3 mr-1" /> Explorateur Niveau 1
              </Badge>
              <Badge variant="gold" size="sm">
                ⭐ {user?.soldeEtoiles ?? 5} Étoiles Disponibles
              </Badge>
            </div>
            <h1 className="text-2xl sm:text-3xl font-black text-white">
              Prêt pour l'évasion, {user?.prenom} ?
            </h1>
            <p className="text-sm text-gray-300 mt-1 max-w-xl">
              Votre parcours pédagogique vous attend dans la Salle 1. Résolvez le défi d'introduction pour déverrouiller la suite !
            </p>
          </div>

          <Button
            variant="gold"
            size="lg"
            leftIcon={<Play className="w-5 h-5 text-gray-950" />}
            className="shrink-0"
          >
            Lancer l'Escape Game
          </Button>
        </div>
      </div>

      {/* Stats Cards */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard
          title="Solde d'Étoiles"
          value={`${user?.soldeEtoiles ?? 5} ⭐`}
          subtitle="Indices & Tentatives"
          icon={<Star className="w-5 h-5 text-amber-400" />}
          glow="gold"
        />
        <StatCard
          title="Salle Active"
          value="Salle 01"
          subtitle="Les Fondations de la Sécurité"
          icon={<Gamepad2 className="w-5 h-5 text-cyan-400" />}
          glow="cyan"
        />
        <StatCard
          title="Cours Suivis"
          value="2"
          subtitle="Groupe Cyber 2026"
          icon={<BookOpen className="w-5 h-5 text-indigo-400" />}
          glow="primary"
        />
        <StatCard
          title="Défis Validés"
          value="0 / 12"
          subtitle="Prochain : QCM d'entrée"
          icon={<Award className="w-5 h-5 text-emerald-400" />}
        />
      </div>

      {/* Active Missions */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <Card glow="cyan" className="lg:col-span-2">
          <CardHeader>
            <div className="flex items-center justify-between">
              <CardTitle className="flex items-center gap-2">
                <Swords className="w-5 h-5 text-cyan-400" />
                <span>Mission Active : L'Énigme du Protocole Perdu</span>
              </CardTitle>
              <Badge variant="cyan">Étape 1</Badge>
            </div>
            <CardDescription>
              Vous devez inspecter les indices dans la salle et répondre au premier défi QCM.
            </CardDescription>
          </CardHeader>
          <CardContent className="space-y-4">
            <div className="p-4 rounded-xl bg-gray-950 border border-gray-800 flex items-center justify-between">
              <div>
                <p className="text-sm font-bold text-white">Défi 1 : Diagnostic des failles</p>
                <p className="text-xs text-gray-400">Score minimum requis : 7/10 • Gain : +2 ⭐</p>
              </div>
              <Button variant="cyan" size="sm" rightIcon={<ArrowRight className="w-4 h-4" />}>
                Commencer
              </Button>
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Mon Groupe d'Étude</CardTitle>
            <CardDescription>Informations d'inscription</CardDescription>
          </CardHeader>
          <CardContent className="space-y-3 text-sm">
            <div className="flex justify-between border-b border-gray-800 pb-2">
              <span className="text-gray-400">Groupe :</span>
              <span className="font-semibold text-white">{user?.nomGroupe || 'Promo Cyber 2026'}</span>
            </div>
            <div className="flex justify-between border-b border-gray-800 pb-2">
              <span className="text-gray-400">Statut :</span>
              <Badge variant="success" size="sm">{user?.statut || 'ACTIF'}</Badge>
            </div>
            <div className="flex justify-between">
              <span className="text-gray-400">Compagnon IA :</span>
              <span className="text-cyan-400 font-semibold">Ada (Actif)</span>
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
