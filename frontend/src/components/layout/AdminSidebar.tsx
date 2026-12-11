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
  ChevronLeft,
  ChevronRight,
  Gamepad2,
  X,
  Bot,
  ClipboardList,
  Bell,
} from 'lucide-react'

export interface AdminSidebarProps {
  isCollapsed: boolean
  onToggleCollapse: () => void
  isMobileOpen: boolean
  onCloseMobile: () => void
}

export const AdminSidebar = ({
  isCollapsed,
  onToggleCollapse,
  isMobileOpen,
  onCloseMobile,
}: AdminSidebarProps) => {
  const adminLinks = [
    { to: '/admin/dashboard', label: 'Dashboard', icon: LayoutDashboard },
    { to: '/admin/students', label: 'Étudiants', icon: Users },
    { to: '/admin/groups', label: 'Groupes', icon: GraduationCap },
    { to: '/admin/courses', label: 'Cours', icon: BookOpen },
    { to: '/admin/chapters', label: 'Chapitres', icon: Layers },
    { to: '/admin/resources', label: 'Ressources', icon: FileText },
    { to: '/admin/ai-analysis', label: 'Analyses IA', icon: Sparkles, badge: 'IA' },
    { to: '/admin/agent', label: 'Agent IA', icon: Bot, badge: 'IA' },
    { to: '/admin/positioning', label: 'Tests de positionnement', icon: ClipboardList },
    { to: '/admin/notifications', label: 'Notifications', icon: Bell },
    { to: '/admin/challenges', label: 'Défis', icon: Swords },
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
          onClick={onCloseMobile}
          className="md:hidden p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-white"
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

      {/* Collapse button at bottom for desktop */}
      <div className="hidden md:flex p-3 border-t border-[#E2E8F0] dark:border-[#1F2937]">
        <button
          type="button"
          onClick={onToggleCollapse}
          className="w-full flex items-center justify-center gap-2 p-2 rounded-xl text-xs font-semibold text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-[#1F2937] transition-colors cursor-pointer"
        >
          {isCollapsed ? <ChevronRight className="w-4 h-4" /> : <ChevronLeft className="w-4 h-4" />}
          {!isCollapsed && <span>Réduire la barre</span>}
        </button>
      </div>
    </div>
  )

  return (
    <>
      {/* Desktop Sidebar */}
      <aside
        className={cn(
          'hidden md:block shrink-0 bg-white dark:bg-[#111827] border-r border-[#E2E8F0] dark:border-[#1F2937] transition-all duration-200 z-30',
          isCollapsed ? 'w-20' : 'w-64'
        )}
      >
        {sidebarContent}
      </aside>

      {/* Mobile Sidebar Overlay */}
      {isMobileOpen && (
        <div className="fixed inset-0 z-50 flex md:hidden bg-black/60 backdrop-blur-sm animate-in fade-in duration-150">
          <div className="w-72 bg-white dark:bg-[#111827] h-full shadow-2xl">
            {sidebarContent}
          </div>
          <div className="flex-1" onClick={onCloseMobile} />
        </div>
      )}
    </>
  )
}
