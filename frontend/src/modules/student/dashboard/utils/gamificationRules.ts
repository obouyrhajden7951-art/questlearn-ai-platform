/**
 * RÈGLES MÉTIER CENTRALISÉES — Gamification & Niveaux Étudiants
 * Phase 9 — QuestLearn AI
 */

/** Paliers de calcul des niveaux : 500 XP par niveau avec échelle exponentielle modérée */
export const XP_BASE_PER_LEVEL = 500
export const XP_GROWTH_FACTOR = 1.2

export interface LevelInfo {
  level: number
  title: string
  currentLevelXP: number
  nextLevelXP: number
  progressPercent: number
}

const LEVEL_TITLES = [
  'Novice Curieux',
  'Apprenti Explorateur',
  'Initié du Code',
  'Analyste Pédagogique',
  'Maître des Failles',
  'Sentinelle Numérique',
  'Architecte des Systèmes',
  'Grand Maître QuestLearn',
]

/**
 * Calcule le niveau et la progression en % à partir du total de points XP accumulés.
 */
export function calculateLevelFromXP(totalXP: number): LevelInfo {
  let level = 1
  let xpForNext = XP_BASE_PER_LEVEL
  let accumulatedXP = 0

  while (totalXP >= accumulatedXP + xpForNext) {
    accumulatedXP += xpForNext
    level++
    xpForNext = Math.round(XP_BASE_PER_LEVEL * Math.pow(XP_GROWTH_FACTOR, level - 1))
  }

  const xpInCurrentLevel = Math.max(0, totalXP - accumulatedXP)
  const progressPercent = Math.min(100, Math.round((xpInCurrentLevel / xpForNext) * 100))
  const title = LEVEL_TITLES[Math.min(level - 1, LEVEL_TITLES.length - 1)]

  return {
    level,
    title,
    currentLevelXP: xpInCurrentLevel,
    nextLevelXP: xpForNext,
    progressPercent,
  }
}

/**
 * Citations motivantes aléatoires non répétitives pour le header étudiant.
 */
export const MOTIVATIONAL_QUOTES = [
  'Chaque défi surmonté renforce votre expertise. Prêt pour la prochaine énigme ?',
  'L’apprentissage est une aventure où chaque erreur est un indice vers la réussite.',
  'La curiosité est la clé de voûte de toute découverte technique. Explorez !',
  'Votre régularité porte ses fruits : gardez votre série d’apprentissage active.',
  'La logique et la persévérance ouvrent toutes les portes de l’Escape Game.',
]

export function getRandomMotivationalQuote(seed?: number): string {
  const index = seed !== undefined ? Math.abs(seed) % MOTIVATIONAL_QUOTES.length : Math.floor(Math.random() * MOTIVATIONAL_QUOTES.length)
  return MOTIVATIONAL_QUOTES[index]
}
