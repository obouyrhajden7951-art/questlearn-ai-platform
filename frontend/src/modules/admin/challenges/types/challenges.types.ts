/**
 * TYPES — Module de Gestion des Défis Pédagogiques & Validation
 * Phase 8 — QuestLearn AI
 */

export type ChallengeType =
  | 'QCM'
  | 'TEXTE_COURT'
  | 'VIDEO_INTERACTIVE'
  | 'EXERCICE_PRATIQUE'
  | 'DEFI_GROUPE'

export type ChallengeDifficulty = 'FACILE' | 'MOYEN' | 'DIFFICILE' | 'EXPERT'

export type ChallengeStatus =
  | 'BROUILLON'
  | 'A_VALIDER'
  | 'PUBLIE'
  | 'REFUSE'
  | 'ARCHIVE'

export type QuestionType = 'QCM_UNIQUE' | 'QCM_MULTIPLE' | 'TEXTE'

export interface ChallengeOption {
  idOption: number
  idQuestion: number
  texteOptionReponse: string
  estCorrecteOptionReponse: boolean
}

export interface ChallengeQuestion {
  idQuestion: number
  idDefi: number
  enonceQuestionDefi: string
  typeQuestionDefi: QuestionType
  baremeQuestionDefi: number
  ordreQuestionDefi: number
  explicationPedagogique?: string
  options: ChallengeOption[]
}

export interface ChallengeHint {
  idIndice: number
  idDefi: number
  contenuIndice: string
  ordreIndice: 1 | 2 | 3
  coutEtoiles: number
  conditionDisponibilite: string
}

export interface Challenge {
  idDefi: number
  idSalle?: number
  salleNom?: string
  idCours: number
  coursTitre: string
  idChapitre: number
  chapitreTitre: string
  notions: string[]
  titreDefi: string
  descriptionCourte: string
  consigne: string
  objectifPedagogique: string
  typeDefi: ChallengeType
  difficulte: ChallengeDifficulty
  dureeEstimeeMinutes: number
  dureeMaximaleMinutes: number
  tentativesMax: number
  scoreMinimum: number // Barème sur 10 (0-10)
  pointsRecompense: number
  criteresReussite: string
  statut: ChallengeStatus
  nbTentatives: number
  tauxReussite: number // 0-100%
  dateCreation: string
  dateModification?: string
  questions: ChallengeQuestion[]
  indices: ChallengeHint[]
  contenuConfiguration?: string
}

export interface ChallengeFormData {
  titreDefi: string
  descriptionCourte: string
  consigne: string
  objectifPedagogique: string
  typeDefi: ChallengeType
  difficulte: ChallengeDifficulty
  dureeEstimeeMinutes: number
  dureeMaximaleMinutes: number
  tentativesMax: number
  scoreMinimum: number
  pointsRecompense: number
  criteresReussite: string
  statut: ChallengeStatus
  idCours: number
  idChapitre: number
  notions: string[]
  idSalle?: number
}

export interface AttemptAnswerDetail {
  idReponse: number
  idQuestion: number
  questionEnonce: string
  reponseFournie: string
  estCorrecte: boolean
  pointsObtenus: number
  numeroEssai: number
  erreurPedagogique?: string
}

export type AttemptStatus = 'EN_COURS' | 'REUSSIE' | 'ECHOUEE'

export interface ChallengeAttempt {
  idTentative: number
  idUtilisateur: number
  etudiantNom: string
  etudiantEmail: string
  idGroupe?: number
  groupeNom: string
  idDefi: number
  defiTitre: string
  defiType: ChallengeType
  dateDebutTentative: string
  dateFinTentative?: string
  dureeSecondes: number
  nbEssais: number
  scoreTentative: number
  scoreMinimum: number
  statutTentative: AttemptStatus
  reponses: AttemptAnswerDetail[]
}

export type GroupValidationStatus =
  | 'EN_ATTENTE'
  | 'VALIDE'
  | 'REFUSE'
  | 'CORRECTION_DEMANDEE'

export interface GroupChallengeSubmission {
  idSoumission: number
  idGroupe: number
  groupeNom: string
  idDefi: number
  defiTitre: string
  participants: string[]
  dateSoumission: string
  livrables: string
  reponsesResume: string
  progressionPourcentage: number
  statutValidation: GroupValidationStatus
  commentaireAdmin?: string
  dateDecision?: string
  isSimulated: boolean
}

export interface ChallengeStats {
  total: number
  publies: number
  brouillons: number
  archives: number
  enAttenteValidation: number
}

/**
 * Version sécurisée d'une question destinée à l'étudiant avant correction :
 * aucune bonne réponse ni explication post-correction n'est exposée.
 */
export interface StudentSafeChallengeQuestion {
  idQuestion: number
  enonceQuestionDefi: string
  typeQuestionDefi: QuestionType
  baremeQuestionDefi: number
  ordreQuestionDefi: number
  options: Array<{
    idOption: number
    texteOptionReponse: string
  }>
}
