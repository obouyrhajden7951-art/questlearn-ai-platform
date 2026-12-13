/**
 * CHALLENGE VALIDATION SERVICE — QuestLearn AI
 * Phase 8 — Séparation stricte entre :
 * 1) Validation réelle d'un défi (POST /api/admin/defis/{id}/valider & /refuser)
 * 2) Validation des livrables de challenges de groupe (Simulée en l'absence d'endpoint backend dédié)
 */

import { adminFetch } from '@/services/adminFetch'
import { storageService } from '@/services/storage.service'
import type {
  GroupChallengeSubmission,
  GroupValidationStatus,
} from '../types/challenges.types'
import { mockChallengeService } from './MockChallengeService'

class ChallengeValidationService {
  private getHeaders(): HeadersInit {
    const token = storageService.getToken() || ''
    return {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    }
  }

  /**
   * Validation réelle d'une définition de défi (A_VALIDER -> VALIDE / REFUSE)
   * Endpoint vérifié : POST /api/admin/defis/{id}/valider | /refuser
   */
  async validateChallengeDefinition(
    idDefi: number,
    decision: 'VALIDE' | 'REFUSE'
  ): Promise<{ syncedWithBackend: boolean }> {
    const endpoint =
      decision === 'VALIDE'
        ? `/api/admin/defis/${idDefi}/valider`
        : `/api/admin/defis/${idDefi}/refuser`

    try {
      const res = await adminFetch(endpoint, {
        method: 'POST',
        headers: this.getHeaders(),
      })
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
      return { syncedWithBackend: true }
    } catch {
      await mockChallengeService.updateStatus(
        idDefi,
        decision === 'VALIDE' ? 'PUBLIE' : 'REFUSE'
      )
      return { syncedWithBackend: false }
    }
  }

  /**
   * Récupère les soumissions des challenges de groupe.
   * NOTE : Aucun endpoint backend dédié aux soumissions collectives n'existe dans routes/api.php.
   * Conservé explicitement en Mock isolé conformément aux consignes.
   */
  async getGroupSubmissions(): Promise<GroupChallengeSubmission[]> {
    return mockChallengeService.getGroupSubmissions()
  }

  async decideGroupSubmission(
    idSoumission: number,
    statutValidation: GroupValidationStatus,
    commentaireAdmin?: string
  ): Promise<GroupChallengeSubmission> {
    return mockChallengeService.decideGroupSubmission(
      idSoumission,
      statutValidation,
      commentaireAdmin
    )
  }
}

export const challengeValidationService = new ChallengeValidationService()
