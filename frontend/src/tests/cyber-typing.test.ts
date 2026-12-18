// Test du moteur CyberTyping Hero : npx tsx src/tests/cyber-typing.test.ts
import * as E from '../features/simulation-studio/cyberTypingEngine'
let failed = 0
const ok = (c: boolean, m: string) => { console.log(c ? `OK   ${m}` : `FAIL ${m}`); if (!c) failed++ }
const words = { short: ['int', 'for', 'auto', 'char', 'bool'], medium: ['class', 'float', 'while', 'return', 'string'], long: ['template', 'namespace', 'nullptr', 'virtual', 'iostream'] }
const seq = (vals: number[]) => { let i = 0; return () => vals[i++ % vals.length] }

ok(E.totalEnemies(1) === 7 && E.totalEnemies(2) === 16 && E.totalEnemies(3) === 27, 'Total ennemis : 7, 16, 27 (identique au serveur PHP : 5+2n par vague)')
ok(E.waveConfig(1).spawnInterval === 2.3 && E.waveConfig(10).spawnInterval === 0.6 && E.waveConfig(2).enemySpeed === 70 && E.waveConfig(9).maxWordLength === 10, 'Configuration des vagues comme le C++')
ok(E.tierForScore(0) === 'short' && E.tierForScore(500) === 'medium' && E.tierForScore(1500) === 'long', 'Listes de mots par score (API d’origine)')

// Partie : vague 1, 7 drones, on tape chaque mot dès qu'il apparaît
const s = E.createGame({ words, waves: 1 })
const rng = seq([0.1])
for (let t = 0; t < 600 && s.status === 'playing'; t += 1) {
  E.update(s, 0.1, rng)
  for (const e of [...s.enemies]) if (e.typed === 0) for (const ch of e.word) E.typeChar(s, ch)
}
ok(s.status === 'won' && s.destroyed.length === 7 && s.lives === 3, `Victoire vague 1 : 7 ennemis détruits, 3 vies (${s.destroyed.length}, ${s.lives})`)
ok(E.answers(s).length === 7 && E.answers(s).every(Boolean), 'Réponses : 7 mots')
ok(s.combo === 7 && s.score > 0, `Combo x7, score ${s.score}`)

// Un ennemi qui touche le bas coûte une vie ; trois vies perdues = défaite
const l = E.createGame({ words, waves: 2 })
for (let t = 0; t < 3000 && l.status === 'playing'; t++) E.update(l, 0.1, seq([0.3]))
ok(l.status === 'lost' && l.lives === 0 && E.answers(l).every((a) => a === '') && E.answers(l).length === 16, 'Défaite si on ne tape rien : 0 vie, 16 réponses vides')

// Verrouillage : l'ennemi le plus bas dont la première lettre correspond ; erreur = combo à 0
const k = E.createGame({ words, waves: 1 })
k.inBreak = false
k.enemies = [
  { id: 1, kind: 'drone', word: 'for', x: 200, y: 100, baseX: 200, speed: 0, time: 0, typed: 0, alive: true },
  { id: 2, kind: 'drone', word: 'float', x: 300, y: 300, baseX: 300, speed: 0, time: 0, typed: 0, alive: true },
]
E.typeChar(k, 'f')
ok(k.target === 2 && k.enemies[1].typed === 1, 'Verrouille le plus proche du bas (float, y=300)')
E.typeChar(k, 'x')
ok(k.combo === 0 && k.enemies[1].typed === 1, 'Mauvaise lettre : combo à 0, progression conservée')
for (const ch of 'loat') E.typeChar(k, ch)
ok(k.score === 5 * 10 * 1 * 1 && k.combo === 1 && k.enemies.length === 1, 'Score = longueur x 10 x combo x multiplicateur')
k.enemies[0].kind = 'robot'; for (const ch of 'for') E.typeChar(k, ch)
ok(k.score === 50 + 3 * 10 * 2 * 2, `Robot x2 avec combo 2 : ${k.score}`)

// Boss : dernier ennemi de la vague 3, mot long (>= 7)
const b = E.createGame({ words, waves: 3 })
b.wave = 3; b.inBreak = false; b.spawned = 10; b.score = 2000
E.update(b, 0.0001, seq([0.2]))
ok(b.enemies.length === 1 && b.enemies[0].kind === 'boss' && b.enemies[0].word.length >= 7 && b.enemies[0].x === 500, `Boss au dernier ennemi de la vague 3 (${b.enemies[0]?.word})`)
process.exit(failed ? 1 : 0)
