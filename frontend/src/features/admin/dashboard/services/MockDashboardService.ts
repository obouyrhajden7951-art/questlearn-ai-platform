/**
 * MOCK DASHBOARD SERVICE — QuestLearn AI
 * Phase 4 — Admin Dashboard
 *
 * ⚠️ DONNÉES DE DÉMONSTRATION UNIQUEMENT
 * Ce service simule les données du tableau de bord administrateur.
 * Il sera remplacé par des appels API réels vers le backend PHP/Laravel
 * une fois les endpoints validés.
 *
 * Interface future : DashboardService.ts (via IAuthService pattern)
 */

import type {
  DashboardData,
  DashboardStats,
  ActivityChartData,
  StudentProgressionData,
  RecentActivity,
  StudentAtRisk,
} from '../types/dashboard.types'

// ─── Helpers ─────────────────────────────────────────────────────────────────

function daysAgo(days: number): Date {
  const d = new Date()
  d.setDate(d.getDate() - days)
  return d
}

function hoursAgo(hours: number): Date {
  const d = new Date()
  d.setHours(d.getHours() - hours)
  return d
}

function minutesAgo(minutes: number): Date {
  const d = new Date()
  d.setMinutes(d.getMinutes() - minutes)
  return d
}

// ─── Stats principales ────────────────────────────────────────────────────────

const MOCK_STATS: DashboardStats = {
  totalEtudiants: 247,
  totalGroupes: 12,
  totalCours: 18,
  totalDefis: 94,
  etudiantsActifs: 189,
  tauxProgressionMoyen: 64,
  previousPeriod: {
    totalEtudiants: 231,
    totalGroupes: 11,
    totalCours: 15,
    totalDefis: 87,
    etudiantsActifs: 174,
    tauxProgressionMoyen: 59,
  },
}

// ─── Graphique activité 7 jours ───────────────────────────────────────────────

const MOCK_ACTIVITY_7D: ActivityChartData = {
  period: '7d',
  data: [
    { date: '22/11', connexions: 78, defisTermines: 23, coursConsultes: 56 },
    { date: '23/11', connexions: 92, defisTermines: 31, coursConsultes: 71 },
    { date: '24/11', connexions: 65, defisTermines: 18, coursConsultes: 44 },
    { date: '25/11', connexions: 110, defisTermines: 42, coursConsultes: 88 },
    { date: '26/11', connexions: 89, defisTermines: 29, coursConsultes: 67 },
    { date: '27/11', connexions: 134, defisTermines: 51, coursConsultes: 102 },
    { date: '28/11', connexions: 148, defisTermines: 58, coursConsultes: 115 },
  ],
}

// ─── Graphique activité 30 jours ──────────────────────────────────────────────

function generate30dActivity(): ActivityChartData {
  const data = []
  const now = new Date()
  for (let i = 29; i >= 0; i--) {
    const d = new Date(now)
    d.setDate(d.getDate() - i)
    const day = d.getDate().toString().padStart(2, '0')
    const month = (d.getMonth() + 1).toString().padStart(2, '0')
    const baseConnexions = 60 + Math.floor(Math.sin(i * 0.4) * 30) + Math.floor(Math.random() * 25)
    const baseDefis = Math.floor(baseConnexions * 0.35 + Math.random() * 10)
    const baseCours = Math.floor(baseConnexions * 0.75 + Math.random() * 15)
    data.push({
      date: `${day}/${month}`,
      connexions: Math.max(30, baseConnexions),
      defisTermines: Math.max(5, baseDefis),
      coursConsultes: Math.max(20, baseCours),
    })
  }
  return { period: '30d', data }
}

const MOCK_ACTIVITY_30D: ActivityChartData = generate30dActivity()

// ─── Progression étudiants ────────────────────────────────────────────────────

const MOCK_STUDENT_PROGRESSION: StudentProgressionData = {
  progressionMoyenne: 64,
  etudiantsEnDifficulte: 23,
  etudiantsAyantTermine: 41,
  totalEtudiants: 247,
  niveaux: [
    { label: 'Débutant (0–25%)', min: 0, max: 25, count: 38, color: '#EF4444' },
    { label: 'En cours (26–50%)', min: 26, max: 50, count: 62, color: '#F59E0B' },
    { label: 'Avancé (51–75%)', min: 51, max: 75, count: 89, color: '#2F6BFF' },
    { label: 'Expert (76–99%)', min: 76, max: 99, count: 17, color: '#22D3EE' },
    { label: 'Terminé (100%)', min: 100, max: 100, count: 41, color: '#22C55E' },
  ],
}

// ─── Activités récentes ───────────────────────────────────────────────────────

const MOCK_RECENT_ACTIVITIES: RecentActivity[] = [
  {
    id: 'act-1',
    type: 'student_registered',
    title: 'Nouvel étudiant inscrit',
    description: 'Camille Moreau a rejoint la plateforme',
    actor: 'Camille Moreau',
    timestamp: minutesAgo(14),
    meta: 'Master Cyber & IA — Promo 2026',
  },
  {
    id: 'act-2',
    type: 'challenge_completed',
    title: 'Défi terminé',
    description: 'Lucas Martin a complété le défi « SQL Injection Avancée »',
    actor: 'Lucas Martin',
    timestamp: minutesAgo(38),
    meta: 'Score : 94/100 — Temps : 12 min',
  },
  {
    id: 'act-3',
    type: 'ai_analysis',
    title: 'Analyse IA effectuée',
    description: 'Rapport de remédiation généré pour 3 étudiants en difficulté',
    timestamp: hoursAgo(1),
    meta: 'Groupe : Licence Informatique B',
  },
  {
    id: 'act-4',
    type: 'course_completed',
    title: 'Cours terminé',
    description: 'Sara Benali a terminé le cours « Introduction à la Cybersécurité »',
    actor: 'Sara Benali',
    timestamp: hoursAgo(2),
    meta: 'Score final : 88%',
  },
  {
    id: 'act-5',
    type: 'group_created',
    title: 'Nouveau groupe créé',
    description: 'Groupe « DevOps & Cloud — Promo 2027 » créé par l\'administrateur',
    timestamp: hoursAgo(4),
    meta: '24 étudiants assignés',
  },
  {
    id: 'act-6',
    type: 'challenge_completed',
    title: 'Défi terminé',
    description: 'Ahmed Khadir a complété l\'Escape Game « La Faille Zéro »',
    actor: 'Ahmed Khadir',
    timestamp: hoursAgo(5),
    meta: '3 indices utilisés — 1ère tentative',
  },
  {
    id: 'act-7',
    type: 'student_inactive',
    title: 'Étudiant inactif détecté',
    description: 'Théo Roux est inactif depuis 7 jours',
    actor: 'Théo Roux',
    timestamp: daysAgo(1),
    meta: 'Dernière activité : 21/11/2026',
  },
  {
    id: 'act-8',
    type: 'student_registered',
    title: 'Nouvel étudiant inscrit',
    description: 'Mohamed El-Amine Ziani a rejoint la plateforme',
    actor: 'Mohamed El-Amine Ziani',
    timestamp: daysAgo(1),
    meta: 'Licence Informatique — Grp A',
  },
]

// ─── Étudiants à surveiller ───────────────────────────────────────────────────

const MOCK_STUDENTS_AT_RISK: StudentAtRisk[] = [
  {
    id: 7,
    nom: 'Roux',
    prenom: 'Théo',
    email: 'theo.roux@etudiant.questlearn.ai',
    groupe: 'Licence Informatique — Grp B',
    progression: 12,
    derniereActivite: daysAgo(7),
    statut: 'INACTIF',
    coursEnCours: 'Introduction aux Réseaux',
    nbEchecsConsecutifs: 0,
  },
  {
    id: 8,
    nom: 'Hamza',
    prenom: 'Nadia',
    email: 'nadia.hamza@etudiant.questlearn.ai',
    groupe: 'Master Cyber & IA — Promo 2026',
    progression: 23,
    derniereActivite: daysAgo(3),
    statut: 'EN_DIFFICULTE',
    coursEnCours: 'Cryptographie Appliquée',
    nbEchecsConsecutifs: 4,
  },
  {
    id: 9,
    nom: 'Deschamps',
    prenom: 'Rémi',
    email: 'remi.deschamps@etudiant.questlearn.ai',
    groupe: 'Licence Informatique — Grp A',
    progression: 38,
    derniereActivite: daysAgo(2),
    statut: 'EN_DIFFICULTE',
    coursEnCours: 'Algorithmique Avancée',
    nbEchecsConsecutifs: 2,
  },
  {
    id: 10,
    nom: 'Moreau',
    prenom: 'Camille',
    email: 'camille.moreau@etudiant.questlearn.ai',
    groupe: 'Master Cyber & IA — Promo 2026',
    progression: 55,
    derniereActivite: minutesAgo(14),
    statut: 'EN_PROGRESSION',
    coursEnCours: 'Pentest & Ethical Hacking',
    nbEchecsConsecutifs: 0,
  },
  {
    id: 11,
    nom: 'Ziani',
    prenom: 'Mohamed El-Amine',
    email: 'melamine.ziani@etudiant.questlearn.ai',
    groupe: 'Licence Informatique — Grp A',
    progression: 18,
    derniereActivite: daysAgo(1),
    statut: 'EN_PROGRESSION',
    coursEnCours: 'Introduction à Linux',
    nbEchecsConsecutifs: 1,
  },
  {
    id: 12,
    nom: 'Benali',
    prenom: 'Sara',
    email: 'sara.benali@etudiant.questlearn.ai',
    groupe: 'Master Cyber & IA — Promo 2026',
    progression: 91,
    derniereActivite: hoursAgo(2),
    statut: 'EXCELLENT',
    coursEnCours: 'Reverse Engineering',
    nbEchecsConsecutifs: 0,
  },
  {
    id: 13,
    nom: 'Khadir',
    prenom: 'Ahmed',
    email: 'ahmed.khadir@etudiant.questlearn.ai',
    groupe: 'DevOps & Cloud — Promo 2027',
    progression: 76,
    derniereActivite: hoursAgo(5),
    statut: 'EXCELLENT',
    coursEnCours: 'Kubernetes & Orchestration',
    nbEchecsConsecutifs: 0,
  },
  {
    id: 14,
    nom: 'Pham',
    prenom: 'Linh',
    email: 'linh.pham@etudiant.questlearn.ai',
    groupe: 'Licence Informatique — Grp B',
    progression: 8,
    derniereActivite: daysAgo(10),
    statut: 'INACTIF',
    coursEnCours: 'Introduction à la Programmation',
    nbEchecsConsecutifs: 0,
  },
]

// ─── Service principal ────────────────────────────────────────────────────────

export const mockDashboardService = {
  /**
   * Simule la récupération des données complètes du dashboard.
   * Délai simulé : 400–700ms (latence réseau réaliste).
   */
  async getDashboardData(): Promise<DashboardData> {
    await new Promise((r) => setTimeout(r, 500 + Math.random() * 200))
    return {
      stats: MOCK_STATS,
      activityChart7d: MOCK_ACTIVITY_7D,
      activityChart30d: MOCK_ACTIVITY_30D,
      studentProgression: MOCK_STUDENT_PROGRESSION,
      recentActivities: MOCK_RECENT_ACTIVITIES,
      studentsAtRisk: MOCK_STUDENTS_AT_RISK,
      lastUpdated: new Date(),
    }
  },

  async getStats(): Promise<DashboardStats> {
    await new Promise((r) => setTimeout(r, 300))
    return MOCK_STATS
  },

  async getActivityChart(period: '7d' | '30d'): Promise<ActivityChartData> {
    await new Promise((r) => setTimeout(r, 250))
    return period === '7d' ? MOCK_ACTIVITY_7D : MOCK_ACTIVITY_30D
  },

  async getStudentProgression(): Promise<StudentProgressionData> {
    await new Promise((r) => setTimeout(r, 300))
    return MOCK_STUDENT_PROGRESSION
  },

  async getRecentActivities(): Promise<RecentActivity[]> {
    await new Promise((r) => setTimeout(r, 200))
    return MOCK_RECENT_ACTIVITIES
  },

  async getStudentsAtRisk(): Promise<StudentAtRisk[]> {
    await new Promise((r) => setTimeout(r, 300))
    return MOCK_STUDENTS_AT_RISK
  },
}
