import { Moon, Sun } from 'lucide-react'
import { useThemeStore } from '@/stores/useThemeStore'
import { cn } from '@/lib/utils'

interface ThemeToggleProps {
  /** `pill` : bouton à bascule avec libellé (en-tête admin) — `icon` : bouton compact */
  variant?: 'pill' | 'icon' | 'segmented'
  className?: string
}

/**
 * Bouton de changement de thème (clair / sombre) affiché dans les en-têtes.
 * Le choix est mémorisé dans localStorage par useThemeStore.
 */
export const ThemeToggle = ({ variant = 'pill', className }: ThemeToggleProps) => {
  const { theme, toggleTheme, setTheme } = useThemeStore()
  const isDark = theme === 'dark'
  const label = isDark ? 'Passer en mode clair' : 'Passer en mode sombre'

  if (variant === 'segmented') {
    return (
      <div
        role="group"
        aria-label="Thème de l'interface"
        className={cn(
          'flex items-center gap-1 p-1 rounded-full border bg-[var(--ql-card-bg)] border-[var(--ql-card-border)] backdrop-blur-md',
          className
        )}
      >
        <button
          type="button"
          onClick={() => setTheme('light')}
          aria-label="Mode clair"
          aria-pressed={!isDark}
          className={cn(
            'w-9 h-9 rounded-full flex items-center justify-center transition-colors cursor-pointer',
            !isDark ? 'bg-[#F5B83D]/25 text-[#F59E0B]' : 'text-[#6F80AE] hover:text-[var(--color-text-primary)]'
          )}
        >
          <Sun className="w-5 h-5" />
        </button>
        <button
          type="button"
          onClick={() => setTheme('dark')}
          aria-label="Mode sombre"
          aria-pressed={isDark}
          className={cn(
            'w-9 h-9 rounded-full flex items-center justify-center transition-colors cursor-pointer',
            isDark ? 'bg-[#2F6BFF]/30 text-[#9CC0FF]' : 'text-[#6F80AE] hover:text-[var(--color-text-primary)]'
          )}
        >
          <Moon className="w-5 h-5" />
        </button>
      </div>
    )
  }

  if (variant === 'icon') {
    return (
      <button
        type="button"
        onClick={toggleTheme}
        aria-label={label}
        title={label}
        className={cn(
          'p-2 rounded-xl border transition-colors cursor-pointer',
          'bg-[var(--ql-input-bg)] border-[var(--ql-card-border)] text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)]',
          className
        )}
      >
        {isDark ? <Sun className="w-4 h-4 text-[#FBBF24]" /> : <Moon className="w-4 h-4 text-[#2F6BFF]" />}
      </button>
    )
  }

  return (
    <button
      type="button"
      role="switch"
      aria-checked={isDark}
      onClick={toggleTheme}
      aria-label={label}
      title={label}
      className={cn(
        'flex items-center gap-2.5 pl-3 pr-1.5 py-1 rounded-full border transition-colors cursor-pointer select-none',
        'bg-[var(--ql-card-bg)] border-[var(--ql-card-border)] shadow-sm',
        className
      )}
    >
      <Sun className={cn('w-4 h-4 shrink-0', isDark ? 'text-[#6F80AE]' : 'text-[#F59E0B]')} />
      <span className="hidden md:inline text-xs font-bold text-[var(--color-text-primary)] whitespace-nowrap">
        {isDark ? 'Mode sombre' : 'Mode clair'}
      </span>
      <span
        className={cn(
          'relative flex items-center w-12 h-7 rounded-full transition-colors',
          isDark ? 'bg-[#1B2B5E]' : 'bg-[#DCE6FB]'
        )}
      >
        <span
          className={cn(
            'absolute top-0.5 w-6 h-6 rounded-full flex items-center justify-center transition-all duration-200 shadow',
            isDark ? 'left-[22px] bg-[#2F6BFF] text-white' : 'left-0.5 bg-white text-[#F59E0B]'
          )}
        >
          {isDark ? <Moon className="w-3.5 h-3.5" /> : <Sun className="w-3.5 h-3.5" />}
        </span>
      </span>
    </button>
  )
}
