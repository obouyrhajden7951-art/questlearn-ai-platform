import type { IAuthService } from './IAuthService'
import type { LoginCredentials, AuthResponse } from '@/types/auth.types'
import type { User } from '@/types/user.types'
import { storageService } from '../../../services/storage.service'

/**
 * Comptes de développement et de test officiels pour la Phase 3
 * Documentés et isolés du code UI.
 */
export const MOCK_CREDENTIALS = {
  ADMIN: {
    email: 'admin@questlearn.test',
    password: 'AdminPass123!',
    user: {
      idUtilisateur: 1,
      nom: 'Système',
      prenom: 'Administrateur',
      email: 'admin@questlearn.test',
      role: 'ADMIN' as const,
      statut: 'ACTIF' as const,
      dateCreation: '2026-01-01T08:00:00Z',
      derniereConnexion: new Date().toISOString(),
    },
  },
  STUDENT: {
    email: 'student@questlearn.test',
    password: 'StudentPass123!',
    user: {
      idUtilisateur: 2,
      nom: 'Dupont',
      prenom: 'Alex',
      email: 'student@questlearn.test',
      role: 'ETUDIANT' as const,
      statut: 'ACTIF' as const,
      dateCreation: '2026-01-15T09:30:00Z',
      derniereConnexion: new Date().toISOString(),
      soldeEtoiles: 5,
      idGroupe: 101,
      nomGroupe: 'Master Cyber & IA - Promo 2026',
    },
  },
}

/**
 * Service d'authentification simulé et isolé (Mock Authentication Service)
 * Prépare rigoureusement l'architecture pour le futur backend Laravel Sanctum.
 */
export class MockAuthService implements IAuthService {
  private readonly SIMULATED_LATENCY_MS = 400

  private async delay(ms: number = this.SIMULATED_LATENCY_MS): Promise<void> {
    return new Promise((resolve) => setTimeout(resolve, ms))
  }

  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    await this.delay()

    const emailInput = credentials.email.trim().toLowerCase()
    const passwordInput = credentials.motDePasse

    // Vérification du compte ADMIN
    if (
      (emailInput === MOCK_CREDENTIALS.ADMIN.email || emailInput === 'admin@questlearn.ai') &&
      (passwordInput === MOCK_CREDENTIALS.ADMIN.password || passwordInput === 'Admin123*')
    ) {
      const user = MOCK_CREDENTIALS.ADMIN.user
      const token = `mock_token_admin_${Date.now()}`
      storageService.setToken(token)
      storageService.setUser(user)
      return {
        token,
        utilisateur: user,
        message: 'Connexion Administrateur réussie (Environnement de test QuestLearn AI)',
      }
    }

    // Vérification du compte ÉTUDIANT
    if (
      (emailInput === MOCK_CREDENTIALS.STUDENT.email || emailInput === 'alex.dupont@etudiant.questlearn.ai') &&
      (passwordInput === MOCK_CREDENTIALS.STUDENT.password || passwordInput === 'Etudiant123*')
    ) {
      const user = MOCK_CREDENTIALS.STUDENT.user
      const token = `mock_token_student_${Date.now()}`
      storageService.setToken(token)
      storageService.setUser(user)
      return {
        token,
        utilisateur: user,
        message: 'Connexion Étudiant réussie (Environnement de test QuestLearn AI)',
      }
    }

    // Identifiants erronés
    const error = new Error('Adresse e-mail ou mot de passe incorrect. Veuillez vérifier vos identifiants.')
    ;(error as unknown as { status: number }).status = 401
    throw error
  }

  async logout(): Promise<void> {
    await this.delay(150)
    storageService.clearAll()
  }

  async getCurrentUser(): Promise<User | null> {
    const user = storageService.getUser<User>()
    const token = storageService.getToken()
    if (!token || !user) return null
    return user
  }

  async restoreSession(): Promise<AuthResponse | null> {
    const token = storageService.getToken()
    const user = storageService.getUser<User>()
    if (token && user) {
      return { token, utilisateur: user }
    }
    return null
  }

  async requestPasswordReset(email: string): Promise<{ success: boolean; message: string }> {
    await this.delay()
    // Simulation explicite sans allégation de faux envoi réel
    return {
      success: true,
      message: `Procédure de réinitialisation simulée avec succès pour l'adresse ${email}. (Mode Développement)`,
    }
  }

  async resetPassword(_payload: { token: string; email: string; password: string; password_confirmation: string }): Promise<{ success: boolean; message: string }> {
    await this.delay()
    return { success: true, message: 'Mot de passe réinitialisé (simulation, mode développement).' }
  }
}

export const mockAuthService = new MockAuthService()
