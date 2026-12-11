/**
 * TYPES ÉTENDUS — Module Gestion Pédagogique
 * Phase 6 — Cours, Chapitres, Leçons, Ressources
 *
 * Étend les types de base définis dans src/types/course.types.ts
 * avec les champs nécessaires à l'interface admin (catégorie, image, niveau, etc.)
 */

import type { CourseStatus, ResourceType } from '@/types/course.types'

export type { CourseStatus, ResourceType }

// ─── Catégories de cours ──────────────────────────────────────────────────────

export type CourseCategory =
  | 'INFORMATIQUE'
  | 'CYBERSECURITE'
  | 'RESEAUX'
  | 'IA_ML'
  | 'DEVOPS'
  | 'MATHEMATIQUES'
  | 'ELECTRONIQUE'
  | 'GENERAL'

export type DifficultyLevel = 'DEBUTANT' | 'INTERMEDIAIRE' | 'AVANCE' | 'EXPERT'
export type ContentType = 'TEXTE' | 'VIDEO' | 'DOCUMENT' | 'IMAGE' | 'INTERACTIF'
export type ChapterStatus = 'BROUILLON' | 'PUBLIE'
export type LessonStatus = 'BROUILLON' | 'PUBLIE'

export const CATEGORY_LABELS: Record<CourseCategory, string> = {
  INFORMATIQUE: 'Informatique',
  CYBERSECURITE: 'Cybersécurité',
  RESEAUX: 'Réseaux',
  IA_ML: 'Intelligence Artificielle',
  DEVOPS: 'DevOps & Cloud',
  MATHEMATIQUES: 'Mathématiques',
  ELECTRONIQUE: 'Électronique',
  GENERAL: 'Général',
}

export const DIFFICULTY_LABELS: Record<DifficultyLevel, string> = {
  DEBUTANT: 'Débutant',
  INTERMEDIAIRE: 'Intermédiaire',
  AVANCE: 'Avancé',
  EXPERT: 'Expert',
}

export const CONTENT_TYPE_LABELS: Record<ContentType, string> = {
  TEXTE: 'Texte',
  VIDEO: 'Vidéo',
  DOCUMENT: 'Document',
  IMAGE: 'Image',
  INTERACTIF: 'Interactif',
}

export const RESOURCE_TYPE_LABELS: Record<string, string> = {
  PDF: 'PDF',
  VIDEO: 'Vidéo',
  IMAGE: 'Image',
  DOCUMENT: 'Document',
  LIEN: 'Lien externe',
  SCHEMA: 'Schéma',
  AUTRE: 'Autre',
}

// ─── Cours étendu ─────────────────────────────────────────────────────────────

export interface CourseExtended {
  idCours: number
  idUtilisateurCreateur?: number
  titreCours: string
  descriptionCours: string | null
  statutCours: CourseStatus
  dateCreationCours: string
  dateModification?: string
  categorie?: CourseCategory
  imageCouverture?: string
  /** URL d'affichage authentifiée de la couverture (null si aucune) */
  imageCouvertureUrl?: string | null
  objectifsPedagogiques?: string[]
  niveauDifficulte?: DifficultyLevel
  dureeEstimee?: string
  prerequis?: string[]
  nbEtudiantsInscrits?: number
  progressionMoyenne?: number
  chapitres?: ChapterExtended[]
  totalChapitres: number
  totalLecons?: number
}

// ─── Chapitre étendu ──────────────────────────────────────────────────────────

export interface ChapterExtended {
  idChapitre: number
  idCours: number
  titreChapitre: string
  descriptionChapitre: string | null
  ordreChapitre: number
  objectifsPedagogiques?: string[]
  objectifsDetails?: Array<{ idObjectif: number; libelle: string; descriptionObjectifPedagogique: string | null }>
  dureeEstimee?: string
  statutChapitre?: ChapterStatus
  lecons?: LessonExtended[]
  totalLecons: number
}

// ─── Leçon étendue ────────────────────────────────────────────────────────────

export interface LessonExtended {
  idLecon: number
  idChapitre: number
  titreLecon: string
  descriptionLecon?: string | null
  contenuLecon: string | null
  ordreLecon: number
  typeContenu?: ContentType
  dureeEstimee?: string
  statutLecon?: LessonStatus
  ressources?: ResourceExtended[]
}

// ─── Ressource étendue ────────────────────────────────────────────────────────

export type ExtendedResourceType = ResourceType | 'DOCUMENT' | 'LIEN'

export interface ResourceExtended {
  idRessource: number
  idLecon?: number
  idCours?: number
  titreRessource: string
  typeRessource: ExtendedResourceType
  cheminFichier?: string
  urlExterne?: string | null
  descriptionRessource: string | null
  tailleFichier?: string
  dateAjout: string
  telechargementUrl?: string
  coursAssocie?: string
  leconAssociee?: string
}

// ─── Formulaires ──────────────────────────────────────────────────────────────

export interface CourseFormData {
  titreCours: string
  descriptionCours: string
  categorie: CourseCategory
  imageCouverture: string
  objectifsPedagogiques: string[]
  niveauDifficulte: DifficultyLevel
  dureeEstimee: string
  prerequis: string[]
  statutCours: CourseStatus
}

export interface ChapterFormData {
  titreChapitre: string
  descriptionChapitre: string
  objectifsPedagogiques: string[]
  dureeEstimee: string
  statutChapitre: ChapterStatus
}

export interface LessonFormData {
  titreLecon: string
  descriptionLecon: string
  contenuLecon: string
  typeContenu: ContentType
  dureeEstimee: string
  statutLecon: LessonStatus
}

// ─── Tri et filtre ────────────────────────────────────────────────────────────

export type CourseSortKey = 'date' | 'titre' | 'chapitres'
export type CourseSortOrder = 'asc' | 'desc'
