import { useState } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { AdminSidebar } from './AdminSidebar'
import { AdminHeader } from './AdminHeader'
import { SearchModal } from './SearchModal'
import { CampusBackground } from './CampusBackground'
import { Breadcrumb } from '@/components/ui/Breadcrumb'

export const AdminLayout = () => {
  const [isSidebarOpen, setIsSidebarOpen] = useState(false)
  const [isSearchOpen, setIsSearchOpen] = useState(false)
  const location = useLocation()

  // Fil d'Ariane dynamique selon la route admin courante
  const getBreadcrumbs = () => {
    const segments = location.pathname.split('/').filter(Boolean)
    const map: Record<string, string> = {
      dashboard: 'Tableau de bord',
      students: 'Utilisateurs',
      groups: 'Groupes',
      courses: 'Cours',
      chapters: 'Chapitres',
      resources: 'Ressources pédagogiques',
      'ai-analysis': 'Analyses IA',
      agent: 'Agent IA',
      'simulation-studio': 'Simulations',
      challenges: 'Défis & QCM',
      rooms: 'Salles',
      exams: 'Examens',
      statistics: 'Statistiques',
      settings: 'Paramètres',
    }
    const section = segments[1] ?? 'dashboard'
    return [{ label: 'Admin', to: '/admin/dashboard' }, { label: map[section] || section }]
  }

  return (
    <div className="admin-shell ql-app-bg relative min-h-screen flex text-[var(--color-text-primary)] transition-colors duration-300">
      <AdminSidebar isOpen={isSidebarOpen} onClose={() => setIsSidebarOpen(false)} />

      <div className="relative flex-1 flex flex-col min-w-0 overflow-hidden">
        {/* Image de campus en filigrane derrière l'en-tête de page */}
        <CampusBackground soft />

        <AdminHeader
          onToggleMenu={() => setIsSidebarOpen((open) => !open)}
          isMenuOpen={isSidebarOpen}
          onOpenSearch={() => setIsSearchOpen(true)}
        />

        <main className="relative z-10 flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto">
          <div className="mb-4">
            <Breadcrumb items={getBreadcrumbs()} showHome />
          </div>
          <Outlet />
        </main>
      </div>

      <SearchModal isOpen={isSearchOpen} onClose={() => setIsSearchOpen(false)} />
    </div>
  )
}
