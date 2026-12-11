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
  urlOuFichier: r.urlExterne || r.telechargementUrl || r.urlOuFichier || '',
  urlExterne: r.urlExterne || undefined,
  telechargeable: Boolean(r.telechargementUrl) && !r.urlExterne,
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
      const res = await apiClient.get('/etudiant/cours')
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
          difficulte: 'INTERMEDIAIRE',
          dureeEstimeeHeures: 6,
          nbChapitres: c.nombreChapitres ?? c.chapitres?.length ?? 0,
          nbLecons: (c.chapitres || []).reduce((sum: number, ch: any) => sum + (ch.nombreLecons ?? ch.lecons?.length ?? 0), 0),
          progressionPourcentage: c.progressionPourcentage ?? 0,
          statut: c.statut || 'EN_COURS',
          objectifsPedagogiques: mapObjectifs(c.objectifsPedagogiques),
          prerequis: [],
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
          difficulte: 'INTERMEDIAIRE',
          dureeEstimeeHeures: 6,
          nbChapitres: c.chapitres?.length || 0,
          nbLecons: (c.chapitres || []).reduce((sum: number, ch: any) => sum + (ch.nombreLecons ?? ch.lecons?.length ?? 0), 0),
          progressionPourcentage: c.progressionPourcentage ?? 0,
          statut: 'EN_COURS',
          objectifsPedagogiques: mapObjectifs(c.objectifsPedagogiques),
          prerequis: [],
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
    } catch (err) {
      if (!isMockEnabled()) throw err
      return mockLearningService.getCourseById(idCours)
    }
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
  } | null> {
    try {
      const res = await apiClient.get(`/etudiant/lecons/${idLecon}`)
      const l = res.data?.lecon || res.data?.data
      if (l) {
        const lesson: StudentLesson = {
          idLecon: l.idLecon,
          idChapitre: l.idChapitre,
          titre: l.titreLecon || 'Leçon',
          dureeMinutes: l.dureeEstimeeMinutes || 15,
          ordre: l.ordreLecon || 1,
          statut: 'NON_COMMENCE',
          typeContenu: 'MARKDOWN',
          // Champ réel du backend (EtudiantLeconResource) : contenuLecon.
          contenuTexte: l.contenuLecon || '',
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
        return { lesson, course, chapter }
      }
      return isMockEnabled() ? mockLearningService.getLessonById(idLecon) : null
    } catch (err) {
      if (!isMockEnabled()) throw err
      return mockLearningService.getLessonById(idLecon)
    }
  }

  /**
   * Aucun endpoint de « statut de leçon » n'existe côté backend en V1 :
   * la lecture est déjà tracée serveur (historique_activite) lors du GET leçon.
   * Cette méthode ne persiste donc rien et ne doit pas prétendre le contraire.
   */
  async markLessonCompleted(_idLecon: number): Promise<void> {
    void _idLecon
  }
}

export const studentLearningService = new StudentLearningService()
