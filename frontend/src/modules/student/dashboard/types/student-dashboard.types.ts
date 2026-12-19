/**
 * TYPES — Student Dashboard Module
 * Phase 9 — QuestLearn AI
 */

export interface StudentGamificationProfile {
  level: number
  levelTitle: string
  currentXP: number
  nextLevelXP: number
  levelProgressPercent: number
  starsBalance: number
  completedChallengesCount: number
  badgesCount: number
  streakDays: number
  badges: StudentBadge[]
}

export interface StudentBadge {
  id: string
  title: string
  description: string
  iconName: string
  unlockedAt: string
  category: 'CHALLENGE' | 'STREAK' | 'MASTERY' | 'SPECIAL'
}

export interface StudentCourseProgress {
  idCours: number
  titre: string
  description: string
  progressionPourcentage: number
  chapitreActuel: string
  derniereLecon: {
    idLecon: number
    titre: string
    dureeMinutes: number
  }
  prochainsChapitres: string[]
  statut: 'EN_COURS' | 'TERMINE' | 'DISPONIBLE'
}

export interface StudentChallengeItem {
  idDefi: number
  titreDefi: string
  descriptionCourte: string
  typeDefi: 'QCM' | 'TEXTE_COURT' | 'VIDEO_INTERACTIVE' | 'EXERCICE_PRATIQUE' | 'DEFI_GROUPE'
  difficulte: 'FACILE' | 'MOYEN' | 'DIFFICILE' | 'EXPERT'
  pointsXP: number
  etoilesRecompense: number
  statut: 'DISPONIBLE' | 'EN_COURS' | 'TERMINE'
  isRecommended?: boolean
  recommendationReason?: string
}

export interface StudentActivityItem {
  id: string
  type: 'LECON_TERMINEE' | 'DEFI_REUSSI' | 'BADGE_OBTENU' | 'XP_GAGNE' | 'PROGRESSION_COURS'
  titre: string
  description: string
  date: string
  xpGagnes?: number
  etoilesGagnees?: number
}

export interface StudentAICompanion {
  idPersonnage: number
  nom: string
  role: string
  avatarUrl?: string
  description: string
  currentAdvice: string
  hasChatbotAccess: boolean
  hasLessonHelpAccess: boolean
}

export interface WeeklyGoal {
  id: string
  titre: string
  description: string
  cible: number
  actuel: number
  unite: string
  progressionPourcentage: number
  statut: 'EN_COURS' | 'ATTEINT'
  recompenseXP: number
  recompenseEtoiles: number
}

export interface NextLearningActivity {
  type: 'CHAPITRE' | 'ESCAPE_GAME' | 'SALLE_JEU' | 'EVALUATION'
  titre: string
  sousTitre: string
  route: string
  pourcentage: number
}

export interface StudentDashboardData {
  welcomeMessage: {
    prenom: string
    parcoursActif: string
    motivationalQuote: string
    dateJour: string
  }
  gamification: StudentGamificationProfile
  courses: {
    coursEnCours: StudentCourseProgress
    autresCours: StudentCourseProgress[]
  }
  challenges: {
    recommandes: StudentChallengeItem[]
    disponibles: StudentChallengeItem[]
    enCours: StudentChallengeItem[]
  }
  recentActivities: StudentActivityItem[]
  nextActivities?: NextLearningActivity[]
  aiCompanion: StudentAICompanion
  weeklyGoals: WeeklyGoal[]
}
