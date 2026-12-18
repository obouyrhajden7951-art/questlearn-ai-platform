import { apiClient } from '@/services/api'
import { courseApiErrorMessage } from '../../courses/services/courseApi'
import type {
  AdminQuestionPayload,
  AdminQuestionTest,
  AdminResultatPositionnement,
  AdminTestPayload,
  AdminTestPositionnement,
  DiagnosticStatut,
} from '../types/positioning.types'

/**
 * Service API d'administration des tests de positionnement.
 * Endpoints réels : /api/admin/positioning-tests/** (groupe ADMIN Sanctum).
 */

function rethrow(error: unknown, fallback: string): never {
  throw new Error(courseApiErrorMessage(error, fallback))
}

async function listTests(): Promise<AdminTestPositionnement[]> {
  try {
    const response = await apiClient.get('/admin/positioning-tests')
    const body = response.data
    const list = body?.data ?? body
    return Array.isArray(list) ? list : []
  } catch (error) {
    return rethrow(error, 'Impossible de récupérer les tests de positionnement.')
  }
}

async function getTest(id: number): Promise<AdminTestPositionnement> {
  try {
    const response = await apiClient.get(`/admin/positioning-tests/${id}`)
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible de récupérer ce test de positionnement.')
  }
}

async function createTest(payload: AdminTestPayload): Promise<AdminTestPositionnement> {
  try {
    const response = await apiClient.post('/admin/positioning-tests', payload)
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible de créer le test de positionnement.')
  }
}

async function updateTest(id: number, payload: Partial<AdminTestPayload>): Promise<AdminTestPositionnement> {
  try {
    const response = await apiClient.put(`/admin/positioning-tests/${id}`, payload)
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible de mettre à jour le test de positionnement.')
  }
}

async function deleteTest(id: number): Promise<void> {
  try {
    await apiClient.delete(`/admin/positioning-tests/${id}`)
  } catch (error) {
    return rethrow(error, 'Impossible de supprimer le test de positionnement.')
  }
}

async function addQuestion(testId: number, payload: AdminQuestionPayload): Promise<AdminQuestionTest> {
  try {
    const response = await apiClient.post(`/admin/positioning-tests/${testId}/questions`, payload)
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible d\'ajouter la question.')
  }
}

async function updateQuestion(testId: number, questionId: number, payload: AdminQuestionPayload): Promise<AdminQuestionTest> {
  try {
    const response = await apiClient.put(`/admin/positioning-tests/${testId}/questions/${questionId}`, payload)
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible de modifier la question.')
  }
}

async function deleteQuestion(testId: number, questionId: number): Promise<void> {
  try {
    await apiClient.delete(`/admin/positioning-tests/${testId}/questions/${questionId}`)
  } catch (error) {
    return rethrow(error, 'Impossible de supprimer la question.')
  }
}

async function listResults(testId: number): Promise<AdminResultatPositionnement[]> {
  try {
    const response = await apiClient.get(`/admin/positioning-tests/${testId}/results`)
    const body = response.data
    const raw = body?.resultats?.data ?? body?.resultats ?? body?.data?.resultats ?? []
    return Array.isArray(raw) ? raw : []
  } catch (error) {
    return rethrow(error, 'Impossible de récupérer les résultats des étudiants.')
  }
}

async function getStudentResult(testId: number, studentId: number): Promise<AdminResultatPositionnement> {
  try {
    const response = await apiClient.get(`/admin/positioning-tests/${testId}/results/${studentId}`)
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible de récupérer le détail du diagnostic.')
  }
}

async function validateDiagnostic(
  testId: number,
  studentId: number,
  payload: { statutValidation: Exclude<DiagnosticStatut, 'EN_ATTENTE'>; commentaireAdmin?: string | null }
): Promise<AdminResultatPositionnement> {
  try {
    const response = await apiClient.put(
      `/admin/positioning-tests/${testId}/results/${studentId}/validation`,
      payload
    )
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible d\'enregistrer la validation du diagnostic.')
  }
}

export interface AiDraftOption {
  texteOptionTest: string
  estCorrecteOptionTest: boolean
}

export interface AiDraftQuestion {
  enonceQuestionTest: string
  typeQuestionTest: string
  options: AiDraftOption[]
}

export interface AiDraftSource {
  title?: string
  excerpt?: string
  [key: string]: unknown
}

export interface AiGenerationResult {
  questions: AiDraftQuestion[]
  source: string
  sources: AiDraftSource[]
}

async function generateAiQuestions(payload: {
  theme: string
  nombreQuestions?: number
  contexte?: string
  idChapitre?: number
}): Promise<AiGenerationResult> {
  try {
    const response = await apiClient.post('/admin/positioning-tests/generate-questions', payload, { timeout: 240000 })
    return {
      questions: Array.isArray(response.data?.questions) ? response.data.questions : [],
      source: response.data?.source ?? 'cloudflare',
      sources: Array.isArray(response.data?.sources) ? response.data.sources : [],
    }
  } catch (error) {
    return rethrow(error, 'La génération IA des questions a échoué (Cloudflare Workers AI).')
  }
}

export const positioningApi = {
  generateAiQuestions,
  listTests,
  getTest,
  createTest,
  updateTest,
  deleteTest,
  addQuestion,
  updateQuestion,
  deleteQuestion,
  listResults,
  getStudentResult,
  validateDiagnostic,
}
