export type UserRole = 'ADMIN' | 'ETUDIANT'
export type UserStatus = 'ACTIF' | 'INACTIF' | 'SUSPENDU'

export interface User {
  idUtilisateur: number
  nom: string
  prenom: string
  email: string
  role: UserRole
  statut: UserStatus
  dateCreation?: string
  derniereConnexion?: string | null
  // Informations spécifiques Étudiant
  soldeEtoiles?: number
  idGroupe?: number | null
  nomGroupe?: string | null
}
