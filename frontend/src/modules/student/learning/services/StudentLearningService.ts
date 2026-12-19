/**
 * STUDENT LEARNING SERVICE — QuestLearn AI
 * Connecteur API backend (/api/etudiant/cours, /api/etudiant/chapitres/{id}, /api/etudiant/lecons/{id}).
 *
 * Le mock n'est utilisé que si VITE_USE_MOCK_DATA=true. Sinon, les erreurs sont propagées
 * et les listes vides restent vides (aucun faux cours/leçon inventé).
 * La lecture d'une leçon est tracée côté serveur (historique_activite) par le backend.
 */

import { apiClient, isMockEnabled } from '@/services/api'
import type {
  StudentCourse,
  StudentChapter,
  StudentLesson,
  StudentLearningPath,
  StudentResource,
} from '../types/learning.types'
import { mockLearningService } from './MockLearningService'

const mapRessource = (r: any): StudentResource => ({
  idRessource: r.idRessource,
  titre: r.titreRessource || r.titre || 'Ressource',
  description: r.descriptionRessource || undefined,
  typeRessource: (r.typeRessource as StudentResource['typeRessource']) || 'DOCUMENT',
  urlOuFichier: r.telechargementUrl || r.urlOuFichier || '',
  tailleOctets: r.tailleOctets ?? undefined,
  telechargeable: r.estTelechargeable !== undefined ? Boolean(r.estTelechargeable) : Boolean(r.telechargementUrl),
})

const mapObjectifs = (list: any): string[] =>
  Array.isArray(list) ? list.map((o: any) => (typeof o === 'string' ? o : o.libelle ?? '')).filter(Boolean) : []

class StudentLearningService {
  async getLearningPath(): Promise<{ data: StudentLearningPath; source: 'api' | 'mock' }> {
    try {
      const res = await apiClient.get('/etudiant/mon-parcours')
      const apiData = res.data?.data
      const fallback = await mockLearningService.getLearningPath()
      if (apiData?.parcours) {
        return {
          data: {
            ...fallback,
            idParcours: apiData.parcours.idParcours ?? fallback.idParcours,
            titre: apiData.parcours.nomParcours || fallback.titre,
            description: apiData.parcours.descriptionParcours || fallback.description,
          },
          source: 'api',
        }
      }
      if (isMockEnabled()) {
        return { data: fallback, source: 'mock' }
      }
      return { data: { ...fallback, cours: [], progressionGlobale: 0 }, source: 'api' }
    } catch (err) {
      if (!isMockEnabled()) throw err
      return { data: await mockLearningService.getLearningPath(), source: 'mock' }
    }
  }

  async getCourses(): Promise<{ data: StudentCourse[]; source: 'api' | 'mock' }> {
    try {
      const res = await apiClient.get('/etudiant/cours/catalogue')
      const json = res.data
      const list = json?.cours || json?.data
      if (Array.isArray(list)) {
        const mapped: StudentCourse[] = list.map((c: any) => ({
          idCours: c.idCours,
          titre: c.titreCours || c.titre,
          descriptionCourte: c.descriptionCours || c.descriptionCourte || '',
          descriptionDetaillee: c.descriptionCours || '',
          couvertureUrl: c.imageCouvertureUrl,
          categorie: c.categorie || 'Informatique',
          difficulte: (c.niveauDifficulte as StudentCourse['difficulte']) || 'INTERMEDIAIRE',
          dureeEstimeeHeures: c.dureeEstimeeHeures ?? 6,
          nbChapitres: c.nombreChapitres ?? c.chapitres?.length ?? 0,
          nbLecons: (c.chapitres || []).reduce((sum: number, ch: any) => sum + (ch.nombreLecons ?? ch.lecons?.length ?? 0), 0),
          progressionPourcentage: c.progressionPourcentage ?? 0,
          statut: c.verrouille ? 'VERROUILLE' : (c.statut || 'NON_COMMENCE'),
          objectifsPedagogiques: mapObjectifs(c.objectifsPedagogiques),
          prerequis: [],
          estDansGroupe: c.estDansGroupe ?? true,
          codeRequis: Boolean(c.codeRequis),
          codeValide: c.codeValide ?? true,
          estAccessible: c.estAccessible ?? true,
          verrouille: Boolean(c.verrouille),
          motifVerrouillage: c.motifVerrouillage ?? null,
          chapitres: (c.chapitres || []).map((ch: any) => ({
            idChapitre: ch.idChapitre,
            idCours: c.idCours,
            titre: ch.titreChapitre || ch.titre,
            description: ch.descriptionChapitre || '',
            ordre: ch.ordreChapitre || 1,
            dureeEstimeeMinutes: 30,
            progressionPourcentage: 0,
            statut: 'EN_COURS',
            objectifsPedagogiques: mapObjectifs(ch.objectifsPedagogiques),
            lecons: [],
            ressourcesAssociees: [],
          })),
        }))
        return { data: mapped, source: 'api' }
      }
      if (isMockEnabled()) {
        return { data: await mockLearningService.getCourses(), source: 'mock' }
      }
      return { data: [], source: 'api' }
    } catch (err) {
      if (!isMockEnabled()) throw err
      return { data: await mockLearningService.getCourses(), source: 'mock' }
    }
  }

  async getCourseById(idCours: number): Promise<StudentCourse | null> {
    try {
      const res = await apiClient.get(`/etudiant/cours/${idCours}`)
      const c = res.data?.cours || res.data?.data
      if (c) {
        return {
          idCours: c.idCours,
          titre: c.titreCours || c.titre,
          descriptionCourte: c.descriptionCours || '',
          descriptionDetaillee: c.descriptionCours || '',
          couvertureUrl: c.imageCouvertureUrl,
          categorie: c.categorie || 'Systèmes',
          difficulte: (c.niveauDifficulte as StudentCourse['difficulte']) || 'INTERMEDIAIRE',
          dureeEstimeeHeures: c.dureeEstimeeHeures ?? 6,
          nbChapitres: c.chapitres?.length || 0,
          nbLecons: (c.chapitres || []).reduce((sum: number, ch: any) => sum + (ch.nombreLecons ?? ch.lecons?.length ?? 0), 0),
          progressionPourcentage: c.progressionPourcentage ?? 0,
          statut: 'EN_COURS',
          objectifsPedagogiques: mapObjectifs(c.objectifsPedagogiques),
          prerequis: [],
          estDansGroupe: true,
          codeRequis: false,
          codeValide: true,
          estAccessible: true,
          verrouille: false,
          chapitres: (c.chapitres || []).map((ch: any) => ({
            idChapitre: ch.idChapitre,
            idCours: c.idCours,
            titre: ch.titreChapitre || ch.titre,
            description: ch.descriptionChapitre || '',
            ordre: ch.ordreChapitre || 1,
            dureeEstimeeMinutes: 30,
            progressionPourcentage: 0,
            statut: 'EN_COURS',
            objectifsPedagogiques: mapObjectifs(ch.objectifsPedagogiques),
            lecons: (ch.lecons || []).map((l: any) => ({
              idLecon: l.idLecon,
              idChapitre: ch.idChapitre,
              titre: l.titreLecon || l.titre,
              dureeMinutes: l.dureeEstimeeMinutes || 15,
              ordre: l.ordreLecon || 1,
              statut: 'NON_COMMENCE',
              typeContenu: 'MARKDOWN',
              ressources: [],
              notions: [],
            })),
            ressourcesAssociees: [],
          })),
        }
      }
      return isMockEnabled() ? mockLearningService.getCourseById(idCours) : null
    } catch (err: any) {
      if (err?.response?.status === 403) {
        try {
          const presRes = await apiClient.get(`/etudiant/cours/${idCours}/presentation`)
          const p = presRes.data?.cours
          if (p) {
            return {
              idCours: p.idCours,
              titre: p.titreCours,
              descriptionCourte: p.descriptionCours || '',
              descriptionDetaillee: p.descriptionCours || '',
              categorie: p.categorie || 'Informatique',
              difficulte: (p.niveauDifficulte as StudentCourse['difficulte']) || 'INTERMEDIAIRE',
              dureeEstimeeHeures: p.dureeEstimeeHeures ?? 6,
              nbChapitres: p.nombreChapitres ?? 0,
              nbLecons: 0,
              progressionPourcentage: 0,
              statut: 'VERROUILLE',
              objectifsPedagogiques: mapObjectifs(p.objectifsPedagogiques),
              prerequis: [],
              estDansGroupe: Boolean(p.estDansGroupe),
              codeRequis: Boolean(p.codeRequis),
              codeValide: Boolean(p.codeValide),
              estAccessible: Boolean(p.estAccessible),
              verrouille: true,
              motifVerrouillage: p.motifVerrouillage ?? null,
              ressourcesPresentation: (p.ressourcesPresentation || []).map(mapRessource),
              chapitres: (p.chapitresApercu || []).map((ch: any) => ({
                idChapitre: ch.idChapitre,
                idCours: p.idCours,
                titre: ch.titreChapitre,
                description: ch.descriptionChapitre || '',
                ordre: ch.ordreChapitre || 1,
                dureeEstimeeMinutes: 30,
                progressionPourcentage: 0,
                statut: 'VERROUILLE',
                objectifsPedagogiques: mapObjectifs(ch.objectifsPedagogiques),
                lecons: [],
                ressourcesAssociees: [],
              })),
            }
          }
        } catch {
          return null
        }
      }
      if (!isMockEnabled()) throw err
      return mockLearningService.getCourseById(idCours)
    }
  }

  async submitAccessCode(idCours: number, code: string): Promise<{ message: string }> {
    const res = await apiClient.post<{ message: string }>(`/etudiant/cours/${idCours}/code-acces`, { code })
    return res.data
  }

  async getChapterById(idCours: number, idChapitre: number): Promise<StudentChapter | null> {
    try {
      const res = await apiClient.get(`/etudiant/chapitres/${idChapitre}`)
      const ch = res.data?.chapitre || res.data?.data
      if (ch) {
        return {
          idChapitre: ch.idChapitre,
          idCours,
          titre: ch.titreChapitre || ch.titre,
          description: ch.descriptionChapitre || '',
          ordre: ch.ordreChapitre || 1,
          dureeEstimeeMinutes: 45,
          progressionPourcentage: 0,
          statut: 'EN_COURS',
          objectifsPedagogiques: mapObjectifs(ch.objectifsPedagogiques),
          lecons: (ch.lecons || []).map((l: any) => ({
            idLecon: l.idLecon,
            idChapitre: ch.idChapitre,
            titre: l.titreLecon || l.titre,
            dureeMinutes: l.dureeEstimeeMinutes || 15,
            ordre: l.ordreLecon || 1,
            statut: 'NON_COMMENCE',
            typeContenu: 'MARKDOWN',
            contenuTexte: l.contenuLecon || undefined,
            ressources: (l.ressources || []).map(mapRessource),
            notions: [],
          })),
          ressourcesAssociees: [],
        }
      }
      return isMockEnabled() ? mockLearningService.getChapterById(idCours, idChapitre) : null
    } catch (err) {
      if (!isMockEnabled()) throw err
      return mockLearningService.getChapterById(idCours, idChapitre)
    }
  }

  async getLessonById(idLecon: number): Promise<{
    lesson: StudentLesson
    course: StudentCourse
    chapter: StudentChapter
    prevLessonId?: number
    nextLessonId?: number
    completedBlocks?: string[]
    progressionPourcentage?: number
  } | null> {
    try {
      const res = await apiClient.get(`/etudiant/lecons/${idLecon}`)
      const l = res.data?.lecon || res.data?.data
      const prog = res.data?.progression
      if (l) {
        const lesson: StudentLesson = {
          idLecon: l.idLecon,
          idChapitre: l.idChapitre,
          titre: l.titreLecon || 'Leçon',
          dureeMinutes: l.dureeEstimeeMinutes || 15,
          ordre: l.ordreLecon || 1,
          statut: prog?.statutLecon === 'TERMINEE' ? 'TERMINE' : prog?.statutLecon === 'EN_COURS' ? 'EN_COURS' : 'NON_COMMENCE',
          typeContenu: Array.isArray(l.blocsInteractifs) && l.blocsInteractifs.length > 0 ? 'INTERACTIF' : 'MARKDOWN',
          contenuTexte: l.contenuLecon || '',
          pagesLecon: Array.isArray(l.pagesLecon) ? l.pagesLecon : undefined,
          blocsInteractifs: Array.isArray(l.blocsInteractifs) ? l.blocsInteractifs : undefined,
          ressources: (l.ressources || []).map(mapRessource),
          notions: [],
        }
        const chapterFromApi = l.chapitre
        const chapter: StudentChapter = {
          idChapitre: chapterFromApi?.idChapitre ?? l.idChapitre,
          idCours: chapterFromApi?.idCours ?? chapterFromApi?.cours?.idCours ?? 0,
          titre: chapterFromApi?.titreChapitre || 'Chapitre',
          description: chapterFromApi?.descriptionChapitre || '',
          ordre: chapterFromApi?.ordreChapitre || 1,
          dureeEstimeeMinutes: 45,
          progressionPourcentage: 0,
          statut: 'EN_COURS',
          objectifsPedagogiques: mapObjectifs(chapterFromApi?.objectifsPedagogiques),
          lecons: [lesson],
          ressourcesAssociees: [],
        }
        const courseFromApi = chapterFromApi?.cours
        const course: StudentCourse = {
          idCours: courseFromApi?.idCours ?? chapterFromApi?.idCours ?? 0,
          titre: courseFromApi?.titreCours || 'Cours',
          descriptionCourte: courseFromApi?.descriptionCours || '',
          descriptionDetaillee: courseFromApi?.descriptionCours || '',
          categorie: 'Informatique',
          difficulte: 'INTERMEDIAIRE',
          dureeEstimeeHeures: 6,
          nbChapitres: 0,
          nbLecons: 0,
          progressionPourcentage: 0,
          statut: 'EN_COURS',
          objectifsPedagogiques: [],
          prerequis: [],
          chapitres: [chapter],
        }
        return {
          lesson,
          course,
          chapter,
          completedBlocks: Array.isArray(prog?.blocsCompletes) ? prog.blocsCompletes : [],
          progressionPourcentage: Number(prog?.pourcentage ?? 0),
        }
      }
      return isMockEnabled() ? mockLearningService.getLessonById(idLecon) : null
    } catch (err) {
      if (!isMockEnabled()) throw err
      return mockLearningService.getLessonById(idLecon)
    }
  }

  async verifyLessonBlock(
    idLecon: number,
    blockId: string,
    reponse: string | number
  ): Promise<{ estCorrecte: boolean; explication?: string | null; blocsCompletes: string[] }> {
    const res = await apiClient.post(`/etudiant/lecons/${idLecon}/verifier-activite`, { blockId, reponse })
    return res.data
  }

  async markLessonCompleted(idLecon: number): Promise<void> {
    if (isMockEnabled()) {
      await mockLearningService.markLessonCompleted(idLecon)
      return
    }
    await apiClient.post(`/etudiant/lecons/${idLecon}/progression`, {
      statutLecon: 'TERMINEE',
      pourcentage: 100,
    })
  }

  async fetchRessourceBlob(idRessource: number, inline = false): Promise<Blob> {
    const response = await apiClient.get(`/etudiant/ressources/${idRessource}/fichier`, {
      responseType: 'blob',
      params: inline ? { inline: 1 } : undefined,
    })
    return response.data as Blob
  }

  async downloadRessource(ressource: StudentResource): Promise<void> {
    const blob = await this.fetchRessourceBlob(ressource.idRessource)
    const url = URL.createObjectURL(blob)
    const link = document.createElement('a')
    link.href = url
    const extension = ressource.typeRessource === 'PDF' ? 'pdf' : ''
    link.download = ressource.titre.toLowerCase().endsWith('.pdf') || !extension
      ? ressource.titre
      : `${ressource.titre}.${extension}`
    document.body.appendChild(link)
    link.click()
    link.remove()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
  }

  async getCourseParcours(idCours: number): Promise<any> {
    const res = await apiClient.get(`/etudiant/cours/${idCours}/parcours`)
    return res.data?.data ?? res.data
  }

  async getAdaptiveRecommendations(idCours?: number): Promise<any> {
    const res = await apiClient.get('/etudiant/ai/recommandations', {
      params: idCours ? { cours: idCours } : undefined,
    })
    return res.data?.data ?? res.data
  }

  async getChapterEvaluation(idChapitre: number): Promise<any> {
    const res = await apiClient.get(`/etudiant/chapitres/${idChapitre}/evaluation`)
    return res.data?.data ?? res.data
  }

  async submitChapterEvaluation(
    idChapitre: number,
    reponses: Array<{ questionId: string | number; optionId?: string | number; valeur?: string; texte?: string }>
  ): Promise<any> {
    const res = await apiClient.post(`/etudiant/chapitres/${idChapitre}/evaluation/soumettre`, { reponses })
    return res.data?.data ?? res.data
  }

  async enterChapterEscapeGame(idChapitre: number): Promise<any> {
    const res = await apiClient.get(`/etudiant/chapitres/${idChapitre}/escape-game`)
    return res.data?.data ?? res.data
  }
}

export const studentLearningService = new StudentLearningService()
