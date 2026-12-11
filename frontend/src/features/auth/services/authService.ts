import type { IAuthService } from './IAuthService'
import { mockAuthService } from './MockAuthService'
import { sanctumAuthService } from './SanctumAuthService'
import { isMockEnabled } from '@/services/api'

/**
 * Service d'authentification centralisé de l'application
 * Bascule automatiquement entre Laravel Sanctum et le Mock de développement selon VITE_USE_MOCK_DATA.
 */
export const authService: IAuthService = isMockEnabled() ? mockAuthService : sanctumAuthService
