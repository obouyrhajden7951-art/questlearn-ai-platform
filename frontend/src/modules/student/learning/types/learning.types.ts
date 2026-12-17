/**
 * TYPES — Student Learning Module
 * Phase 10 — QuestLearn AI
 */

import type { LessonBlock } from '@/types/lessonBlocks.types'

export type CourseStatus = 'NON_COMMENCE' | 'EN_COURS' | 'TERMINE' | 'VERROUILLE'
export type LessonStatus = 'NON_COMMENCE' | 'EN_COURS' | 'TERMINE'
export type CourseDifficulty = 'DEBUTANT' | 'INTERMEDIAIRE' | 'AVANCE' | 'EXPERT'
export type ResourceType = 'DOCUMENT' | 'PDF' | 'VIDEO' | 'IMAGE' | 'LIEN_EXTERNE'

export interface StudentResource {
  idRessource: number
  titre: string
  description?: string
  typeRessource: ResourceType
  urlOuFichier: string
  urlExterne?: string | null
  tailleOctets?: number
  telechargeable: boolean
}

export interface StudentLesson {
  idLecon: number
  idChapitre: number
  titre: string
  description?: string
  dureeMinutes: number
  ordre: number
  statut: LessonStatus
  typeContenu: 'MARKDOWN' | 'VIDEO' | 'DOCUMENT' | 'INTERACTIF'
  contenuTexte?: string
  videoUrl?: string
  ressources: StudentResource[]
  notions: string[]
  pagesLecon?: StudentLessonPage[]
  blocsInteractifs?: LessonBlock[]
}

export interface StudentLessonPage {
  titre: string
  sections: Array<{ titre: string; contenu: string }>
  exemples?: string[]
  pointsCles?: string[]
  resume?: string
}

export interface StudentChapter {
  idChapitre: number
  idCours: number
  titre: string
  description: string
  ordre: number
  dureeEstimeeMinutes: number
  progressionPourcentage: number
  statut: CourseStatus
  objectifsPedagogiques: string[]
  lecons: StudentLesson[]
  ressourcesAssociees: StudentResource[]
}

export interface StudentCourse {
  idCours: number
  titre: string
  descriptionCourte: string
  descriptionDetaillee: string
  couvertureUrl?: string
  categorie: string
  difficulte: CourseDifficulty
  dureeEstimeeHeures: number
  nbChapitres: number
  nbLecons: number
  progressionPourcentage: number
  statut: CourseStatus
  objectifsPedagogiques: string[]
  prerequis: string[]
  derniereLeconId?: number
  estDansGroupe?: boolean
  codeRequis?: boolean
  codeValide?: boolean
  estAccessible?: boolean
  verrouille?: boolean
  motifVerrouillage?: string | null
  ressourcesPresentation?: StudentResource[]
  chapitres: StudentChapter[]
}

export interface StudentLearningPath {
  idParcours: number
  titre: string
  description: string
  progressionGlobale: number
  niveauRequis: string
  coursRecommandeId?: number
  objectifsProchains: string[]
  cours: StudentCourse[]
}
