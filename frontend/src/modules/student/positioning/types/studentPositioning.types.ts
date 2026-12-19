/**
 * Contrats du test de positionnement côté étudiant.
 * Alignés sur TestPositionnementResource / ResultatPositionnementResource
 * (les options étudiant n'exposent jamais la bonne réponse).
 */

export interface StudentOptionTest {
  idOptionTest: number
  texteOptionTest: string
}

export interface StudentQuestionTest {
  idQuestionTest: number
  enonceQuestionTest: string
  typeQuestionTest: 'QCM' | 'TEXTE' | 'AUTRE' | string
  baremeQuestionTest: number
  options?: StudentOptionTest[]
}

export interface StudentPositioningTest {
  idTest: number
  idGroupe: number
  idCours: number
  titreTestPositionnement: string
  descriptionTestPositionnement: string | null
  dureeMinutes: number
  statutTestPositionnement?: string
  baremeTotal: number
  nombreQuestions?: number
  questions?: StudentQuestionTest[]
}

export interface StudentReponseTest {
  idReponseTest: number
  idQuestionTest: number
  idOptionTest: number | null
  contenuReponseTest: string | null
  estCorrecteReponseTest: boolean | null
  question?: StudentQuestionTest | null
  option?: StudentOptionTest | null
}

export interface StudentPositioningResult {
  idResultat: number
  idUtilisateur: number
  idTest: number
  scoreResultatPositionnement: number
  baremeTotal: number
  pourcentage: number
  niveauEstime: string
  datePassage: string | null
  statutValidation: string
  commentaireAdmin: string | null
  idAdminValidateur: number | null
  dateValidationDiagnostic: string | null
  validateur?: { idUtilisateur: number; nom: string; prenom: string; email: string } | null
  test?: { idTest?: number; titreTestPositionnement?: string } | null
  reponses?: StudentReponseTest[]
}

export interface CurrentTestResponse {
  dejaPasse: boolean
  dernierResultatId: number | null
  test: StudentPositioningTest
}

/** Verrou « test avant le cours » : requis = un test publié existe pour le groupe/cours de l'étudiant. */
export interface CourseGateStatus {
  requis: boolean
  dejaPasse: boolean
  titreTest?: string
  niveau?: string
  statutValidation?: string
}

export interface SubmitAnswer {
  idQuestionTest: number
  idOptionTest?: number | null
  contenuReponseTest?: string | null
}
