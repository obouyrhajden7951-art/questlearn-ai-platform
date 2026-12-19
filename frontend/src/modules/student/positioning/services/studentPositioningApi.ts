import { AxiosError } from 'axios'
import { apiClient } from '@/services/api'
import type {
  CourseGateStatus,
  CurrentTestResponse,
  StudentPositioningResult,
  StudentPositioningTest,
  SubmitAnswer,
} from '../types/studentPositioning.types'

/**
 * Service API du test de positionnement étudiant.
 * Endpoints réels : /api/etudiant/positioning-test/** (groupe ETUDIANT Sanctum).
 * Aucun fallback mock : les erreurs sont propagées avec un message clair.
 */

export class StudentPositioningApiError extends Error {
  constructor(
    message: string,
    readonly status?: number,
    readonly fieldErrors: Record<string, string[]> = {}
  ) {
    super(message)
    this.name = 'StudentPositioningApiError'
  }
}

function mapError(error: unknown, fallback: string): StudentPositioningApiError {
  if (error instanceof StudentPositioningApiError) return error
  const axiosError = error as AxiosError<{ message?: string; errors?: Record<string, string[]> }>
  const status = axiosError.response?.status
  const fieldErrors = axiosError.response?.data?.errors ?? {}
  const validationMessage = Object.values(fieldErrors).flat()[0]

  if (!axiosError.response) {
    return new StudentPositioningApiError('Impossible de contacter le serveur. Vérifiez que le backend est démarré.', status, fieldErrors)
  }
  if (status === 401) return new StudentPositioningApiError('Votre session a expiré. Reconnectez-vous.', status, fieldErrors)
  if (status === 403) return new StudentPositioningApiError('Accès refusé à ce test de positionnement.', status, fieldErrors)
  if (status === 422) {
    return new StudentPositioningApiError(
      validationMessage ?? axiosError.response.data?.message ?? 'Certaines réponses sont invalides.',
      status,
      fieldErrors
    )
  }
  return new StudentPositioningApiError(
    axiosError.response.data?.message ?? fallback,
    status,
    fieldErrors
  )
}

async function getCurrentTest(): Promise<CurrentTestResponse | null> {
  try {
    const response = await apiClient.get('/etudiant/positioning-test')
    const body = response.data ?? {}
    return {
      dejaPasse: Boolean(body.deja_passe),
      dernierResultatId: body.dernier_resultat_id ?? null,
      test: body.data,
    }
  } catch (error) {
    const status = (error as AxiosError)?.response?.status
    if (status === 404) return null
    throw mapError(error, 'Impossible de récupérer votre test de positionnement.')
  }
}

async function submitTest(testId: number, reponses: SubmitAnswer[]): Promise<StudentPositioningResult> {
  try {
    const response = await apiClient.post(`/etudiant/positioning-test/${testId}/submit`, { reponses })
    return response.data.data
  } catch (error) {
    throw mapError(error, 'Impossible de soumettre vos réponses.')
  }
}

async function listMyResults(): Promise<StudentPositioningResult[]> {
  try {
    const response = await apiClient.get('/etudiant/positioning-results')
    const list = response.data?.data
    return Array.isArray(list) ? list : []
  } catch (error) {
    throw mapError(error, 'Impossible de récupérer vos résultats.')
  }
}

async function getMyResult(resultId: number): Promise<StudentPositioningResult> {
  try {
    const response = await apiClient.get(`/etudiant/positioning-results/${resultId}`)
    return response.data.data
  } catch (error) {
    throw mapError(error, 'Impossible de récupérer ce résultat.')
  }
}

/**
 * Statut du verrou « test de positionnement avant le cours » pour le groupe
 * actif de l'étudiant : requis=true uniquement si un test publié existe pour
 * son groupe/cours. Si l'étudiant l'a passé, expose son niveau estimé.
 * En cas d'erreur réseau, l'appelant doit traiter le cours comme ouvert
 * (fail-open) plutôt que bloquer à tort.
 */
async function getCourseGate(): Promise<CourseGateStatus> {
  const current = await getCurrentTest()
  if (!current) {
    return { requis: false, dejaPasse: false }
  }
  if (!current.dejaPasse) {
    return { requis: true, dejaPasse: false, titreTest: current.test.titreTestPositionnement }
  }

  let niveau: string | undefined
  let statutValidation: string | undefined
  if (current.dernierResultatId !== null) {
    try {
      const result = await getMyResult(current.dernierResultatId)
      niveau = result.niveauEstime
      statutValidation = result.statutValidation
    } catch {
      /* le niveau restera masqué, le cours reste débloqué */
    }
  }

  return {
    requis: true,
    dejaPasse: true,
    titreTest: current.test.titreTestPositionnement,
    niveau,
    statutValidation,
  }
}

export const studentPositioningApi = {
  getCurrentTest,
  submitTest,
  listMyResults,
  getMyResult,
  getCourseGate,
}
