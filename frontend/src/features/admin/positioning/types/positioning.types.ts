/**
 * Contrats de l'administration des tests de positionnement.
 * Alignés sur les ressources Laravel (Test/Question/Option/Resultat/Reponse).
 */

export type TestStatut = 'BROUILLON' | 'PUBLIE' | 'DESACTIVE'
export type QuestionType = 'QCM' | 'TEXTE' | 'AUTRE'
export type DiagnosticStatut = 'EN_ATTENTE' | 'VALIDE' | 'REVISE'

export interface AdminOptionTest {
  idOptionTest: number
  idQuestionTest: number
  texteOptionTest: string
  estCorrecteOptionTest?: boolean
}

export interface AdminQuestionTest {
  idQuestionTest: number
  idTest: number
  enonceQuestionTest: string
  typeQuestionTest: QuestionType | string
  baremeQuestionTest: number
  options?: AdminOptionTest[]
}

export interface AdminTestPositionnement {
  idTest: number
  idGroupe: number
  idCours: number
  titreTestPositionnement: string
  descriptionTestPositionnement: string | null
  dureeMinutes: number
  statutTestPositionnement: TestStatut | string
  dateCreationTestPositionnement: string | null
  baremeTotal: number
  nombreQuestions?: number
  groupe?: { idGroupe: number; nomGroupe: string } | null
  cours?: { idCours: number; titreCours: string } | null
  questions?: AdminQuestionTest[]
}

export interface AdminReponseTest {
  idReponseTest: number
  idResultat: number
  idQuestionTest: number
  idOptionTest: number | null
  contenuReponseTest: string | null
  estCorrecteReponseTest: boolean | null
  question?: AdminQuestionTest | null
  option?: AdminOptionTest | null
}

export interface AdminResultatPositionnement {
  idResultat: number
  idUtilisateur: number
  idTest: number
  scoreResultatPositionnement: number
  baremeTotal: number
  pourcentage: number
  niveauEstime: string
  datePassage: string | null
  statutValidation: DiagnosticStatut | string
  commentaireAdmin: string | null
  idAdminValidateur: number | null
  dateValidationDiagnostic: string | null
  utilisateur?: { idUtilisateur: number; nom: string; prenom: string; email: string } | null
  validateur?: { idUtilisateur: number; nom: string; prenom: string; email: string } | null
  test?: AdminTestPositionnement | null
  reponses?: AdminReponseTest[]
}

export interface AdminTestPayload {
  idGroupe: number
  idCours: number
  titreTestPositionnement: string
  descriptionTestPositionnement?: string | null
  dureeMinutes: number
  statutTestPositionnement?: TestStatut
}

export interface AdminQuestionPayload {
  enonceQuestionTest: string
  typeQuestionTest: QuestionType
  baremeQuestionTest: number
  options?: { texteOptionTest: string; estCorrecteOptionTest: boolean }[]
}
