import React from 'react'
import { NavLink, Link, useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { useStudentLevelStore } from '@/stores/useStudentLevelStore'
import { cn } from '@/lib/utils'
import { BrandMark } from './BrandMark'
import {
  LayoutDashboard,
  Compass,
  BookOpen,
  Swords,
  Bot,
  Trophy,
  Award,
  User,
  Users,
  LogOut,
  X,
  Star,
  Sparkles,
  BarChart3,
} from 'lucide-react'

export interface StudentSidebarProps {
  isMobileOpen: boolean
  onCloseMobile: () => void
}

const STUDENT_NAV_ITEMS = [
  { to: '/student/dashboard', label: 'Accueil', icon: LayoutDashboard, end: true },
  { to: '/student/courses', label: 'Mes cours', icon: BookOpen },
  { to: '/student/learning-path', label: 'Mon parcours', icon: Compass },
  { to: '/student/missions', label: 'Défis & QCM', icon: Swords },
  { to: '/student/ai-assistant', label: 'Compagnon IA', icon: Bot, badge: 'RAG' },
  { to: '/student/results', label: 'Ma progression', icon: BarChart3 },
  { to: '/student/rewards', label: 'Mes récompenses', icon: Trophy },
  { to: '/student/profile', label: 'Mon profil', icon: User },
]

export const StudentSidebar: React.FC<StudentSidebarProps> = ({
  isMobileOpen,
  onCloseMobile,
}) => {
  const { user, logout } = useAuthStore()
  const level = useStudentLevelStore((s) => s.level)
  const navigate = useNavigate()

  const handleLogout = () => {
    onCloseMobile()
    useStudentLevelStore.getState().reset()
    logout()
    navigate('/login', { replace: true })
  }

  // La sidebar reste bleu nuit dans les deux thèmes (comme la maquette)
  const sidebarContent = (
    <div className="ql-dark-zone flex flex-col h-full bg-[image:var(--ql-sidebar-bg)] border-r border-[var(--ql-sidebar-border)] text-slate-100 select-none">
      {/* 1. Logo QuestLearn AI */}
      <div className="h-20 px-5 flex items-center justify-between shrink-0">
        <Link
          to="/student/dashboard"
          onClick={onCloseMobile}
          className="flex items-center gap-3 group"
        >
          <BrandMark />
          <div className="flex flex-col leading-tight">
            <span className="font-black text-lg text-white tracking-tight">
              QuestLearn <span className="font-semibold text-[#7FB0FF]">AI</span>
            </span>
            <span className="text-[10px] font-semibold text-slate-400 tracking-wide">Espace Apprenant</span>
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
        <div className="px-4 pb-2 shrink-0">
          <div className="p-3 rounded-2xl bg-white/[0.06] border border-white/10 flex items-center justify-between gap-2.5">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#2F6BFF] to-[#8B5CF6] flex items-center justify-center text-xs font-black text-white shrink-0 shadow-md shadow-[#2F6BFF]/25">
                {user.prenom?.[0]}
                {user.nom?.[0]}
              </div>
              <div className="min-w-0">
                <p className="text-xs font-bold text-white truncate">
                  {user.prenom} {user.nom}
                </p>
                <p className="text-[10px] text-[#7FB0FF] font-semibold truncate">
                  {level ? `Niveau ${level.level} · ${level.title}` : user.nomGroupe || 'Académie QuestLearn'}
                </p>
              </div>
            </div>
            <div className="flex items-center gap-1 px-2 py-1 rounded-lg bg-[#F5B83D]/15 border border-[#F5B83D]/30 text-[#FBBF24] text-[11px] font-extrabold shrink-0">
              <Star className="w-3 h-3 fill-[#FBBF24]" />
              <span>{user.soldeEtoiles ?? 5}</span>
            </div>
          </div>
        </div>
      )}

      {/* 3. Navigation principale */}
      <nav className="flex-1 overflow-y-auto px-3 py-3 space-y-1.5" aria-label="Navigation étudiant">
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
                  'group flex items-center justify-between gap-3 px-3.5 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 border',
                  isActive
                    ? 'bg-gradient-to-r from-[#F5B83D]/18 to-[#2F6BFF]/10 text-white border-[#F5B83D]/55 shadow-[0_0_0_1px_rgba(245,184,61,0.15),0_8px_24px_-10px_rgba(245,184,61,0.35)]'
                    : 'text-slate-300 border-transparent hover:text-white hover:bg-white/[0.06]'
                )
              }
            >
              {({ isActive }) => (
                <>
                  <div className="flex items-center gap-3 min-w-0">
                    <Icon
                      className={cn(
                        'w-[18px] h-[18px] shrink-0 transition-colors',
                        isActive ? 'text-[#F5B83D]' : 'text-[#7FB0FF] group-hover:text-white'
                      )}
                    />
                    <span className="truncate">{item.label}</span>
                  </div>
                  {item.badge && (
                    <span className="text-[10px] font-extrabold px-1.5 py-0.5 rounded-md bg-[#8B5CF6]/25 text-[#C4B5FD] border border-[#8B5CF6]/40">
                      {item.badge}
                    </span>
                  )}
                </>
              )}
            </NavLink>
          )
        })}

        {/* Raccourci Escape Game 3D */}
        <div className="pt-3 mt-3 border-t border-white/10">
          <Link
            to="/student/game"
            onClick={onCloseMobile}
            className="flex items-center justify-between gap-2 px-3.5 py-3 rounded-2xl bg-gradient-to-r from-[#F5B83D]/15 via-[#8B5CF6]/15 to-[#2F6BFF]/15 border border-[#F5B83D]/35 hover:border-[#FBBF24]/70 text-white transition-all"
          >
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-8 h-8 rounded-xl bg-[#F5B83D]/20 text-[#FBBF24] flex items-center justify-center shrink-0">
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

      {/* 4. Slogan + déconnexion */}
      <div className="p-3 shrink-0 space-y-2">
        <div className="rounded-2xl border border-[#F5B83D]/30 bg-gradient-to-br from-white/[0.07] to-[#2F6BFF]/10 px-4 py-3 text-center">
          <Award className="w-5 h-5 text-[#F5B83D] mx-auto mb-1" />
          <p className="text-[13px] italic font-semibold text-slate-100 leading-snug">
            Apprendre aujourd'hui,
            <br />
            <span className="text-[#F5B83D]">Réussir demain</span>
          </p>
        </div>
        <button
          type="button"
          onClick={handleLogout}
          className="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-rose-300 hover:text-rose-200 hover:bg-rose-500/10 border border-transparent hover:border-rose-500/25 transition-all cursor-pointer"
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
      <aside className="hidden lg:block w-72 shrink-0 sticky top-0 h-screen z-30">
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
