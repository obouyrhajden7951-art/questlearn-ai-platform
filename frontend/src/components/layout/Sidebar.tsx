import { NavLink } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { cn } from '@/lib/utils'
import {
  LayoutDashboard,
  Users,
  GraduationCap,
  BookOpen,
  Map,
  Swords,
  Award,
  Settings,
  HelpCircle,
} from 'lucide-react'

export const Sidebar = () => {
  const { user } = useAuthStore()

  if (!user) return null

  const adminLinks = [
    { to: '/admin', label: 'Tableau de bord', icon: LayoutDashboard },
    { to: '/admin/etudiants', label: 'Étudiants & Groupes', icon: Users },
    { to: '/admin/cours', label: 'Gestion des Cours', icon: BookOpen },
    { to: '/admin/parcours', label: 'Parcours & Salles 3D', icon: Map },
    { to: '/admin/defis', label: 'Défis & Quiz', icon: Swords },
    { to: '/admin/notifications', label: 'Alertes Pédagogiques', icon: Award },
    { to: '/admin/parametres', label: 'Paramètres', icon: Settings },
  ]

  const studentLinks = [
    { to: '/etudiant', label: 'Mon Espace', icon: LayoutDashboard },
    { to: '/etudiant/escape-game', label: 'Escape Game & Salles', icon: Map },
    { to: '/etudiant/cours', label: 'Mes Cours', icon: BookOpen },
    { to: '/etudiant/defis', label: 'Mes Défis & Missions', icon: Swords },
    { to: '/etudiant/progression', label: 'Ma Progression & Étoiles', icon: Award },
    { to: '/etudiant/aide', label: 'Compagnon IA & Aide', icon: HelpCircle },
  ]

  const links = user.role === 'ADMIN' ? adminLinks : studentLinks

  return (
    <aside className="w-64 shrink-0 hidden md:block border-r border-gray-800 bg-gray-950/40 min-h-[calc(100vh-4rem)] p-4">
      <div className="mb-4 px-3">
        <p className="text-[11px] font-bold uppercase tracking-wider text-gray-500">
          {user.role === 'ADMIN' ? 'Espace Administration' : 'Espace Étudiant'}
        </p>
      </div>

      <nav className="space-y-1">
        {links.map((link) => {
          const Icon = link.icon
          return (
            <NavLink
              key={link.to}
              to={link.to}
              end={link.to === '/admin' || link.to === '/etudiant'}
              className={({ isActive }) =>
                cn(
                  'flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium transition-colors',
                  isActive
                    ? 'bg-indigo-600/15 text-indigo-400 border border-indigo-500/30'
                    : 'text-gray-400 hover:text-gray-100 hover:bg-gray-900/60'
                )
              }
            >
              <Icon className="w-4 h-4 shrink-0" />
              <span>{link.label}</span>
            </NavLink>
          )
        })}
      </nav>
    </aside>
  )
}
