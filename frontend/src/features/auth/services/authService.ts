import type { IAuthService } from './IAuthService'
import { sanctumAuthService } from './SanctumAuthService'
import { isMockEnabled } from '@/services/api'

const loadMockAuthService = async () => (await import('./MockAuthService')).mockAuthService

const developmentMockAuthService: IAuthService = {
  async login(credentials) {
    return (await loadMockAuthService()).login(credentials)
  },
  async logout() {
    return (await loadMockAuthService()).logout()
  },
  async getCurrentUser() {
    return (await loadMockAuthService()).getCurrentUser()
  },
  async restoreSession() {
    return (await loadMockAuthService()).restoreSession()
  },
  async requestPasswordReset(email) {
    return (await loadMockAuthService()).requestPasswordReset(email)
  },
  async resetPassword() {
    return (await loadMockAuthService()).resetPassword()
  },
}

/**
 * Service d'authentification centralisé de l'application
 * Bascule automatiquement entre Laravel Sanctum et le Mock de développement selon VITE_USE_MOCK_DATA.
 */
export const authService: IAuthService = import.meta.env.PROD
  ? sanctumAuthService
  : isMockEnabled()
    ? developmentMockAuthService
    : sanctumAuthService
