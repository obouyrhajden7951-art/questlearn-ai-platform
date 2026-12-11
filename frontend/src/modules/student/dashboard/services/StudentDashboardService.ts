/**
 * STUDENT DASHBOARD SERVICE — QuestLearn AI
 * Connecteur API backend Laravel (/api/etudiant/dashboard & /api/etudiant/gamification/*)
 * avec fallback transparent vers MockStudentDashboardService uniquement si VITE_USE_MOCK_DATA=true.
 */

import { apiClient, isMockEnabled } from '@/services/api'
import type { StudentDashboardData } from '../types/student-dashboard.types'
import { mockStudentDashboardService, MOCK_STUDENT_DASHBOARD } from './MockStudentDashboardService'
import { calculateLevelFromXP } from '../utils/gamificationRules'

class StudentDashboardService {
  async getDashboard(): Promise<{ data: StudentDashboardData; source: 'api' | 'mock' }> {
    try {
      const [dashRes, xpRes, badgesRes] = await Promise.all([
        apiClient.get('/etudiant/dashboard'),
        apiClient.get('/etudiant/gamification/xp').catch(() => null),
        apiClient.get('/etudiant/gamification/badges/obtained').catch(() => null),
      ])

      const apiData = dashRes.data?.data
      if (!apiData || !apiData.indicateurs) {
        if (isMockEnabled()) {
          return { data: await mockStudentDashboardService.getDashboardData(), source: 'mock' }
        }
        throw new Error('Réponse dashboard vide')
      }

      const indicateurs = apiData.indicateurs
      const totalXP = Number(xpRes?.data?.data?.totalXP ?? MOCK_STUDENT_DASHBOARD.gamification.currentXP)
      const levelInfo = calculateLevelFromXP(totalXP)

      const obtainedBadges = Array.isArray(badgesRes?.data?.data)
        ? badgesRes.data.data
            .filter((b: any) => b?.badge)
            .map((b: any) => ({
              id: String(b.badge.idBadge),
              title: b.badge.nom,
              description: b.badge.description || '',
              iconName: b.badge.icone || 'Award',
              unlockedAt: b.dateObtention || new Date().toISOString(),
              category: b.badge.categorie || 'SPECIAL',
            }))
        : MOCK_STUDENT_DASHBOARD.gamification.badges

      const recentActivities = Array.isArray(apiData.activites_recentes)
        ? apiData.activites_recentes.map((a: any) => ({
            id: String(a.idActivite),
            type: a.type || 'PROGRESSION_COURS',
            titre: a.description || a.type,
            description: a.description || '',
            date: a.date || new Date().toISOString(),
          }))
        : MOCK_STUDENT_DASHBOARD.recentActivities

      const mappedData: StudentDashboardData = {
        ...MOCK_STUDENT_DASHBOARD,
        gamification: {
          ...MOCK_STUDENT_DASHBOARD.gamification,
          level: levelInfo.level,
          levelTitle: levelInfo.title,
          currentXP: totalXP,
          nextLevelXP: levelInfo.nextLevelXP,
          levelProgressPercent: levelInfo.progressPercent,
          starsBalance: Number(indicateurs.solde_etoiles ?? 0),
          completedChallengesCount: Number(indicateurs.defis_reussis ?? 0),
          badgesCount: obtainedBadges.length,
          badges: obtainedBadges,
        },
        recentActivities,
      }

      return { data: mappedData, source: 'api' }
    } catch (error) {
      if (isMockEnabled()) {
        return { data: await mockStudentDashboardService.getDashboardData(), source: 'mock' }
      }
      throw error
    }
  }
}

export const studentDashboardService = new StudentDashboardService()
