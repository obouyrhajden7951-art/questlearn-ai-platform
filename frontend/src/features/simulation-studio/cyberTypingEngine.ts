/**
 * Moteur de CyberTyping Hero : port fidèle des règles du jeu C++ d'origine
 * (WaveManager, TypingEngine, Enemy/Drone/Robot/Boss). Logique pure, sans canvas, donc testable.
 * Boss.h était vide dans l'archive reçue : pour le boss on suppose un score x5 et 3 vies perdues.
 */
export interface WordTiers { short: string[]; medium: string[]; long: string[] }
export type EnemyKind = 'drone' | 'robot' | 'boss'
export interface Enemy {
  id: number; kind: EnemyKind; word: string
  x: number; y: number; baseX: number; speed: number; time: number
  typed: number; alive: boolean
}
export interface GameState {
  words: WordTiers
  totalWaves: number
  enemies: Enemy[]
  lives: number; score: number; combo: number
  wave: number; spawned: number; spawnTimer: number; inBreak: boolean; breakTimer: number
  target: number | null
  laser: { x: number; y: number; timer: number } | null
  destroyed: string[]
  nextId: number
  status: 'playing' | 'won' | 'lost'
}
type Rng = () => number

export const WIDTH = 1000
export const HEIGHT = 600
export const TURRET = { x: 500, y: 580 }
const MULTIPLIER: Record<EnemyKind, number> = { drone: 1, robot: 2, boss: 5 }
const DAMAGE: Record<EnemyKind, number> = { drone: 1, robot: 1, boss: 3 }
const SPEED_FACTOR: Record<EnemyKind, number> = { drone: 1, robot: 0.8, boss: 0.5 }

export const waveConfig = (n: number) => ({
  spawnInterval: Math.max(0.6, 2.5 - 0.2 * n),
  enemySpeed: 50 + 10 * n,
  totalEnemies: 5 + 2 * n,
  maxWordLength: Math.min(10, 3 + n),
})

/** Nombre total d'ennemis pour un nombre de vagues (identique au serveur). */
export const totalEnemies = (waves: number): number => {
  let sum = 0
  for (let n = 1; n <= waves; n++) sum += waveConfig(n).totalEnemies
  return sum
}

/** Liste de mots selon le score, comme l'API d'origine : < 500 courts, < 1500 moyens, sinon longs. */
export const tierForScore = (score: number): keyof WordTiers => (score < 500 ? 'short' : score < 1500 ? 'medium' : 'long')

export function pickWord(words: WordTiers, score: number, maxLen: number, minLen: number, rng: Rng): string {
  const tier = words[tierForScore(score)]
  const fitting = tier.filter((w) => w.length >= minLen && w.length <= maxLen)
  const pool = fitting.length ? fitting : tier
  return pool[Math.floor(rng() * pool.length)]
}

export function createGame(config: { words: WordTiers; waves: number }): GameState {
  return {
    words: config.words, totalWaves: config.waves, enemies: [], lives: 3, score: 0, combo: 0,
    wave: 1, spawned: 0, spawnTimer: 0, inBreak: true, breakTimer: 2, target: null, laser: null,
    destroyed: [], nextId: 1, status: 'playing',
  }
}

function spawn(s: GameState, rng: Rng) {
  const cfg = waveConfig(s.wave)
  const isLast = s.spawned === cfg.totalEnemies - 1
  const make = (kind: EnemyKind, word: string, x: number, y: number) =>
    s.enemies.push({ id: s.nextId++, kind, word, x, y, baseX: x, speed: cfg.enemySpeed * SPEED_FACTOR[kind], time: 0, typed: 0, alive: true })
  if (s.wave % 3 === 0 && isLast) return make('boss', pickWord(s.words, s.score, 10, 7, rng), 500, -40)
  const x = 100 + Math.floor(rng() * 801)
  if (s.wave >= 2 && Math.floor(rng() * 4) === 0) return make('robot', pickWord(s.words, s.score, cfg.maxWordLength, 4, rng), x, -20)
  make('drone', pickWord(s.words, s.score, cfg.maxWordLength, 1, rng), x, -20)
}

export function update(s: GameState, dt: number, rng: Rng = Math.random): void {
  if (s.status !== 'playing') return
  if (s.laser && (s.laser.timer -= dt) <= 0) s.laser = null

  // Vagues
  if (s.inBreak) {
    if ((s.breakTimer -= dt) <= 0) { s.inBreak = false; s.spawned = 0; s.spawnTimer = 0 }
  } else if (s.spawned < waveConfig(s.wave).totalEnemies) {
    if ((s.spawnTimer -= dt) <= 0) { spawn(s, rng); s.spawned++; s.spawnTimer = waveConfig(s.wave).spawnInterval }
  } else if (s.enemies.length === 0) {
    if (s.wave >= s.totalWaves) { s.status = 'won'; return }
    s.wave++; s.inBreak = true; s.breakTimer = 2
  }

  // Ennemis
  for (const e of s.enemies) {
    e.time += dt
    e.y += e.speed * dt
    if (e.kind === 'robot') e.x = e.baseX + Math.sin(e.time * 2) * 40
    if (e.y > HEIGHT) {
      e.alive = false
      s.lives -= DAMAGE[e.kind]
    }
  }
  s.enemies = s.enemies.filter((e) => e.alive)
  if (s.target !== null && !s.enemies.some((e) => e.id === s.target)) s.target = null
  if (s.lives <= 0) { s.lives = 0; s.status = 'lost' }
}

/** Une touche tapée : verrouille l'ennemi le plus bas dont le mot commence par cette lettre, puis valide les lettres. */
export function typeChar(s: GameState, c: string): void {
  if (s.status !== 'playing') return
  if (s.target === null) {
    let maxY = -1
    for (const e of s.enemies) {
      if (e.word[0] === c && e.y > maxY) { maxY = e.y; s.target = e.id }
    }
  }
  const e = s.enemies.find((x) => x.id === s.target)
  if (!e) return
  if (e.word[e.typed] === c) {
    e.typed++
    s.laser = { x: e.x, y: e.y, timer: 0.08 }
    if (e.typed === e.word.length) {
      s.combo++
      s.score += e.word.length * 10 * s.combo * MULTIPLIER[e.kind]
      s.destroyed.push(e.word)
      s.enemies = s.enemies.filter((x) => x.id !== e.id)
      s.target = null
    }
  } else {
    s.combo = 0
  }
}

/** Réponses envoyées au serveur : un mot par ennemi détruit, complété par des cases vides. */
export function answers(s: GameState): string[] {
  const total = totalEnemies(s.totalWaves)
  return Array.from({ length: total }, (_, i) => s.destroyed[i] ?? '')
}

export const hint = (score: number): string =>
  score < 500 ? 'Vague rapide : mots courts.' : score < 1500 ? 'Difficulté moyenne.' : 'Niveau critique : mots longs.'
