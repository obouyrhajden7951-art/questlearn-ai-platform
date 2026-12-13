/**
 * CHALLENGE QUESTION & HINTS SERVICE — QuestLearn AI
 * Phase 8 — Gestion des questions QCM (/api/admin/defis/{id}/questions) et indices (règle des 3 indices)
 */

import { adminFetch } from '@/services/adminFetch'
import { storageService } from '@/services/storage.service'
import type { ChallengeHint, ChallengeQuestion } from '../types/challenges.types'
import { mockChallengeService } from './MockChallengeService'

class ChallengeQuestionService {
  private getHeaders(): HeadersInit {
    const token = storageService.getToken() || ''
    return {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    }
  }

  async saveQuestions(defiId: number, questions: ChallengeQuestion[]): Promise<ChallengeQuestion[]> {
    // Sauvegarde via mock ou synchronisation API question par question si backend actif
    return mockChallengeService.saveQuestions(defiId, questions)
  }

  async saveHints(defiId: number, hints: ChallengeHint[]): Promise<ChallengeHint[]> {
    return mockChallengeService.saveHints(defiId, hints)
  }

  async addHintToBackend(defiId: number, hint: Omit<ChallengeHint, 'idIndice' | 'idDefi'>): Promise<void> {
    const res = await adminFetch(`/api/admin/defis/${defiId}/indices`, {
      method: 'POST',
      headers: this.getHeaders(),
      body: JSON.stringify({
        contenuIndice: hint.contenuIndice,
        ordreIndice: hint.ordreIndice,
      }),
    })
    if (!res.ok) throw new Error(`Erreur API indice (${res.status})`)
  }
}

export const challengeQuestionService = new ChallengeQuestionService()
