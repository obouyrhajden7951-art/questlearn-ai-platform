/**
 * CHALLENGE ATTEMPT SERVICE — QuestLearn AI
 * Phase 8 — Consultation en lecture seule des tentatives (/api/admin/tentatives)
 */

import { adminFetch } from '@/services/adminFetch'
import { storageService } from '@/services/storage.service'
import type { ChallengeAttempt } from '../types/challenges.types'
import { mockChallengeService } from './MockChallengeService'

class ChallengeAttemptService {
  private baseUrl = '/api/admin/tentatives'

  private getHeaders(): HeadersInit {
    const token = storageService.getToken() || ''
    return {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      Authorization: `Bearer ${token}`,
    }
  }

  async getAttempts(): Promise<{ data: ChallengeAttempt[]; source: 'api' | 'mock' }> {
    try {
      const res = await adminFetch(`${this.baseUrl}?per_page=100`, { headers: this.getHeaders() })
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
      const json = await res.json()
      const items = json?.data?.data || json?.data || []
      if (!Array.isArray(items) || items.length === 0) {
        return { data: await mockChallengeService.getAttempts(), source: 'mock' }
      }
      const mapped: ChallengeAttempt[] = items.map((t: any) => ({
        idTentative: t.idTentative,
        idUtilisateur: t.idUtilisateur,
        etudiantNom: t.etudiant
          ? `${t.etudiant.prenomUtilisateur} ${t.etudiant.nomUtilisateur}`
          : `Étudiant #${t.idUtilisateur}`,
        etudiantEmail: t.etudiant?.email || '',
        groupeNom: t.etudiant?.groupe || 'Groupe actif',
        idDefi: t.defi?.idDefi || 0,
        defiTitre: t.defi?.titreDefi || 'Défi',
        defiType: 'QCM',
        dateDebutTentative: t.dateDebutTentative,
        dateFinTentative: t.dateFinTentative,
        dureeSecondes: t.dateFinTentative
          ? Math.max(0, Math.round((new Date(t.dateFinTentative).getTime() - new Date(t.dateDebutTentative).getTime()) / 1000))
          : 0,
        nbEssais: t.nbEssais ?? 1,
        scoreTentative: Number(t.scoreTentative ?? 0),
        scoreMinimum: Number(t.defi?.scoreMinimum ?? 5),
        statutTentative: t.statutTentative || 'EN_COURS',
        reponses: (t.reponses || []).map((r: any) => ({
          idReponse: r.idReponse,
          idQuestion: r.idQuestion,
          questionEnonce: r.question || `Question #${r.idQuestion}`,
          reponseFournie: r.option || r.contenuReponseEtudiant || '',
          estCorrecte: Boolean(r.estCorrecte),
          pointsObtenus: Number(r.pointsObtenus ?? 0),
          numeroEssai: Number(r.numeroEssai ?? 1),
        })),
      }))
      return { data: mapped, source: 'api' }
    } catch {
      return { data: await mockChallengeService.getAttempts(), source: 'mock' }
    }
  }

  async getAttemptById(id: number): Promise<ChallengeAttempt | null> {
    try {
      const res = await adminFetch(`${this.baseUrl}/${id}`, { headers: this.getHeaders() })
      if (!res.ok) throw new Error(`HTTP ${res.status}`)
      const json = await res.json()
      const t = json?.data
      if (!t) return null
      return {
        idTentative: t.idTentative,
        idUtilisateur: t.idUtilisateur,
        etudiantNom: t.etudiant
          ? `${t.etudiant.prenomUtilisateur} ${t.etudiant.nomUtilisateur}`
          : `Étudiant #${t.idUtilisateur}`,
        etudiantEmail: t.etudiant?.email || '',
        groupeNom: 'Groupe actif',
        idDefi: t.defi?.idDefi || 0,
        defiTitre: t.defi?.titreDefi || 'Défi',
        defiType: 'QCM',
        dateDebutTentative: t.dateDebutTentative,
        dateFinTentative: t.dateFinTentative,
        dureeSecondes: 0,
        nbEssais: t.nbEssais ?? 1,
        scoreTentative: Number(t.scoreTentative ?? 0),
        scoreMinimum: Number(t.defi?.scoreMinimum ?? 5),
        statutTentative: t.statutTentative || 'EN_COURS',
        reponses: (t.reponses || []).map((r: any) => ({
          idReponse: r.idReponse,
          idQuestion: r.idQuestion,
          questionEnonce: r.question || `Question #${r.idQuestion}`,
          reponseFournie: r.option || r.contenuReponseEtudiant || '',
          estCorrecte: Boolean(r.estCorrecte),
          pointsObtenus: Number(r.pointsObtenus ?? 0),
          numeroEssai: Number(r.numeroEssai ?? 1),
        })),
      }
    } catch {
      return mockChallengeService.getAttemptById(id)
    }
  }
}

export const challengeAttemptService = new ChallengeAttemptService()
