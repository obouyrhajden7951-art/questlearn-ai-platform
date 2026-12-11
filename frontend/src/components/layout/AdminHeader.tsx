import { useThemeStore } from '@/stores/useThemeStore'
import { Breadcrumb } from '@/components/ui/Breadcrumb'
import { NotificationPopover } from './NotificationPopover'
import { UserProfileDropdown } from './UserProfileDropdown'
import {
  Menu,
  Search,
  Sun,
  Moon,
  ExternalLink,
} from 'lucide-react'
import { Link } from 'react-router-dom'

export interface AdminHeaderProps {
  onToggleMobile: () => void
  onOpenSearch: () => void
  breadcrumbs?: { label: string; to?: string }[]
}

export const AdminHeader = ({
  onToggleMobile,
  onOpenSearch,
  breadcrumbs = [{ label: 'Console Admin' }],
}: AdminHeaderProps) => {
  const { theme, toggleTheme } = useThemeStore()

  return (
    <header className="sticky top-0 z-20 h-16 w-full border-b border-[#E2E8F0] dark:border-[#1F2937] bg-white/80 dark:bg-[#111827]/80 backdrop-blur-xl px-4 sm:px-6 flex items-center justify-between transition-colors">
      <div className="flex items-center gap-3">
        {/* Mobile menu trigger */}
        <button
          onClick={onToggleMobile}
          className="md:hidden p-2 rounded-xl text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-[#1F2937]"
          aria-label="Ouvrir le menu"
        >
          <Menu className="w-5 h-5" />
        </button>

        {/* Dynamic Breadcrumbs */}
        <div className="hidden sm:block">
          <Breadcrumb items={breadcrumbs} showHome={false} />
        </div>
      </div>

      {/* Right Actions */}
      <div className="flex items-center gap-2 sm:gap-3">
        {/* Quick Search Button (Linear Style with shortcut) */}
        <button
          onClick={onOpenSearch}
          className="flex items-center gap-2 px-3 py-1.5 rounded-xl border border-[#E2E8F0] dark:border-[#1F2937] bg-gray-50 dark:bg-[#0B0F19] text-xs text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:border-[#6366F1]/40 transition-all cursor-pointer"
        >
          <Search className="w-3.5 h-3.5" />
          <span className="hidden md:inline">Rechercher...</span>
          <kbd className="hidden md:inline-flex items-center px-1.5 py-0.5 rounded bg-gray-200 dark:bg-gray-800 text-[10px] font-mono">
            Ctrl K
          </kbd>
        </button>

        {/* Link to Design System showcase */}
        <Link
          to="/design-system"
          className="hidden lg:flex items-center gap-1.5 px-2.5 py-1.5 text-xs font-semibold text-gray-500 hover:text-[#6366F1] dark:text-gray-400 transition-colors"
          title="Consulter le Design System"
        >
          <span>Design System</span>
          <ExternalLink className="w-3 h-3" />
        </Link>

        {/* Theme Toggle Button */}
        <button
          onClick={toggleTheme}
          className="p-2 rounded-xl text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-[#1F2937] transition-colors cursor-pointer"
          aria-label="Changer de thème"
        >
          {theme === 'dark' ? <Sun className="w-4 h-4 text-[#F59E0B]" /> : <Moon className="w-4 h-4 text-[#6366F1]" />}
        </button>

        {/* Notification Popover */}
        <NotificationPopover />

        {/* User Profile */}
        <UserProfileDropdown />
      </div>
    </header>
  )
}
