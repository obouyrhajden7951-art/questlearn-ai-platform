import { apiClient, isMockEnabled } from './api'
import type { LoginCredentials, RegisterData, AuthResponse } from '@/types/auth.types'
import type { User } from '@/types/user.types'
import { MOCK_ADMIN_USER, MOCK_STUDENT_USER } from '@/mocks/data/users.mock'

export const authService = {
  /**
   * Connexion utilisateur
   */
  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    if (isMockEnabled()) {
      // Simulation Mock
      await new Promise((resolve) => setTimeout(resolve, 400))
      const isAdmin = credentials.email.toLowerCase().includes('admin')
      const user: User = isAdmin ? MOCK_ADMIN_USER : MOCK_STUDENT_USER
      return {
        token: `mock_jwt_token_${user.role.toLowerCase()}_${Date.now()}`,
        utilisateur: user,
        message: 'Connexion réussie (Mode Mock QuestLearn AI)',
      }
    }

    const response = await apiClient.post<AuthResponse>('/auth/login', credentials)
    return response.data
  },

  /**
   * Inscription d'un nouvel étudiant
   */
  async register(data: RegisterData): Promise<AuthResponse> {
    if (isMockEnabled()) {
      await new Promise((resolve) => setTimeout(resolve, 500))
      const newUser: User = {
        idUtilisateur: Math.floor(Math.random() * 9000) + 1000,
        nom: data.nom,
        prenom: data.prenom,
        email: data.email,
        role: data.role || 'ETUDIANT',
        statut: 'ACTIF',
        dateCreation: new Date().toISOString(),
        soldeEtoiles: 5,
      }
      return {
        token: `mock_jwt_token_register_${Date.now()}`,
        utilisateur: newUser,
        message: 'Compte créé avec succès (Mode Mock)',
      }
    }

    const response = await apiClient.post<AuthResponse>('/auth/register', data)
    return response.data
  },

  /**
   * Déconnexion
   */
  async logout(): Promise<void> {
    if (isMockEnabled()) {
      await new Promise((resolve) => setTimeout(resolve, 200))
      return
    }

    await apiClient.post('/auth/logout')
  },

  /**
   * Récupérer le profil courant (/auth/me ou /utilisateur/me)
   */
  async getCurrentUser(): Promise<User> {
    if (isMockEnabled()) {
      return MOCK_STUDENT_USER
    }

    const response = await apiClient.get<{ utilisateur: User }>('/auth/me')
    return response.data.utilisateur
  },
}
