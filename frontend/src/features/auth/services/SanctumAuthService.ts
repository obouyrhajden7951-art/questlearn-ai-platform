import type { IAuthService } from './IAuthService'
import type { LoginCredentials, AuthResponse } from '@/types/auth.types'
import type { User } from '@/types/user.types'
import { apiClient } from '@/services/api'
import { storageService } from '@/services/storage.service'

interface LaravelUserPayload {
  idUtilisateur: number
  nomUtilisateur?: string
  nom?: string
  prenomUtilisateur?: string
  prenom?: string
  email: string
  role: 'ADMIN' | 'ETUDIANT'
  statut?: 'ACTIF' | 'INACTIF' | 'SUSPENDU'
  dateCreation?: string
  derniereConnexion?: string | null
  soldeEtoiles?: number
  idGroupe?: number | null
  nomGroupe?: string | null
}

export function mapSanctumUser(payload: LaravelUserPayload): User {
  return {
    idUtilisateur: payload.idUtilisateur,
    nom: payload.nomUtilisateur ?? payload.nom ?? '',
    prenom: payload.prenomUtilisateur ?? payload.prenom ?? '',
    email: payload.email,
    role: payload.role,
    statut: payload.statut ?? 'ACTIF',
    dateCreation: payload.dateCreation,
    derniereConnexion: payload.derniereConnexion ?? null,
    soldeEtoiles: payload.soldeEtoiles,
    idGroupe: payload.idGroupe ?? null,
    nomGroupe: payload.nomGroupe ?? null,
  }
}

function extractApiError(err: unknown, fallbackMessage: string): Error {
  const axiosErr = err as {
    response?: {
      status?: number
      data?: {
        message?: string
        errors?: Record<string, string[]>
      }
    }
    message?: string
  }
  const validationErrors = axiosErr.response?.data?.errors
  const firstValidationMsg = validationErrors
    ? Object.values(validationErrors).flat()[0]
    : undefined

  const msg = firstValidationMsg || axiosErr.response?.data?.message || axiosErr.message || fallbackMessage
  const error = new Error(msg)
  ;(error as unknown as { status?: number }).status = axiosErr.response?.status
  return error
}

/**
 * Service d'authentification réel connecté à Laravel Sanctum (/api/auth/*)
 */
export class SanctumAuthService implements IAuthService {
  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    try {
      const response = await apiClient.post<{
        message?: string
        token: string
        user?: LaravelUserPayload
        utilisateur?: LaravelUserPayload
      }>('/auth/login', {
        email: credentials.email.trim(),
        motDePasse: credentials.motDePasse,
      })

      const rawUser = response.data.user ?? response.data.utilisateur
      if (!response.data.token || !rawUser) {
        throw new Error('Réponse d’authentification invalide du serveur.')
      }

      const utilisateur = mapSanctumUser(rawUser)
      const rememberMe = credentials.rememberMe ?? true
      storageService.setToken(response.data.token, rememberMe)
      storageService.setUser(utilisateur, rememberMe)

      return {
        token: response.data.token,
        utilisateur,
        message: response.data.message,
      }
    } catch (err) {
      throw extractApiError(err, 'Identifiants invalides ou serveur indisponible.')
    }
  }

  async logout(): Promise<void> {
    try {
      await apiClient.post('/auth/logout')
    } finally {
      storageService.clearAll()
    }
  }

  async getCurrentUser(): Promise<User | null> {
    const token = storageService.getToken()
    if (!token) return null
    try {
      const response = await apiClient.get<{
        user?: LaravelUserPayload
        utilisateur?: LaravelUserPayload
        data?: LaravelUserPayload
      }>('/auth/me')
      const rawUser = response.data.user ?? response.data.utilisateur ?? response.data.data
      if (!rawUser) return null
      const user = mapSanctumUser(rawUser)
      storageService.setUser(user)
      return user
    } catch {
      return null
    }
  }

  async restoreSession(): Promise<AuthResponse | null> {
    const token = storageService.getToken()
    if (!token) return null
    const user = await this.getCurrentUser()
    if (!user) return null
    return { token, utilisateur: user }
  }

  async requestPasswordReset(email: string): Promise<{ success: boolean; message: string }> {
    try {
      const response = await apiClient.post('/auth/forgot-password', { email })
      return { success: true, message: response.data?.message ?? 'Si un compte existe pour cet e-mail, un lien de réinitialisation a été envoyé.' }
    } catch (err) {
      throw extractApiError(err, 'Impossible d’envoyer l’e-mail de réinitialisation.')
    }
  }

  async resetPassword(payload: { token: string; email: string; password: string; password_confirmation: string }): Promise<{ success: boolean; message: string }> {
    try {
      const response = await apiClient.post('/auth/reset-password', payload)
      return { success: true, message: response.data?.message ?? 'Mot de passe réinitialisé avec succès.' }
    } catch (err) {
      throw extractApiError(err, 'Le lien de réinitialisation est invalide ou expiré.')
    }
  }
}

export const sanctumAuthService = new SanctumAuthService()
