import { Link } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { NotificationPopover } from './NotificationPopover'
import { UserProfileDropdown } from './UserProfileDropdown'
import { ThemeToggle } from './ThemeToggle'
import { StudentLevelBar } from '@/components/gamification/StudentLevelBar'
import { Star, Search, Menu } from 'lucide-react'

export interface StudentHeaderProps {
  onOpenSearch: () => void
  onToggleMenu: () => void
  isMenuOpen?: boolean
}

export const StudentHeader = ({ onOpenSearch, onToggleMenu, isMenuOpen = false }: StudentHeaderProps) => {
  const { user } = useAuthStore()

  return (
    <header className="sticky top-0 z-20 w-full transition-colors">
      <div className="h-[72px] px-4 sm:px-6 lg:px-8 flex items-center gap-3">
        {/* Bouton menu : ouvre/ferme le menu latéral */}
        <button
          type="button"
          onClick={onToggleMenu}
          className="ql-glass-pill w-11 h-11 rounded-full flex items-center justify-center text-[#2F6BFF] hover:brightness-105 transition cursor-pointer shrink-0"
          aria-label={isMenuOpen ? 'Fermer la navigation' : 'Ouvrir la navigation'}
          aria-expanded={isMenuOpen}
          aria-controls="student-sidebar"
        >
          <Menu className="w-5 h-5" />
        </button>

        {/* Barre de recherche */}
        <button
          type="button"
          onClick={onOpenSearch}
          className="ql-glass-pill flex-1 max-w-2xl flex items-center gap-3 h-11 px-4 rounded-full text-sm text-[var(--color-text-secondary)] hover:brightness-105 transition cursor-pointer text-left min-w-0"
          aria-label="Rechercher un cours, un défi"
        >
          <Search className="w-4 h-4 shrink-0 text-[#2F6BFF]" />
          <span className="truncate">Rechercher un cours, un défi...</span>
        </button>

        <div className="flex items-center gap-2 sm:gap-3 ml-auto shrink-0">
          {/* Niveau actuel de l'étudiant */}
          <StudentLevelBar variant="compact" />

          {/* Solde d'étoiles */}
          <Link
            to="/student/rewards"
            className="ql-glass-pill flex items-center gap-1.5 h-11 px-4 rounded-full !bg-[#F5E3C8]/85 !border-[#F5B83D]/40 text-[#8A5A00] font-bold text-xs hover:brightness-105 transition"
            title="Voir mes récompenses"
          >
            <Star className="w-4 h-4 fill-[#F5B83D] text-[#F5B83D]" />
            <span>{user?.soldeEtoiles ?? 5}</span>
            <span className="hidden sm:inline">Étoiles</span>
          </Link>

          {/* Changement de thème */}
          <ThemeToggle variant="pill" className="ql-glass-pill !h-11 !py-0" />

          {/* Notifications */}
          <div className="ql-glass-pill w-11 h-11 rounded-full flex items-center justify-center">
            <NotificationPopover />
          </div>

          {/* Menu profil */}
          <div className="ql-glass-pill h-11 rounded-full flex items-center px-1.5">
            <UserProfileDropdown />
          </div>
        </div>
      </div>
    </header>
  )
}