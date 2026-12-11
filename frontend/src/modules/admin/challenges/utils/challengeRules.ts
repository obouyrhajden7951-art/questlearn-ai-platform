/**
 * RÈGLES MÉTIER CENTRALISÉES — Module Défis Pédagogiques
 * Phase 8 — QuestLearn AI
 */

import type {
  Challenge,
  ChallengeFormData,
  ChallengeHint,
  ChallengeQuestion,
  StudentSafeChallengeQuestion,
} from '../types/challenges.types'

/** Règle métier centralisée : maximum 3 indices par défi (aligné avec IndiceService.php) */
export const MAX_HINTS_PER_CHALLENGE = 3

/** Ordres autorisés pour les indices (1, 2, 3) */
export const HINT_ALLOWED_ORDERS = [1, 2, 3] as const

/** Nombre d'échecs entraînant le blocage des indices pour l'étudiant (HintService.php) */
export const MAX_FAILED_ATTEMPTS_BEFORE_LOCK = 3

/** Échelle de notation officielle sur 10 */
export const SCORE_SCALE_MAX = 10

export interface HintValidationResult {
  valid: boolean
  errors: string[]
}

/**
 * Valide l'ensemble des indices d'un défi selon les règles métier centralisées.
 */
export function validateHintsRule(hints: ChallengeHint[]): HintValidationResult {
  const errors: string[] = []

  if (hints.length > MAX_HINTS_PER_CHALLENGE) {
    errors.push(`Un défi ne peut pas contenir plus de ${MAX_HINTS_PER_CHALLENGE} indices.`)
  }

  const seenOrders = new Set<number>()
  hints.forEach((hint, index) => {
    if (!hint.contenuIndice || hint.contenuIndice.trim().length < 3) {
      errors.push(`L'indice #${index + 1} doit contenir au moins 3 caractères.`)
    }
    if (!HINT_ALLOWED_ORDERS.includes(hint.ordreIndice)) {
      errors.push(`L'ordre de l'indice #${index + 1} doit être 1, 2 ou 3.`)
    }
    if (seenOrders.has(hint.ordreIndice)) {
      errors.push(`L'ordre ${hint.ordreIndice} est utilisé plusieurs fois.`)
    }
    seenOrders.add(hint.ordreIndice)

    if (hint.coutEtoiles < 0) {
      errors.push(`Le coût en étoiles de l'indice #${index + 1} ne peut pas être négatif.`)
    }
  })

  return {
    valid: errors.length === 0,
    errors,
  }
}

/**
 * Retourne le prochain ordre disponible (1, 2 ou 3) ou null si déjà 3 indices.
 */
export function getNextAvailableHintOrder(hints: ChallengeHint[]): 1 | 2 | 3 | null {
  if (hints.length >= MAX_HINTS_PER_CHALLENGE) return null
  const used = new Set(hints.map((h) => h.ordreIndice))
  for (const order of HINT_ALLOWED_ORDERS) {
    if (!used.has(order)) return order
  }
  return null
}

/**
 * Valide une question de QCM (énoncé, barème, propositions, au moins une bonne réponse).
 */
export function validateQuestionRule(question: ChallengeQuestion): string[] {
  const errors: string[] = []

  if (!question.enonceQuestionDefi || question.enonceQuestionDefi.trim().length < 5) {
    errors.push("L'énoncé de la question doit contenir au moins 5 caractères.")
  }
  if (question.baremeQuestionDefi <= 0) {
    errors.push('Le barème de la question doit être strictement positif.')
  }

  if (question.typeQuestionDefi === 'QCM_UNIQUE' || question.typeQuestionDefi === 'QCM_MULTIPLE') {
    if (question.options.length < 2) {
      errors.push('Un QCM doit comporter au moins 2 propositions.')
    }
    const emptyOptions = question.options.some((opt) => !opt.texteOptionReponse.trim())
    if (emptyOptions) {
      errors.push('Toutes les propositions doivent avoir un texte non vide.')
    }
    const correctCount = question.options.filter((opt) => opt.estCorrecteOptionReponse).length
    if (correctCount === 0) {
      errors.push('Au moins une proposition doit être marquée comme correcte.')
    }
    if (question.typeQuestionDefi === 'QCM_UNIQUE' && correctCount > 1) {
      errors.push('Une question à choix unique ne peut avoir qu’une seule bonne réponse.')
    }
  }

  return errors
}

/**
 * Valide le formulaire principal de création/modification d'un défi.
 */
export function validateChallengeForm(data: ChallengeFormData): Record<string, string> {
  const errors: Record<string, string> = {}

  if (!data.titreDefi || data.titreDefi.trim().length < 4) {
    errors.titreDefi = 'Le titre doit contenir au moins 4 caractères.'
  }
  if (!data.descriptionCourte || data.descriptionCourte.trim().length < 10) {
    errors.descriptionCourte = 'La description courte doit contenir au moins 10 caractères.'
  }
  if (!data.consigne || data.consigne.trim().length < 10) {
    errors.consigne = 'Les consignes doivent contenir au moins 10 caractères.'
  }
  if (!data.objectifPedagogique || data.objectifPedagogique.trim().length < 5) {
    errors.objectifPedagogique = "L'objectif pédagogique est requis."
  }
  if (!data.idCours || data.idCours <= 0) {
    errors.idCours = 'Veuillez associer un cours.'
  }
  if (!data.idChapitre || data.idChapitre <= 0) {
    errors.idChapitre = 'Veuillez associer un chapitre.'
  }
  if (data.dureeEstimeeMinutes <= 0) {
    errors.dureeEstimeeMinutes = 'La durée estimée doit être supérieure à 0 minute.'
  }
  if (data.dureeMaximaleMinutes < data.dureeEstimeeMinutes) {
    errors.dureeMaximaleMinutes = 'La durée maximale doit être supérieure ou égale à la durée estimée.'
  }
  if (data.tentativesMax < 1) {
    errors.tentativesMax = 'Au moins 1 tentative doit être autorisée.'
  }
  if (data.scoreMinimum < 0 || data.scoreMinimum > SCORE_SCALE_MAX) {
    errors.scoreMinimum = `Le score minimum doit être compris entre 0 et ${SCORE_SCALE_MAX}.`
  }
  if (data.pointsRecompense < 0) {
    errors.pointsRecompense = 'Les points de récompense doivent être positifs ou nuls.'
  }

  return errors
}

/**
 * Filtre les données d'un défi pour l'aperçu étudiant avant correction :
 * garantit qu'aucune bonne réponse (`estCorrecteOptionReponse`) ni explication
 * pédagogique post-correction ne fuite dans la payload étudiante.
 */
export function sanitizeQuestionsForStudentPreview(
  questions: ChallengeQuestion[]
): StudentSafeChallengeQuestion[] {
  return questions.map((q) => ({
    idQuestion: q.idQuestion,
    enonceQuestionDefi: q.enonceQuestionDefi,
    typeQuestionDefi: q.typeQuestionDefi,
    baremeQuestionDefi: q.baremeQuestionDefi,
    ordreQuestionDefi: q.ordreQuestionDefi,
    options: q.options.map((opt) => ({
      idOption: opt.idOption,
      texteOptionReponse: opt.texteOptionReponse,
    })),
  }))
}

/**
 * Calcule les KPIs d'une liste de défis.
 */
export function computeChallengeStats(challenges: Challenge[]) {
  return {
    total: challenges.length,
    publies: challenges.filter((c) => c.statut === 'PUBLIE').length,
    brouillons: challenges.filter((c) => c.statut === 'BROUILLON').length,
    archives: challenges.filter((c) => c.statut === 'ARCHIVE').length,
    enAttenteValidation: challenges.filter((c) => c.statut === 'A_VALIDER').length,
  }
}
