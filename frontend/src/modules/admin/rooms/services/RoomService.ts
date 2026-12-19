import { adminFetch } from '@/services/adminFetch'
import { storageService } from '@/services/storage.service'
export interface GameRoom {
  idSalle: number
  idChapitre: number | null
  nomSalle: string
  descriptionSalleJeu?: string | null
  ordreSalleJeu: number
  typeSalle: 'NIVEAU' | 'TEST_FINAL'
  scoreMinimumSalle?: number | null
  nbActivitesObligatoires?: number | null
  activitesIndispensablesJson?: number[] | null
  deblocageSequentielDefis?: boolean
  cleRequiseCode?: string | null
  chapitre?: { idChapitre: number; titreChapitre: string; idCours: number } | null
  typesDefisActifs?: string[]
  defis?: Array<{
    idDefi: number
    titreDefi?: string | null
    typeDefi: string
    statutValidation: string
    dateRetrait?: string | null
    ordreDefi?: number
    estObligatoire?: boolean
    estCollaboratif?: boolean
    tailleEquipeMax?: number | null
  }>
}

export interface RoomPayload {
  nomSalle: string
  descriptionSalleJeu?: string
  ordreSalleJeu: number
  typeSalle: 'NIVEAU' | 'TEST_FINAL'
  idChapitre?: number | null
  scoreMinimumSalle?: number | null
  nbActivitesObligatoires?: number | null
  activitesIndispensablesJson?: number[] | null
  deblocageSequentielDefis?: boolean
  cleRequiseCode?: string | null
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

  /** Réordonne les défis d'une salle (liste complète des IDs). */
  async reordonnerDefis(idSalle: number, ordre: number[]): Promise<void> {
    const response = await adminFetch(`${this.baseUrl}/${idSalle}/defis/ordre`, {
      method: 'PUT', headers: this.headers(), body: JSON.stringify({ ordre }),
    })
    const json = await response.json().catch(() => ({}))
    if (!response.ok) throw new Error(json?.message || 'Le réordonnancement des défis a échoué.')
  }

  /** Met à jour les options d'un défi (obligatoire, collaboratif, ordre…). */
  async updateDefi(idDefi: number, payload: Record<string, unknown>): Promise<void> {
    const response = await adminFetch(`/api/admin/defis/${idDefi}`, {
      method: 'PUT', headers: this.headers(), body: JSON.stringify(payload),
    })
    const json = await response.json().catch(() => ({}))
    if (!response.ok) throw new Error(json?.message || 'La mise à jour du défi a échoué.')
  }
}
export const roomService = new RoomService()
