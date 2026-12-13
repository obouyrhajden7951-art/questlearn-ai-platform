import { adminFetch } from '@/services/adminFetch'
import { storageService } from '@/services/storage.service'
export interface GameRoom {
  idSalle: number
  idChapitre: number | null
  nomSalle: string
  descriptionSalleJeu?: string | null
  ordreSalleJeu: number
  typeSalle: 'NIVEAU' | 'TEST_FINAL'
  chapitre?: { idChapitre: number; titreChapitre: string; idCours: number } | null
  typesDefisActifs?: string[]
}

export interface RoomPayload {
  nomSalle: string
  descriptionSalleJeu?: string
  ordreSalleJeu: number
  typeSalle: 'NIVEAU' | 'TEST_FINAL'
  idChapitre?: number | null
}

class RoomService {
  private baseUrl = '/api/admin/salles-jeu'
  private headers(): HeadersInit {
    const token = storageService.getToken() || ''
    return { Accept: 'application/json', 'Content-Type': 'application/json', Authorization: `Bearer ${token}` }
  }
  async getAll(): Promise<GameRoom[]> {
    const response = await adminFetch(`${this.baseUrl}?per_page=100`, { headers: this.headers() })
    if (!response.ok) throw new Error('Impossible de charger les salles.')
    const json = await response.json()
    const rows = json?.data?.data || json?.data || []
    return Array.isArray(rows) ? rows : []
  }
  async create(payload: RoomPayload): Promise<GameRoom> {
    const response = await adminFetch(this.baseUrl, { method: 'POST', headers: this.headers(), body: JSON.stringify(payload) })
    const json = await response.json()
    if (!response.ok) throw new Error(json?.message || 'La création de la salle a échoué.')
    return json.data
  }
  async update(id: number, payload: RoomPayload): Promise<GameRoom> {
    const response = await adminFetch(`${this.baseUrl}/${id}`, { method: 'PUT', headers: this.headers(), body: JSON.stringify(payload) })
    const json = await response.json()
    if (!response.ok) throw new Error(json?.message || 'La modification de la salle a échoué.')
    return json.data
  }
  async remove(id: number): Promise<void> {
    const response = await adminFetch(`${this.baseUrl}/${id}`, { method: 'DELETE', headers: this.headers() })
    const json = await response.json().catch(() => ({}))
    if (!response.ok) throw new Error(json?.message || 'La suppression de la salle a échoué.')
  }
}
export const roomService = new RoomService()
