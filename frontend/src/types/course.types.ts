export type CourseStatus = 'BROUILLON' | 'PUBLIE' | 'ARCHIVE'
export type ResourceType = 'PDF' | 'VIDEO' | 'IMAGE' | 'SCHEMA' | 'AUTRE'
export type TranscriptionStatus = 'EN_COURS' | 'TERMINEE' | 'ECHEC'

export interface Resource {
  idRessource: number
  idLecon: number
  titreRessource: string
  typeRessource: ResourceType
  cheminFichier: string
  descriptionRessource?: string | null
  dateAjout: string
}

export interface Lesson {
  idLecon: number
  idChapitre: number
  titreLecon: string
  contenuLecon?: string | null
  ordreLecon: number
  ressources?: Resource[]
}

export interface PedagogicalObjective {
  idObjectif: number
  idChapitre: number
  libelle: string
  descriptionObjectifPedagogique?: string | null
}

export interface Chapter {
  idChapitre: number
  idCours: number
  titreChapitre: string
  descriptionChapitre?: string | null
  ordreChapitre: number
  lecons?: Lesson[]
  objectifs?: PedagogicalObjective[]
}

export interface Course {
  idCours: number
  idUtilisateurCreateur: number
  titreCours: string
  descriptionCours?: string | null
  statutCours: CourseStatus
  dateCreationCours: string
  chapitres?: Chapter[]
  totalChapitres?: number
  totalLecons?: number
}
