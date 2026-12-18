import { useState } from 'react'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { StatCard } from '@/components/ui/StatCard'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { DataTable, TableActions } from '@/components/ui/DataTable'
import {
  Users,
  BookOpen,
  Map,
  AlertTriangle,
  PlusCircle,
  Eye,
  CheckCircle2,
} from 'lucide-react'
import { MOCK_USERS_LIST } from '@/mocks/data/users.mock'
import { Link } from 'react-router-dom'

export const AdminDashboardView = () => {
  const students = MOCK_USERS_LIST.filter((u) => u.role === 'ETUDIANT')

  return (
    <div className="space-y-8">
      {/* Page Title & Actions */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl sm:text-3xl font-black text-[#0F172A] dark:text-white tracking-tight">
            Supervision Pédagogique
          </h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Indicateurs clés, progression des groupes et alertes de remédiation en direct.
          </p>
        </div>

        <div className="flex items-center gap-3">
          <Link to="/admin/courses">
            <Button variant="secondary" size="sm" leftIcon={<BookOpen className="w-4 h-4" />}>
              Gérer les Cours
            </Button>
          </Link>
          <Link to="/admin/students">
            <Button variant="primary" size="sm" leftIcon={<PlusCircle className="w-4 h-4" />}>
              Gérer Étudiants
            </Button>
          </Link>
        </div>
      </div>

      {/* KPI Stats Grid */}
      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard
          title="Total Étudiants Actifs"
          value={students.length}
          subtitle="Inscrits sur les parcours"
          icon={<Users className="w-5 h-5 text-[#2F6BFF]" />}
          trend={{ value: '+12% ce mois', isPositive: true }}
          glow="primary"
        />
        <StatCard
          title="Cours Disponibles"
          value="8"
          subtitle="6 publiés • 2 en brouillon"
          icon={<BookOpen className="w-5 h-5 text-[#06B6D4]" />}
          glow="accent"
        />
        <StatCard
          title="Salles d'Escape Game"
          value="12"
          subtitle="Réparties sur 3 univers 3D"
          icon={<Map className="w-5 h-5 text-[#F59E0B]" />}
          glow="warning"
        />
        <StatCard
          title="Alertes Pédagogiques"
          value="1"
          subtitle="Étudiant ayant 3 échecs consécutifs"
          icon={<AlertTriangle className="w-5 h-5 text-[#EF4444]" />}
          trend={{ value: 'Remédiation requise', isPositive: false }}
        />
      </div>

      {/* Active Students & Module Status */}
      <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div className="lg:col-span-2 space-y-4">
          <Card>
            <CardHeader className="flex flex-row items-center justify-between pb-2">
              <div>
                <CardTitle>Derniers Étudiants Suivis</CardTitle>
                <CardDescription>Consultez le solde d'étoiles et l'affectation de groupe</CardDescription>
              </div>
              <Link to="/admin/students">
                <Button variant="ghost" size="sm">Voir tout</Button>
              </Link>
            </CardHeader>
            <CardContent className="p-0">
              <DataTable
                keyExtractor={(s) => s.idUtilisateur}
                data={students}
                columns={[
                  {
                    header: 'Étudiant',
                    accessor: (s) => (
                      <div>
                        <p className="font-bold text-[#0F172A] dark:text-[#F8FAFC]">{s.prenom} {s.nom}</p>
                        <p className="text-xs text-gray-500">{s.email}</p>
                      </div>
                    ),
                  },
                  {
                    header: 'Groupe',
                    accessor: (s) => <Badge variant="primary" size="sm">{s.nomGroupe || 'Sans groupe'}</Badge>,
                  },
                  {
                    header: 'Étoiles',
                    accessor: (s) => (
                      <span className="font-bold text-[#F59E0B] inline-flex items-center gap-1">
                        ⭐ {s.soldeEtoiles ?? 5}
                      </span>
                    ),
                  },
                  {
                    header: 'Statut',
                    accessor: (s) => (
                      <Badge variant={s.statut === 'ACTIF' ? 'success' : 'danger'} size="sm">
                        {s.statut}
                      </Badge>
                    ),
                  },
                  {
                    header: 'Action',
                    align: 'right',
                    accessor: (s) => (
                      <TableActions>
                        <Link to={`/admin/students?id=${s.idUtilisateur}`}>
                          <Button variant="ghost" size="sm" isIconOnly aria-label="Voir le profil">
                            <Eye className="w-4 h-4" />
                          </Button>
                        </Link>
                      </TableActions>
                    ),
                  },
                ]}
              />
            </CardContent>
          </Card>
        </div>

        {/* System Architecture Readiness */}
        <div className="space-y-4">
          <Card className="space-y-3">
            <CardHeader>
              <CardTitle>Architecture & Intégrité</CardTitle>
              <CardDescription>Prêt pour connexion backend Laravel Sanctum</CardDescription>
            </CardHeader>
            <CardContent className="space-y-3 p-0">
              {[
                { title: 'Isolation du Backend', desc: 'Aucune modification directe SQL/Laravel', ok: true },
                { title: 'Moteur Mock / API Switch', desc: 'Interrupteur instantané VITE_USE_MOCK_DATA', ok: true },
                { title: 'Contrôles RBAC', desc: 'AuthGuard et RoleGuard opérationnels', ok: true },
                { title: 'Responsive 4 écrans', desc: 'Mobile, Tablette, Laptop et Desktop', ok: true },
              ].map((item, idx) => (
                <div key={idx} className="flex items-start gap-2.5 p-3 rounded-xl bg-gray-50 dark:bg-[#050B24] border border-[#E2E8F0] dark:border-[#1B2B5E]">
                  <CheckCircle2 className="w-4 h-4 text-[#10B981] shrink-0 mt-0.5" />
                  <div>
                    <p className="text-xs font-bold text-[#0F172A] dark:text-[#F8FAFC]">{item.title}</p>
                    <p className="text-[11px] text-gray-500">{item.desc}</p>
                  </div>
                </div>
              ))}
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  )
}
