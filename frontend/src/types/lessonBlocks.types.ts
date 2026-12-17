export type LessonBlockType =
  | 'heading'
  | 'paragraph'
  | 'definition'
  | 'tip'
  | 'example'
  | 'code'
  | 'image'
  | 'video'
  | 'pdf'
  | 'quiz'
  | 'exercise'
  | 'summary'

export interface LessonBlock {
  id: string
  type: LessonBlockType
  titre?: string
  contenu?: string
  langage?: string
  executable?: boolean
  url?: string
  ressourceId?: number
  options?: string[]
  correctIndex?: number
  reponseAttendue?: string
  explication?: string
}
