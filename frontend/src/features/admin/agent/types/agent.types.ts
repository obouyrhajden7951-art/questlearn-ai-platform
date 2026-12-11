/**
 * Contrats de l'API Agent IA administrateur.
 *
 * Alignés sur AgentController / AgentOrchestrator (Laravel) :
 * POST /api/admin/ai/agent/run
 * Réponse : { success, message, data: AgentRunResult }
 */

export type AgentHistoryRole = 'user' | 'assistant'

export interface AgentHistoryMessage {
  role: AgentHistoryRole
  content: string
}

export interface AgentRunRequest {
  message: string
  cours_id: number
  history?: AgentHistoryMessage[]
}

export interface AgentToolTrace {
  name: string
  status: string
  category: string | null
  duration_ms: number
}

export interface AgentRunError {
  category: string
  message: string
}

export type AgentRunStatus = 'completed' | 'error' | 'limit_reached' | 'repetitive_loop'

export interface AgentRunResult {
  status: AgentRunStatus | string
  answer: string | null
  tool_calls: AgentToolTrace[]
  created_defi_ids: number[]
  usage: {
    prompt_tokens: number
    completion_tokens: number
    total_tokens: number
  }
  run_id: string
  model: string | null
  error: AgentRunError | null
  limit?: string
}
