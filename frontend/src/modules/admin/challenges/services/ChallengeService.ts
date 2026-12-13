/**
 * CHALLENGE SERVICE — QuestLearn AI
 * Phase 8 — Intégration API PHP (/api/admin/defis) avec fallback Mock isolé
 */

import { adminFetch } from '@/services/adminFetch'
import { storageService } from '@/services/storage.service'
import type { Challenge, ChallengeFormData, ChallengeStatus } from '../types/challenges.types'
import { mockChallengeService } from './MockChallengeService'
import { APP_CONFIG } from '@/lib/constants'

/** En mode API réelle, on ne masque jamais une erreur par des données fictives. */
const isMockMode = (): boolean => APP_CONFIG.USE_MOCK_DATA

async function readError(res: Response): Promise<Error> {
  const json = await res.json().catch(() => null)
  const details = json?.errors ? Object.values(json.errors).flat().join(' ') : ''
  return new Error(json?.message ? `${json.message} ${details}`.trim() : `Erreur HTTP ${res.status}`)
}

class ChallengeService {
  private baseUrl = '/api/admin/defis'

  private getHeaders(): HeadersInit {
    const token = storageService.getToken() || ''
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
      const res = await adminFetch(`${this.baseUrl}?per_page=100`, { headers: this.getHeaders() })
      if (!res.ok) throw await readError(res)
      const json = await res.json()
      const items = json?.data?.data || json?.data || []
      if (!Array.isArray(items)) {
        return { data: [], source: 'api' }
      }
      if (items.length === 0 && isMockMode()) {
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
    } catch (error) {
      if (!isMockMode()) throw error
      return { data: await mockChallengeService.getAll(), source: 'mock' }
    }
  }

  async getById(id: number): Promise<Challenge | null> {
    try {
      const res = await adminFetch(`${this.baseUrl}/${id}`, { headers: this.getHeaders() })
      if (!res.ok) throw await readError(res)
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
    } catch (error) {
      if (!isMockMode()) throw error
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
      const res = await adminFetch(this.baseUrl, {
        method: 'POST',
        headers: this.getHeaders(),
        body: JSON.stringify(payload),
      })
      if (!res.ok) throw await readError(res)
      const json = await res.json()
      const created = await this.getById(json.data.idDefi)
      if (created) return created
      if (!isMockMode()) throw new Error('Défi créé mais impossible à relire.')
      return mockChallengeService.create(data)
    } catch (error) {
      if (!isMockMode()) throw error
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

      const res = await adminFetch(`${this.baseUrl}/${id}`, {
        method: 'PUT',
        headers: this.getHeaders(),
        body: JSON.stringify(payload),
      })
      if (!res.ok) throw await readError(res)
      const updated = await this.getById(id)
      if (updated) return updated
      if (!isMockMode()) throw new Error('Défi modifié mais impossible à relire.')
      return mockChallengeService.update(id, data)
    } catch (error) {
      if (!isMockMode()) throw error
      return mockChallengeService.update(id, data)
    }
  }

  async updateStatus(id: number, statut: ChallengeStatus): Promise<Challenge> {
    try {
      if (statut === 'PUBLIE') {
        const res = await adminFetch(`${this.baseUrl}/${id}/valider`, {
          method: 'POST',
          headers: this.getHeaders(),
        })
        if (!res.ok) throw await readError(res)
      } else if (statut === 'REFUSE') {
        const res = await adminFetch(`${this.baseUrl}/${id}/refuser`, {
          method: 'POST',
          headers: this.getHeaders(),
        })
        if (!res.ok) throw await readError(res)
      }
      if (!isMockMode()) {
        const fresh = await this.getById(id)
        if (fresh) return fresh
        throw new Error('Statut modifié mais défi introuvable.')
      }
      return mockChallengeService.updateStatus(id, statut)
    } catch (error) {
      if (!isMockMode()) throw error
      return mockChallengeService.updateStatus(id, statut)
    }
  }

  async remove(id: number): Promise<void> {
    try {
      const res = await adminFetch(`${this.baseUrl}/${id}`, {
        method: 'DELETE',
        headers: this.getHeaders(),
      })
      if (!res.ok) throw await readError(res)
    } catch (error) {
      if (!isMockMode()) throw error
      await mockChallengeService.remove(id)
    }
  }

  /**
   * Génère un brouillon de défi QCM par IA (POST /admin/defis/generer).
   * Le défi est créé avec le statut A_VALIDER ; il faut ensuite le valider.
   */
  async generate(params: {
    idSalle: number
    nombreQuestions?: number
    difficulte?: 'FACILE' | 'MOYENNE' | 'DIFFICILE'
    idLecon?: number
  }): Promise<Challenge | null> {
    const res = await adminFetch(`${this.baseUrl}/generer`, {
      method: 'POST',
      headers: this.getHeaders(),
      body: JSON.stringify({ ...params, typeDefi: 'QCM' }),
    })
    if (!res.ok) {
      const base = await readError(res)
      const hint: Record<number, string> = {
        503: 'Le fournisseur IA est indisponible ou non configuré (vérifie AI_API_KEY et AI_MODEL dans le .env).',
        502: 'L’IA a renvoyé une réponse inexploitable. Réessaie.',
        409: 'Cette salle possède déjà un défi.',
      }
      throw new Error(hint[res.status] ?? base.message)
    }
    const json = await res.json()
    return this.getById(json.data.idDefi)
  }
}

export const challengeService = new ChallengeService()
