import React from 'react'
import { motion } from 'framer-motion'
import { Box, ClipboardList, Clapperboard, Gamepad2, Lock, Play, Zap } from 'lucide-react'
import type { GameActivity, GameActivityKind } from '../types/game.types'

interface GameActivityBoardProps {
  title: string
  subtitle?: string
  activities: GameActivity[]
  onStart: (activity: GameActivity) => void
  /** `stage` : posé sur l'image de la salle (grand écran). `stacked` : dans la page, sous la salle. */
  variant: 'stage' | 'stacked'
}

const CONTENT: Record<
  GameActivityKind,
  {
    title: string
    description: string
    theme: 'blue' | 'violet' | 'green'
    Icon: React.ComponentType<{ className?: string; strokeWidth?: number }>
    chip: string
    soon: string
  }
> = {
  QCM: {
    title: '1. QCM Interactif',
    description: 'Répondez à des questions pour tester vos connaissances.',
    theme: 'blue',
    Icon: ClipboardList,
    chip: 'Généré par Défi',
    soon: 'Aucun QCM publié pour cette salle.',
  },
  VIDEO: {
    title: '2. Vidéo Interactive',
    description: 'Regardez la vidéo et répondez aux questions intégrées.',
    theme: 'violet',
    Icon: Clapperboard,
    chip: 'Générée par Défi',
    soon: 'Aucune vidéo interactive publiée pour cette salle.',
  },
  SIMULATION: {
    title: '3. Jeu de Simulation',
    description: 'Mettez vos connaissances en pratique à travers un jeu.',
    theme: 'green',
    Icon: Gamepad2,
    chip: 'Généré par Simulation',
    soon: 'Aucune simulation publiée pour ce chapitre.',
  },
}

const BUTTON_CLASS = { blue: 'gl-act-btn--amber', violet: '', green: 'gl-act-btn--green' } as const

/**
 * Les trois activités d'une salle : QCM interactif (généré par Défi), vidéo interactive
 * (générée par Défi) et jeu de simulation (généré par Simulation).
 * Tailles en `em` : sur la scène, le parent fixe `font-size` en `cqw`.
 */
export const GameActivityBoard: React.FC<GameActivityBoardProps> = ({ title, subtitle, activities, onStart, variant }) => {
  const stage = variant === 'stage'

  return (
    <section
      aria-label="Activités de la salle"
      className={stage ? 'absolute flex flex-col' : 'flex flex-col'}
      style={
        stage
          ? { left: '8.5%', top: '19%', width: '62%', gap: '1.1em' }
          : { gap: '1.1em', fontSize: '1rem' }
      }
    >
      <header className="gl-glass-clear text-center text-white" style={{ borderRadius: '1.2em', padding: '0.7em 1.2em' }}>
        <h2 className="font-extrabold !text-white truncate" style={{ fontSize: '1.6em', lineHeight: 1.2 }}>
          {title}
        </h2>
        {subtitle && (
          <p className="!text-white/85 truncate" style={{ fontSize: '0.9em', marginTop: '0.2em' }}>
            {subtitle}
          </p>
        )}
      </header>

      <div className={stage ? 'grid grid-cols-3' : 'grid grid-cols-1 sm:grid-cols-3'} style={{ gap: '1.4em' }}>
        {activities.map((activity, index) => {
          const c = CONTENT[activity.kind]
          const Icon = c.Icon
          const enabled = activity.available && Boolean(activity.target)
          return (
            <motion.article
              key={activity.kind}
              aria-label={c.title}
              initial={{ opacity: 0, y: 14 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ duration: 0.4, delay: 0.1 * index, ease: 'easeOut' }}
              className={`gl-act gl-act--${c.theme} ${enabled ? '' : 'gl-act--off'}`}
              style={{ padding: '1.1em 1em 1em', gap: '0.55em' }}
            >
              <Icon className="w-[3.4em] h-[3.4em] text-amber-300" strokeWidth={1.5} />
              <h3 className="font-extrabold !text-white" style={{ fontSize: '1.3em', lineHeight: 1.15 }}>
                {c.title}
              </h3>
              <span className={`gl-act-chip ${activity.source === 'SIMULATION' ? 'gl-act-chip--green' : ''}`}>
                {activity.source === 'SIMULATION' ? <Box className="w-[1em] h-[1em]" /> : <Zap className="w-[1em] h-[1em]" />}
                {c.chip}
              </span>
              <p className="!text-white/90 flex-1" style={{ fontSize: '0.95em', lineHeight: 1.35 }}>
                {enabled ? c.description : c.soon}
              </p>
              <button
                type="button"
                disabled={!enabled}
                onClick={() => onStart(activity)}
                className={`gl-act-btn gl-focus ${BUTTON_CLASS[c.theme]}`}
              >
                {enabled ? <Play className="w-[1em] h-[1em] fill-current" /> : <Lock className="w-[1em] h-[1em]" />}
                {enabled ? 'Commencer' : 'Bientôt disponible'}
              </button>
            </motion.article>
          )
        })}
      </div>
    </section>
  )
}
