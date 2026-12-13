import { APP_CONFIG } from '@/lib/constants'
import { storageService } from './storage.service'

/**
 * fetch() aligné sur le client Axios principal (api.ts) :
 *  - réécrit les URL "/api/..." vers VITE_API_URL (Laravel), au lieu du serveur Vite ;
 *  - injecte le token stocké par l'application (storageService), et non une clé inventée ;
 *  - déconnecte proprement sur 401, comme apiClient.
 */
export async function adminFetch(url: string, init: RequestInit = {}): Promise<Response> {
  const base = String(APP_CONFIG.API_BASE_URL).replace(/\/+$/, '')
  const target = url.startsWith('/api/') ? `${base}${url.slice(4)}` : url

  const headers = new Headers(init.headers)
  const token = storageService.getToken()
  if (token) headers.set('Authorization', `Bearer ${token}`)
  if (!headers.has('Accept')) headers.set('Accept', 'application/json')

  const response = await fetch(target, { ...init, headers })
  if (response.status === 401) {
    storageService.clearAll()
    if (window.location.pathname !== '/login') window.location.href = '/login'
  }
  return response
}
