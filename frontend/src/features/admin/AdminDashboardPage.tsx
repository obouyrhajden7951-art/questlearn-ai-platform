import { useAuthStore } from '@/stores/useAuthStore'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { StatCard } from '@/components/ui/StatCard'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import {
  Users,
  BookOpen,
  Map,
  Swords,
  Shield,
  AlertTriangle,
  PlusCircle,
  FileCheck,
} from 'lucide-react'
import { MOCK_USERS_LIST } from '@/mocks/data/users.mock'

export const AdminDashboardPage = () => {
  const { user } = useAuthStore()

  return (
    <div className="space-y-8">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-gray-800 pb-6">
        <div>
          <div className="flex items-center gap-2 mb-1">
            <h1 className="text-2xl font-black text-white">Tableau de Bord Administrateur</h1>
            <Badge variant="danger" size="sm">
              <Shield className="w-3 h-3 mr-1" /> Accès Superviseur
            </Badge>
          </div>
          <p className="text-sm text-gray-400">
            Bienvenue {user?.prenom} {user?.nom}. Supervision pédagogique et pilotage des parcours.
          </p>
        </div>

        <div className="flex items-center gap-2">
          <Button variant="primary" size="sm" leftIcon={<PlusCircle className="w-4 h-4" />}>
            Nouveau Cours
          </Button>
          <Button variant="secondary" size="sm" leftIcon={<Swords className="w-4 h-4" />}>
            Créer un Défi
          </Button>
        </div>
      </div>

      {/* KPI Stats */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard
          title="Total Étudiants"
          value={MOCK_USERS_LIST.filter((u) => u.role === 'ETUDIANT').length}
          subtitle="Inscrits sur la plateforme"
          icon={<Users className="w-5 h-5 text-indigo-400" />}
          glow="primary"
        />
        <StatCard
          title="Cours Créés"
          value="8"
          subtitle="Dont 6 publiés"
          icon={<BookOpen className="w-5 h-5 text-cyan-400" />}
          glow="cyan"
        />
        <StatCard
          title="Salles d'Escape Game"
          value="12"
          subtitle="Réparties sur 3 parcours"
          icon={<Map className="w-5 h-5 text-amber-400" />}
          glow="gold"
        />
        <StatCard
          title="Alertes Pédagogiques"
          value="1"
          subtitle="Étudiant ayant 3 échecs"
          icon={<AlertTriangle className="w-5 h-5 text-red-400" />}
        />
      </div>

      {/* Management Grid */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card>
          <CardHeader>
            <CardTitle className="flex items-center justify-between">
              <span>Derniers Étudiants Inscrits</span>
              <Badge variant="default">Phase 2 Ready</Badge>
            </CardTitle>
            <CardDescription>
              Liste des apprenants gérés via l'architecture Sanctum / Mock
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="divide-y divide-gray-800">
              {MOCK_USERS_LIST.filter((u) => u.role === 'ETUDIANT').map((etudiant) => (
                <div key={etudiant.idUtilisateur} className="py-3 flex items-center justify-between">
                  <div>
                    <p className="text-sm font-semibold text-white">
                      {etudiant.prenom} {etudiant.nom}
                    </p>
                    <p className="text-xs text-gray-500">{etudiant.email}</p>
                  </div>
                  <div className="flex items-center gap-3">
                    <span className="text-xs font-bold text-amber-400">
                      ⭐ {etudiant.soldeEtoiles ?? 5}
                    </span>
                    <Badge variant="primary" size="sm">
                      {etudiant.nomGroupe || 'Sans Groupe'}
                    </Badge>
                  </div>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle className="flex items-center justify-between">
              <span>État des Modules Backend Connectables</span>
              <Badge variant="success">Phase 0 Validée</Badge>
            </CardTitle>
            <CardDescription>
              Modules prêts pour la connexion progressive API Laravel
            </CardDescription>
          </CardHeader>
          <CardContent>
            <div className="space-y-3">
              {[
                { phase: 'Phase 1', label: 'Auth Sanctum, Profil & RBAC', status: 'Prêt pour Phase 1' },
                { phase: 'Phase 2', label: 'Gestion Étudiants & Groupes', status: 'Architecture prête' },
                { phase: 'Phase 3', label: 'Gestion Pédagogique (Cours/Chapitres)', status: 'Architecture prête' },
                { phase: 'Phase 4', label: 'Univers du Jeu & Salles 3D', status: 'Architecture prête' },
              ].map((item, idx) => (
                <div key={idx} className="flex items-center justify-between p-3 rounded-xl bg-gray-950/60 border border-gray-800/80">
                  <div className="flex items-center gap-2.5">
                    <FileCheck className="w-4 h-4 text-emerald-400" />
                    <div>
                      <p className="text-xs font-bold text-white">{item.phase}</p>
                      <p className="text-xs text-gray-400">{item.label}</p>
                    </div>
                  </div>
                  <span className="text-[11px] text-indigo-400 font-semibold">{item.status}</span>
                </div>
              ))}
            </div>
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
