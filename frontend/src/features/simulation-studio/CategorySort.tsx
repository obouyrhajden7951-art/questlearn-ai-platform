import { useEffect, useRef, useState } from 'react'

export interface SortCard { id: number; text: string }
interface Props {
  categories: string[]
  cards: SortCard[]
  onFinish: (answers: string[]) => void
  busy?: boolean
  /** Résultat par identifiant de carte après correction (sans révéler la bonne boîte). */
  results?: boolean[] | null
}

const COLORS = ['#22D3EE', '#FBBF24', '#A78BFA', '#34D399']

/**
 * Interface unique du jeu d'association : des cartes (mots-clés) à glisser dans les boîtes (concepts).
 * Souris et tactile : glisser-déposer ; sinon, toucher une carte puis la boîte. Même écran pour l'étudiant et l'aperçu admin.
 */
export function CategorySort({ categories, cards, onFinish, busy, results }: Props) {
  const [placement, setPlacement] = useState<Record<number, number | null>>(() => Object.fromEntries(cards.map((c) => [c.id, null])))
  const [selected, setSelected] = useState<number | null>(null)
  const [ghost, setGhost] = useState<{ id: number; x: number; y: number } | null>(null)
  const [hover, setHover] = useState<number | null>(null)
  const drag = useRef<{ id: number; startX: number; startY: number; moved: boolean } | null>(null)
  const dragId = ghost?.id ?? null
  const locked = Boolean(results)
  const placedCount = cards.filter((c) => placement[c.id] !== null).length
  const complete = placedCount === cards.length

  const place = (id: number, box: number | null) => {
    setPlacement((p) => ({ ...p, [id]: box }))
    setSelected(null)
  }
  const boxAt = (x: number, y: number): number | 'pile' | null => {
    const el = document.elementFromPoint(x, y)
    const box = el?.closest('[data-box]')?.getAttribute('data-box')
    if (box !== null && box !== undefined) return Number(box)
    return el?.closest('[data-pile]') ? 'pile' : null
  }

  useEffect(() => {
    if (dragId === null) return
    const move = (e: PointerEvent) => {
      const d = drag.current
      if (!d) return
      if (!d.moved && Math.hypot(e.clientX - d.startX, e.clientY - d.startY) > 6) d.moved = true
      setGhost({ id: d.id, x: e.clientX, y: e.clientY })
      if (d.moved) {
        const target = boxAt(e.clientX, e.clientY)
        setHover(typeof target === 'number' ? target : null)
      }
    }
    const up = (e: PointerEvent) => {
      const d = drag.current
      drag.current = null
      setGhost(null)
      setHover(null)
      if (!d) return
      if (!d.moved) return setSelected((s) => (s === d.id ? null : d.id))
      const target = boxAt(e.clientX, e.clientY)
      if (typeof target === 'number') place(d.id, target)
      else if (target === 'pile') place(d.id, null)
    }
    window.addEventListener('pointermove', move)
    window.addEventListener('pointerup', up)
    return () => {
      window.removeEventListener('pointermove', move)
      window.removeEventListener('pointerup', up)
    }
  }, [dragId])

  const startDrag = (e: React.PointerEvent, id: number) => {
    if (locked || e.button > 0) return
    drag.current = { id, startX: e.clientX, startY: e.clientY, moved: false }
    setGhost({ id, x: e.clientX, y: e.clientY })
  }
  const clickBox = (box: number) => {
    if (!locked && selected !== null) place(selected, box)
  }
  const clickPile = () => {
    if (!locked && selected !== null) place(selected, null)
  }

  const chip = (c: SortCard) => {
    const verdict = results ? results[c.id] : null
    const isSel = selected === c.id
    return (
      <button key={c.id} type="button" disabled={locked} aria-pressed={isSel}
        onPointerDown={(e) => startDrag(e, c.id)} onClick={(e) => e.stopPropagation()}
        className="px-3 py-2 rounded-xl border-2 text-sm font-bold text-white bg-white/10 select-none touch-none cursor-grab active:cursor-grabbing disabled:cursor-default"
        style={{
          borderColor: verdict === null ? (isSel ? '#FFFFFF' : 'rgba(255,255,255,.2)') : verdict ? '#34D399' : '#F87171',
          boxShadow: isSel ? '0 0 0 3px rgba(255,255,255,.3)' : undefined, opacity: dragId === c.id ? 0.35 : 1,
        }}>
        {verdict !== null && <span className="mr-1">{verdict ? '✓' : '✗'}</span>}{c.text}
      </button>
    )
  }

  const hint = locked ? 'Correction' : selected !== null ? 'Touche maintenant la boîte du concept.' : 'Glisse chaque mot-clé dans la boîte du concept correspondant.'
  const pile = cards.filter((c) => placement[c.id] === null)

  return (
    <div className="p-4 sm:p-6 rounded-3xl ql-card space-y-4 text-white">
      <div>
        <div className="flex items-center justify-between text-xs font-bold text-slate-300 mb-1">
          <span>{hint}</span><span>{placedCount} / {cards.length} classés</span>
        </div>
        <div className="h-2 rounded-full bg-white/10 overflow-hidden" role="progressbar" aria-valuemin={0} aria-valuemax={cards.length} aria-valuenow={placedCount}>
          <div className="h-full bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] transition-all" style={{ width: `${(placedCount / Math.max(cards.length, 1)) * 100}%` }} />
        </div>
      </div>

      <div data-pile onClick={clickPile} className="min-h-[64px] p-3 rounded-2xl border-2 border-dashed border-white/15 flex flex-wrap gap-2 items-center">
        {pile.length ? pile.map(chip) : <span className="text-xs text-slate-400">{locked ? '' : 'Toutes les cartes sont classées.'}</span>}
      </div>

      <div className={`grid gap-4 ${categories.length > 2 ? 'grid-cols-1 sm:grid-cols-2' : 'grid-cols-1 sm:grid-cols-2'}`}>
        {categories.map((name, b) => {
          const color = COLORS[b % COLORS.length]
          return (
            <div key={name} data-box={b} role="button" tabIndex={0} aria-label={`Boîte ${name}`} onClick={() => clickBox(b)}
              onKeyDown={(e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); clickBox(b) } }}
              className="min-h-[150px] rounded-2xl border-2 p-3 transition-all"
              style={{ borderColor: color, background: hover === b ? `${color}33` : `${color}14`, boxShadow: hover === b ? `0 0 0 3px ${color}66` : undefined }}>
              <p className="text-sm font-black mb-2" style={{ color }}>{name}</p>
              <div className="flex flex-wrap gap-2">{cards.filter((c) => placement[c.id] === b).map(chip)}</div>
            </div>
          )
        })}
      </div>

      {!locked && (
        <div className="flex flex-wrap items-center gap-3">
          <button type="button" disabled={!complete || busy}
            onClick={() => onFinish([...cards].sort((a, b) => a.id - b.id).map((c) => String(placement[c.id])))}
            className="px-5 py-2.5 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] disabled:opacity-40 cursor-pointer">
            Valider mon classement
          </button>
          {placedCount > 0 && (
            <button type="button" onClick={() => setPlacement(Object.fromEntries(cards.map((c) => [c.id, null])))} className="text-xs text-slate-300 underline cursor-pointer">Tout remettre</button>
          )}
        </div>
      )}

      {ghost && drag.current?.moved && (
        <div className="fixed z-50 pointer-events-none px-3 py-2 rounded-xl text-sm font-bold text-[#060918] bg-white shadow-2xl"
          style={{ left: ghost.x, top: ghost.y, transform: 'translate(-50%, -120%) rotate(-3deg)' }}>
          {cards.find((c) => c.id === ghost.id)?.text}
        </div>
      )}
    </div>
  )
}
