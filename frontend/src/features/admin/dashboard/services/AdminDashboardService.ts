/**
 * ADMIN DASHBOARD SERVICE — QuestLearn AI
 * Connecteur API backend Laravel (/api/admin/dashboard, /api/admin/statistics/*,
 * /api/admin/activity-history) avec fallback mock uniquement si VITE_USE_MOCK_DATA=true.
 */
import { apiClient, isMockEnabled } from '@/services/api'
import { mockDashboardService } from './MockDashboardService'
import type { DashboardData, ActivityDataPoint, RecentActivity } from '../types/dashboard.types'

function buildActivitySeries(periodDays: number, activities: any[]): ActivityDataPoint[] {
  const points: ActivityDataPoint[] = []
  const byDay = new Map<string, ActivityDataPoint>()
  for (let i = periodDays - 1; i >= 0; i--) {
    const d = new Date()
    d.setDate(d.getDate() - i)
    const key = d.toISOString().slice(0, 10)
    const point: ActivityDataPoint = {
      date: `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`,
      connexions: 0,
      defisTermines: 0,
      coursConsultes: 0,
    }
    byDay.set(key, point)
    points.push(point)
  }
  for (const a of activities) {
    if (!a?.dateActivite) continue
    const key = String(a.dateActivite).slice(0, 10)
    const point = byDay.get(key)
    if (!point) continue
    if (a.typeActivite === 'connexion') point.connexions++
    if (a.typeActivite === 'fin_defi') point.defisTermines++
    if (a.typeActivite === 'lecture_lecon') point.coursConsultes++
  }
  return points
}

function mapActivityType(typeActivite: string): RecentActivity['type'] {
  if (typeActivite?.includes('defi')) return 'challenge_completed'
  if (typeActivite?.includes('positionnement') || typeActivite?.includes('lecon')) return 'course_completed'
  if (typeActivite?.includes('decision') || typeActivite?.includes('chat')) return 'ai_analysis'
  return 'student_registered'
}

class AdminDashboardService {
  async getDashboard(): Promise<{ data: DashboardData; source: 'api' | 'mock' }> {
    if (isMockEnabled()) {
      return { data: await mockDashboardService.getDashboardData(), source: 'mock' }
    }

    const [dashRes, groupsRes, historyRes] = await Promise.all([
      apiClient.get('/admin/dashboard'),
      apiClient.get('/admin/statistics/groups').catch(() => null),
      apiClient.get('/admin/activity-history?per_page=50').catch(() => null),
    ])

    const stats = dashRes.data?.data
    if (!stats) throw new Error('Réponse dashboard admin vide')

    const groups: any[] = Array.isArray(groupsRes?.data?.data?.data) ? groupsRes.data.data.data : []
    const activities: any[] = Array.isArray(historyRes?.data?.data) ? historyRes.data.data : []

    const tauxReussite = Number(stats.taux_reussite_global ?? 0)

    const data: DashboardData = {
      stats: {
        totalEtudiants: Number(stats.etudiants_actifs ?? 0),
        totalGroupes: Number(stats.groupes ?? 0),
        totalCours: Number(stats.cours_publies ?? 0),
        totalDefis: Number(stats.defis_valides ?? 0),
        etudiantsActifs: Number(stats.etudiants_actifs ?? 0),
        notificationsEnAttente: Number(stats.notifications_en_attente ?? 0) + Number(stats.demandes_inscription_attente ?? 0),
        tauxProgressionMoyen: tauxReussite,
        // Pas d'endpoint de période précédente côté backend : mêmes valeurs courantes.
        previousPeriod: {
          totalEtudiants: Number(stats.etudiants_actifs ?? 0),
          totalGroupes: Number(stats.groupes ?? 0),
          totalCours: Number(stats.cours_publies ?? 0),
          totalDefis: Number(stats.defis_valides ?? 0),
          etudiantsActifs: Number(stats.etudiants_actifs ?? 0),
          tauxProgressionMoyen: tauxReussite,
        },
      },
      activityChart7d: { period: '7d', data: buildActivitySeries(7, activities) },
      activityChart30d: { period: '30d', data: buildActivitySeries(30, activities) },
      studentProgression: {
        progressionMoyenne: tauxReussite,
        etudiantsEnDifficulte: 0,
        etudiantsAyantTermine: 0,
        totalEtudiants: Number(stats.etudiants_actifs ?? 0),
        niveaux: groups.map((g) => ({
          label: g.nomGroupe ?? `Groupe ${g.idGroupe}`,
          min: 0,
          max: 100,
          count: Number(g.nb_etudiants_actifs ?? 0),
          color: '#06B6D4',
        })),
      },
      recentActivities: activities.slice(0, 10).map((a) => ({
        id: String(a.idActivite),
        type: mapActivityType(a.typeActivite ?? ''),
        title: a.descriptionActivite ?? a.typeActivite ?? 'Activité',
        description: a.descriptionActivite ?? '',
        actor: a.etudiant ? `${a.etudiant.prenomUtilisateur ?? ''} ${a.etudiant.nomUtilisateur ?? ''}`.trim() : undefined,
        timestamp: a.dateActivite ? new Date(a.dateActivite) : new Date(),
      })),
      studentsAtRisk: [],
      lastUpdated: new Date(),
    }

    return { data, source: 'api' }
  }
}

export const adminDashboardService = new AdminDashboardService()
