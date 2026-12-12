import React from 'react'
import { motion } from 'framer-motion'
import { BookOpen, Lock, CheckCircle2, Play, Circle } from 'lucide-react'
import type { GameMission } from '../types/game.types'

interface GameBoardProps {
  title: string
  missions: GameMission[]
  onSelectMission: (mission: GameMission) => void
}

/**
 * Panneau des missions posé sur le tableau de la salle (classe.jpg, 1920x1080).
 * Le tableau occupe ~17 % → 83 % en largeur et 25 % → 54 % en hauteur : le panneau
 * est centré dessus, en semi-transparence. Tailles en `em` : le parent fixe
 * `font-size` en `cqw`, donc le panneau suit la taille de la scène.
 */
export const GameBoard: React.FC<GameBoardProps> = ({ title, missions, onSelectMission }) => {
  const done = missions.filter((m) => m.statut === 'COMPLETED').length

  return (
    <motion.section
      aria-label="Missions de la salle"
      initial={{ opacity: 0, scale: 0.97 }}
      animate={{ opacity: 1, scale: 1 }}
      transition={{ duration: 0.45, ease: 'easeOut' }}
      className="gl-glass-clear absolute flex flex-col text-white overflow-hidden"
      style={{
        left: '28.7%',
        top: '28.5%',
        width: '42.6%',
        maxHeight: '25%',
        borderRadius: '1.5em',
      }}
    >
      <div className="flex items-center gap-[0.9em] px-[1.2em] py-[0.8em] border-b border-white/10 shrink-0">
        <BookOpen className="w-[2em] h-[2em] text-amber-300 shrink-0" strokeWidth={1.75} />
        <h2 className="flex-1 truncate font-bold text-[1.2em] leading-tight !text-white">{title}</h2>
        <span className="shrink-0 rounded-full border border-sky-400/70 bg-sky-400/10 px-[0.8em] py-[0.15em] text-[0.95em] font-semibold text-sky-300">
          {done}/{missions.length}
        </span>
      </div>

      <ul className="flex-1 overflow-y-auto px-[0.5em] py-[0.4em]">
        {missions.length === 0 && (
          <li className="px-[0.8em] py-[0.8em] text-white/70">Aucune mission dans cette salle pour le moment.</li>
        )}
        {missions.map((m) => {
          const locked = m.statut === 'LOCKED'
          return (
            <li key={m.idMission}>
              <button
                type="button"
                disabled={locked}
                onClick={() => onSelectMission(m)}
                className="gl-focus w-full flex items-center gap-[0.9em] px-[0.7em] py-[0.5em] rounded-[0.8em] text-left enabled:hover:bg-white/10 enabled:cursor-pointer disabled:opacity-50"
              >
                <StatusIcon status={m.statut} />
                <span className="flex-1 truncate font-medium">{m.titreMission}</span>
                {m.recompenseXp ? (
                  <span className="shrink-0 font-bold text-amber-300 tabular-nums">{m.recompenseXp} XP</span>
                ) : null}
              </button>
            </li>
          )
        })}
      </ul>
    </motion.section>
  )
}

const StatusIcon: React.FC<{ status: GameMission['statut'] }> = ({ status }) => {
  const base = 'w-[1.9em] h-[1.9em] shrink-0'
  if (status === 'LOCKED') return <Lock className={`${base} p-[0.3em] text-white/60`} />
  if (status === 'COMPLETED') return <CheckCircle2 className={`${base} text-emerald-400`} strokeWidth={1.75} />
  if (status === 'IN_PROGRESS') return <Play className={`${base} p-[0.3em] text-sky-300`} />
  return <Circle className={`${base} text-amber-300`} strokeWidth={1.75} />
}
