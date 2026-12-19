/**
 * STUDENT REWARDS & GAMIFICATION SERVICE — QuestLearn AI
 * Connecteur API vers :
 *  - /api/etudiant/gamification/xp
 *  - /api/etudiant/gamification/xp/history
 *  - /api/etudiant/gamification/badges
 *  - /api/etudiant/gamification/badges/obtained
 *  - /api/etudiant/gamification/statistics
 *  - /api/etudiant/stars
 *  - /api/etudiant/stars/history
 *
 * Ne jamais inventer de récompenses acquises lorsque l'API réelle répond.
 */

import { apiClient, isMockEnabled } from '@/services/api'
import { calculateLevelFromXP } from '@/modules/student/dashboard/utils/gamificationRules'
import { MOCK_STUDENT_DASHBOARD } from '@/modules/student/dashboard/services/MockStudentDashboardService'

export interface RewardBadgeItem {
  idBadge: number
  code: string
  nom: string
  description: string
  icone?: string | null
  categorie?: string | null
  obtenu: boolean
  dateObtention?: string | null
}

export interface XpHistoryItem {
  idTransactionXP: number
  montantXP: number
  motif: string
  regleXP?: { code: string; nom: string } | null
  date: string
}

export interface StarHistoryItem {
  idTransaction: number
  typeTransaction: 'GAIN' | 'PERTE' | string
  nombre: number
  motif: string
  dateTransaction: string
}

export interface RewardKeyItem {
  idCle: number
  codeCle: string
  nomCle: string
  descriptionCle?: string | null
  obtenues: number
  consommees: number
  solde: number
}

export interface StudentRewardsSummary {
  source: 'api' | 'mock'
  totalXP: number
  level: number
  levelTitle: string
  nextLevelXP: number
  levelProgressPercent: number
  starsBalance: number
  clesBalance: number
  clesCatalogue: RewardKeyItem[]
  badgesObtainedCount: number
  badgesAvailableCount: number
  completedChallengesCount: number
  completedRoomsCount: number
  completedPathsCount: number
  badgesCatalogue: RewardBadgeItem[]
  xpHistory: XpHistoryItem[]
  starsHistory: StarHistoryItem[]
}

export const studentRewardsService = {
  async getRewardsSummary(): Promise<StudentRewardsSummary> {
    try {
      const [statsRes, badgesRes, xpHistRes, starsRes, starsHistRes, clesRes] = await Promise.all([
        apiClient.get('/etudiant/gamification/statistics'),
        apiClient.get('/etudiant/gamification/badges'),
        apiClient.get('/etudiant/gamification/xp/history', { params: { per_page: 20 } }).catch(() => null),
        apiClient.get('/etudiant/stars').catch(() => null),
        apiClient.get('/etudiant/stars/history').catch(() => null),
        apiClient.get('/etudiant/cles').catch(() => null),
      ])

      const stats = statsRes.data?.data ?? {}
      const totalXP = Number(stats.totalXP ?? 0)
      const levelInfo = calculateLevelFromXP(totalXP)

      const rawBadges = Array.isArray(badgesRes.data?.data) ? badgesRes.data.data : []
      const badgesCatalogue: RewardBadgeItem[] = rawBadges.map((b: any) => ({
        idBadge: Number(b.idBadge),
        code: b.code || '',
        nom: b.nom || 'Badge',
        description: b.description || '',
        icone: b.icone,
        categorie: b.categorie || 'SPECIAL',
        obtenu: Boolean(b.obtenu),
        dateObtention: b.dateObtention || null,
      }))

      const rawXpHist = xpHistRes?.data?.data?.items ?? []
      const xpHistory: XpHistoryItem[] = Array.isArray(rawXpHist)
        ? rawXpHist.map((item: any) => ({
            idTransactionXP: Number(item.idTransactionXP),
            montantXP: Number(item.montantXP),
            motif: item.motif || 'Activité pédagogique',
            regleXP: item.regleXP || null,
            date: item.date || new Date().toISOString(),
          }))
        : []

      const starsBalance = Number(starsRes?.data?.data?.soldeEtoiles ?? starsRes?.data?.soldeEtoiles ?? 0)
      const rawStarsHist = starsHistRes?.data?.data ?? starsHistRes?.data?.historique ?? []
      const starsHistory: StarHistoryItem[] = Array.isArray(rawStarsHist)
        ? rawStarsHist.map((s: any, idx: number) => ({
            idTransaction: Number(s.idTransaction ?? idx + 1),
            typeTransaction: s.typeTransaction || 'GAIN',
            nombre: Number(s.nombre ?? 0),
            motif: s.motif || 'Récompense',
            dateTransaction: s.dateTransaction || s.date || new Date().toISOString(),
          }))
        : []

      const rawCles = Array.isArray(clesRes?.data?.data) ? clesRes.data.data : []
      const clesCatalogue: RewardKeyItem[] = rawCles.map((c: any) => ({
        idCle: Number(c.idCle),
        codeCle: String(c.codeCle ?? ''),
        nomCle: String(c.nomCle ?? 'Clé'),
        descriptionCle: c.descriptionCle ?? null,
        obtenues: Number(c.obtenues ?? 0),
        consommees: Number(c.consommees ?? 0),
        solde: Number(c.solde ?? 0),
      }))

      return {
        source: 'api',
        totalXP,
        level: levelInfo.level,
        levelTitle: levelInfo.title,
        nextLevelXP: levelInfo.nextLevelXP,
        levelProgressPercent: levelInfo.progressPercent,
        starsBalance,
        clesBalance: Number(clesRes?.data?.soldeTotal ?? clesCatalogue.reduce((sum, c) => sum + c.solde, 0)),
        clesCatalogue,
        badgesObtainedCount: Number(stats.nombreBadgesObtenus ?? badgesCatalogue.filter((b) => b.obtenu).length),
        badgesAvailableCount: Number(stats.nombreBadgesDisponibles ?? badgesCatalogue.filter((b) => !b.obtenu).length),
        completedChallengesCount: Number(stats.nombreDefisReussisDistincts ?? 0),
        completedRoomsCount: Number(stats.nombreSallesTerminees ?? 0),
        completedPathsCount: Number(stats.nombreParcoursTermines ?? 0),
        badgesCatalogue,
        xpHistory,
        starsHistory,
      }
    } catch (err) {
      if (!isMockEnabled()) {
        throw err
      }
      const g = MOCK_STUDENT_DASHBOARD.gamification
      const badgesCatalogue: RewardBadgeItem[] = g.badges.map((b, idx) => ({
        idBadge: idx + 1,
        code: b.id,
        nom: b.title,
        description: b.description,
        icone: b.iconName,
        categorie: b.category,
        obtenu: true,
        dateObtention: b.unlockedAt,
      }))

      return {
        source: 'mock',
        totalXP: g.currentXP,
        level: g.level,
        levelTitle: g.levelTitle,
        nextLevelXP: g.nextLevelXP,
        levelProgressPercent: g.levelProgressPercent,
        starsBalance: g.starsBalance,
        clesBalance: 0,
        clesCatalogue: [],
        badgesObtainedCount: g.badges.length,
        badgesAvailableCount: 2,
        completedChallengesCount: g.completedChallengesCount,
        completedRoomsCount: 1,
        completedPathsCount: 0,
        badgesCatalogue: [
          ...badgesCatalogue,
          {
            idBadge: 99,
            code: 'EXPERT_CRYPTO',
            nom: 'Expert Cryptographie',
            description: 'Obtenir un score parfait sur 3 défis de cryptographie.',
            icone: 'Shield',
            categorie: 'MASTERY',
            obtenu: false,
            dateObtention: null,
          },
        ],
        xpHistory: MOCK_STUDENT_DASHBOARD.recentActivities
          .filter((a) => a.xpGagnes)
          .map((a, idx) => ({
            idTransactionXP: idx + 1,
            montantXP: a.xpGagnes || 0,
            motif: a.titre,
            regleXP: null,
            date: a.date,
          })),
        starsHistory: [
          {
            idTransaction: 1,
            typeTransaction: 'GAIN',
            nombre: 5,
            motif: 'Dotation initiale étudiant',
            dateTransaction: '2026-11-15T10:00:00Z',
          },
          {
            idTransaction: 2,
            typeTransaction: 'GAIN',
            nombre: 2,
            motif: 'Défi validé : Injection SQL & Bypass d’Auth',
            dateTransaction: '2026-11-28T16:45:00Z',
          },
        ],
      }
    }
  },
}
