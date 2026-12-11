/**
 * STUDENT AI CHAT SERVICE — QuestLearn AI
 * Connecteur strict vers le pipeline RAG réel : Laravel + FastAPI + ChromaDB + Ollama.
 * Endpoints conservés :
 *  - POST /api/etudiant/ai/course-chat
 *  - GET  /api/etudiant/ai/course-conversations
 *  - GET  /api/etudiant/ai/course-conversations/{id}
 *  - POST /api/etudiant/ai/course-conversations/{id}/messages
 *  - POST /api/etudiant/ai/course-conversations/{id}/close
 *
 * IMPORTANT : Ne génère JAMAIS de réponses fictives. En cas d'indisponibilité du serveur RAG,
 * remonte l'erreur explicite pour affichage clair à l'utilisateur.
 */

import { apiClient } from '@/services/api'

export interface AIChatMessage {
  idMessage: number
  idConversation: number
  roleMessage: 'USER' | 'ASSISTANT' | 'SYSTEM' | string
  contenuMessageIA: string
  dateEnvoi: string
  sources?: Array<{
    title?: string
    excerpt?: string
    score?: number
    [key: string]: unknown
  }>
}

export interface AIChatConversation {
  idConversation: number
  idUtilisateur: number
  typeConversation: string
  idChapitre?: number | null
  idPersonnage?: number | null
  dateDebutConversationIA: string
  dateFinConversationIA?: string | null
  chapitre?: {
    idChapitre: number
    titreChapitre: string
  } | null
  messages?: AIChatMessage[]
}

export interface StartChatResult {
  conversation: AIChatConversation
  interaction?: {
    userMessage: AIChatMessage
    aiMessage: AIChatMessage
    sources: AIChatMessage['sources']
  } | null
}

function extractRagError(err: unknown): Error {
  const axiosErr = err as {
    response?: {
      status?: number
      data?: { message?: string }
    }
    message?: string
  }
  const status = axiosErr.response?.status
  const backendMsg = axiosErr.response?.data?.message

  if (status === 503) {
    return new Error(
      backendMsg ||
        'Le tuteur pédagogique IA (Laravel + FastAPI + ChromaDB + Ollama) est temporairement indisponible. Réessaie plus tard.'
    )
  }
  if (status === 401 || status === 403) {
    return new Error(
      backendMsg || 'Accès non autorisé à l’assistant pédagogique IA. Vérifie ta session.'
    )
  }
  return new Error(
    backendMsg ||
      'Impossible de contacter le service Assistant IA. Vérifie que le backend Laravel et le service RAG FastAPI/Ollama sont démarrés.'
  )
}

export const studentAIChatService = {
  async listConversations(perPage = 15): Promise<AIChatConversation[]> {
    try {
      const res = await apiClient.get('/etudiant/ai/course-conversations', {
        params: { per_page: perPage },
      })
      const raw = res.data?.data?.data ?? res.data?.data ?? []
      return Array.isArray(raw) ? raw : []
    } catch (err) {
      throw extractRagError(err)
    }
  },

  async getConversation(idConversation: number): Promise<AIChatConversation> {
    try {
      const res = await apiClient.get(`/etudiant/ai/course-conversations/${idConversation}`)
      return res.data?.data
    } catch (err) {
      throw extractRagError(err)
    }
  },

  async startConversation(payload: {
    idChapitre?: number | null
    message?: string
  }): Promise<StartChatResult> {
    try {
      const body: Record<string, unknown> = {}
      if (payload.idChapitre) body.idChapitre = payload.idChapitre
      if (payload.message?.trim()) body.message = payload.message.trim()
      const res = await apiClient.post('/etudiant/ai/course-chat', body, {
        // Ollama (CPU local) peut dépasser 60 s à froid ; aligné sur le
        // timeout Laravel (RAG_SERVICE_TIMEOUT=270 côté serveur).
        timeout: 180000,
      })
      return res.data?.data
    } catch (err) {
      throw extractRagError(err)
    }
  },

  async sendMessage(
    idConversation: number,
    message: string
  ): Promise<{
    userMessage: AIChatMessage
    aiMessage: AIChatMessage
    sources?: AIChatMessage['sources']
  }> {
    try {
      const res = await apiClient.post(
        `/etudiant/ai/course-conversations/${idConversation}/messages`,
        { message: message.trim() },
        { timeout: 180000 }
      )
      return res.data?.data
    } catch (err) {
      throw extractRagError(err)
    }
  },

  async closeConversation(idConversation: number): Promise<AIChatConversation> {
    try {
      const res = await apiClient.post(`/etudiant/ai/course-conversations/${idConversation}/close`)
      return res.data?.data
    } catch (err) {
      throw extractRagError(err)
    }
  },
}
