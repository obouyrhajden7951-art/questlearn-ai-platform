/**
 * TYPES — Module d'Analyse Pédagogique IA
 * Phase 7 — QuestLearn AI
 */

export type PerformanceLevel =
  | 'AVANCE'
  | 'BON'
  | 'MOYEN'
  | 'EN_DIFFICULTE'
  | 'CRITIQUE'
  | 'NON_EVALUABLE'

export type AnalysisStatus = 'TERMINEE' | 'EN_COURS' | 'ECHEC'

export interface StudentPedagogicalOverview {
  idUtilisateur: number
  nom: string
  prenom: string
  email: string
  groupes: string[]
  progression: number // 0-100%
  total_tentatives: number
  tentatives_echouees: number
  difficultes_actives: number
  needs_attention: boolean
  latest_analysis?: {
    id: number
    date: string
    status: AnalysisStatus
    performance_level: PerformanceLevel
    summary?: string
    provider?: string
  } | null
}

export interface StudentPedagogicalDataSnapshot {
  etudiant: {
    id: number
    nom: string
    prenom: string
    email: string
    groupes: string[]
    date_inscription?: string | null
  }
  progression: {
    etapes_total: number
    etapes_validees: number
    pourcentage_global: number
  }
  evaluations: {
    total_tentatives: number
    tentatives_reussies: number
    tentatives_echouees: number
    score_moyen: number
    temps_moyen_secondes: number
    historique_recent: Array<{
      defi: string
      score: number
      statut: string
      temps_secondes: number
      date: string | null
    }>
  }
  difficultes_detectees: Array<{
    notion: string
    description: string
    niveau: string
    occurrences: number
    statut: string
  }>
  maitrise_notions: Array<{
    nom_notion: string
    niveau: string
    score_moyen: number
  }>
}

export interface AIAnalysisResult {
  summary: string
  performance_level: PerformanceLevel
  mastered_concepts: string[]
  weak_concepts: string[]
  recurring_errors: string[]
  learning_difficulties: string[]
  recommendations: string[]
  chapters_to_review: string[]
  suggested_difficulty: 'FACILE' | 'MOYENNE' | 'DIFFICILE'
  confidence: number
  data_limitations: string[]
}

export interface AIAnalysisRecord {
  id: number
  created_at: string
  student_id: number
  student_name: string
  student_email: string
  admin_id: number
  admin_name: string
  provider: string
  model: string
  status: AnalysisStatus
  duration_seconds: number
  error_message?: string
  pedagogical_data_snapshot: StudentPedagogicalDataSnapshot
  analysis: AIAnalysisResult | null
}

export interface AIStatsOverview {
  total_analyses: number
  students_analyzed: number
  students_needing_attention: number
  students_at_risk_in_db?: number
  provider_configured: boolean
  provider_name: string
  model_name: string
  latest_analyses: AIAnalysisRecord[]
}
