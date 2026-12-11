export type ChallengeType = 'QCM' | 'ASSOCIATION' | 'DEBUG' | 'CODE' | 'VRAI_FAUX'
export type ChallengeValidationStatus = 'EN_ATTENTE' | 'VALIDE' | 'REJETE'

export interface QuestionOption {
  idOption: number
  idQuestion: number
  texteOption: string
  estCorrecte: boolean
}

export interface ChallengeQuestion {
  idQuestion: number
  idDefi: number
  enonce: string
  points: number
  ordreQuestion: number
  options?: QuestionOption[]
}

export interface ChallengeHint {
  idIndice: number
  idDefi: number
  niveauIndice: 1 | 2 | 3
  texteIndice: string
  coutEtoiles: number
}

export interface Challenge {
  idDefi: number
  titreDefi: string
  descriptionDefi: string
  typeDefi: ChallengeType
  statutValidation: ChallengeValidationStatus
  scoreMinimale: number
  recompenseEtoiles: number
  questions?: ChallengeQuestion[]
  indices?: ChallengeHint[]
}
