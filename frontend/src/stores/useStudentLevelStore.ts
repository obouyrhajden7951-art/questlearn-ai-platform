import { create } from 'zustand'
import { apiClient, isMockEnabled } from '@/services/api'
import { calculateLevelFromXP, type LevelInfo } from '@/modules/student/dashboard/utils/gamificationRules'

/**
 * Niveau actuel de l'étudiant — source unique partagée par le header, la sidebar
 * et le tableau de bord. Le niveau est toujours dérivé du total d'XP réel
 * (GET /etudiant/gamification/xp) via calculateLevelFromXP.
 */
interface StudentLevelState {
  totalXP: number | null
  isLoading: boolean
  hasError: boolean
  level: LevelInfo | null
  load: (force?: boolean) => Promise<void>
  setTotalXP: (xp: number) => void
  reset: () => void
}

const MOCK_FALLBACK_XP = 1350

export const useStudentLevelStore = create<StudentLevelState>((set, get) => ({
  totalXP: null,
  isLoading: false,
  hasError: false,
  level: null,

  setTotalXP: (xp) => {
    const safe = Number.isFinite(xp) ? Math.max(0, xp) : 0
    set({ totalXP: safe, level: calculateLevelFromXP(safe), hasError: false, isLoading: false })
  },

  load: async (force = false) => {
    const { isLoading, totalXP } = get()
    if (isLoading || (!force && totalXP !== null)) return
    set({ isLoading: true, hasError: false })
    try {
      const res = await apiClient.get('/etudiant/gamification/xp')
      const xp = Number(res.data?.data?.totalXP ?? 0)
      get().setTotalXP(xp)
    } catch {
      if (isMockEnabled()) {
        get().setTotalXP(MOCK_FALLBACK_XP)
      } else {
        set({ isLoading: false, hasError: true })
      }
    }
  },

  reset: () => set({ totalXP: null, level: null, isLoading: false, hasError: false }),
}))
