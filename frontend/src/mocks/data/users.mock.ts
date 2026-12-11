import type { User } from '@/types/user.types'

export const MOCK_ADMIN_USER: User = {
  idUtilisateur: 1,
  nom: 'Admin',
  prenom: 'Système',
  email: 'admin@questlearn.ai',
  role: 'ADMIN',
  statut: 'ACTIF',
  dateCreation: '2026-01-01T08:00:00Z',
  derniereConnexion: new Date().toISOString(),
}

export const MOCK_STUDENT_USER: User = {
  idUtilisateur: 2,
  nom: 'Alex',
  prenom: 'Dupont',
  email: 'alex.dupont@etudiant.questlearn.ai',
  role: 'ETUDIANT',
  statut: 'ACTIF',
  dateCreation: '2026-01-15T09:30:00Z',
  derniereConnexion: new Date().toISOString(),
  soldeEtoiles: 5,
  idGroupe: 101,
  nomGroupe: 'Master Cyber & IA - Promo 2026',
}

export const MOCK_USERS_LIST: User[] = [
  MOCK_ADMIN_USER,
  MOCK_STUDENT_USER,
  {
    idUtilisateur: 3,
    nom: 'Sara',
    prenom: 'Benali',
    email: 'sara.benali@etudiant.questlearn.ai',
    role: 'ETUDIANT',
    statut: 'ACTIF',
    soldeEtoiles: 8,
    idGroupe: 101,
    nomGroupe: 'Master Cyber & IA - Promo 2026',
  },
  {
    idUtilisateur: 4,
    nom: 'Lucas',
    prenom: 'Martin',
    email: 'lucas.martin@etudiant.questlearn.ai',
    role: 'ETUDIANT',
    statut: 'ACTIF',
    soldeEtoiles: 3,
    idGroupe: 102,
    nomGroupe: 'Licence Informatique - Grp B',
  },
]
