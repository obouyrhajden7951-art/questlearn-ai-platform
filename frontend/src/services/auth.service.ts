import { apiClient, isMockEnabled } from './api'
import type { LoginCredentials, RegisterData, AuthResponse, RegisterResponse } from '@/types/auth.types'
import type { User } from '@/types/user.types'
import { MOCK_ADMIN_USER, MOCK_STUDENT_USER } from '@/mocks/data/users.mock'
import { mapSanctumUser } from '@/features/auth/services/SanctumAuthService'

export const authService = {
  /**
   * Connexion utilisateur
   */
  async login(credentials: LoginCredentials): Promise<AuthResponse> {
    if (isMockEnabled()) {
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
   * Inscription d'un nouvel étudiant (statut initial EN_ATTENTE)
   */
  async register(data: RegisterData): Promise<RegisterResponse> {
    if (isMockEnabled()) {
      await new Promise((resolve) => setTimeout(resolve, 500))
      const newUser: User = {
        idUtilisateur: Math.floor(Math.random() * 9000) + 1000,
        nom: data.nom,
        prenom: data.prenom,
        email: data.email,
        telephone: data.telephone || null,
        niveauEtude: data.niveauEtude || null,
        etablissement: data.etablissement || null,
        role: 'ETUDIANT',
        statut: 'EN_ATTENTE',
        statutCompte: 'EN_ATTENTE',
        dateCreation: new Date().toISOString(),
        soldeEtoiles: 5,
      }
      return {
        utilisateur: newUser,
        message: 'Inscription enregistrée. Votre compte est en attente de validation par un administrateur.',
      }
    }

    const response = await apiClient.post<{
      message: string
      user?: any
      utilisateur?: any
      token?: string
    }>('/auth/register', {
      nomUtilisateur: data.nom.trim(),
      prenomUtilisateur: data.prenom.trim(),
      email: data.email.trim(),
      motDePasse: data.motDePasse,
      motDePasse_confirmation: data.motDePasseConfirmation,
      telephone: data.telephone?.trim() || null,
      niveauEtude: data.niveauEtude?.trim() || null,
      etablissement: data.etablissement?.trim() || null,
    })

    const rawUser = response.data.user ?? response.data.utilisateur
    return {
      message: response.data.message,
      utilisateur: mapSanctumUser(rawUser),
      token: response.data.token,
    }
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

    const response = await apiClient.get<{ utilisateur?: User; user?: User }>('/auth/me')
    return (response.data.utilisateur ?? response.data.user)!
  },
}
