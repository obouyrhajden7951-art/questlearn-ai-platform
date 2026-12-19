import { useEffect } from 'react'
import { NavLink } from 'react-router-dom'
import { cn } from '@/lib/utils'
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
  Gamepad2,
  DoorOpen,
  X,
  Bot,
} from 'lucide-react'

export interface AdminSidebarProps {
  /** Le menu est masqué par défaut et s'ouvre via le bouton du header */
  isOpen: boolean
  onClose: () => void
}

export const AdminSidebar = ({ isOpen, onClose }: AdminSidebarProps) => {
  const isCollapsed = false
  const onCloseMobile = onClose
  const adminLinks = [
    { to: '/admin/dashboard', label: 'Dashboard', icon: LayoutDashboard },
    { to: '/admin/students', label: 'Étudiants', icon: Users },
    { to: '/admin/groups', label: 'Groupes', icon: GraduationCap },
    { to: '/admin/courses', label: 'Cours', icon: BookOpen },
    { to: '/admin/chapters', label: 'Chapitres', icon: Layers },
    { to: '/admin/resources', label: 'Ressources', icon: FileText },
    { to: '/admin/ai-analysis', label: 'Analyses IA', icon: Sparkles, badge: 'IA' },
    { to: '/admin/agent', label: 'Agent IA', icon: Bot, badge: 'IA' },
    { to: '/admin/game-studio', label: 'Game Studio', icon: Swords, badge: 'IA' },
    { to: '/admin/challenges', label: 'Défis', icon: Swords },
    { to: '/admin/rooms', label: 'Salles', icon: DoorOpen },
    { to: '/admin/exams', label: 'Examens', icon: Award },
    { to: '/admin/statistics', label: 'Statistiques', icon: BarChart3 },
    { to: '/admin/settings', label: 'Paramètres', icon: Settings },
  ]

  const sidebarContent = (
    <div className="flex flex-col h-full">
      {/* Brand area */}
      <div className="h-16 flex items-center px-4 justify-between border-b border-[#E2E8F0] dark:border-[#1F2937]">
        <div className="flex items-center gap-3 overflow-hidden">
          <div className="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#6366F1] to-[#8B5CF6] flex items-center justify-center text-white shrink-0 shadow-md shadow-[#6366F1]/20">
            <Gamepad2 className="w-5 h-5" />
          </div>
          {!isCollapsed && (
            <div className="flex flex-col">
              <span className="font-extrabold text-sm text-[#0F172A] dark:text-white tracking-tight">
                Quest<span className="text-[#6366F1]">Learn</span>
              </span>
              <span className="text-[10px] font-bold text-gray-500 uppercase tracking-widest">
                ADMIN CONSOLE
              </span>
            </div>
          )}
        </div>

        {/* Mobile close button */}
        <button
          type="button"
          onClick={onCloseMobile}
          className="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-white cursor-pointer"
          aria-label="Fermer le menu"
        >
          <X className="w-5 h-5" />
        </button>
      </div>

      {/* Navigation Links */}
      <nav className="flex-1 p-3 space-y-1 overflow-y-auto">
        {!isCollapsed && (
          <p className="px-3 pb-2 text-[10px] font-bold uppercase tracking-wider text-gray-400">
            Supervision & Pédagogie
          </p>
        )}
        {adminLinks.map((link) => {
          const Icon = link.icon
          return (
            <NavLink
              key={link.to}
              to={link.to}
              onClick={onCloseMobile}
              title={isCollapsed ? link.label : undefined}
              className={({ isActive }) =>
                cn(
                  'flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 group cursor-pointer',
                  isActive
                    ? 'bg-[#6366F1]/15 text-[#6366F1] dark:text-[#8B5CF6] font-bold shadow-xs'
                    : 'text-gray-600 hover:text-[#0F172A] hover:bg-gray-100 dark:text-gray-400 dark:hover:text-white dark:hover:bg-[#1F2937]',
                  isCollapsed ? 'justify-center px-0' : ''
                )
              }
            >
              <Icon className="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" />
              {!isCollapsed && <span className="truncate flex-1">{link.label}</span>}
              {!isCollapsed && link.badge && (
                <span className="px-1.5 py-0.2 rounded-full text-[9px] font-black bg-[#06B6D4]/15 text-[#06B6D4]">
                  {link.badge}
                </span>
              )}
            </NavLink>
          )
        })}
      </nav>

    </div>
  )

  useEffect(() => {
    if (!isOpen) return
    const onKey = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose()
    }
    window.addEventListener('keydown', onKey)
    const previousOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    return () => {
      window.removeEventListener('keydown', onKey)
      document.body.style.overflow = previousOverflow
    }
  }, [isOpen, onClose])

  return (
    <>
      {/* Voile sombre : cliquer dessus ferme le menu */}
      <div
        className={cn(
          'fixed inset-0 z-[60] bg-black/60 backdrop-blur-sm transition-opacity duration-300',
          isOpen ? 'opacity-100' : 'opacity-0 pointer-events-none'
        )}
        onClick={onClose}
        aria-hidden="true"
      />

      {/* Menu latéral : toute la hauteur, caché par défaut */}
      <aside
        id="admin-sidebar"
        aria-label="Menu latéral"
        aria-hidden={!isOpen}
        inert={!isOpen}
        className={cn(
          'fixed inset-y-0 left-0 z-[70] h-dvh w-72 max-w-[85vw] bg-white dark:bg-[#111827] border-r border-[#E2E8F0] dark:border-[#1F2937] shadow-2xl',
          'transition-transform duration-300 ease-out will-change-transform',
          isOpen ? 'translate-x-0' : '-translate-x-full'
        )}
      >
        {sidebarContent}
      </aside>
    </>
  )
}
