import { useState } from 'react'
import { Outlet, useLocation } from 'react-router-dom'
import { AdminSidebar } from './AdminSidebar'
import { AdminHeader } from './AdminHeader'
import { SearchModal } from './SearchModal'

export const AdminLayout = () => {
  const [isCollapsed, setIsCollapsed] = useState(false)
  const [isMobileOpen, setIsMobileOpen] = useState(false)
  const [isSearchOpen, setIsSearchOpen] = useState(false)
  const location = useLocation()

  // Generate dynamic breadcrumb based on current admin route
  const getBreadcrumbs = () => {
    const path = location.pathname
    const segments = path.split('/').filter(Boolean)
    if (segments.length <= 1) return [{ label: 'Console Admin' }, { label: 'Tableau de Bord' }]

    const section = segments[1]
    const map: Record<string, string> = {
      dashboard: 'Tableau de Bord',
      students: 'Gestion des Étudiants',
      groups: 'Gestion des Groupes',
      courses: 'Gestion des Cours',
      chapters: 'Gestion des Chapitres',
      resources: 'Ressources Pédagogiques',
      'ai-analysis': 'Analyses & Remédiation IA',
      agent: 'Agent IA',
      positioning: 'Tests de positionnement',
      notifications: 'Notifications',
      challenges: 'Défis & Missions',
      exams: 'Examens & Évaluations',
      statistics: 'Statistiques & Performance',
      settings: 'Paramètres Généraux',
    }

    return [{ label: 'Admin', to: '/admin/dashboard' }, { label: map[section] || section }]
  }

  return (
    <div className="min-h-screen flex bg-[#F8FAFC] dark:bg-[#0B0F19] text-[#0F172A] dark:text-[#F8FAFC]">
      <AdminSidebar
        isCollapsed={isCollapsed}
        onToggleCollapse={() => setIsCollapsed((prev) => !prev)}
        isMobileOpen={isMobileOpen}
        onCloseMobile={() => setIsMobileOpen(false)}
      />

      <div className="flex-1 flex flex-col min-w-0 overflow-hidden">
        <AdminHeader
          onToggleMobile={() => setIsMobileOpen(true)}
          onOpenSearch={() => setIsSearchOpen(true)}
          breadcrumbs={getBreadcrumbs()}
        />

        <main className="flex-1 p-4 sm:p-6 lg:p-8 overflow-y-auto">
          <Outlet />
        </main>
      </div>

      <SearchModal isOpen={isSearchOpen} onClose={() => setIsSearchOpen(false)} />
    </div>
  )
}
