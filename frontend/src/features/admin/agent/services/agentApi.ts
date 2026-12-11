import { AxiosError } from 'axios'
import { apiClient } from '@/services/api'
import type { AgentRunRequest, AgentRunResult } from '../types/agent.types'

/**
 * Service API de l'Agent IA administrateur.
 *
 * Réutilise le singleton apiClient (base URL + intercepteur Bearer existants).
 * Le délai global du client (10 s) est insuffisant pour un run de l'agent :
 * surcharge explicite à 180 s pour cette seule requête, comme le fait déjà
 * le service du chatbot étudiant.
 */

export class AgentApiError extends Error {
  constructor(
    message: string,
    readonly status?: number,
    readonly fieldErrors: Record<string, string[]> = {}
  ) {
    super(message)
    this.name = 'AgentApiError'
  }
}

export function agentApiError(error: unknown): AgentApiError {
  if (error instanceof AgentApiError) return error

  const axiosError = error as AxiosError<{
    message?: string
    errors?: Record<string, string[]>
  }>
  const status = axiosError.response?.status
  const fieldErrors = axiosError.response?.data?.errors ?? {}
  const validationMessage = Object.values(fieldErrors).flat()[0]

  if (axiosError.code === 'ECONNABORTED' || /timeout/i.test(axiosError.message ?? '')) {
    return new AgentApiError(
      'Le traitement a pris trop longtemps et a été interrompu. Réessayez avec une demande plus courte.',
      status,
      fieldErrors
    )
  }

  if (!axiosError.response) {
    return new AgentApiError(
      'Impossible de contacter le serveur. Vérifiez que le backend est démarré puis réessayez.',
      status,
      fieldErrors
    )
  }

  if (status === 401) {
    return new AgentApiError('Votre session a expiré. Reconnectez-vous.', status, fieldErrors)
  }
  if (status === 403) {
    return new AgentApiError('Accès refusé à l\'agent IA.', status, fieldErrors)
  }
  if (status === 422) {
    return new AgentApiError(
      validationMessage ?? axiosError.response.data?.message ?? 'Certaines informations sont invalides.',
      status,
      fieldErrors
    )
  }
  if (status === 503) {
    return new AgentApiError(
      axiosError.response.data?.message ?? 'L\'agent IA est temporairement indisponible. Réessayez plus tard.',
      status,
      fieldErrors
    )
  }

  return new AgentApiError(
    axiosError.response.data?.message ?? `La requête a échoué (HTTP ${status}).`,
    status,
    fieldErrors
  )
}

export const agentApi = {
  async runAgent(payload: AgentRunRequest): Promise<AgentRunResult> {
    try {
      const response = await apiClient.post<{ data: AgentRunResult }>('/admin/ai/agent/run', payload, {
        timeout: 180000,
      })
      const data = response.data?.data
      if (!data || typeof data.status !== 'string') {
        throw new AgentApiError('Réponse inattendue du service Agent IA.')
      }
      return data
    } catch (error) {
      throw agentApiError(error)
    }
  },
}
