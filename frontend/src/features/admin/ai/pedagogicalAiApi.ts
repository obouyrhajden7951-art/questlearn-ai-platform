import { apiClient } from '@/services/api'

export interface CloudflareCatalogModel {
  name: string
  description: string
  jsonMode: boolean
}

export interface AiCapabilitiesResponse {
  source: string
  configured: boolean
  activeModel: string
  models: CloudflareCatalogModel[]
  quota: {
    requestsUsedToday: number
    requestsLimit: number
    tokensUsedToday: number
    tokensLimit: number
  }
}

export interface GenerateActivityPayload {
  idChapitre: number
  idLecon?: number
  idSalle?: number
  typeActivite: 'QCM' | 'VRAI_FAUX' | 'OUVERT' | 'ASSOCIATION' | 'VIDEO_INTERACTIVE' | 'DEBUG' | 'EVALUATION_CHAPITRE'
  niveauDifficulte?: 'DEBUTANT' | 'INTERMEDIAIRE' | 'AVANCE' | 'EXPERT'
  nombreQuestions?: number
  langue?: string
  dureeEstimeeMinutes?: number
  objectifs?: string[]
  urlVideo?: string
  modele?: string
  autoPublier?: boolean
}

export const pedagogicalAiApi = {
  async getCapabilities(): Promise<AiCapabilitiesResponse> {
    const res = await apiClient.get('/admin/ai/capabilities')
    return res.data?.data ?? res.data
  },

  async generateActivity(payload: GenerateActivityPayload): Promise<any> {
    const res = await apiClient.post('/admin/ai/generate-activity', payload)
    return res.data?.data ?? res.data
  },

  async regenerateDefi(idDefi: number, params: Partial<GenerateActivityPayload> = {}): Promise<any> {
    const res = await apiClient.post(`/admin/ai/defis/${idDefi}/regenerate`, params)
    return res.data?.data ?? res.data
  },

  async getHistory(idChapitre?: number): Promise<any[]> {
    const res = await apiClient.get('/admin/ai/generation-history', {
      params: idChapitre ? { idChapitre } : undefined,
    })
    return res.data?.data ?? []
  },

  async listDefis(params: Record<string, any> = {}): Promise<any> {
    const res = await apiClient.get('/admin/defis', { params })
    return res.data?.data ?? res.data
  },

  async validateDefi(idDefi: number): Promise<any> {
    const res = await apiClient.post(`/admin/defis/${idDefi}/valider`)
    return res.data?.data ?? res.data
  },

  async refuseDefi(idDefi: number, motifRefus?: string): Promise<any> {
    const res = await apiClient.post(`/admin/defis/${idDefi}/refuser`, { motifRefus })
    return res.data?.data ?? res.data
  },
}
