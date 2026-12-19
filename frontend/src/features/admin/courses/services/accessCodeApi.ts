import { apiClient } from '@/services/api'

export interface AdminAccessCode {
  idCodeAcces: number
  idCours: number
  idGroupe: number | null
  prefixeCode: string
  libelle: string | null
  estActif: boolean
  estExpire: boolean
  dateExpiration: string | null
  maxUtilisations: number | null
  nbUtilisations: number
  dateCreation: string | null
  cours?: { idCours: number; titreCours: string } | null
  groupe?: { idGroupe: number; nomGroupe: string } | null
}

export interface AccessCodeUsage {
  idUtilisationCode: number
  dateUtilisation: string | null
  etudiant?: { idUtilisateur: number; nomComplet: string; email: string } | null
  groupe?: { idGroupe: number; nomGroupe: string } | null
}

export const accessCodeApi = {
  async list(params?: { idCours?: number; idGroupe?: number }): Promise<AdminAccessCode[]> {
    const res = await apiClient.get<{ codes: AdminAccessCode[] }>('/admin/codes-acces', { params })
    return res.data.codes ?? []
  },
  async generate(payload: {
    idCours: number
    idGroupe?: number | null
    libelle?: string
    dateExpiration?: string | null
    maxUtilisations?: number | null
    activerProtectionCours?: boolean
  }): Promise<{ codeEnClair: string; codeAcces: AdminAccessCode; message: string }> {
    const res = await apiClient.post('/admin/codes-acces', payload)
    return res.data
  },
  async renew(idCodeAcces: number): Promise<{ codeEnClair: string; codeAcces: AdminAccessCode; message: string }> {
    const res = await apiClient.post(`/admin/codes-acces/${idCodeAcces}/renouveler`)
    return res.data
  },
  async update(
    idCodeAcces: number,
    payload: { libelle?: string | null; estActif?: boolean; dateExpiration?: string | null; maxUtilisations?: number | null }
  ): Promise<AdminAccessCode> {
    const res = await apiClient.put(`/admin/codes-acces/${idCodeAcces}`, payload)
    return res.data.codeAcces
  },
  async deactivate(idCodeAcces: number): Promise<AdminAccessCode> {
    const res = await apiClient.patch(`/admin/codes-acces/${idCodeAcces}/desactiver`)
    return res.data.codeAcces
  },
  async usages(idCodeAcces: number): Promise<AccessCodeUsage[]> {
    const res = await apiClient.get<{ utilisations: AccessCodeUsage[] }>(`/admin/codes-acces/${idCodeAcces}/utilisations`)
    return res.data.utilisations ?? []
  },
}
