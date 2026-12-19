import { useEffect, useRef, useState } from 'react'
import { answers, createGame, hint, HEIGHT, TURRET, typeChar, update, WIDTH, type EnemyKind, type GameState, type WordTiers } from './cyberTypingEngine'

interface Props { words: WordTiers; waves: number; onFinish: (answers: string[]) => void }

const BASE = `${import.meta.env.BASE_URL}games/cybertyping/`
// Taille des sprites (256 px) pour retrouver l'échelle du jeu d'origine : drone 0.08, robot 0.095, boss 0.12 d'une image de 2048 px.
const SIZE: Record<EnemyKind, number> = { drone: 164, robot: 195, boss: 246 }
const WORD_COLOR: Record<EnemyKind, string> = { drone: '#FFD700', robot: '#FF00FF', boss: '#FFFF00' }

function draw(ctx: CanvasRenderingContext2D, s: GameState, img: Record<string, HTMLImageElement>) {
  ctx.clearRect(0, 0, WIDTH, HEIGHT)
  if (img.classe?.complete) ctx.drawImage(img.classe, 0, 0, WIDTH, HEIGHT)
  ctx.fillStyle = 'rgba(5,10,25,0.45)'
  ctx.fillRect(0, 0, WIDTH, HEIGHT)

  for (const e of s.enemies) {
    const size = SIZE[e.kind]
    const sprite = img[e.kind]
    if (sprite?.complete) ctx.drawImage(sprite, e.x - size / 2, e.y - size / 2, size, size)
    else { ctx.fillStyle = '#3B82F6'; ctx.beginPath(); ctx.arc(e.x, e.y, 20, 0, Math.PI * 2); ctx.fill() }
    ctx.font = `bold ${e.kind === 'boss' ? 26 : 20}px monospace`
    const full = ctx.measureText(e.word).width
    const typed = e.word.slice(0, e.typed)
    const x = e.x - full / 2
    const y = e.y - size / 2 - 6
    ctx.fillStyle = '#FFFF00'
    ctx.fillText(typed, x, y)
    ctx.fillStyle = WORD_COLOR[e.kind]
    ctx.fillText(e.word.slice(e.typed), x + ctx.measureText(typed).width, y)
    if (s.target === e.id) { ctx.strokeStyle = '#FFFF00'; ctx.lineWidth = 2; ctx.beginPath(); ctx.arc(e.x, e.y, size / 2 + 8, 0, Math.PI * 2); ctx.stroke() }
  }

  if (s.laser) { ctx.strokeStyle = '#87CEEB'; ctx.lineWidth = 3; ctx.beginPath(); ctx.moveTo(TURRET.x, TURRET.y); ctx.lineTo(s.laser.x, s.laser.y); ctx.stroke() }
  ctx.fillStyle = '#00008B'; ctx.beginPath(); ctx.arc(TURRET.x, TURRET.y, 18, 0, Math.PI * 2); ctx.fill()
  ctx.strokeStyle = '#87CEEB'; ctx.lineWidth = 2; ctx.beginPath(); ctx.arc(TURRET.x, TURRET.y, 21, 0, Math.PI * 2); ctx.stroke()

  ctx.font = 'bold 20px sans-serif'
  const lines: [string, string][] = [[`VIES : ${s.lives}`, '#FF4D4D'], [`SCORE : ${s.score}`, '#FFFFFF'], [`COMBO : x${s.combo}`, '#FFD700'], [`VAGUE : ${s.wave} / ${s.totalWaves}`, '#87CEEB']]
  lines.forEach(([t, c], i) => { ctx.fillStyle = c; ctx.fillText(t, 25, 35 + i * 30) })
  ctx.font = '16px sans-serif'; ctx.fillStyle = '#D3D3D3'; ctx.fillText(`INDICE : ${hint(s.score)}`, 25, 160)
  if (s.inBreak && s.lives > 0) {
    ctx.font = 'bold 50px sans-serif'; ctx.fillStyle = '#87CEEB'; ctx.textAlign = 'center'
    ctx.fillText(`VAGUE ${s.wave}`, WIDTH / 2, 280); ctx.textAlign = 'left'
  }
}

/** CyberTyping Hero dans le navigateur : l'étudiant tape les mots pour détruire les ennemis avant qu'ils touchent le bas. */
export function CyberTypingGame({ words, waves, onFinish }: Props) {
  const canvas = useRef<HTMLCanvasElement>(null)
  const state = useRef<GameState>(createGame({ words, waves }))
  const images = useRef<Record<string, HTMLImageElement>>({})
  const done = useRef(false)
  const finish = useRef(onFinish)
  finish.current = onFinish
  const [started, setStarted] = useState(false)
  const [ended, setEnded] = useState<'won' | 'lost' | null>(null)

  useEffect(() => {
    for (const [name, file] of [['drone', 'drone.png'], ['robot', 'robot.png'], ['boss', 'boss.png'], ['classe', 'classe.jpg']]) {
      const im = new Image()
      im.src = BASE + file
      images.current[name] = im
    }
  }, [])

  useEffect(() => {
    if (!started) return
    const ctx = canvas.current?.getContext('2d')
    if (!ctx) return
    const onKey = (e: KeyboardEvent) => {
      if (e.ctrlKey || e.metaKey || e.altKey || e.key.length !== 1) return
      e.preventDefault()
      typeChar(state.current, e.key.toLowerCase())
    }
    window.addEventListener('keydown', onKey)
    let last = performance.now()
    let raf = 0
    const loop = (now: number) => {
      const s = state.current
      update(s, Math.min(0.05, (now - last) / 1000))
      last = now
      draw(ctx, s, images.current)
      if (s.status !== 'playing') {
        if (!done.current) {
          done.current = true
          setEnded(s.status)
          finish.current(answers(s))
        }
        return
      }
      raf = requestAnimationFrame(loop)
    }
    raf = requestAnimationFrame(loop)
    return () => { cancelAnimationFrame(raf); window.removeEventListener('keydown', onKey) }
  }, [started])

  return (
    <div className="rounded-3xl ql-card p-3 sm:p-4 space-y-3 text-white">
      <div className="relative">
        <canvas ref={canvas} width={WIDTH} height={HEIGHT} className="w-full h-auto rounded-2xl bg-[#050A19]" aria-label="Jeu CyberTyping Hero" />
        {!started && (
          <div className="absolute inset-0 flex flex-col items-center justify-center gap-3 rounded-2xl bg-[#050A19]/85 text-center p-4">
            <h3 className="text-2xl font-black text-[#22D3EE]">Cyber-Typing Hero</h3>
            <p className="text-sm text-slate-200 max-w-md">Tape les mots pour détruire les ennemis avant qu’ils touchent le bas. Une erreur casse ton combo. Un clavier est nécessaire.</p>
            <button type="button" onClick={() => setStarted(true)} className="px-6 py-3 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] cursor-pointer">Jouer</button>
          </div>
        )}
        {ended && (
          <div className="absolute inset-x-0 top-1/3 text-center pointer-events-none">
            <p className={`text-5xl font-black ${ended === 'won' ? 'text-[#34D399]' : 'text-[#F87171]'}`}>{ended === 'won' ? 'VICTOIRE !' : 'GAME OVER'}</p>
          </div>
        )}
      </div>
    </div>
  )
}
