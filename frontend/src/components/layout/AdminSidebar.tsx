import { NavLink, Link } from 'react-router-dom'
import { cn } from '@/lib/utils'
import { BrandMark } from './BrandMark'
import {
  LayoutDashboard,
  Users,
  GraduationCap,
  BookOpen,
  Layers,
  FileText,
  Sparkles,
  Swords,
  Award,
  BarChart3,
  Settings,
  ChevronLeft,
  ChevronRight,
  Gamepad2,
  DoorOpen,
  X,
  Bot,
  MessageSquare,
  ClipboardList,
} from 'lucide-react'

export interface AdminSidebarProps {
  isCollapsed: boolean
  onToggleCollapse: () => void
  isMobileOpen: boolean
  onCloseMobile: () => void
}

const adminLinks = [
  { to: '/admin/dashboard', label: 'Tableau de bord', icon: LayoutDashboard },
  { to: '/admin/students', label: 'Utilisateurs', icon: Users },
  { to: '/admin/groups', label: 'Groupes', icon: GraduationCap },
  { to: '/admin/courses', label: 'Cours', icon: BookOpen },
  { to: '/admin/chapters', label: 'Chapitres', icon: Layers },
  { to: '/admin/resources', label: 'Ressources', icon: FileText },
  { to: '/admin/rooms', label: 'Salles', icon: DoorOpen },
  { to: '/admin/challenges', label: 'Défis & QCM', icon: Swords },
  { to: '/admin/exams', label: 'Examens', icon: Award },
  { to: '/admin/simulation-studio', label: 'Simulations', icon: Gamepad2, badge: 'IA' },
  { to: '/admin/ai-analysis', label: 'Analyses IA', icon: Sparkles, badge: 'IA' },
  { to: '/admin/agent', label: 'Agent IA', icon: Bot, badge: 'IA' },
  { to: '/admin/statistics', label: 'Statistiques', icon: BarChart3 },
  { to: '/admin/settings', label: 'Paramètres', icon: Settings },
]

export const AdminSidebar = ({
  isCollapsed,
  onToggleCollapse,
  isMobileOpen,
  onCloseMobile,
}: AdminSidebarProps) => {
  const sidebarContent = (collapsed: boolean) => (
    <div className="ql-dark-zone flex flex-col h-full bg-[image:var(--ql-sidebar-bg)] text-slate-100">
      {/* Logo */}
      <div className={cn('h-[88px] flex items-center justify-between shrink-0', collapsed ? 'px-3 justify-center' : 'px-5')}>
        <Link to="/admin/dashboard" onClick={onCloseMobile} className="flex items-center gap-3 overflow-hidden">
          <BrandMark />
          {!collapsed && (
            <div className="flex flex-col leading-tight">
              <span className="font-black text-lg text-white tracking-tight">
                QuestLearn <span className="font-semibold text-[#7FB0FF]">AI</span>
              </span>
              <span className="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Console admin</span>
            </div>
          )}
        </Link>

        <button
          onClick={onCloseMobile}
          className="md:hidden p-1.5 rounded-lg text-slate-400 hover:text-white"
          aria-label="Fermer le menu"
        >
          <X className="w-5 h-5" />
        </button>
      </div>

      {/* Navigation */}
      <nav className="flex-1 px-3 py-2 space-y-1.5 overflow-y-auto" aria-label="Navigation administrateur">
        {adminLinks.map((link) => {
          const Icon = link.icon
          return (
            <NavLink
              key={link.to}
              to={link.to}
              onClick={onCloseMobile}
              title={collapsed ? link.label : undefined}
              className={({ isActive }) =>
                cn(
                  'flex items-center gap-3 py-3 rounded-2xl text-sm font-semibold transition-all duration-150 group cursor-pointer',
                  collapsed ? 'justify-center px-0' : 'px-4',
                  isActive
                    ? 'bg-gradient-to-r from-[#1D6CFF] to-[#2F8BFF] text-white shadow-[0_10px_26px_-8px_rgba(47,107,255,0.8)]'
                    : 'text-slate-300 hover:text-white hover:bg-white/[0.07]'
                )
              }
            >
              {({ isActive }) => (
                <>
                  <Icon
                    className={cn(
                      'w-[18px] h-[18px] shrink-0 transition-transform group-hover:scale-110',
                      isActive ? 'text-white' : 'text-[#9CC0FF]'
                    )}
                  />
                  {!collapsed && <span className="truncate flex-1">{link.label}</span>}
                  {!collapsed && link.badge && (
                    <span
                      className={cn(
                        'px-1.5 py-0.5 rounded-full text-[9px] font-black',
                        isActive ? 'bg-white/25 text-white' : 'bg-[#22D3EE]/15 text-[#22D3EE]'
                      )}
                    >
                      {link.badge}
                    </span>
                  )}
                </>
              )}
            </NavLink>
          )
        })}
      </nav>

      {/* Réduire la barre (desktop) */}
      <div className="hidden md:flex p-3 border-t border-white/10">
        <button
          type="button"
          onClick={onToggleCollapse}
          className="w-full flex items-center justify-center gap-2 p-2 rounded-xl text-xs font-semibold text-slate-300 hover:text-white hover:bg-white/10 transition-colors cursor-pointer"
        >
          {collapsed ? <ChevronRight className="w-4 h-4" /> : <ChevronLeft className="w-4 h-4" />}
          {!collapsed && <span>Réduire la barre</span>}
        </button>
      </div>
    </div>
  )

  return (
    <>
      {/* Desktop */}
      <aside
        className={cn(
          'hidden md:block shrink-0 border-r border-[var(--ql-sidebar-border)] transition-all duration-200 z-30 sticky top-0 h-screen',
          isCollapsed ? 'w-20' : 'w-64'
        )}
      >
        {sidebarContent(isCollapsed)}
      </aside>

      {/* Mobile */}
      {isMobileOpen && (
        <div className="fixed inset-0 z-50 flex md:hidden bg-black/60 backdrop-blur-sm">
          <div className="w-72 h-full shadow-2xl">{sidebarContent(false)}</div>
          <div className="flex-1" onClick={onCloseMobile} />
        </div>
      )}
    </>
  )
}
