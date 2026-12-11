import type { LoginCredentials, AuthResponse, RegisterData } from '@/types/auth.types'
import type { User } from '@/types/user.types'

/**
 * Contrat d'interface strict pour tout fournisseur d'authentification
 * Permet d'interchanger MockAuthService et LaravelSanctumAuthService sans modifier l'UI
 */
export interface IAuthService {
  login(credentials: LoginCredentials): Promise<AuthResponse>
  logout(): Promise<void>
  getCurrentUser(): Promise<User | null>
  restoreSession(): Promise<AuthResponse | null>
  requestPasswordReset(email: string): Promise<{ success: boolean; message: string }>
  resetPassword(payload: { token: string; email: string; password: string; password_confirmation: string }): Promise<{ success: boolean; message: string }>
}
