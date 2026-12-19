export type UserRole = 'ADMIN' | 'ETUDIANT'
export type UserStatus = 'ACTIF' | 'INACTIF' | 'SUSPENDU' | 'EN_ATTENTE' | 'VALIDE' | 'REFUSE'
export type AccountValidationStatus = 'EN_ATTENTE' | 'VALIDE' | 'REFUSE' | 'SUSPENDU'

export interface User {
  idUtilisateur: number
  nom: string
  prenom: string
  email: string
  telephone?: string | null
  niveauEtude?: string | null
  etablissement?: string | null
  role: UserRole
  statut: UserStatus
  statutCompte?: AccountValidationStatus
  dateCreation?: string
  derniereConnexion?: string | null
  // Informations spécifiques Étudiant
  soldeEtoiles?: number
  idGroupe?: number | null
  nomGroupe?: string | null
}
