import { apiClient } from '@/services/api'

export interface GameConfig {
  template: string
  objectifs?: string[]
  bits?: number
  targets?: number[]
  categories?: string[] // jeu d'association : les boîtes (concepts)
  cards?: { id?: number; text: string; category?: number }[] // les cartes (mots-clés) ; `category` n'existe que côté admin
  words?: { short: string[]; medium: string[]; long: string[] } // CyberTyping
  waves?: number
  variables?: { name: string; label: string; unit: string; min: number; max: number; step: number; default: number }[]
  output?: { label: string; unit: string; formula: string }
  challenges?: { prompt: string; adjust: string; fixed: Record<string, number>; target: number; solution?: number }[]
}
export type GameStatus = 'GENERATING' | 'NEEDS_REVIEW' | 'APPROVED' | 'PUBLISHED' | 'FAILED'
export interface Simulation {
  id: number
  idChapitre?: number
  idSalle?: number | null
  titre: string
  description?: string | null
  template_id: string
  status: GameStatus
  configuration: GameConfig
  validation_report?: { errors: string[]; warnings: string[] } | null
}
export interface ChapterOption {
  idChapitre: number
  idCours: number
  titreChapitre: string
  cours?: { titreCours: string }
  salles: { idSalle: number; nomSalle: string }[]
}
/** `manual` : le contenu peut être saisi à la main dans le Game Studio (sinon il est généré par l'IA). */
export interface GameTemplateInfo { id: string; label: string; description: string; manual: boolean }
export type GameListItem = Pick<Simulation, 'id' | 'titre' | 'template_id' | 'status' | 'idSalle'>
export interface GameContext { idChapitre: number; idSalle?: number | null; template: string }
export interface GamePayload { titre: string; description: string; configuration: Partial<GameConfig>; publish?: boolean }
export interface AiDraft { titre: string; description: string; config: GameConfig; errors: string[]; warnings: string[] }
export interface AttemptResult { score: number; etoilesObtenues: number; details: boolean[] }

const unwrap = <T,>(p: Promise<{ data: { data: T } }>) => p.then((r) => r.data.data)

export const simulationApi = {
  chapters: () => unwrap<ChapterOption[]>(apiClient.get('/admin/simulations/chapitres')),
  templates: () => unwrap<GameTemplateInfo[]>(apiClient.get('/admin/simulations/templates')),
  list: (idChapitre: number, idSalle?: number | null) =>
    unwrap<GameListItem[]>(apiClient.get('/admin/simulations', { params: idSalle ? { idSalle } : { idChapitre } })),
  show: (id: number) => unwrap<Simulation>(apiClient.get(`/admin/simulations/${id}`)),
  generate: (ctx: GameContext) => unwrap<Simulation>(apiClient.post('/admin/simulations/generate', ctx, { timeout: 180000 })),
  suggest: (ctx: GameContext) => unwrap<AiDraft>(apiClient.post('/admin/simulations/suggest', ctx, { timeout: 180000 })),
  create: (ctx: GameContext, payload: GamePayload) => unwrap<Simulation>(apiClient.post('/admin/simulations', { ...ctx, ...payload })),
  update: (id: number, payload: Omit<GamePayload, 'publish'>) => unwrap<Simulation>(apiClient.put(`/admin/simulations/${id}`, payload)),
  approve: (id: number) => unwrap<Simulation>(apiClient.post(`/admin/simulations/${id}/approve`)),
  publish: (id: number) => unwrap<Simulation>(apiClient.post(`/admin/simulations/${id}/publish`)),
  load: (id: number) => unwrap<Simulation>(apiClient.get(`/etudiant/simulations/${id}`)),
  start: (id: number) => unwrap<{ idAttempt: number }>(apiClient.post(`/etudiant/simulations/${id}/attempts`)),
  complete: (attempt: number, answers: string[]) =>
    unwrap<AttemptResult>(apiClient.post(`/etudiant/simulations/attempts/${attempt}/complete`, { answers })),
}

export const apiErrorMessage = (e: unknown, fallback: string): string => {
  const data = (e as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } }).response?.data
  const first = data?.errors ? Object.values(data.errors).flat()[0] : undefined
  return first ?? data?.message ?? fallback
}
