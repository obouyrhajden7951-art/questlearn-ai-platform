import { apiClient } from '@/services/api'

export interface SimulationConfig { template: string; bits: number; targets: number[]; objectifs: string[] }
export interface Simulation {
  id: number
  titre: string
  description?: string | null
  status: 'GENERATING' | 'NEEDS_REVIEW' | 'APPROVED' | 'PUBLISHED' | 'FAILED'
  configuration: SimulationConfig
  validation_report?: { errors: string[]; warnings: string[] } | null
}
export interface ChapterOption { idChapitre: number; titreChapitre: string; cours?: { titreCours: string } }

const unwrap = <T,>(p: Promise<{ data: { data: T } }>) => p.then((r) => r.data.data)

export const simulationApi = {
  chapters: () => unwrap<ChapterOption[]>(apiClient.get('/admin/simulations/chapitres')),
  generate: (idChapitre: number) => unwrap<Simulation>(apiClient.post('/admin/simulations/generate', { idChapitre }, { timeout: 180000 })),
  approve: (id: number) => unwrap<Simulation>(apiClient.post(`/admin/simulations/${id}/approve`)),
  publish: (id: number) => unwrap<Simulation>(apiClient.post(`/admin/simulations/${id}/publish`)),
  load: (id: number) => unwrap<Simulation>(apiClient.get(`/etudiant/simulations/${id}`)),
  start: (id: number) => unwrap<{ idAttempt: number }>(apiClient.post(`/etudiant/simulations/${id}/attempts`)),
  complete: (attempt: number, answers: string[]) =>
    unwrap<{ score: number; etoilesObtenues: number }>(apiClient.post(`/etudiant/simulations/attempts/${attempt}/complete`, { answers })),
}
