import axios, { AxiosError, type InternalAxiosRequestConfig } from 'axios'
import { APP_CONFIG } from '../lib/constants'
import { storageService } from './storage.service'

/**
 * Client Axios principal
 */
export const apiClient = axios.create({
  baseURL: APP_CONFIG.API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    Accept: 'application/json',
  },
  timeout: 10000,
})

// Intercepteur de requête : injection du token Bearer
apiClient.interceptors.request.use(
  (config: InternalAxiosRequestConfig) => {
    const token = storageService.getToken()
    if (token && config.headers) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => Promise.reject(error)
)

// Intercepteur de réponse : gestion globale des erreurs
apiClient.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    if (error.response?.status === 401) {
      // Déconnexion automatique si token expiré ou invalide
      storageService.clearAll()
      if (window.location.pathname !== '/login') {
        window.location.href = '/login'
      }
    }
    return Promise.reject(error)
  }
)

/**
 * Flag permettant de basculer instantanément entre Mock et API live
 */
export const isMockEnabled = (): boolean => {
  return APP_CONFIG.USE_MOCK_DATA
}
