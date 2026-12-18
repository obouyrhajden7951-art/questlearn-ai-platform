/**
 * TYPES — MODULE DÉFIS ÉTUDIANT (PHASE 12)
 * QuestLearn AI — Contrats vérifiés depuis EtudiantDefiResource, TentativeResource, ReponseEtudiantResource, HintService.
 *
 * Règles métier validées backend :
 * - 3 tentatives échouées max (+ 3 par décision admin)
 * - 3 indices max par défi, dans l'ordre ordinal (1 → 2 → 3)
 * - Les indices sont désactivés après 3 échecs
 * - Résultat/points dévoilés uniquement après soumission (tentative terminée)
 * - estCorrecteOptionReponse strictement masqué côté frontend, révélé par le backend après submit
 */

// ---- Statuts ---------------------------------------------------------------------------

export type TentativeStatut = 'EN_COURS' | 'REUSSIE' | 'ECHOUEE' | 'ANNULEE'
export type QuestionType =
  | 'QCM'
  | 'QCM_UNIQUE'
  | 'QCM_MULTIPLE'
  | 'VRAI_FAUX'
  | 'TEXTE'
  | 'ASSOCIATION'
  | 'VIDEO_INTERACTIVE'
  | 'DEBUG'
  | 'AUTRE'
export type ChallengeType =
  | 'QCM'
  | 'VRAI_FAUX'
  | 'OUVERT'
  | 'ASSOCIATION'
  | 'VIDEO_INTERACTIVE'
  | 'GLISSER_DEPOSER'
  | 'DEBUG'
  | 'ENIGME'
  | 'AUTRE'
  | 'TEXTE_COURT'
  | 'EXERCICE_PRATIQUE'
  | 'DEFI_GROUPE'
export type ChallengeDifficulty = 'FACILE' | 'MOYEN' | 'DIFFICILE' | 'EXPERT' | 'DEBUTANT' | 'INTERMEDIAIRE' | 'AVANCE'

// ---- Défi côté étudiant (GET /api/etudiant/defis/:id — EtudiantDefiResource) ----------

export interface StudentChallengeOption {
  idOption: number
  texteOptionReponse: string
  // estCorrecteOptionReponse : strictement masqué — absent de l'API étudiant
}

export interface StudentChallengeQuestion {
  idQuestion: number
  enonceQuestionDefi: string
  typeQuestionDefi: QuestionType
  baremeQuestionDefi: number
  ordreQuestionDefi: number
  timestampVideoSecondes?: number | null
  langageCode?: string | null
  codeInitial?: string | null
  criteresPublics?: {
    longueurMinimale?: number
    elementsGauche?: string[]
    elementsDroite?: string[]
  } | null
  options: StudentChallengeOption[]
}

export interface StudentChallengeHint {
  idIndice: number
  contenuIndice: string
  ordreIndice: 1 | 2 | 3
  estConsulte: boolean     // renvoyé par HintService.getIndicesPourEtudiant
}

export interface StudentChallengeSalle {
  idSalle: number
  nomSalle: string
  typeSalle?: string
  chapitre?: { idChapitre: number; titreChapitre: string } | null
}

export interface StudentChallenge {
  idDefi: number
  idSalle?: number
  titreDefi: string
  consigne: string
  typeDefi: ChallengeType
  scoreMinimum: number      // seuil sur 10 pour valider le défi
  niveauDifficulte?: string
  dureeIndicativeMinutes?: number
  objectifsLies?: string[]
  contenuConfiguration?: Record<string, unknown> | null
  salle?: StudentChallengeSalle | null
  questions: StudentChallengeQuestion[]
  indices?: StudentChallengeHint[]
}

// ---- HintState (GET /api/etudiant/defis/:id/hints — HintService.getIndicesPourEtudiant) --

export interface StudentHintsState {
  totalIndicesDisponibles: number
  indicesUtilises: number       // 0–3
  indicesRestants: number       // max(0, 3 - utilisés)
  bloqueApresTroisEchecs: boolean
  indices: StudentChallengeHint[]
}

// ---- Tentative (TentativeResource) -------------------------------------------------------

export interface StudentAttemptAnswer {
  idReponse: number
  idTentative: number
  idQuestion: number
  idOption: number | null
  contenuReponseEtudiant: string | null
  numeroEssai: number
  dateReponse: string
  // Seulement après soumission :
  pointsObtenus?: number
  estCorrecteReponseEtudiant?: boolean
  explicationReponse?: string | null
  notionLiee?: string | null
  conseilRevision?: string
  ressourceRevision?: { idRessource: number; titreRessource: string; typeRessource: string } | null
}

export interface StudentAttempt {
  idTentative: number
  idUtilisateur: number
  idDefi: number
  dateDebutTentative: string
  dateFinTentative: string | null
  pointsTotal?: number          // présent seulement si terminée
  nbEssais: number
  scoreTentative?: number       // sur 10, présent seulement si terminée
  statutTentative: TentativeStatut
  etoilesObtenues?: number      // 0 à 5, présent seulement si terminée
  defi?: {
    idDefi: number
    titreDefi: string
    consigne: string
    typeDefi: ChallengeType
    scoreMinimum: number
    explicationPedagogique?: string | null
    salle?: { idSalle: number; nomSalle: string } | null
  } | null
  reponses?: StudentAttemptAnswer[]
}

// ---- State local de l'interface de jeu -------------------------------------------------

export interface QuestionAnswer {
  idQuestion: number
  selectedOptionIds: number[]        // QCM_UNIQUE → 1 élément, QCM_MULTIPLE → plusieurs
  texteLibre?: string                // pour TEXTE
}

export interface ChallengeSessionState {
  challenge: StudentChallenge
  attempt: StudentAttempt | null
  answers: Record<number, QuestionAnswer>  // clé = idQuestion
  currentQuestionIndex: number
  hintsState: StudentHintsState | null
  isSubmitting: boolean
  isCompleted: boolean
  error: string | null
}
