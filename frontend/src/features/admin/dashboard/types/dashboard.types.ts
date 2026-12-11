/**
 * DASHBOARD TYPES — QuestLearn AI
 * Phase 4 — Admin Dashboard
 *
 * Toutes les données sont actuellement simulées (MockDashboardService).
 * Ces types sont conçus pour correspondre aux futurs endpoints de l'API PHP/Laravel.
 */

// ─── Statistiques principales ─────────────────────────────────────────────────

export interface DashboardStat {
  id: string
  label: string
  value: number | string
  previousValue?: number | string
  unit?: string
  changePercent?: number
  changeLabel?: string
  isPositive?: boolean
  icon: string // Lucide icon name (string key)
  color: 'primary' | 'accent' | 'warning' | 'success' | 'danger' | 'secondary'
}

export interface DashboardStats {
  totalEtudiants: number
  totalGroupes: number
  totalCours: number
  totalDefis: number
  etudiantsActifs: number
  notificationsEnAttente?: number
  tauxProgressionMoyen: number // 0–100
  previousPeriod: {
    totalEtudiants: number
    totalGroupes: number
    totalCours: number
    totalDefis: number
    etudiantsActifs: number
    tauxProgressionMoyen: number
  }
}

// ─── Graphique d'activité ─────────────────────────────────────────────────────

export type ActivityPeriod = '7d' | '30d'

export interface ActivityDataPoint {
  date: string        // "DD/MM" format for display
  connexions: number
  defisTermines: number
  coursConsultes: number
}

export interface ActivityChartData {
  period: ActivityPeriod
  data: ActivityDataPoint[]
}

// ─── Progression des étudiants ────────────────────────────────────────────────

export interface ProgressionLevel {
  label: string
  min: number
  max: number
  count: number
  color: string
}

export interface StudentProgressionData {
  progressionMoyenne: number
  etudiantsEnDifficulte: number
  etudiantsAyantTermine: number
  totalEtudiants: number
  niveaux: ProgressionLevel[]
}

// ─── Activité récente ─────────────────────────────────────────────────────────

export type ActivityType =
  | 'student_registered'
  | 'course_completed'
  | 'challenge_completed'
  | 'ai_analysis'
  | 'group_created'
  | 'student_inactive'

export interface RecentActivity {
  id: string
  type: ActivityType
  title: string
  description: string
  actor?: string   // Name of the person who triggered the activity
  timestamp: Date
  meta?: string    // Extra contextual info (course name, group, etc.)
}

// ─── Étudiants à surveiller ──────────────────────────────────────────────────

export type StudentStatus = 'EN_PROGRESSION' | 'INACTIF' | 'EN_DIFFICULTE' | 'EXCELLENT'

export interface StudentAtRisk {
  id: number
  nom: string
  prenom: string
  email: string
  groupe: string
  progression: number   // 0–100
  derniereActivite: Date
  statut: StudentStatus
  coursEnCours?: string
  nbEchecsConsecutifs?: number
}

// ─── Réponse complète du service ─────────────────────────────────────────────

export interface DashboardData {
  stats: DashboardStats
  activityChart7d: ActivityChartData
  activityChart30d: ActivityChartData
  studentProgression: StudentProgressionData
  recentActivities: RecentActivity[]
  studentsAtRisk: StudentAtRisk[]
  lastUpdated: Date
}
