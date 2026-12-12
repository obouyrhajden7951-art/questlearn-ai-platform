import React, { useState } from 'react'
import { AnimatePresence, motion } from 'framer-motion'
import {
  ArrowLeft,
  BookOpen,
  BarChart3,
  ChevronLeft,
  ChevronRight,
  ChevronUp,
  Gamepad2,
  Gift,
  MapPin,
  Star,
} from 'lucide-react'
import type { LucideIcon } from 'lucide-react'

/* Tous les blocs sont positionnés en % de la scène et dimensionnés en em (voir GameRoomPage). */

interface StageNavProps {
  hasPrev: boolean
  hasNext: boolean
  onBack: () => void
  onPrev: () => void
  onNext: () => void
}

/** Boutons de navigation entre les salles : même gabarit, même style. */
export const GameStageNav: React.FC<StageNavProps> = ({ hasPrev, hasNext, onBack, onPrev, onNext }) => (
  <>
    <div className="absolute flex flex-col items-start gap-[0.7em]" style={{ left: '1.6%', top: '11%' }}>
      <button type="button" onClick={onBack} className="gl-glass gl-nav-btn h-[3.1em] px-[1.4em] rounded-full">
        <ArrowLeft className="w-[1.3em] h-[1.3em]" />
        Retour au hall
      </button>
      {hasPrev && (
        <button type="button" onClick={onPrev} className="gl-glass gl-nav-btn h-[3.1em] px-[1.4em] rounded-full">
          <ChevronLeft className="w-[1.3em] h-[1.3em]" />
          Salle précédente
        </button>
      )}
    </div>

    <button
      type="button"
      onClick={onNext}
      disabled={!hasNext}
      className="gl-glass gl-nav-btn absolute h-[3.9em] rounded-full justify-between whitespace-nowrap px-[1.8em]"
      style={{ left: '84.9%', top: '56%', width: '13.6%' }}
    >
      Salle suivante
      <ChevronRight className="w-[1.6em] h-[1.6em]" strokeWidth={2.5} />
    </button>
  </>
)

interface DockItem {
  label: string
  icon: LucideIcon
  to: string
  active?: boolean
}

const DOCK_ITEMS: DockItem[] = [
  { label: 'Mon Parcours', icon: MapPin, to: '/student/game', active: true },
  { label: 'Défis & QCM', icon: Gamepad2, to: '/student/challenges' },
  { label: 'Ma Progression', icon: BarChart3, to: '/student/results' },
  { label: 'Mes Récompenses', icon: Gift, to: '/student/rewards' },
]

/** Barre de navigation basse (Mon Parcours, Défis & QCM, Ma Progression, Mes Récompenses). */
export const GameStageDock: React.FC<{ onNavigate: (to: string) => void }> = ({ onNavigate }) => (
  <nav
    aria-label="Navigation du jeu"
    className="gl-glass gl-dock absolute flex items-stretch justify-around"
    style={{ left: '22.6%', width: '54.5%', bottom: 0, height: '10%', padding: '0.6em 1.2em 0.5em' }}
  >
    {DOCK_ITEMS.map(({ label, icon: Icon, to, active }) => (
      <button
        key={label}
        type="button"
        onClick={() => onNavigate(to)}
        aria-current={active ? 'page' : undefined}
        className={`gl-focus relative flex-1 flex flex-col items-center justify-center gap-[0.35em] cursor-pointer transition-colors ${
          active ? 'text-amber-300' : 'text-white/70 hover:text-white'
        }`}
      >
        <Icon className="w-[2em] h-[2em]" strokeWidth={1.6} />
        <span className="text-[0.95em] font-medium">{label}</span>
        {active && (
          <span className="absolute bottom-0 h-[0.25em] w-[60%] rounded-full bg-gradient-to-r from-transparent via-amber-300 to-transparent" />
        )}
      </button>
    ))}
  </nav>
)

const HELP_TIPS = [
  'Cliquez sur une mission du tableau pour la lancer.',
  'Terminez toutes les missions pour débloquer la salle suivante.',
  'Besoin d’un coup de pouce ? Ada vous guide depuis la bulle de droite.',
]

/** Bouton d'aide en bas à gauche, avec un court mémo qui s'ouvre au clic. */
export const GameStageHelp: React.FC = () => {
  const [open, setOpen] = useState(false)

  return (
    <div className="absolute" style={{ left: '1.6%', bottom: '4.5%' }}>
      <AnimatePresence>
        {open && (
          <motion.ul
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: 8 }}
            transition={{ duration: 0.2 }}
            className="gl-glass absolute bottom-[calc(100%+0.8em)] left-0 w-[24em] rounded-[1em] p-[1em] space-y-[0.5em] text-[0.9em] text-white/90"
          >
            {HELP_TIPS.map((tip) => (
              <li key={tip} className="flex gap-[0.6em]">
                <span className="mt-[0.45em] h-[0.45em] w-[0.45em] shrink-0 rounded-full bg-sky-400" />
                {tip}
              </li>
            ))}
          </motion.ul>
        )}
      </AnimatePresence>

      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-expanded={open}
        className="gl-glass gl-nav-btn flex items-center rounded-full pr-[1.6em] h-[4.4em]"
      >
        <span className="flex items-center justify-center w-[6em] h-[6em] -ml-[0.2em] rounded-full border-2 border-sky-400 bg-[#0a1530] shadow-[0_0_18px_rgba(56,189,248,0.55)]">
          <BookOpen className="w-[2.8em] h-[2.8em] text-sky-300" strokeWidth={1.5} />
        </span>
        <span className="ml-[1.2em] text-[1.15em] font-bold">Aide</span>
        <ChevronUp className={`ml-[1.2em] w-[1.4em] h-[1.4em] transition-transform ${open ? '' : 'rotate-180'}`} />
      </button>
    </div>
  )
}

/** Récompense de la dernière mission terminée, en bas à droite. */
export const GameStageXpToast: React.FC<{ xp: number }> = ({ xp }) => (
  <motion.div
    role="status"
    initial={{ opacity: 0, y: 20 }}
    animate={{ opacity: 1, y: 0 }}
    transition={{ duration: 0.4, delay: 0.6 }}
    className="gl-glass absolute flex items-center gap-[1em] rounded-[1.2em] px-[1.4em]"
    style={{ right: '1.6%', bottom: '2.4%', width: '16.2%', height: '10.4%' }}
  >
    <Star className="w-[3.6em] h-[3.6em] shrink-0 fill-amber-300 text-amber-300 drop-shadow-[0_0_8px_rgba(252,211,77,0.6)]" />
    <div className="min-w-0">
      <p className="text-[1.35em] font-bold leading-tight !text-amber-300">+{xp} XP</p>
      <p className="text-[0.85em] !text-white/85 truncate">Mission terminée !</p>
    </div>
  </motion.div>
)
