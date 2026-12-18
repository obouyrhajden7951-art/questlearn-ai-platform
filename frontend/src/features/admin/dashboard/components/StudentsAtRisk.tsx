/**
 * StudentsAtRisk — QuestLearn AI Admin Dashboard
 * Phase 4 — Tableau des étudiants à surveiller avec recherche et filtres
 */

import { useState, useMemo } from 'react'
import { Link } from 'react-router-dom'
import { Search, Eye, AlertTriangle, CheckCircle2, Clock, TrendingUp, Filter } from 'lucide-react'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Avatar } from '@/components/ui/Avatar'
import { ProgressBar } from '@/components/ui/ProgressBar'
import type { StudentAtRisk, StudentStatus } from '../types/dashboard.types'

const STATUS_CONFIG: Record<
  StudentStatus,
  { label: string; variant: 'success' | 'warning' | 'danger' | 'primary'; Icon: React.ElementType }
> = {
  EN_PROGRESSION: { label: 'En progression', variant: 'primary', Icon: TrendingUp },
  INACTIF: { label: 'Inactif', variant: 'warning', Icon: Clock },
  EN_DIFFICULTE: { label: 'En difficulté', variant: 'danger', Icon: AlertTriangle },
  EXCELLENT: { label: 'Excellent', variant: 'success', Icon: CheckCircle2 },
}

const PROGRESS_VARIANT: Record<string, 'primary' | 'success' | 'warning' | 'accent'> = {
  EN_PROGRESSION: 'primary',
  EXCELLENT: 'success',
  INACTIF: 'warning',
  EN_DIFFICULTE: 'accent',
}

function formatLastActivity(date: Date): string {
  const diff = Date.now() - date.getTime()
  const minutes = Math.floor(diff / 60000)
  if (minutes < 60) return `${minutes} min`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return `${hours}h`
  const days = Math.floor(hours / 24)
  return `${days}j`
}

const ALL_STATUSES: StudentStatus[] = ['EN_PROGRESSION', 'INACTIF', 'EN_DIFFICULTE', 'EXCELLENT']

export const StudentsAtRisk = ({ students }: { students: StudentAtRisk[] }) => {
  const [search, setSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState<StudentStatus | 'ALL'>('ALL')

  const filtered = useMemo(() => {
    return students.filter((s) => {
      const name = `${s.prenom} ${s.nom}`.toLowerCase()
      const matchSearch =
        !search ||
        name.includes(search.toLowerCase()) ||
        s.email.toLowerCase().includes(search.toLowerCase()) ||
        s.groupe.toLowerCase().includes(search.toLowerCase())
      const matchStatus = statusFilter === 'ALL' || s.statut === statusFilter
      return matchSearch && matchStatus
    })
  }, [students, search, statusFilter])

  return (
    <Card className="p-0 overflow-hidden">
      <CardHeader className="px-6 pt-5 pb-4">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <CardTitle>Étudiants à Surveiller</CardTitle>
            <CardDescription>
              {filtered.length} étudiant{filtered.length !== 1 ? 's' : ''} — ceux nécessitant une attention particulière
            </CardDescription>
          </div>
          <Link to="/admin/students" className="shrink-0">
            <Button variant="ghost" size="sm">
              Voir tous les étudiants →
            </Button>
          </Link>
        </div>
      </CardHeader>

      {/* Filters */}
      <div className="px-6 pb-4 flex flex-col sm:flex-row gap-3">
        {/* Search */}
        <div className="relative flex-1">
          <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-gray-400" />
          <input
            type="text"
            placeholder="Rechercher un étudiant, groupe..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="w-full pl-9 pr-4 py-2 text-xs rounded-xl border border-[#E2E6F0] dark:border-[#1F3068] bg-white dark:bg-[#0F1B42] text-[#20243A] dark:text-[#F1F3F9] placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#2F6BFF]/30 focus:border-[#2F6BFF] transition-all"
          />
        </div>
        {/* Status filter */}
        <div className="flex items-center gap-1.5">
          <Filter className="w-3.5 h-3.5 text-gray-400 shrink-0" />
          <div className="flex gap-1 flex-wrap">
            <button
              onClick={() => setStatusFilter('ALL')}
              className={`text-[11px] font-semibold px-2.5 py-1 rounded-lg transition-all ${statusFilter === 'ALL' ? 'bg-[#2F6BFF] text-white' : 'bg-gray-100 dark:bg-[#0F1B42] text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-[#1F3068]'}`}
            >
              Tous
            </button>
            {ALL_STATUSES.map((s) => {
              const cfg = STATUS_CONFIG[s]
              return (
                <button
                  key={s}
                  onClick={() => setStatusFilter(s)}
                  className={`text-[11px] font-semibold px-2.5 py-1 rounded-lg transition-all ${statusFilter === s ? 'bg-[#2F6BFF] text-white' : 'bg-gray-100 dark:bg-[#0F1B42] text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-[#1F3068]'}`}
                >
                  {cfg.label}
                </button>
              )
            })}
          </div>
        </div>
      </div>

      <CardContent className="px-0 pb-4">
        {filtered.length === 0 ? (
          <div className="flex flex-col items-center justify-center py-12 text-center">
            <CheckCircle2 className="w-10 h-10 text-[#22C55E] mb-3" />
            <p className="text-sm font-semibold text-[#20243A] dark:text-white">Aucun étudiant trouvé</p>
            <p className="text-xs text-gray-400 mt-1">Modifiez vos critères de recherche.</p>
          </div>
        ) : (
          <>
            {/* Desktop table */}
            <div className="hidden md:block overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-[#E2E6F0] dark:border-[#1F3068]">
                    {['Étudiant', 'Groupe', 'Progression', 'Dernière activité', 'Statut', 'Action'].map((h) => (
                      <th
                        key={h}
                        className="px-6 py-2.5 text-left text-[11px] font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider"
                      >
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody className="divide-y divide-[#E2E6F0] dark:divide-[#1F3068]">
                  {filtered.map((s) => {
                    const statusCfg = STATUS_CONFIG[s.statut]
                    const progressVariant = PROGRESS_VARIANT[s.statut] ?? 'primary'
                    return (
                      <tr key={s.id} className="hover:bg-gray-50 dark:hover:bg-[#0F1B42]/60 transition-colors">
                        <td className="px-6 py-3">
                          <div className="flex items-center gap-3">
                            <Avatar name={`${s.prenom} ${s.nom}`} size="sm" />
                            <div className="min-w-0">
                              <p className="font-semibold text-[#20243A] dark:text-white text-sm truncate">
                                {s.prenom} {s.nom}
                              </p>
                              <p className="text-[11px] text-gray-400 truncate">{s.email}</p>
                            </div>
                          </div>
                        </td>
                        <td className="px-6 py-3">
                          <span className="text-xs text-gray-600 dark:text-gray-300 leading-snug line-clamp-2 max-w-[160px]">
                            {s.groupe}
                          </span>
                        </td>
                        <td className="px-6 py-3 min-w-[120px]">
                          <div className="space-y-1">
                            <span className="text-xs font-bold text-[#20243A] dark:text-white">
                              {s.progression}%
                            </span>
                            <ProgressBar value={s.progression} variant={progressVariant} size="sm" />
                          </div>
                        </td>
                        <td className="px-6 py-3">
                          <span className="text-xs text-gray-500 dark:text-gray-400">
                            {formatLastActivity(s.derniereActivite)}
                          </span>
                        </td>
                        <td className="px-6 py-3">
                          <Badge variant={statusCfg.variant} size="sm">
                            <statusCfg.Icon className="w-3 h-3" />
                            {statusCfg.label}
                          </Badge>
                        </td>
                        <td className="px-6 py-3 text-right">
                          <Link to={`/admin/students?id=${s.id}`}>
                            <Button variant="ghost" size="sm" isIconOnly aria-label="Voir le profil">
                              <Eye className="w-3.5 h-3.5" />
                            </Button>
                          </Link>
                        </td>
                      </tr>
                    )
                  })}
                </tbody>
              </table>
            </div>

            {/* Mobile cards */}
            <div className="md:hidden divide-y divide-[#E2E6F0] dark:divide-[#1F3068]">
              {filtered.map((s) => {
                const statusCfg = STATUS_CONFIG[s.statut]
                const progressVariant = PROGRESS_VARIANT[s.statut] ?? 'primary'
                return (
                  <div key={s.id} className="px-6 py-4 space-y-3">
                    <div className="flex items-center justify-between gap-3">
                      <div className="flex items-center gap-3">
                        <Avatar name={`${s.prenom} ${s.nom}`} size="sm" />
                        <div>
                          <p className="font-semibold text-[#20243A] dark:text-white text-sm">
                            {s.prenom} {s.nom}
                          </p>
                          <p className="text-[11px] text-gray-400">{s.groupe}</p>
                        </div>
                      </div>
                      <Badge variant={statusCfg.variant} size="sm">
                        {statusCfg.label}
                      </Badge>
                    </div>
                    <div className="space-y-1">
                      <div className="flex justify-between text-xs">
                        <span className="text-gray-500">Progression</span>
                        <span className="font-bold text-[#20243A] dark:text-white">{s.progression}%</span>
                      </div>
                      <ProgressBar value={s.progression} variant={progressVariant} size="sm" />
                    </div>
                    <div className="flex items-center justify-between">
                      <span className="text-xs text-gray-400">
                        Dernière activité : {formatLastActivity(s.derniereActivite)}
                      </span>
                      <Link to={`/admin/students?id=${s.id}`}>
                        <Button variant="ghost" size="sm">
                          <Eye className="w-3.5 h-3.5 mr-1" />
                          Voir
                        </Button>
                      </Link>
                    </div>
                  </div>
                )
              })}
            </div>
          </>
        )}
      </CardContent>
    </Card>
  )
}
