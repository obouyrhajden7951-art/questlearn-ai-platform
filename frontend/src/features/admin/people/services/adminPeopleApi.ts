/**
 * ADMIN PEOPLE API — étudiants & groupes (connecté aux endpoints Laravel existants).
 * Aucun fallback mock : les erreurs sont propagées et affichées par les vues.
 */
import { apiClient } from '@/services/api'
import { courseApiErrorMessage } from '../../courses/services/courseApi'

export { courseApiErrorMessage }

export type AccountStatus = 'EN_ATTENTE' | 'VALIDE' | 'REFUSE' | 'SUSPENDU'

export interface AccountDecisionHistoryItem {
  idDecisionCompte: number
  ancienStatut: string
  nouveauStatut: string
  motif?: string | null
  dateDecision?: string | null
  admin?: { idUtilisateur: number; nomComplet: string; email?: string } | null
}

export interface AdminStudent {
  idUtilisateur: number
  nomUtilisateur: string
  prenomUtilisateur: string
  email: string
  telephone?: string | null
  niveauEtude?: string | null
  etablissement?: string | null
  statutUtilisateur: boolean
  statutCompte?: AccountStatus
  motifDecision?: string | null
  dateDecisionStatut?: string | null
  dateCreationUtilisateur?: string | null
  groupeActuel?: { idGroupe: number; nomGroupe: string; statutGroupe: string } | null
  historiqueAppartenances?: Array<{
    idAppartenance: number
    idGroupe: number
    statutAppartenanceGroupe: string
    dateDebutAppartenanceGroupe?: string | null
    dateFinAppartenanceGroupe?: string | null
    groupe?: { idGroupe: number; nomGroupe: string } | null
  }>
  decisionsCompte?: AccountDecisionHistoryItem[]
}

export interface StudentListMeta {
  current_page: number
  last_page: number
  total: number
  per_page: number
}

export interface AdminGroupCourse {
  idCours: number
  titreCours: string
  statutCours: string
  estPrincipal?: boolean
  dateAssociation?: string | null
}

export interface AdminGroup {
  idGroupe: number
  nomGroupe: string
  descriptionGroupe?: string | null
  statutGroupe: string
  dateCreationGroupe?: string | null
  dateArchivage?: string | null
  cours?: { idCours: number; titreCours: string; statutCours: string } | null
  coursAssocies?: AdminGroupCourse[]
  parcours?: { idParcours: number; nomParcours: string; statutParcours: string } | null
  nombreEtudiantsActifs: number
  etudiantsActifs?: Array<{ idUtilisateur: number; nomUtilisateur: string; prenomUtilisateur: string; email: string }>
}

export interface GroupStudentProgression {
  idUtilisateur: number
  nomComplet: string
  email: string
  dateDebut?: string | null
  sallesTerminees: number
  totalSalles: number
  pourcentageProgression: number
  tentativesTotal: number
  tentativesReussies: number
  scoreMoyen: number
  soldeEtoiles: number
  xpTotal: number
}

export interface GroupStatistics {
  idGroupe: number
  nomGroupe: string
  statutGroupe: string
  nombreEtudiantsActifs: number
  nombreCoursAssocies: number
  progressionMoyennePourcent: number
  scoreMoyen: number
  tauxReussitePourcent: number
  progressionsIndividuelles: GroupStudentProgression[]
}

export interface AdminParcoursOption {
  idParcours: number
  nomParcours: string
  idCours?: number
  statutParcours?: string
}

export async function listStudents(params: {
  search?: string
  statut?: string
  statutCompte?: string
  idGroupe?: string
  page?: number
  per_page?: number
}): Promise<{ students: AdminStudent[]; meta: StudentListMeta }> {
  const response = await apiClient.get('/admin/etudiants', { params })
  const body = response.data as any
  return {
    students: (body.data ?? []) as AdminStudent[],
    meta: (body.meta ?? { current_page: 1, last_page: 1, total: 0, per_page: 15 }) as StudentListMeta,
  }
}

export async function listInscriptions(params: {
  search?: string
  statutCompte?: string
  page?: number
  per_page?: number
}): Promise<{ students: AdminStudent[]; meta: StudentListMeta }> {
  const response = await apiClient.get('/admin/inscriptions', { params })
  const body = response.data as any
  return {
    students: (body.data ?? []) as AdminStudent[],
    meta: (body.meta ?? { current_page: 1, last_page: 1, total: 0, per_page: 15 }) as StudentListMeta,
  }
}

export async function validerCompteEtudiant(id: number, motif?: string): Promise<AdminStudent> {
  const response = await apiClient.post(`/admin/etudiants/${id}/valider`, { motif: motif || null })
  return response.data.etudiant as AdminStudent
}

export async function refuserCompteEtudiant(id: number, motif: string): Promise<AdminStudent> {
  const response = await apiClient.post(`/admin/etudiants/${id}/refuser`, { motif })
  return response.data.etudiant as AdminStudent
}

export async function suspendreCompteEtudiant(id: number, motif: string): Promise<AdminStudent> {
  const response = await apiClient.post(`/admin/etudiants/${id}/suspendre`, { motif })
  return response.data.etudiant as AdminStudent
}

export async function reactiverCompteEtudiant(id: number, motif?: string): Promise<AdminStudent> {
  const response = await apiClient.post(`/admin/etudiants/${id}/reactiver`, { motif: motif || null })
  return response.data.etudiant as AdminStudent
}

export async function getDecisionsCompte(id: number): Promise<AccountDecisionHistoryItem[]> {
  const response = await apiClient.get(`/admin/etudiants/${id}/decisions`)
  return (response.data.decisions ?? []) as AccountDecisionHistoryItem[]
}

export async function getStudent(id: number): Promise<AdminStudent> {
  const response = await apiClient.get(`/admin/etudiants/${id}`)
  return response.data.etudiant as AdminStudent
}

export async function createStudent(data: {
  nomUtilisateur: string
  prenomUtilisateur: string
  email: string
  motDePasse: string
}): Promise<AdminStudent> {
  const response = await apiClient.post('/admin/etudiants', data)
  return response.data.etudiant as AdminStudent
}

export async function updateStudent(
  id: number,
  data: { nomUtilisateur?: string; prenomUtilisateur?: string; email?: string }
): Promise<AdminStudent> {
  const response = await apiClient.put(`/admin/etudiants/${id}`, data)
  return response.data.etudiant as AdminStudent
}

export async function setStudentStatut(id: number, actif: boolean): Promise<AdminStudent> {
  const response = await apiClient.patch(`/admin/etudiants/${id}/statut`, { statutUtilisateur: actif })
  return response.data.etudiant as AdminStudent
}

export async function changerGroupeEtudiant(id: number, idGroupe: number): Promise<unknown> {
  const response = await apiClient.post(`/admin/etudiants/${id}/changer-groupe`, { idGroupe })
  return response.data.appartenance
}

export async function getStudentStats(id: number): Promise<Record<string, unknown>> {
  const response = await apiClient.get(`/admin/statistics/students/${id}`)
  return (response.data.statistiques ?? {}) as Record<string, unknown>
}

export async function listGroups(): Promise<AdminGroup[]> {
  const response = await apiClient.get('/admin/groupes')
  return (response.data.groupes ?? []) as AdminGroup[]
}

export async function getGroup(id: number): Promise<AdminGroup> {
  const response = await apiClient.get(`/admin/groupes/${id}`)
  return response.data.groupe as AdminGroup
}

export async function createGroup(data: {
  nomGroupe: string
  descriptionGroupe?: string | null
  idCours: number
  idParcours: number
  idCoursMultiples?: number[]
}): Promise<AdminGroup> {
  const response = await apiClient.post('/admin/groupes', data)
  return response.data.groupe as AdminGroup
}

export async function updateGroup(
  id: number,
  data: {
    nomGroupe?: string
    descriptionGroupe?: string | null
    statutGroupe?: string
    idCours?: number
    idParcours?: number
    idCoursMultiples?: number[]
  }
): Promise<AdminGroup> {
  const response = await apiClient.put(`/admin/groupes/${id}`, data)
  return response.data.groupe as AdminGroup
}

export async function archiverGroup(id: number): Promise<AdminGroup> {
  const response = await apiClient.patch(`/admin/groupes/${id}/archiver`)
  return response.data.groupe as AdminGroup
}

export async function associerCoursGroupe(idGroupe: number, coursIds: number[]): Promise<AdminGroup> {
  const response = await apiClient.post(`/admin/groupes/${idGroupe}/cours`, { coursIds })
  return response.data.groupe as AdminGroup
}

export async function retirerCoursGroupe(idGroupe: number, idCours: number): Promise<AdminGroup> {
  const response = await apiClient.delete(`/admin/groupes/${idGroupe}/cours/${idCours}`)
  return response.data.groupe as AdminGroup
}

export async function getGroupStatistics(idGroupe: number): Promise<GroupStatistics> {
  const response = await apiClient.get(`/admin/groupes/${idGroupe}/statistiques`)
  return response.data.statistiques as GroupStatistics
}

export async function affecterEtudiant(
  idGroupe: number,
  idUtilisateur: number,
  autoriserMultiGroupes = false
): Promise<unknown> {
  const response = await apiClient.post(`/admin/groupes/${idGroupe}/etudiants`, {
    idUtilisateur,
    autoriserMultiGroupes,
  })
  return response.data
}

export async function retirerEtudiant(idGroupe: number, idUtilisateur: number): Promise<unknown> {
  const response = await apiClient.delete(`/admin/groupes/${idGroupe}/etudiants/${idUtilisateur}`)
  return response.data
}

export async function listParcours(): Promise<AdminParcoursOption[]> {
  const response = await apiClient.get('/admin/parcours')
  const body = response.data as any
  const raw = body?.data?.data ?? body?.data ?? body?.parcours ?? []
  return (Array.isArray(raw) ? raw : []) as AdminParcoursOption[]
}
