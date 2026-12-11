export interface GameRoom {
  idSalle: number
  nomSalle: number | string
  titreSalle: string
  descriptionSalle: string
  ambiance: string
  modele3D?: string
  ordreSalle: number
  estBloquee?: boolean
}

export interface GameStage {
  idEtape: number
  idParcours: number
  idSalle: number
  idDefi: number
  ordreEtape: number
  estValidee?: boolean
}

export interface GamePath {
  idParcours: number
  titreParcours: string
  descriptionParcours: string
  difficulte: 'FACILE' | 'MOYEN' | 'DIFFICILE'
  etapes?: GameStage[]
}

export interface AICharacter {
  idPersonnage: number
  nom: string
  rolePersonnage: string
  avatar: string
  dialogueAccueil: string
}
