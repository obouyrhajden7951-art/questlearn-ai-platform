import type { User, UserRole, UserStatus } from '@/types/user.types'

export interface LoginCredentials {
  email: string
  motDePasse: string
  rememberMe?: boolean
}

export interface RegisterData {
  nom: string
  prenom: string
  email: string
  motDePasse: string
  motDePasseConfirmation: string
  telephone?: string
  niveauEtude?: string
  etablissement?: string
  role?: UserRole
}

export interface AuthResponse {
  token: string
  utilisateur: User
  message?: string
}

export interface RegisterResponse {
  message: string
  utilisateur: User
  token?: string
}

export interface AuthError {
  message: string
  code?: string
  fieldErrors?: Record<string, string[]>
}

export interface AuthState {
  user: User | null
  token: string | null
  isAuthenticated: boolean
  isLoading: boolean
  error: string | null
  setAuth: (user: User, token: string, rememberMe?: boolean) => void
  setUser: (user: User) => void
  setError: (error: string | null) => void
  logout: () => void
  restoreSession: () => Promise<boolean>
}
