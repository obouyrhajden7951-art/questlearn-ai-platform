/**
 * AdminDashboardPage — QuestLearn AI
 * Tableau de bord administrateur connecté à l'API Laravel
 * (/admin/dashboard, /admin/statistics/groups, /admin/activity-history).
 * Fallback mock uniquement si VITE_USE_MOCK_DATA=true.
 */

import { useState, useEffect } from 'react'
import { RefreshCw, AlertCircle } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Skeleton } from '@/components/ui/Skeleton'
import { WelcomeHeader } from '../components/WelcomeHeader'
import { StatsOverview } from '../components/StatsOverview'
import { ActivityChart } from '../components/ActivityChart'
import { StudentProgress } from '../components/StudentProgress'
import { RecentActivities } from '../components/RecentActivities'
import { StudentsAtRisk } from '../components/StudentsAtRisk'
import { QuickActions } from '../components/QuickActions'

import { adminDashboardService } from '../services/AdminDashboardService'
import type { DashboardData } from '../types/dashboard.types'

// ─── Loading skeleton layout ──────────────────────────────────────────────────

const DashboardSkeleton = () => (
  <div className="space-y-6 animate-pulse">
    {/* Welcome header skeleton */}
    <div className="flex justify-between items-start gap-4">
      <div className="space-y-2">
        <Skeleton className="h-3 w-24" />
        <Skeleton className="h-8 w-72" />
        <Skeleton className="h-4 w-96" />
      </div>
      <div className="flex gap-2">
        <Skeleton className="h-9 w-32 rounded-xl" />
        <Skeleton className="h-9 w-40 rounded-xl" />
      </div>
    </div>

    {/* Stats skeleton */}
    <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
      {[...Array(6)].map((_, i) => (
        <div key={i} className="rounded-2xl border border-[#E2E6F0] dark:border-[#252D4A] p-4 space-y-3">
          <Skeleton className="h-10 w-10 rounded-xl" />
          <Skeleton className="h-7 w-16" />
          <Skeleton className="h-3 w-full" />
          <Skeleton className="h-3 w-20" />
        </div>
      ))}
    </div>

    {/* Chart + Progress skeleton */}
    <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div className="lg:col-span-2 rounded-2xl border border-[#E2E6F0] dark:border-[#252D4A] p-6 space-y-4">
        <Skeleton className="h-6 w-48" />
        <Skeleton className="h-64 w-full rounded-xl" />
      </div>
      <div className="rounded-2xl border border-[#E2E6F0] dark:border-[#252D4A] p-6 space-y-4">
        <Skeleton className="h-6 w-40" />
        <div className="grid grid-cols-2 gap-3">
          {[...Array(4)].map((_, i) => <Skeleton key={i} className="h-16 rounded-xl" />)}
        </div>
        <Skeleton className="h-40 w-full rounded-xl" />
      </div>
    </div>

    {/* Quick actions skeleton */}
    <div className="rounded-2xl border border-[#E2E6F0] dark:border-[#252D4A] p-6 space-y-4">
      <Skeleton className="h-6 w-36" />
      <div className="grid grid-cols-3 sm:grid-cols-6 gap-3">
        {[...Array(6)].map((_, i) => <Skeleton key={i} className="h-24 rounded-xl" />)}
      </div>
    </div>

    {/* Table + activities skeleton */}
    <div className="grid grid-cols-1 lg:grid-cols-5 gap-6">
      <div className="lg:col-span-3 rounded-2xl border border-[#E2E6F0] dark:border-[#252D4A] p-6 space-y-3">
        <Skeleton className="h-6 w-48" />
        {[...Array(5)].map((_, i) => <Skeleton key={i} className="h-14 w-full rounded-xl" />)}
      </div>
      <div className="lg:col-span-2 rounded-2xl border border-[#E2E6F0] dark:border-[#252D4A] p-6 space-y-3">
        <Skeleton className="h-6 w-40" />
        {[...Array(6)].map((_, i) => <Skeleton key={i} className="h-14 w-full rounded-xl" />)}
      </div>
    </div>
  </div>
)

// ─── Main page ────────────────────────────────────────────────────────────────

export const AdminDashboardPage = () => {
  const [data, setData] = useState<DashboardData | null>(null)
  const [isLoading, setIsLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [lastRefresh, setLastRefresh] = useState<Date | null>(null)
  const [source, setSource] = useState<'api' | 'mock'>('api')

  const fetchData = async () => {
    setIsLoading(true)
    setError(null)
    try {
      const result = await adminDashboardService.getDashboard()
      setData(result.data)
      setSource(result.source)
      setLastRefresh(new Date())
    } catch (err) {
      setError('Impossible de charger les données du tableau de bord. Veuillez réessayer.')
    } finally {
      setIsLoading(false)
    }
  }

  useEffect(() => {
    fetchData()
  }, [])

  return (
    <div className="space-y-6">

      {/* Demo data notice */}
      <div className="flex items-center gap-2 px-3 py-2 rounded-lg bg-[#F59E0B]/10 border border-[#F59E0B]/30 text-[11px] font-semibold text-[#D97706] dark:text-[#F59E0B]">
        <AlertCircle className="w-3.5 h-3.5 shrink-0" />
        <span>
          {source === 'api'
            ? "DONNÉES RÉELLES — Statistiques issues de l'API QuestLearn AI (activités et progressions des étudiants)."
            : 'DONNÉES DE DÉMONSTRATION — Mode mock actif (VITE_USE_MOCK_DATA).'}
        </span>
        {lastRefresh && (
          <span className="ml-auto shrink-0">
            Mis à jour : {lastRefresh.toLocaleTimeString('fr-FR')}
          </span>
        )}
        <Button
          variant="ghost"
          size="sm"
          isIconOnly
          onClick={fetchData}
          aria-label="Rafraîchir"
          className="shrink-0 !p-1"
        >
          <RefreshCw className={`w-3.5 h-3.5 ${isLoading ? 'animate-spin' : ''}`} />
        </Button>
      </div>

      {/* Error state */}
      {error && (
        <div className="flex items-start gap-3 p-4 rounded-xl border border-[#EF4444]/30 bg-red-50/60 dark:bg-red-950/30 text-red-900 dark:text-red-200 text-sm">
          <AlertCircle className="w-5 h-5 text-[#EF4444] shrink-0 mt-0.5" />
          <div className="flex-1">
            <h4 className="font-bold mb-0.5">Erreur de chargement</h4>
            <div className="opacity-90">{error}</div>
          </div>
          <button onClick={() => setError(null)} className="text-red-400 hover:text-red-600 transition-colors shrink-0">×</button>
        </div>
      )}

      {isLoading && !data ? (
        <DashboardSkeleton />
      ) : data ? (
        <div className="space-y-6">

          {/* A — Welcome header */}
          <WelcomeHeader etudiantsActifs={data.stats.etudiantsActifs} alertes={data.stats.notificationsEnAttente} />

          {/* B — KPI Stats */}
          <StatsOverview stats={data.stats} />

          {/* C — Activity Chart + D — Student Progression */}
          <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div className="lg:col-span-2">
              <ActivityChart
                data7d={data.activityChart7d}
                data30d={data.activityChart30d}
              />
            </div>
            <div>
              <StudentProgress data={data.studentProgression} />
            </div>
          </div>

          {/* G — Quick Actions */}
          <QuickActions />

          {/* F — Students at Risk + E — Recent Activities */}
          <div className="grid grid-cols-1 lg:grid-cols-5 gap-6">
            <div className="lg:col-span-3">
              <StudentsAtRisk students={data.studentsAtRisk} />
            </div>
            <div className="lg:col-span-2">
              <RecentActivities activities={data.recentActivities} />
            </div>
          </div>

        </div>
      ) : null}
    </div>
  )
}
