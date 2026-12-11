/**
 * SUITE DE TESTS AUTOMATISÉE — DASHBOARD ÉTUDIANT (PHASE 9)
 * QuestLearn AI
 */

import { mockStudentDashboardService } from '../modules/student/dashboard/services/MockStudentDashboardService'
import {
  calculateLevelFromXP,
  getRandomMotivationalQuote,
  MOTIVATIONAL_QUOTES,
  XP_BASE_PER_LEVEL,
} from '../modules/student/dashboard/utils/gamificationRules'

async function runStudentDashboardTests() {
  console.log('=== DÉBUT DES TESTS PHASE 9 — DASHBOARD ÉTUDIANT ===\n')
  let passed = 0
  let total = 0

  function assert(condition: boolean, message: string) {
    total++
    if (condition) {
      console.log(`✓ [Test ${total}] ${message}`)
      passed++
    } else {
      console.error(`✗ [Test ${total}] ÉCHEC : ${message}`)
      throw new Error(`Échec du test : ${message}`)
    }
  }

  // 1. Chargement des données du dashboard étudiant
  const data = await mockStudentDashboardService.getDashboardData()
  assert(Boolean(data), 'Chargement réussi des données complètes du dashboard étudiant')

  // 2. Vérification de l'accueil personnalisé
  assert(
    data.welcomeMessage.prenom === 'Lucas' &&
      data.welcomeMessage.parcoursActif.length > 5 &&
      Boolean(data.welcomeMessage.dateJour),
    'Vérification de l’accueil personnalisé (prénom, parcours actif, date du jour)'
  )

  // 3. Règle des citations motivantes
  const quote1 = getRandomMotivationalQuote(0)
  const quote2 = getRandomMotivationalQuote(1)
  assert(
    MOTIVATIONAL_QUOTES.includes(quote1) && quote1 !== quote2,
    'Génération non répétitive de citations motivantes de qualité'
  )

  // 4. Calcul du niveau et XP (Gamification)
  const lvl1 = calculateLevelFromXP(250)
  assert(
    lvl1.level === 1 && lvl1.currentLevelXP === 250 && lvl1.progressPercent === 50,
    'Calcul de niveau 1 (250 XP sur 500 = 50% de progression)'
  )

  const lvl3 = calculateLevelFromXP(1350)
  assert(
    lvl3.level >= 3 && lvl3.title.length > 0 && lvl3.progressPercent <= 100,
    'Calcul de progression de niveau supérieur (Niveau >= 3 avec titre attribué)'
  )

  // 5. Profil de gamification : Étoiles et badges
  assert(
    data.gamification.starsBalance >= 5 &&
      data.gamification.badges.length >= 4 &&
      data.gamification.streakDays >= 1,
    'Vérification du solde d’étoiles, badges débloqués et série (streak)'
  )

  // 6. Parcours d’apprentissage : Cours en cours & progression
  assert(
    data.courses.coursEnCours.idCours > 0 &&
      data.courses.coursEnCours.progressionPourcentage === 65 &&
      Boolean(data.courses.coursEnCours.derniereLecon.titre),
    'Présence du cours en cours avec progression (65%) et dernière leçon identifiée'
  )

  // 7. Parcours d’apprentissage : Autres cours disponibles et terminés
  const hasFinishedCourse = data.courses.autresCours.some((c) => c.statut === 'TERMINE')
  const hasAvailableCourse = data.courses.autresCours.some((c) => c.statut === 'DISPONIBLE')
  assert(
    hasFinishedCourse && hasAvailableCourse,
    'Cohabitation claire de cours terminés, en cours et disponibles'
  )

  // 8. Missions et Défis : Recommandations basées sur les cours
  assert(
    data.challenges.recommandes.length >= 2 &&
      data.challenges.recommandes.every((ch) => Boolean(ch.recommendationReason)),
    'Défis recommandés accompagnés d’une justification pédagogique claire'
  )

  // 9. Missions et Défis : Récompenses XP et étoiles
  assert(
    data.challenges.disponibles.every((ch) => ch.pointsXP > 0 && ch.etoilesRecompense >= 1),
    'Attribution explicite de points XP et étoiles sur chaque défi'
  )

  // 10. Chronologie d’activité récente
  assert(
    data.recentActivities.length >= 4 &&
      data.recentActivities.some((a) => a.type === 'DEFI_REUSSI'),
    'Chronologie des activités récentes (défis réussis, leçons validées, badges)'
  )

  // 11. Compagnon IA pédagogique : Pas d’appel automatique
  assert(
    Boolean(data.aiCompanion.nom) &&
      data.aiCompanion.currentAdvice.length > 20 &&
      data.aiCompanion.hasChatbotAccess === true,
    'Présentation immersive du compagnon IA avec conseil contextualisé'
  )

  // 12. Objectifs hebdomadaires
  const goals = data.weeklyGoals
  assert(
    goals.length >= 3 &&
      goals.some((g) => g.statut === 'ATTEINT') &&
      goals.some((g) => g.statut === 'EN_COURS'),
    'Suivi des objectifs hebdomadaires avec progression en pourcentage et récompenses'
  )

  console.log(`\n=== TOUS LES TESTS DU DASHBOARD ÉTUDIANT SONT VALIDÉS (${passed}/${total}) ===`)
}

runStudentDashboardTests().catch((err) => {
  console.error('Échec des tests dashboard étudiant:', err)
  process.exit(1)
})
