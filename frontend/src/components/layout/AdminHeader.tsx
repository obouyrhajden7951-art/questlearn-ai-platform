import { NotificationPopover } from './NotificationPopover'
import { UserProfileDropdown } from './UserProfileDropdown'
import { ThemeToggle } from './ThemeToggle'
import { Menu, Search } from 'lucide-react'

export interface AdminHeaderProps {
  onToggleMobile: () => void
  onOpenSearch: () => void
}

export const AdminHeader = ({ onToggleMobile, onOpenSearch }: AdminHeaderProps) => {
  return (
    <header className="sticky top-0 z-20 h-[72px] w-full border-b border-[var(--ql-header-border)] bg-[var(--ql-header-bg)] backdrop-blur-xl px-4 sm:px-6 lg:px-8 flex items-center gap-3 transition-colors">
      {/* Menu mobile */}
      <button
        onClick={onToggleMobile}
        className="md:hidden p-2 rounded-xl text-[var(--color-text-secondary)] hover:text-[var(--color-text-primary)] bg-[var(--ql-input-bg)] border border-[var(--ql-card-border)] cursor-pointer"
        aria-label="Ouvrir le menu"
      >
        <Menu className="w-5 h-5" />
      </button>

      {/* Recherche (Ctrl K) */}
      <button
        onClick={onOpenSearch}
        className="flex-1 max-w-3xl h-11 flex items-center gap-3 px-4 rounded-full bg-[var(--ql-card-bg)] border border-[var(--ql-card-border)] shadow-sm text-sm text-[var(--color-text-muted)] hover:border-[#2F6BFF]/50 transition-all cursor-pointer text-left min-w-0"
        aria-label="Rechercher un utilisateur, un cours"
      >
        <Search className="w-4 h-4 shrink-0 text-[var(--color-text-primary)]" />
        <span className="truncate">Rechercher un utilisateur, un cours...</span>
        <kbd className="hidden lg:inline-flex ml-auto items-center px-1.5 py-0.5 rounded bg-[var(--ql-input-bg)] text-[10px] font-mono text-[var(--color-text-secondary)]">
          Ctrl K
        </kbd>
      </button>

      {/* Actions : thème, notifications, profil */}
      <div className="flex items-center gap-2 sm:gap-4 ml-auto shrink-0">
        <ThemeToggle variant="pill" />
        <span className="hidden sm:block w-px h-7 bg-[var(--ql-header-border)]" aria-hidden="true" />
        <NotificationPopover />
        <UserProfileDropdown />
      </div>
    </header>
  )
}
