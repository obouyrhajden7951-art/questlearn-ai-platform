import { Link } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { NotificationPopover } from './NotificationPopover'
import { UserProfileDropdown } from './UserProfileDropdown'
import { ThemeToggle } from './ThemeToggle'
import { StudentLevelBar } from '@/components/gamification/StudentLevelBar'
import { Star, Search, Menu } from 'lucide-react'

export interface StudentHeaderProps {
  onOpenSearch: () => void
  onOpenMobileMenu?: () => void
}

export const StudentHeader = ({ onOpenSearch, onOpenMobileMenu }: StudentHeaderProps) => {
  const { user } = useAuthStore()

  return (
    <header className="sticky top-0 z-20 w-full border-b border-[var(--ql-header-border)] bg-[var(--ql-header-bg)] backdrop-blur-xl transition-colors">
      <div className="h-16 px-4 sm:px-6 lg:px-8 flex items-center gap-3">
        {/* Menu mobile */}
        {onOpenMobileMenu && (
          <button
            type="button"
            onClick={onOpenMobileMenu}
            className="lg:hidden p-2 rounded-xl bg-[var(--ql-input-bg)] border border-[var(--ql-card-border)] text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] transition-colors cursor-pointer"
            aria-label="Ouvrir la navigation"
          >
            <Menu className="w-5 h-5" />
          </button>
        )}

        {/* Barre de recherche (ouvre la recherche rapide) */}
        <button
          type="button"
          onClick={onOpenSearch}
          className="flex-1 max-w-2xl flex items-center gap-3 h-11 px-4 rounded-full bg-[var(--ql-input-bg)] border border-[var(--ql-card-border)] text-sm text-[var(--color-text-muted)] hover:border-[#2F6BFF]/50 transition-colors cursor-pointer text-left min-w-0"
          aria-label="Rechercher un cours, un défi"
        >
          <Search className="w-4 h-4 shrink-0 text-[var(--color-text-secondary)]" />
          <span className="truncate">Rechercher un cours, un défi...</span>
        </button>

        <div className="flex items-center gap-2 sm:gap-3 ml-auto shrink-0">
          {/* Niveau actuel de l'étudiant */}
          <StudentLevelBar variant="compact" />

          {/* Solde d'étoiles */}
          <Link
            to="/student/rewards"
            className="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#F5B83D]/15 border border-[#F5B83D]/40 text-[#B7791F] dark:text-[#FBBF24] font-bold text-xs hover:bg-[#F5B83D]/25 transition-colors"
            title="Voir mes récompenses"
          >
            <Star className="w-3.5 h-3.5 fill-[#F5B83D] text-[#F5B83D]" />
            <span>{user?.soldeEtoiles ?? 5}</span>
            <span className="hidden sm:inline">Étoiles</span>
          </Link>

          {/* Changement de thème */}
          <ThemeToggle variant="pill" />

          {/* Notifications */}
          <NotificationPopover />

          {/* Menu profil */}
          <UserProfileDropdown />
        </div>
      </div>
    </header>
  )
}
