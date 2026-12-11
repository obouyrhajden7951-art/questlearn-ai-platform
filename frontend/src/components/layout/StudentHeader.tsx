import { Link, useLocation } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { NotificationPopover } from './NotificationPopover'
import { UserProfileDropdown } from './UserProfileDropdown'
import { Gamepad2, Star, Bot, Search, Menu } from 'lucide-react'

export interface StudentHeaderProps {
  onOpenSearch: () => void
  onOpenMobileMenu?: () => void
}

const ROUTE_TITLES: Array<{ prefix: string; title: string }> = [
  { prefix: '/student/dashboard', title: 'Tableau de bord' },
  { prefix: '/student/learning-path', title: 'Mon parcours' },
  { prefix: '/student/courses', title: 'Mes cours' },
  { prefix: '/student/lessons', title: 'Leçon interactive' },
  { prefix: '/student/missions', title: 'Mes missions' },
  { prefix: '/student/challenges', title: 'Mes défis' },
  { prefix: '/student/ai-assistant', title: 'Assistant pédagogique IA' },
  { prefix: '/student/rewards', title: 'Mes récompenses' },
  { prefix: '/student/results', title: 'Mes résultats' },
  { prefix: '/student/profile', title: 'Mon profil' },
]

export const StudentHeader = ({ onOpenSearch, onOpenMobileMenu }: StudentHeaderProps) => {
  const { user } = useAuthStore()
  const location = useLocation()

  const currentSection =
    ROUTE_TITLES.find((r) => location.pathname.startsWith(r.prefix))?.title || 'Espace Apprenant'

  return (
    <header className="sticky top-0 z-20 w-full border-b border-white/10 bg-[#070B1C]/85 backdrop-blur-xl">
      <div className="h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3">
        {/* Gauche : Bouton menu mobile + titre section */}
        <div className="flex items-center gap-3 min-w-0">
          {onOpenMobileMenu && (
            <button
              type="button"
              onClick={onOpenMobileMenu}
              className="lg:hidden p-2 rounded-xl text-slate-200 hover:text-white bg-white/5 hover:bg-white/10 border border-white/10 transition-colors cursor-pointer"
              aria-label="Ouvrir la navigation"
            >
              <Menu className="w-5 h-5" />
            </button>
          )}

          <Link to="/student/dashboard" className="lg:hidden flex items-center gap-2 shrink-0">
            <div className="w-8 h-8 rounded-lg bg-gradient-to-tr from-[#6366F1] via-[#8B5CF6] to-[#06B6D4] flex items-center justify-center text-white">
              <Gamepad2 className="w-4 h-4" />
            </div>
          </Link>

          <div className="min-w-0">
            <p className="text-[10px] font-bold uppercase tracking-widest text-[#22D3EE] hidden sm:block">
              QuestLearn AI
            </p>
            <h2 className="text-sm sm:text-base font-extrabold text-white truncate">
              {currentSection}
            </h2>
          </div>
        </div>

        {/* Droite : Étoiles, raccourci Assistant IA, Recherche, Notifications, Profil */}
        <div className="flex items-center gap-2 sm:gap-3 shrink-0">
          {/* Solde d'étoiles */}
          <Link
            to="/student/rewards"
            className="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#F59E0B]/15 border border-[#F59E0B]/35 text-[#FBBF24] font-bold text-xs hover:bg-[#F59E0B]/25 transition-colors"
            title="Voir mes récompenses"
          >
            <Star className="w-3.5 h-3.5 fill-[#FBBF24]" />
            <span>{user?.soldeEtoiles ?? 5}</span>
            <span className="hidden sm:inline">Étoiles</span>
          </Link>

          {/* Accès rapide Assistant IA */}
          <Link
            to="/student/ai-assistant"
            className="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-[#06B6D4]/15 border border-[#22D3EE]/35 text-[#22D3EE] text-xs font-bold hover:bg-[#06B6D4]/25 transition-colors"
          >
            <Bot className="w-3.5 h-3.5" />
            <span className="hidden md:inline">Assistant IA</span>
          </Link>

          {/* Recherche rapide */}
          <button
            type="button"
            onClick={onOpenSearch}
            className="p-2 rounded-xl text-slate-300 hover:text-white bg-white/5 hover:bg-white/10 border border-white/10 transition-colors cursor-pointer"
            aria-label="Rechercher"
          >
            <Search className="w-4 h-4" />
          </button>

          {/* Notifications */}
          <NotificationPopover />

          {/* Menu profil */}
          <UserProfileDropdown />
        </div>
      </div>
    </header>
  )
}
