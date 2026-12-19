import { useEffect } from 'react'
import { Link } from 'react-router-dom'
import { ArrowRight, Star } from 'lucide-react'
import { useStudentLevelStore } from '@/stores/useStudentLevelStore'
import { cn } from '@/lib/utils'

/** Badge hexagonal doré contenant le numéro de niveau */
const LevelHex = ({ level, size = 56 }: { level: number; size?: number }) => (
  <div className="relative shrink-0" style={{ width: size, height: size }} aria-hidden="true">
    <svg viewBox="0 0 100 100" className="w-full h-full drop-shadow-[0_4px_10px_rgba(245,184,61,0.35)]">
      <polygon
        points="50,4 91,27 91,73 50,96 9,73 9,27"
        fill="var(--ql-hex-fill, #0B1B4A)"
        stroke="#F5B83D"
        strokeWidth="5"
        strokeLinejoin="round"
      />
    </svg>
    <span
      className="absolute inset-0 flex items-center justify-center font-black text-[#F5B83D]"
      style={{ fontSize: size * 0.42 }}
    >
      {level}
    </span>
  </div>
)

const Bar = ({ percent, className }: { percent: number; className?: string }) => (
  <div
    className={cn('h-2.5 w-full rounded-full overflow-hidden bg-black/10 dark:bg-white/10', className)}
    role="progressbar"
    aria-valuemin={0}
    aria-valuemax={100}
    aria-valuenow={percent}
    aria-label="Progression vers le niveau suivant"
  >
    <div
      className="h-full rounded-full bg-gradient-to-r from-[#F5B83D] to-[#FFD36E] transition-all duration-700"
      style={{ width: `${Math.min(100, Math.max(0, percent))}%` }}
    />
  </div>
)

interface StudentLevelBarProps {
  /** `compact` : en-tête de l'espace étudiant — `card` : carte « Étoiles & Progression » du tableau de bord */
  variant?: 'compact' | 'card'
  className?: string
}

/**
 * Barre de niveau de l'étudiant. Affiche le NIVEAU ACTUEL (calculé depuis le total d'XP),
 * son titre et la progression vers le niveau suivant.
 */
export const StudentLevelBar = ({ variant = 'compact', className }: StudentLevelBarProps) => {
  const { level, totalXP, isLoading, hasError, load } = useStudentLevelStore()

  useEffect(() => {
    load()
  }, [load])

  if (!level) {
    return (
      <div
        className={cn(
          'rounded-2xl border border-[var(--ql-card-border)] bg-[var(--ql-card-bg)]',
          variant === 'card' ? 'h-[132px]' : 'h-11 w-52',
          isLoading && 'animate-pulse',
          className
        )}
        title={hasError ? 'Niveau indisponible pour le moment' : undefined}
      />
    )
  }

  if (variant === 'compact') {
    return (
      <Link
        to="/student/results"
        title={`Niveau ${level.level} — ${level.title} · ${totalXP} XP`}
        className={cn(
          'hidden xl:flex items-center gap-3 h-11 pl-2 pr-4 rounded-full border transition-colors backdrop-blur-xl',
          'bg-[var(--ql-card-bg)] border-[var(--ql-card-border)] hover:border-[#F5B83D]/60 shadow-[0_10px_28px_-14px_rgba(47,60,160,0.4)]',
          className
        )}
      >
        <LevelHex level={level.level} size={34} />
        <div className="w-36 min-w-0">
          <div className="flex items-baseline justify-between gap-2 leading-none mb-1.5">
            <span className="text-[11px] font-extrabold text-[var(--color-text-primary)] truncate">
              Niveau {level.level}
            </span>
            <span className="text-[11px] font-bold text-[#D99A1B] dark:text-[#F5B83D]">{level.progressPercent}%</span>
          </div>
          <Bar percent={level.progressPercent} className="h-1.5" />
        </div>
      </Link>
    )
  }

  const remaining = Math.max(0, level.nextLevelXP - level.currentLevelXP)

  return (
    <div
      className={cn(
        'rounded-[28px] border p-4 sm:p-5 backdrop-blur-xl',
        'bg-[var(--ql-card-bg)] border-[var(--ql-card-border)] shadow-[var(--ql-card-shadow)]',
        className
      )}
    >
      <div className="flex items-center justify-between gap-3 mb-3.5">
        <h3 className="flex items-center gap-2 text-sm sm:text-base font-extrabold text-[var(--color-text-primary)]">
          <Star className="w-5 h-5 fill-[#F5B83D] text-[#F5B83D]" />
          Étoiles &amp; Progression
        </h3>
        <Link
          to="/student/learning-path"
          className="inline-flex items-center gap-1 text-xs font-bold text-[#2F6BFF] dark:text-[#6EA0FF] hover:underline"
        >
          Voir mon parcours <ArrowRight className="w-3.5 h-3.5" />
        </Link>
      </div>

      <div className="flex items-center gap-4 rounded-2xl p-3.5 bg-[var(--ql-input-bg)]">
        <LevelHex level={level.level} size={64} />
        <div className="flex-1 min-w-0">
          <p className="text-lg font-black text-[var(--color-text-primary)] leading-tight">Niveau {level.level}</p>
          <p className="text-sm font-semibold text-[var(--color-text-secondary)] truncate">{level.title}</p>
        </div>
        <div className="hidden sm:flex items-center gap-3 flex-1 min-w-0">
          <Bar percent={level.progressPercent} className="h-3" />
          <span className="text-sm font-black text-[var(--color-text-primary)] tabular-nums">{level.progressPercent}%</span>
        </div>
      </div>

      {/* Barre pleine largeur sur mobile + détail XP */}
      <div className="sm:hidden flex items-center gap-3 mt-3">
        <Bar percent={level.progressPercent} className="h-3" />
        <span className="text-sm font-black text-[var(--color-text-primary)] tabular-nums">{level.progressPercent}%</span>
      </div>
      <p className="mt-2.5 text-[11px] font-semibold text-[var(--color-text-muted)]">
        {totalXP} XP au total · encore {remaining} XP pour atteindre le niveau {level.level + 1}
      </p>
    </div>
  )
}
