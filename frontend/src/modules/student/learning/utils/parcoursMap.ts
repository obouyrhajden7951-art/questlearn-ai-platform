/**
 * Logique pure de la carte du parcours (testable sans rendu React).
 */

export interface ParcoursMapRow {
  idChapitre: number
  titreChapitre: string
  ordreChapitre?: number
  statut: string
  motifVerrouillage?: string | null
  actionLabel?: string
  pourcentageProgression?: number
  escapeGame?: {
    statutSalle?: string
    nomSalle?: string | null
    scoreSalle?: number | null
    debloque?: boolean
    termine?: boolean
  } | null
}

export type NodeState = 'done' | 'active' | 'available' | 'locked'

export const chapitreState = (row: ParcoursMapRow): NodeState => {
  if (row.statut === 'TERMINEE') return 'done'
  if (row.statut === 'VERROUILLEE') return 'locked'
  if (row.statut === 'EN_COURS') return 'active'
  return 'available'
}

export const salleState = (row: ParcoursMapRow): NodeState | null => {
  const statut = row.escapeGame?.statutSalle
  if (!statut || statut === 'INDISPONIBLE') return null
  if (statut === 'VALIDEE' || row.escapeGame?.termine) return 'done'
  if (statut === 'VERROUILLEE') return 'locked'
  if (statut === 'EN_COURS' || statut === 'ECHOUEE') return 'active'
  return 'available'
}

/** Prochaine étape non terminée : la destination à mettre en avant. */
export const prochaineDestination = (chapitres: ParcoursMapRow[]): ParcoursMapRow | null =>
  chapitres.find((row) => row.statut !== 'TERMINEE') ?? null

export const salleLabel: Record<string, string> = {
  VALIDEE: 'Salle validée',
  VERROUILLEE: 'Salle verrouillée',
  EN_COURS: 'Salle en cours',
  ECHOUEE: 'Salle échouée',
  DISPONIBLE: 'Salle disponible',
}
