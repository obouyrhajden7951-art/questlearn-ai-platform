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
import { storageService } from '@/services/storage.service'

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

  /**
   * Streaming progressif (SSE Laravel → FastAPI → Ollama) : les tokens sont relayés
   * via onToken au fil de la génération. Le token Sanctum ne quitte jamais le navigateur
   * autrement que vers notre propre API (jamais directement vers Ollama/FastAPI).
   * En cas d'échec AVANT le premier token, l'appelant doit retomber sur sendMessage().
   */
  async sendMessageStream(
    idConversation: number,
    message: string,
    handlers: {
      onToken: (content: string) => void
      onSources?: (sources: AIChatMessage['sources']) => void
      signal?: AbortSignal
    }
  ): Promise<{
    userMessage: AIChatMessage
    aiMessage: AIChatMessage
    sources?: AIChatMessage['sources']
    metrics?: Record<string, unknown>
    fullText: string
  }> {
    const baseURL = (apiClient.defaults.baseURL ?? '').replace(/\/$/, '')
    const token = storageService.getToken()
    let receivedToken = false
    let fullText = ''

    const response = await fetch(
      `${baseURL}/etudiant/ai/course-conversations/${idConversation}/messages/stream`,
      {
        method: 'POST',
        headers: {
          Accept: 'text/event-stream',
          'Content-Type': 'application/json',
          ...(token ? { Authorization: `Bearer ${token}` } : {}),
        },
        body: JSON.stringify({ message: message.trim() }),
        signal: handlers.signal,
      }
    )

    if (!response.ok || !response.body) {
      const data = await response.json().catch(() => ({}))
      const backendMsg = (data as { message?: string })?.message
      const err = new Error(
        response.status === 503
          ? (backendMsg || 'Le tuteur pédagogique IA est temporairement indisponible. Réessaie plus tard.')
          : (backendMsg || 'Impossible de contacter le service Assistant IA.')
      )
      throw Object.assign(err, { receivedToken })
    }

    const reader = response.body.getReader()
    const decoder = new TextDecoder()
    let buffer = ''
    let donePayload: { userMessage: AIChatMessage; aiMessage: AIChatMessage; sources?: AIChatMessage['sources']; metrics?: Record<string, unknown> } | null = null

    const handleBlock = (block: string) => {
      for (const line of block.split('\n')) {
        if (!line.startsWith('data:')) continue
        let event: any
        try { event = JSON.parse(line.slice(5).trim()) } catch { continue }
        if (event.type === 'token') {
          receivedToken = true
          fullText += event.content ?? ''
          handlers.onToken(event.content ?? '')
        } else if (event.type === 'sources') {
          handlers.onSources?.(event.sources)
        } else if (event.type === 'done') {
          donePayload = event
        } else if (event.type === 'error') {
          throw Object.assign(new Error(event.message || 'Le tuteur pédagogique est temporairement indisponible.'), { receivedToken })
        }
      }
    }

    for (;;) {
      const { done, value } = await reader.read()
      if (done) break
      buffer += decoder.decode(value, { stream: true })
      let idx: number
      while ((idx = buffer.indexOf('\n\n')) >= 0) {
        handleBlock(buffer.slice(0, idx))
        buffer = buffer.slice(idx + 2)
      }
    }
    if (buffer.trim()) handleBlock(buffer)

    if (!donePayload) {
      throw Object.assign(new Error('La réponse du tuteur est arrivée incomplète. Réessaie dans un instant.'), { receivedToken })
    }

    return { ...(donePayload as any), fullText }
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
