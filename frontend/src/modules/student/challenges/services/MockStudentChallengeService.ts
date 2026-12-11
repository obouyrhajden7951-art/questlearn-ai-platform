/**
 * MOCK STUDENT CHALLENGE SERVICE — QuestLearn AI (Phase 12)
 * Données cohérentes avec la Phase 10 (cours Architecture des Ordinateurs) et la Phase 11 (Salle 02).
 * Contrats vérifiés depuis EtudiantDefiResource, TentativeResource, HintService.
 *
 * Règles métier respectées :
 * - 3 indices max, dans l'ordre ordinal
 * - 3 échecs max (désactivation indices + blocage tentatives)
 * - Réponses correctes masquées avant soumission
 */

import type {
  StudentChallenge,
  StudentAttempt,
  StudentHintsState,
  StudentAttemptAnswer,
} from '../types/student-challenge.types'

const delay = (ms = 120) => new Promise((r) => setTimeout(r, ms))

// ---- Données de démonstration ----------------------------------------------------------

export const DEMO_CHALLENGE_1: StudentChallenge = {
  idDefi: 1,
  idSalle: 2,
  titreDefi: "Défi Gamma — Décodage du Jeu d'Instructions",
  consigne: `Vous êtes dans l'Atelier Assembleur de QuestLearn. Le séquenceur principal a subi une corruption partielle.\n\nVotre mission : identifier les bonnes instructions machine et les registres impliqués pour restaurer le pipeline d'exécution.\n\nRépondez aux 3 questions suivantes. Un score d'au moins 6/10 est requis pour débloquer le verrou de sortie.`,
  typeDefi: 'QCM',
  scoreMinimum: 6,
  salle: {
    idSalle: 2,
    nomSalle: 'Salle 02',
    typeSalle: 'LABORATOIRE',
    chapitre: { idChapitre: 2, titreChapitre: "Assembleur, Jeu d'Instructions (ISA) & Registres" },
  },
  questions: [
    {
      idQuestion: 1,
      enonceQuestionDefi: 'Quelle instruction assembleur x86 permet de copier la valeur du registre EBX dans EAX ?',
      typeQuestionDefi: 'QCM_UNIQUE',
      baremeQuestionDefi: 3,
      ordreQuestionDefi: 1,
      options: [
        { idOption: 1, texteOptionReponse: 'ADD EAX, EBX' },
        { idOption: 2, texteOptionReponse: 'MOV EAX, EBX' },
        { idOption: 3, texteOptionReponse: 'CMP EAX, EBX' },
        { idOption: 4, texteOptionReponse: 'PUSH EBX' },
      ],
    },
    {
      idQuestion: 2,
      enonceQuestionDefi: "Dans le cycle d'exécution Fetch-Decode-Execute, que contient le Program Counter (PC) ?",
      typeQuestionDefi: 'QCM_UNIQUE',
      baremeQuestionDefi: 3,
      ordreQuestionDefi: 2,
      options: [
        { idOption: 5, texteOptionReponse: 'Le résultat de la dernière opération arithmétique' },
        { idOption: 6, texteOptionReponse: "L'adresse mémoire de la prochaine instruction à exécuter" },
        { idOption: 7, texteOptionReponse: "Le registre d'accumulateur principal" },
        { idOption: 8, texteOptionReponse: "L'indicateur de dépassement (overflow flag)" },
      ],
    },
    {
      idQuestion: 3,
      enonceQuestionDefi: "Lesquelles de ces unités font partie de l'architecture de Von Neumann ? (Plusieurs réponses possibles)",
      typeQuestionDefi: 'QCM_MULTIPLE',
      baremeQuestionDefi: 4,
      ordreQuestionDefi: 3,
      options: [
        { idOption: 9, texteOptionReponse: 'Unité Arithmétique et Logique (UAL/ALU)' },
        { idOption: 10, texteOptionReponse: 'Unité de Contrôle (UC)' },
        { idOption: 11, texteOptionReponse: 'Carte graphique dédiée (GPU)' },
        { idOption: 12, texteOptionReponse: 'Mémoire principale' },
      ],
    },
  ],
  indices: [
    { idIndice: 1, contenuIndice: "L'instruction MOV (Move) est fondamentale en assembleur x86 : elle copie la valeur source dans la destination. Syntaxe : MOV destination, source.", ordreIndice: 1, estConsulte: false },
    { idIndice: 2, contenuIndice: "Le Program Counter (PC), aussi appelé IP (Instruction Pointer) en x86, est incrémenté automatiquement après chaque cycle Fetch pour pointer vers l'instruction suivante.", ordreIndice: 2, estConsulte: false },
    { idIndice: 3, contenuIndice: 'Von Neumann définit 5 composants essentiels : UC (contrôle), UAL (calcul), Mémoire, Entrées et Sorties. Les GPU et co-processeurs sont des extensions postérieures au modèle originel.', ordreIndice: 3, estConsulte: false },
  ],
}

// ---- État mock mutable (session en mémoire) -------------------------------------------

let mockAttempt: StudentAttempt | null = null
let mockHintsUsed: number[] = []
let mockFailCount = 0

export const mockStudentChallengeService = {
  resetForTests() {
    mockAttempt = null
    mockHintsUsed = []
    mockFailCount = 0
  },

  async getChallenge(challengeId: number): Promise<StudentChallenge> {
    await delay(100)
    if (challengeId === 1) return structuredClone(DEMO_CHALLENGE_1)
    throw new Error(`Défi #${challengeId} introuvable.`)
  },

  async startAttempt(challengeId: number): Promise<StudentAttempt> {
    await delay(100)
    // Vérification blocage par 3 échecs (côté mock uniquement ; le backend reste la source de vérité réelle)
    if (mockFailCount >= 3) {
      throw new Error('Le nombre de tentatives échouées autorisé est atteint. Une décision administrative est nécessaire.')
    }
    if (mockAttempt && mockAttempt.statutTentative === 'REUSSIE') {
      throw new Error('Ce défi a déjà été réussi et ne peut plus être rejoué.')
    }
    mockAttempt = {
      idTentative: 1001,
      idUtilisateur: 42,
      idDefi: challengeId,
      dateDebutTentative: new Date().toISOString(),
      dateFinTentative: null,
      nbEssais: 0,
      statutTentative: 'EN_COURS',
    }
    return structuredClone(mockAttempt)
  },

  async getHints(challengeId: number): Promise<StudentHintsState> {
    await delay(80)
    const challenge = await this.getChallenge(challengeId)
    const hints = challenge.indices || []
    return {
      totalIndicesDisponibles: hints.length,
      indicesUtilises: mockHintsUsed.length,
      indicesRestants: Math.max(0, 3 - mockHintsUsed.length),
      bloqueApresTroisEchecs: mockFailCount >= 3,
      indices: hints.map((h) => ({ ...h, estConsulte: mockHintsUsed.includes(h.idIndice) })),
    }
  },

  async useHint(challengeId: number, hintId: number): Promise<{ contenuIndice: string }> {
    await delay(100)
    if (mockFailCount >= 3) {
      throw new Error("Les demandes d'indices sont désactivées suite à 3 tentatives échouées.")
    }
    const distinctUsed = [...new Set(mockHintsUsed)]
    if (!distinctUsed.includes(hintId) && distinctUsed.length >= 3) {
      throw new Error('Vous avez déjà consulté le nombre maximum autorisé de 3 indices pour ce défi.')
    }
    const challenge = await this.getChallenge(challengeId)
    const hint = (challenge.indices || []).find((h) => h.idIndice === hintId)
    if (!hint) throw new Error(`Indice #${hintId} introuvable.`)

    // Vérifier l'ordre ordinal
    const nextOrder = distinctUsed.length + 1
    if (!distinctUsed.includes(hintId) && hint.ordreIndice !== nextOrder) {
      throw new Error(`Les indices doivent être consultés dans l'ordre 1, 2 puis 3.`)
    }

    if (!mockHintsUsed.includes(hintId)) mockHintsUsed.push(hintId)
    return { contenuIndice: hint.contenuIndice }
  },

  async submitAttempt(
    _tentativeId: number,
    answers: { idQuestion: number; idOptions: number[]; texte?: string }[]
  ): Promise<StudentAttempt> {
    await delay(200)
    if (!mockAttempt) throw new Error('Aucune tentative en cours.')

    // Correction locale simplifiée (correctes hardcodées pour la démo)
    const correctAnswers: Record<number, number[]> = {
      1: [2],       // MOV EAX, EBX
      2: [6],       // PC = adresse prochaine instruction
      3: [9, 10, 12], // UAL + UC + Mémoire
    }

    let totalPoints = 0
    const questions = DEMO_CHALLENGE_1.questions
    const reponses: StudentAttemptAnswer[] = answers.map((ans) => {
      const question = questions.find((q) => q.idQuestion === ans.idQuestion)
      const correctIds = correctAnswers[ans.idQuestion] || []
      const selectedIds = ans.idOptions.sort()
      const isCorrect =
        selectedIds.length === correctIds.length &&
        selectedIds.every((id) => correctIds.includes(id))
      const pts = isCorrect ? (question?.baremeQuestionDefi ?? 0) : 0
      totalPoints += pts
      return {
        idReponse: 2000 + ans.idQuestion,
        idTentative: mockAttempt!.idTentative,
        idQuestion: ans.idQuestion,
        idOption: ans.idOptions[0] ?? null,
        contenuReponseEtudiant: null,
        numeroEssai: 1,
        dateReponse: new Date().toISOString(),
        pointsObtenus: pts,
        estCorrecteReponseEtudiant: isCorrect,
      }
    })

    const totalPossible = questions.reduce((s, q) => s + q.baremeQuestionDefi, 0)
    const scoreOn10 = totalPossible > 0 ? (totalPoints / totalPossible) * 10 : 0
    const isReussie = scoreOn10 >= DEMO_CHALLENGE_1.scoreMinimum

    if (!isReussie) mockFailCount++

    mockAttempt = {
      ...mockAttempt,
      dateFinTentative: new Date().toISOString(),
      pointsTotal: totalPoints,
      nbEssais: answers.length,
      scoreTentative: Math.round(scoreOn10 * 10) / 10,
      statutTentative: isReussie ? 'REUSSIE' : 'ECHOUEE',
      reponses,
    }
    return structuredClone(mockAttempt)
  },

  async getAttemptDetails(tentativeId: number): Promise<StudentAttempt> {
    await delay(80)
    if (mockAttempt && mockAttempt.idTentative === tentativeId) {
      return structuredClone(mockAttempt)
    }
    throw new Error(`Tentative #${tentativeId} introuvable.`)
  },

  getFailCount(): number {
    return mockFailCount
  },
}
