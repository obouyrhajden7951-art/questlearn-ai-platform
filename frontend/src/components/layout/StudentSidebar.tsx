import React from 'react'
import { NavLink, Link, useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { cn } from '@/lib/utils'
import {
  Gamepad2,
  LayoutDashboard,
  Compass,
  BookOpen,
  Swords,
  Bot,
  Trophy,
  Award,
  User,
  LogOut,
  X,
  Star,
  Sparkles,
  ClipboardList,
} from 'lucide-react'

export interface StudentSidebarProps {
  isMobileOpen: boolean
  onCloseMobile: () => void
}

const STUDENT_NAV_ITEMS = [
  { to: '/student/dashboard', label: 'Tableau de bord', icon: LayoutDashboard, end: true },
  { to: '/student/learning-path', label: 'Mon parcours', icon: Compass },
  { to: '/student/courses', label: 'Mes cours', icon: BookOpen },
  { to: '/student/positioning', label: 'Test de positionnement', icon: ClipboardList },
  { to: '/student/missions', label: 'Mes missions', icon: Swords },
  { to: '/student/ai-assistant', label: 'Assistant IA', icon: Bot, badge: 'RAG' },
  { to: '/student/rewards', label: 'Mes récompenses', icon: Trophy },
  { to: '/student/results', label: 'Mes résultats', icon: Award },
  { to: '/student/profile', label: 'Mon profil', icon: User },
]

export const StudentSidebar: React.FC<StudentSidebarProps> = ({
  isMobileOpen,
  onCloseMobile,
}) => {
  const { user, logout } = useAuthStore()
  const navigate = useNavigate()

  const handleLogout = () => {
    onCloseMobile()
    logout()
    navigate('/login', { replace: true })
  }

  const sidebarContent = (
    <div className="flex flex-col h-full bg-[#080D21]/95 backdrop-blur-2xl border-r border-white/10 text-slate-100 select-none">
      {/* 1. Logo QuestLearn AI */}
      <div className="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
        <Link
          to="/student/dashboard"
          onClick={onCloseMobile}
          className="flex items-center gap-3 group"
        >
          <div className="relative w-9 h-9 rounded-xl bg-gradient-to-tr from-[#6366F1] via-[#8B5CF6] to-[#06B6D4] p-[1px] shadow-lg shadow-[#06B6D4]/20 group-hover:scale-105 transition-transform">
            <div className="w-full h-full rounded-[11px] bg-[#080D21] flex items-center justify-center">
              <Gamepad2 className="w-5 h-5 text-[#22D3EE]" />
            </div>
          </div>
          <div className="flex flex-col">
            <div className="flex items-center gap-1.5">
              <span className="font-black text-base text-white tracking-tight">
                Quest<span className="text-[#22D3EE]">Learn</span>
              </span>
              <span className="text-[9px] font-extrabold tracking-widest uppercase px-1.5 py-0.5 rounded bg-gradient-to-r from-[#F59E0B]/20 to-[#8B5CF6]/20 border border-[#F59E0B]/40 text-[#FBBF24]">
                AI
              </span>
            </div>
            <span className="text-[10px] font-semibold text-slate-400 tracking-wide">
              Espace Apprenant
            </span>
          </div>
        </Link>

        <button
          type="button"
          onClick={onCloseMobile}
          className="lg:hidden p-1.5 rounded-xl text-slate-400 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
          aria-label="Fermer le menu"
        >
          <X className="w-5 h-5" />
        </button>
      </div>

      {/* 2. Mini carte joueur */}
      {user && (
        <div className="px-4 pt-4 pb-2 shrink-0">
          <div className="p-3 rounded-2xl bg-gradient-to-br from-[#0E1736]/90 to-[#090E24]/90 border border-white/10 flex items-center justify-between gap-2.5">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#06B6D4] to-[#8B5CF6] flex items-center justify-center text-xs font-black text-white shrink-0 shadow-md shadow-[#06B6D4]/20">
                {user.prenom?.[0]}
                {user.nom?.[0]}
              </div>
              <div className="min-w-0">
                <p className="text-xs font-bold text-white truncate">
                  {user.prenom} {user.nom}
                </p>
                <p className="text-[10px] text-[#22D3EE] font-semibold truncate">
                  {user.nomGroupe || 'Académie QuestLearn'}
                </p>
              </div>
            </div>
            <div className="flex items-center gap-1 px-2 py-1 rounded-lg bg-[#F59E0B]/15 border border-[#F59E0B]/30 text-[#FBBF24] text-[11px] font-extrabold shrink-0">
              <Star className="w-3 h-3 fill-[#FBBF24]" />
              <span>{user.soldeEtoiles ?? 5}</span>
            </div>
          </div>
        </div>
      )}

      {/* 3. Navigation principale */}
      <nav className="flex-1 overflow-y-auto px-3 py-3 space-y-1" aria-label="Navigation étudiant">
        <p className="px-3 pb-1 text-[10px] font-bold uppercase tracking-widest text-slate-500">
          Navigation
        </p>

        {STUDENT_NAV_ITEMS.map((item) => {
          const Icon = item.icon
          return (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.end}
              onClick={onCloseMobile}
              className={({ isActive }) =>
                cn(
                  'group flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 border',
                  isActive
                    ? 'bg-gradient-to-r from-[#06B6D4]/20 via-[#6366F1]/15 to-transparent text-white border-[#22D3EE]/35 shadow-sm shadow-[#06B6D4]/10'
                    : 'text-slate-300 border-transparent hover:text-white hover:bg-white/5'
                )
              }
            >
              {({ isActive }) => (
                <>
                  <div className="flex items-center gap-3 min-w-0">
                    <Icon
                      className={cn(
                        'w-4 h-4 shrink-0 transition-colors',
                        isActive ? 'text-[#22D3EE]' : 'text-slate-400 group-hover:text-[#22D3EE]'
                      )}
                    />
                    <span className="truncate">{item.label}</span>
                  </div>
                  {item.badge && (
                    <span className="text-[10px] font-extrabold px-1.5 py-0.5 rounded-md bg-[#8B5CF6]/20 text-[#C4B5FD] border border-[#8B5CF6]/35">
                      {item.badge}
                    </span>
                  )}
                </>
              )}
            </NavLink>
          )
        })}

        {/* Raccourci Escape Game 3D */}
        <div className="pt-4 mt-4 border-t border-white/10">
          <Link
            to="/student/game"
            onClick={onCloseMobile}
            className="flex items-center justify-between gap-2 px-3.5 py-3 rounded-2xl bg-gradient-to-r from-[#F59E0B]/15 via-[#8B5CF6]/15 to-[#06B6D4]/15 border border-[#F59E0B]/35 hover:border-[#FBBF24]/70 text-white transition-all group"
          >
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-xl bg-[#F59E0B]/20 text-[#FBBF24] flex items-center justify-center shrink-0">
                <Sparkles className="w-4 h-4" />
              </div>
              <div className="min-w-0">
                <p className="text-xs font-extrabold text-white truncate">Escape Game 3D</p>
                <p className="text-[10px] text-slate-300 truncate">Explorer les salles</p>
              </div>
            </div>
          </Link>
        </div>
      </nav>

      {/* 4. Déconnexion */}
      <div className="p-3 border-t border-white/10 shrink-0">
        <button
          type="button"
          onClick={handleLogout}
          className="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-rose-400 hover:text-rose-300 hover:bg-rose-500/10 border border-transparent hover:border-rose-500/25 transition-all cursor-pointer"
        >
          <LogOut className="w-4 h-4 shrink-0" />
          <span>Déconnexion</span>
        </button>
      </div>
    </div>
  )

  return (
    <>
      {/* Sidebar fixe Desktop (lg+) */}
      <aside className="hidden lg:block w-68 shrink-0 sticky top-0 h-screen z-30">
        {sidebarContent}
      </aside>

      {/* Drawer Mobile / Tablette */}
      {isMobileOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex">
          <div
            className="fixed inset-0 bg-[#030614]/80 backdrop-blur-sm"
            onClick={onCloseMobile}
            aria-hidden="true"
          />
          <aside className="relative w-72 max-w-[84vw] h-full z-10 shadow-2xl">
            {sidebarContent}
          </aside>
        </div>
      )}
    </>
  )
}
