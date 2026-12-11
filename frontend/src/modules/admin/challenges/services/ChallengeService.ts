/**
 * CHALLENGE SERVICE — QuestLearn AI
 * Phase 8 — Intégration API PHP (/api/admin/defis) avec fallback Mock isolé
 */

import type { Challenge, ChallengeFormData, ChallengeStatus } from '../types/challenges.types'
import { mockChallengeService } from './MockChallengeService'

class ChallengeService {
  private baseUrl = '/api/admin/defis'

  private getHeaders(): HeadersInit {
    const token = localStorage.getItem('questlearn_token') || localStorage.getItem('token') || ''
    return {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    }
  }

  private mapBackendType(typeDefi: string): Challenge['typeDefi'] {
    switch (typeDefi) {
      case 'QCM':
        return 'QCM'
      case 'VIDEO_INTERACTIVE':
        return 'VIDEO_INTERACTIVE'
      case 'DEBUG':
      case 'GLISSER_DEPOSER':
        return 'EXERCICE_PRATIQUE'
      case 'ASSOCIATION':
        return 'DEFI_GROUPE'
      default:
        return 'TEXTE_COURT'
    }
  }

  private mapToBackendType(typeDefi: Challenge['typeDefi']): string {
    switch (typeDefi) {
      case 'QCM':
        return 'QCM'
      case 'VIDEO_INTERACTIVE':
        return 'VIDEO_INTERACTIVE'
      case 'EXERCICE_PRATIQUE':
        return 'DEBUG'
      case 'DEFI_GROUPE':
        return 'ASSOCIATION'
      case 'TEXTE_COURT':
      default:
        return 'ENIGME'
    }
  }

  private mapBackendStatus(statutValidation: string): ChallengeStatus {
    switch (statutValidation) {
      case 'VALIDE':
        return 'PUBLIE'
      case 'REFUSE':
        return 'REFUSE'
      case 'A_VALIDER':
      default:
        return 'A_VALIDER'
    }
  }

  async getAll(): Promise<{ data: Challenge[]; source: 'api' | 'mock' }> {
    try {
      const res = await fetch(`${this.baseUrl}?per_page=100`, { headers: this.getHeaders() })
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
      const json = await res.json()
      const items = json?.data?.data || json?.data || []
      if (!Array.isArray(items) || items.length === 0) {
        return { data: await mockChallengeService.getAll(), source: 'mock' }
      }
      const mapped: Challenge[] = items.map((d: any) => ({
        idDefi: d.idDefi,
        idSalle: d.idSalle,
        salleNom: d.salle?.nomSalle,
        idCours: 1,
        coursTitre: d.salle?.nomSalle || 'Parcours QuestLearn',
        idChapitre: 1,
        chapitreTitre: 'Module associé',
        notions: [],
        titreDefi: d.titreDefi,
        descriptionCourte: d.consigne?.slice(0, 120) || '',
        consigne: d.consigne || '',
        objectifPedagogique: 'Maîtrise des compétences du défi',
        typeDefi: this.mapBackendType(d.typeDefi),
        difficulte: 'MOYEN',
        dureeEstimeeMinutes: 15,
        dureeMaximaleMinutes: 30,
        tentativesMax: 3,
        scoreMinimum: Number(d.scoreMinimum ?? 5),
        pointsRecompense: 100,
        criteresReussite: `Score >= ${d.scoreMinimum ?? 5}/10`,
        statut: this.mapBackendStatus(d.statutValidation),
        nbTentatives: 0,
        tauxReussite: 0,
        dateCreation: d.dateGeneration || new Date().toISOString(),
        questions: d.questions || [],
        indices: d.indices || [],
        contenuConfiguration: d.contenuConfiguration,
      }))
      return { data: mapped, source: 'api' }
    } catch {
      return { data: await mockChallengeService.getAll(), source: 'mock' }
    }
  }

  async getById(id: number): Promise<Challenge | null> {
    try {
      const res = await fetch(`${this.baseUrl}/${id}`, { headers: this.getHeaders() })
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
      const json = await res.json()
      const d = json?.data
      if (!d) return null
      return {
        idDefi: d.idDefi,
        idSalle: d.idSalle,
        salleNom: d.salle?.nomSalle,
        idCours: 1,
        coursTitre: d.salle?.nomSalle || 'Parcours QuestLearn',
        idChapitre: 1,
        chapitreTitre: 'Module associé',
        notions: [],
        titreDefi: d.titreDefi,
        descriptionCourte: d.consigne?.slice(0, 120) || '',
        consigne: d.consigne || '',
        objectifPedagogique: 'Validation des objectifs du module',
        typeDefi: this.mapBackendType(d.typeDefi),
        difficulte: 'MOYEN',
        dureeEstimeeMinutes: 15,
        dureeMaximaleMinutes: 30,
        tentativesMax: 3,
        scoreMinimum: Number(d.scoreMinimum ?? 5),
        pointsRecompense: 100,
        criteresReussite: `Score >= ${d.scoreMinimum ?? 5}/10`,
        statut: this.mapBackendStatus(d.statutValidation),
        nbTentatives: 0,
        tauxReussite: 0,
        dateCreation: d.dateGeneration || new Date().toISOString(),
        questions: d.questions || [],
        indices: d.indices || [],
        contenuConfiguration: d.contenuConfiguration,
      }
    } catch {
      return mockChallengeService.getById(id)
    }
  }

  async create(data: ChallengeFormData): Promise<Challenge> {
    try {
      const payload = {
        idSalle: data.idSalle,
        titreDefi: data.titreDefi,
        consigne: data.consigne,
        typeDefi: this.mapToBackendType(data.typeDefi),
        contenuConfiguration: JSON.stringify({
          descriptionCourte: data.descriptionCourte,
          objectifPedagogique: data.objectifPedagogique,
          difficulte: data.difficulte,
          dureeEstimeeMinutes: data.dureeEstimeeMinutes,
          dureeMaximaleMinutes: data.dureeMaximaleMinutes,
          tentativesMax: data.tentativesMax,
          pointsRecompense: data.pointsRecompense,
          criteresReussite: data.criteresReussite,
          notions: data.notions,
        }),
        scoreMinimum: data.scoreMinimum,
      }
      const res = await fetch(this.baseUrl, {
        method: 'POST',
        headers: this.getHeaders(),
        body: JSON.stringify(payload),
      })
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
      const json = await res.json()
      return (await this.getById(json.data.idDefi)) || (await mockChallengeService.create(data))
    } catch {
      return mockChallengeService.create(data)
    }
  }

  async update(id: number, data: Partial<ChallengeFormData>): Promise<Challenge> {
    try {
      const payload: Record<string, unknown> = {}
      if (data.idSalle !== undefined) payload.idSalle = data.idSalle
      if (data.titreDefi !== undefined) payload.titreDefi = data.titreDefi
      if (data.consigne !== undefined) payload.consigne = data.consigne
      if (data.typeDefi !== undefined) payload.typeDefi = this.mapToBackendType(data.typeDefi)
      if (data.scoreMinimum !== undefined) payload.scoreMinimum = data.scoreMinimum

      const res = await fetch(`${this.baseUrl}/${id}`, {
        method: 'PUT',
        headers: this.getHeaders(),
        body: JSON.stringify(payload),
      })
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
      return (await this.getById(id)) || (await mockChallengeService.update(id, data))
    } catch {
      return mockChallengeService.update(id, data)
    }
  }

  async updateStatus(id: number, statut: ChallengeStatus): Promise<Challenge> {
    try {
      if (statut === 'PUBLIE') {
        const res = await fetch(`${this.baseUrl}/${id}/valider`, {
          method: 'POST',
          headers: this.getHeaders(),
        })
        if (!res.ok) throw new Error(`HTTP ${res.status}`)
      } else if (statut === 'REFUSE') {
        const res = await fetch(`${this.baseUrl}/${id}/refuser`, {
          method: 'POST',
          headers: this.getHeaders(),
        })
        if (!res.ok) throw new Error(`HTTP ${res.status}`)
      }
      return mockChallengeService.updateStatus(id, statut)
    } catch {
      return mockChallengeService.updateStatus(id, statut)
    }
  }

  async remove(id: number): Promise<void> {
    try {
      const res = await fetch(`${this.baseUrl}/${id}`, {
        method: 'DELETE',
        headers: this.getHeaders(),
      })
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
    } catch {
      await mockChallengeService.remove(id)
    }
  }
}

export const challengeService = new ChallengeService()
