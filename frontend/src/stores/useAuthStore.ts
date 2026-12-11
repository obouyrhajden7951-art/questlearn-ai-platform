import { create } from 'zustand'
import type { User } from '@/types/user.types'
import type { AuthState } from '@/types/auth.types'
import { storageService } from '@/services/storage.service'
import { authService } from '@/features/auth/services/authService'

export const useAuthStore = create<AuthState>((set) => ({
  user: storageService.getUser<User>(),
  token: storageService.getToken(),
  isAuthenticated: !!storageService.getToken(),
  isLoading: false,
  error: null,

  setAuth: (user: User, token: string, rememberMe: boolean = true) => {
    storageService.setUser(user, rememberMe)
    storageService.setToken(token, rememberMe)
    set({
      user,
      token,
      isAuthenticated: true,
      isLoading: false,
      error: null,
    })
  },

  setUser: (user: User) => {
    storageService.setUser(user)
    set({ user })
  },

  setError: (error: string | null) => {
    set({ error })
  },

  logout: () => {
    authService.logout().catch(() => {})
    storageService.clearAll()
    set({
      user: null,
      token: null,
      isAuthenticated: false,
      isLoading: false,
      error: null,
    })
  },

  restoreSession: async () => {
    const token = storageService.getToken()
    const user = storageService.getUser<User>()

    if (token && user) {
      set({ user, token, isAuthenticated: true, isLoading: false, error: null })
      return true
    }

    set({ user: null, token: null, isAuthenticated: false, isLoading: false })
    return false
  },
}))
