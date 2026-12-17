import { AxiosError, type AxiosResponse } from 'axios'
import { apiClient } from '../../../../services/api'
import type {
  ChapterExtended,
  CourseExtended,
  LessonExtended,
  ResourceExtended,
} from '../types/courses.types'

type CoursePayload = Pick<CourseExtended, 'titreCours'> & Pick<CourseExtended, 'descriptionCours'>
type ChapterPayload = Pick<ChapterExtended, 'titreChapitre' | 'descriptionChapitre'>
type LessonPayload = Pick<LessonExtended, 'titreLecon' | 'contenuLecon'>

interface LaravelCollection<T> {
  data: T[]
  meta?: { current_page?: number; last_page?: number }
}

export class CourseApiError extends Error {
  constructor(
    message: string,
    readonly status?: number,
    readonly fieldErrors: Record<string, string[]> = {}
  ) {
    super(message)
    this.name = 'CourseApiError'
  }
}

export function courseApiError(error: unknown): CourseApiError {
  if (error instanceof CourseApiError) return error

  const axiosError = error as AxiosError<{
    message?: string
    errors?: Record<string, string[]>
  }>
  const status = axiosError.response?.status
  const fieldErrors = axiosError.response?.data?.errors ?? {}
  const validationMessage = Object.values(fieldErrors).flat()[0]
  const message =
    validationMessage ??
    axiosError.response?.data?.message ??
    (axiosError.response
      ? `La requête a échoué (HTTP ${status}).`
      : 'Le serveur est inaccessible. Vérifiez la connexion puis réessayez.')

  return new CourseApiError(message, status, fieldErrors)
}

export function courseApiErrorMessage(error: unknown, fallback = 'Une erreur est survenue.') {
  const apiError = courseApiError(error)
  if (apiError.status === 401) return 'Votre session a expiré. Reconnectez-vous.'
  if (apiError.status === 403) return 'Vous n’avez pas les droits pour effectuer cette action.'
  if (apiError.status === 404) return 'Le cours ou le contenu demandé est introuvable.'
  if (apiError.status === 422) return apiError.message || 'Certaines informations sont invalides.'
  // 502/503 de génération IA : le serveur fournit un message actionnable
  // (configuration Cloudflare, limite, indisponibilité) — ne pas le masquer.
  if (apiError.status === 502 || apiError.status === 503) return apiError.message || fallback
  if (apiError.status && apiError.status >= 500) return 'Le serveur a rencontré une erreur. Réessayez plus tard.'
  if (!apiError.status) return 'Le serveur est inaccessible. Vérifiez la connexion puis réessayez.'
  return apiError.message || fallback
}

function unwrapData<T>(response: AxiosResponse<T>): T {
  return response.data
}

function mapResource(raw: any): ResourceExtended {
  return {
    idRessource: Number(raw.idRessource),
    idLecon: Number(raw.idLecon),
    titreRessource: raw.titreRessource,
    typeRessource: raw.typeRessource,
    descriptionRessource: raw.descriptionRessource ?? null,
    dateAjout: raw.dateAjout ?? '',
    telechargementUrl: raw.telechargementUrl,
  }
}

function mapLesson(raw: any): LessonExtended {
  const resources = Array.isArray(raw.ressources) ? raw.ressources.map(mapResource) : undefined
  return {
    idLecon: Number(raw.idLecon),
    idChapitre: Number(raw.idChapitre),
    titreLecon: raw.titreLecon,
    contenuLecon: raw.contenuLecon ?? null,
    ordreLecon: Number(raw.ordreLecon),
    statutPublication: raw.statutPublication ?? 'PUBLIE',
    dureeEstimeeMinutes: raw.dureeEstimeeMinutes ?? 15,
    blocsInteractifs: Array.isArray(raw.blocsInteractifs) ? raw.blocsInteractifs : null,
    descriptionLecon: null,
    ressources: resources,
  }
}

function mapChapter(raw: any): ChapterExtended {
  const lessons = Array.isArray(raw.lecons) ? raw.lecons.map(mapLesson) : undefined
  const objectives = Array.isArray(raw.objectifsPedagogiques)
    ? raw.objectifsPedagogiques.map((item: any) => item.libelle).filter(Boolean)
    : undefined
  return {
    idChapitre: Number(raw.idChapitre),
    idCours: Number(raw.idCours),
    titreChapitre: raw.titreChapitre,
    descriptionChapitre: raw.descriptionChapitre ?? null,
    ordreChapitre: Number(raw.ordreChapitre),
    statutChapitre: raw.statutPublication ?? 'PUBLIE',
    objectifsPedagogiques: objectives,
    lecons: lessons,
    totalLecons: Number(raw.nombreLecons ?? lessons?.length ?? 0),
  }
}

function mapCourse(raw: any): CourseExtended {
  const chapters = Array.isArray(raw.chapitres) ? raw.chapitres.map(mapChapter) : undefined
  return {
    idCours: Number(raw.idCours),
    idUtilisateurCreateur: raw.createur?.idUtilisateur,
    titreCours: raw.titreCours,
    descriptionCours: raw.descriptionCours ?? null,
    statutCours: raw.statutCours,
    dateCreationCours: raw.dateCreationCours ?? '',
    totalChapitres: Number(raw.nombreChapitres ?? chapters?.length ?? 0),
    totalLecons: raw.nombreLecons == null
      ? chapters?.reduce((total: number, chapter: ChapterExtended) => total + chapter.totalLecons, 0)
      : Number(raw.nombreLecons),
    chapitres: chapters,
  }
}

async function getAllCourses(params: { search?: string; statut?: string } = {}): Promise<CourseExtended[]> {
  const courses: CourseExtended[] = []
  let page = 1
  let lastPage = 1
  do {
    const response = await apiClient.get<LaravelCollection<any>>('/admin/cours', {
      params: { per_page: 100, page, ...params },
    })
    const body = response.data
    courses.push(...(body.data ?? []).map(mapCourse))
    lastPage = Math.max(1, Number(body.meta?.last_page ?? 1))
    page += 1
  } while (page <= lastPage)
  return courses
}

async function getCourse(id: number): Promise<CourseExtended | null> {
  const response = await apiClient.get<{ cours: any }>(`/admin/cours/${id}`)
  return response.data.cours ? mapCourse(response.data.cours) : null
}

async function createCourse(data: CoursePayload): Promise<CourseExtended> {
  const response = await apiClient.post<{ cours: any }>('/admin/cours', {
    titreCours: data.titreCours,
    descriptionCours: data.descriptionCours || null,
  })
  return mapCourse(response.data.cours)
}

async function updateCourse(id: number, data: Partial<CoursePayload>): Promise<CourseExtended> {
  const response = await apiClient.put<{ cours: any }>(`/admin/cours/${id}`, {
    ...(data.titreCours !== undefined ? { titreCours: data.titreCours } : {}),
    ...(data.descriptionCours !== undefined ? { descriptionCours: data.descriptionCours || null } : {}),
  })
  return mapCourse(response.data.cours)
}

async function publishCourse(id: number): Promise<CourseExtended> {
  const response = await apiClient.patch<{ cours: any }>(`/admin/cours/${id}/publier`)
  return mapCourse(response.data.cours)
}

async function archiveCourse(id: number): Promise<CourseExtended> {
  const response = await apiClient.patch<{ cours: any }>(`/admin/cours/${id}/archiver`)
  return mapCourse(response.data.cours)
}

async function getChapters(courseId: number): Promise<ChapterExtended[]> {
  const response = await apiClient.get<{ chapitres: any[] }>(`/admin/cours/${courseId}/chapitres`)
  return (response.data.chapitres ?? []).map(mapChapter)
}

async function createChapter(courseId: number, data: ChapterPayload): Promise<ChapterExtended> {
  const chapters = await getChapters(courseId)
  const ordreChapitre = chapters.reduce((max, chapter) => Math.max(max, chapter.ordreChapitre), 0) + 1
  const response = await apiClient.post<{ chapitre: any }>(`/admin/cours/${courseId}/chapitres`, {
    titreChapitre: data.titreChapitre,
    descriptionChapitre: data.descriptionChapitre || null,
    ordreChapitre,
  })
  return mapChapter(response.data.chapitre)
}

async function updateChapter(id: number, data: Partial<ChapterPayload>): Promise<ChapterExtended> {
  const response = await apiClient.put<{ chapitre: any }>(`/admin/chapitres/${id}`, {
    ...(data.titreChapitre !== undefined ? { titreChapitre: data.titreChapitre } : {}),
    ...(data.descriptionChapitre !== undefined ? { descriptionChapitre: data.descriptionChapitre || null } : {}),
  })
  return mapChapter(response.data.chapitre)
}

async function deleteChapter(id: number): Promise<void> {
  await apiClient.delete(`/admin/chapitres/${id}`)
}

async function reorderChapters(courseId: number, orderedIds: number[]): Promise<void> {
  const chapters = await getChapters(courseId)
  const currentIds = chapters.map((chapter) => chapter.idChapitre)
  if (orderedIds.length !== currentIds.length || new Set(orderedIds).size !== currentIds.length ||
      currentIds.some((id) => !orderedIds.includes(id))) {
    throw new CourseApiError('La liste des chapitres à réordonner est invalide.')
  }

  const maxOrder = chapters.reduce((max, chapter) => Math.max(max, chapter.ordreChapitre), 0)
  for (let index = 0; index < orderedIds.length; index += 1) {
    const chapter = chapters.find((item) => item.idChapitre === orderedIds[index])!
    if (chapter.ordreChapitre !== index + 1) {
      await apiClient.put(`/admin/chapitres/${chapter.idChapitre}`, { ordreChapitre: maxOrder + index + 1 })
    }
  }
  for (let index = 0; index < orderedIds.length; index += 1) {
    await apiClient.put(`/admin/chapitres/${orderedIds[index]}`, { ordreChapitre: index + 1 })
  }
}

async function getLessons(chapterId: number): Promise<LessonExtended[]> {
  const response = await apiClient.get<{ lecons: any[] }>(`/admin/chapitres/${chapterId}/lecons`)
  return (response.data.lecons ?? []).map(mapLesson)
}

async function createLesson(chapterId: number, data: LessonPayload & { statutPublication?: string; dureeEstimeeMinutes?: number; blocsInteractifs?: unknown }): Promise<LessonExtended> {
  const lessons = await getLessons(chapterId)
  const ordreLecon = lessons.reduce((max, lesson) => Math.max(max, lesson.ordreLecon), 0) + 1
  const response = await apiClient.post<{ lecon: any }>(`/admin/chapitres/${chapterId}/lecons`, {
    titreLecon: data.titreLecon,
    contenuLecon: data.contenuLecon || null,
    ordreLecon,
    ...(data.statutPublication ? { statutPublication: data.statutPublication } : {}),
    ...(data.dureeEstimeeMinutes ? { dureeEstimeeMinutes: data.dureeEstimeeMinutes } : {}),
    ...(data.blocsInteractifs !== undefined ? { blocsInteractifs: data.blocsInteractifs } : {}),
  })
  return mapLesson(response.data.lecon)
}

async function updateLesson(id: number, data: Partial<LessonPayload> & { statutPublication?: string; dureeEstimeeMinutes?: number; blocsInteractifs?: unknown }): Promise<LessonExtended> {
  const response = await apiClient.put<{ lecon: any }>(`/admin/lecons/${id}`, {
    ...(data.titreLecon !== undefined ? { titreLecon: data.titreLecon } : {}),
    ...(data.contenuLecon !== undefined ? { contenuLecon: data.contenuLecon || null } : {}),
    ...(data.statutPublication !== undefined ? { statutPublication: data.statutPublication } : {}),
    ...(data.dureeEstimeeMinutes !== undefined ? { dureeEstimeeMinutes: data.dureeEstimeeMinutes } : {}),
    ...(data.blocsInteractifs !== undefined ? { blocsInteractifs: data.blocsInteractifs } : {}),
    ...((data as any).ordreLecon !== undefined ? { ordreLecon: (data as any).ordreLecon } : {}),
  })
  return mapLesson(response.data.lecon)
}

async function publishChapter(id: number, statutPublication: 'BROUILLON' | 'PUBLIE'): Promise<ChapterExtended> {
  const response = await apiClient.patch<{ chapitre: any }>(`/admin/chapitres/${id}/publication`, { statutPublication })
  return mapChapter(response.data.chapitre)
}

async function publishLesson(id: number, statutPublication: 'BROUILLON' | 'PUBLIE'): Promise<LessonExtended> {
  const response = await apiClient.patch<{ lecon: any }>(`/admin/lecons/${id}/publication`, { statutPublication })
  return mapLesson(response.data.lecon)
}

async function previewLesson(id: number): Promise<LessonExtended> {
  const response = await apiClient.get<{ lecon: any }>(`/admin/lecons/${id}/preview`)
  return mapLesson(response.data.lecon)
}

async function deleteLesson(id: number): Promise<void> {
  await apiClient.delete(`/admin/lecons/${id}`)
}

async function getResourcesForLesson(lessonId: number): Promise<ResourceExtended[]> {
  const response = await apiClient.get<{ ressources: any[] }>(`/admin/lecons/${lessonId}/ressources`)
  return (response.data.ressources ?? []).map(mapResource)
}

async function uploadResource(lessonId: number, data: {
  titreRessource: string
  typeRessource: string
  descriptionRessource?: string
  fichier: File
}): Promise<ResourceExtended> {
  const formData = new FormData()
  formData.append('titreRessource', data.titreRessource)
  formData.append('typeRessource', data.typeRessource)
  if (data.descriptionRessource) formData.append('descriptionRessource', data.descriptionRessource)
  formData.append('fichier', data.fichier)
  const response = await apiClient.post<{ ressource: any }>(
    `/admin/lecons/${lessonId}/ressources`,
    formData,
    { headers: { 'Content-Type': 'multipart/form-data' } }
  )
  return mapResource(response.data.ressource)
}

async function deleteResource(id: number): Promise<void> {
  await apiClient.delete(`/admin/ressources/${id}`)
}

export interface SupabaseStorageObject {
  key: string
  name: string
  size: number | null
}

/** Objets du bucket Supabase Storage des PDF (via l'API admin Laravel, clé secrète serveur). */
async function getSupabaseStorageObjects(prefix = ''): Promise<SupabaseStorageObject[]> {
  const response = await apiClient.get<{ bucket: string; objects: SupabaseStorageObject[] }>(
    '/admin/supabase/storage',
    { params: { prefix } },
  )
  return response.data?.objects ?? []
}

/** Copie le fichier local d'une ressource dans le bucket Supabase Storage. */
async function copyResourceToSupabase(ressourceId: number): Promise<any> {
  const response = await apiClient.post(
    '/admin/supabase/storage/copy',
    { ressourceId },
    { timeout: 120000 },
  )
  return response.data
}

async function getChapterResources(chapterId: number): Promise<ResourceExtended[]> {
  const response = await apiClient.get<{ ressources: any[] }>(`/admin/chapitres/${chapterId}/ressources`)
  return (response.data.ressources ?? []).map(mapResource)
}

async function uploadChapterResource(chapterId: number, data: {
  titreRessource: string
  typeRessource: string
  descriptionRessource?: string
  fichier: File
}): Promise<ResourceExtended> {
  const formData = new FormData()
  formData.append('titreRessource', data.titreRessource)
  formData.append('typeRessource', data.typeRessource)
  if (data.descriptionRessource) formData.append('descriptionRessource', data.descriptionRessource)
  formData.append('fichier', data.fichier)
  const response = await apiClient.post<{ ressource: any }>(
    `/admin/chapitres/${chapterId}/ressources`,
    formData,
    { headers: { 'Content-Type': 'multipart/form-data' } }
  )
  return mapResource(response.data.ressource)
}

async function listResources(): Promise<ResourceExtended[]> {
  const courses = await getAllCourses()
  const resources: ResourceExtended[] = []
  for (let index = 0; index < courses.length; index += 5) {
    const details = await Promise.all(courses.slice(index, index + 5).map((course) => getCourse(course.idCours)))
    for (const course of details) {
      for (const chapter of course?.chapitres ?? []) {
        for (const lesson of chapter.lecons ?? []) {
          for (const resource of lesson.ressources ?? []) {
            resources.push({ ...resource, coursAssocie: course?.titreCours, leconAssociee: lesson.titreLecon })
          }
        }
      }
    }
  }
  return resources
}

export interface SalleBrief {
  idSalle: number
  nomSalle: string
  idChapitre: number | null
  ordreSalleJeu: number
  typeSalle: string
  descriptionSalleJeu?: string | null
}

function mapSalle(raw: any): SalleBrief {
  return {
    idSalle: Number(raw.idSalle),
    nomSalle: String(raw.nomSalle ?? 'Salle'),
    idChapitre: raw.idChapitre != null ? Number(raw.idChapitre) : (raw.chapitre?.idChapitre != null ? Number(raw.chapitre.idChapitre) : null),
    ordreSalleJeu: Number(raw.ordreSalleJeu ?? 1),
    typeSalle: String(raw.typeSalle ?? 'NIVEAU'),
    descriptionSalleJeu: raw.descriptionSalleJeu ?? null,
  }
}

async function listSalles(): Promise<SalleBrief[]> {
  const response = await apiClient.get('/admin/salles-jeu', { params: { per_page: 100 } })
  const body = response.data as any
  const raw = body?.data?.data ?? body?.data ?? body?.salles ?? []
  return (Array.isArray(raw) ? raw : []).map(mapSalle)
}

async function createSalle(data: {
  idChapitre: number
  nomSalle: string
  descriptionSalleJeu?: string | null
  ordreSalleJeu: number
  typeSalle?: string
}): Promise<SalleBrief> {
  const response = await apiClient.post('/admin/salles-jeu', {
    idChapitre: data.idChapitre,
    nomSalle: data.nomSalle,
    descriptionSalleJeu: data.descriptionSalleJeu || null,
    ordreSalleJeu: data.ordreSalleJeu,
    typeSalle: data.typeSalle || 'NIVEAU',
  })
  return mapSalle(response.data?.data ?? response.data)
}

/**
 * Génère plusieurs défis (QCM/ÉNIGME/VRAI_FAUX/OUVERTE/VIDEO/LIAISON) pour une
 * salle via l'IA Cloudflare. Brouillons A_VALIDER persistés en base.
 */
async function generateSalleDefis(
  salleId: number,
  data: { types: string[]; nombreDefis: number; difficulte: string; videoUrl?: string },
): Promise<{ defis: any[]; errors: string[]; source: string }> {
  const response = await apiClient.post(`/admin/salles-jeu/${salleId}/generate-defis`, data, { timeout: 240000 })
  return {
    defis: Array.isArray(response.data?.defis) ? response.data.defis : [],
    errors: Array.isArray(response.data?.errors) ? response.data.errors : [],
    source: response.data?.source ?? 'cloudflare',
  }
}

/** Génère (et optionnellement sauvegarde) une leçon paginée IA pour un chapitre. */
async function generateLesson(
  chapterId: number,
  data: { titreLecon?: string; save?: boolean; contenuLecon?: string; pagesLecon?: unknown },
): Promise<any> {
  const response = await apiClient.post(`/admin/chapitres/${chapterId}/generate-lesson`, data, { timeout: 300000 })
  return response.data
}

/** Une leçon par page du PDF joint au chapitre (IA Cloudflare), brouillon ou sauvegardée. */
async function generateLessonsFromChapterPdf(
  chapterId: number,
  data: { save?: boolean; lessons?: unknown } = {},
): Promise<any> {
  const response = await apiClient.post(`/admin/chapitres/${chapterId}/generate-lessons-from-pdf`, data, { timeout: 600000 })
  return response.data
}

/** Brouillon de contenu de leçon depuis son PDF joint (IA locale Ollama). */
async function generateLessonContent(
  idLecon: number,
  data?: { ressourceId?: number; titreLecon?: string },
): Promise<{ contenuLecon: string; titreRessource: string; source: string }> {
  const response = await apiClient.post(
    `/admin/lecons/${idLecon}/generate-content`,
    { ...(data?.ressourceId ? { ressourceId: data.ressourceId } : {}), ...(data?.titreLecon ? { titreLecon: data.titreLecon } : {}) },
    { timeout: 300000 },
  )
  return response.data
}

async function reorderLessons(chapterId: number, orderedIds: number[]): Promise<void> {
  const lessons = await getLessons(chapterId)
  const currentIds = lessons.map((lesson) => lesson.idLecon)
  if (orderedIds.length !== currentIds.length || new Set(orderedIds).size !== currentIds.length ||
      currentIds.some((id) => !orderedIds.includes(id))) {
    throw new Error('La liste des leçons à réordonner est invalide.')
  }
  const maxOrder = lessons.reduce((max, lesson) => Math.max(max, lesson.ordreLecon), 0)
  // Phase 1 : ordres temporaires élevés (évite la contrainte d'unicité), phase 2 : ordres finaux 1..n.
  for (let index = 0; index < orderedIds.length; index += 1) {
    await updateLesson(orderedIds[index], { ordreLecon: maxOrder + 1000 + index + 1 } as Partial<LessonPayload>)
  }
  for (let index = 0; index < orderedIds.length; index += 1) {
    await updateLesson(orderedIds[index], { ordreLecon: index + 1 } as Partial<LessonPayload>)
  }
}

export const courseApi = {
  listCourses: getAllCourses,
  getCourse,
  createCourse,
  updateCourse,
  publishCourse,
  archiveCourse,
  getChapters,
  createChapter,
  updateChapter,
  deleteChapter,
  reorderChapters,
  getLessons,
  createLesson,
  updateLesson,
  publishChapter,
  publishLesson,
  previewLesson,
  deleteLesson,
  getResourcesForLesson,
  uploadResource,
  getChapterResources,
  uploadChapterResource,
  getSupabaseStorageObjects,
  copyResourceToSupabase,
  listSalles,
  createSalle,
  generateSalleDefis,
  generateLesson,
  generateLessonsFromChapterPdf,
  generateLessonContent,
  reorderLessons,
  listResources,
  deleteResource,
  async downloadResource(id: number): Promise<Blob> {
    return unwrapData(await apiClient.get<Blob>(`/admin/ressources/${id}/fichier`, { responseType: 'blob' }))
  },
}
