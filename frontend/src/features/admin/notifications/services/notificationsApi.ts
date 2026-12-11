import { apiClient } from '@/services/api'
import { courseApiErrorMessage } from '../../courses/services/courseApi'

/**
 * Service API des notifications administratives.
 * Endpoints réels : /api/admin/notifications/** et /api/admin/decisions.
 */

export interface AdminNotification {
  idNotification: number
  idUtilisateurEtudiant: number
  idDefi: number | null
  idUtilisateurAdminDestinataire: number | null
  message: string
  dateCreationNotificationAdmin: string | null
  statutNotificationAdmin: string
  etudiant?: { idUtilisateur: number; nomComplet: string; email: string } | null
  defi?: { idDefi: number; titreDefi: string; idSalle: number } | null
  decision?: {
    idDecision: number
    typeDecision: string
    justification: string
    dateDecision: string | null
  } | null
}

export interface NotificationsPageResult {
  items: AdminNotification[]
  currentPage: number
  lastPage: number
  total: number
}

export type DecisionType = 'NOUVELLE_TENTATIVE' | 'DEBLOCAGE'

function rethrow(error: unknown, fallback: string): never {
  throw new Error(courseApiErrorMessage(error, fallback))
}

async function listNotifications(page = 1, perPage = 20): Promise<NotificationsPageResult> {
  try {
    const response = await apiClient.get('/admin/notifications', {
      params: { page, per_page: perPage },
    })
    const body = response.data
    const paginator = body?.data ?? {}
    const items = Array.isArray(paginator.data) ? paginator.data : Array.isArray(paginator) ? paginator : []
    return {
      items,
      currentPage: Number(paginator.current_page ?? page),
      lastPage: Number(paginator.last_page ?? 1),
      total: Number(paginator.total ?? items.length),
    }
  } catch (error) {
    return rethrow(error, 'Impossible de récupérer les notifications.')
  }
}

async function getNotification(id: number): Promise<AdminNotification> {
  try {
    const response = await apiClient.get(`/admin/notifications/${id}`)
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible de récupérer cette notification.')
  }
}

async function markAsRead(id: number): Promise<AdminNotification> {
  try {
    const response = await apiClient.patch(`/admin/notifications/${id}/read`)
    return response.data.data
  } catch (error) {
    return rethrow(error, 'Impossible de marquer la notification comme lue.')
  }
}

async function createDecision(payload: {
  idNotification: number
  typeDecision: DecisionType
  justification: string
}): Promise<unknown> {
  try {
    const response = await apiClient.post('/admin/decisions', payload)
    return response.data?.data
  } catch (error) {
    return rethrow(error, 'Impossible d\'enregistrer la décision administrative.')
  }
}

export const notificationsApi = {
  listNotifications,
  getNotification,
  markAsRead,
  createDecision,
}
