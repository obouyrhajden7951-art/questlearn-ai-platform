import { useState } from 'react'
import { Outlet } from 'react-router-dom'
import { StudentSidebar } from './StudentSidebar'
import { StudentHeader } from './StudentHeader'
import { SearchModal } from './SearchModal'
import { ChatbotWidget } from '@/modules/student/ai/components/ChatbotWidget'

export const StudentLayout = () => {
  const [isSearchOpen, setIsSearchOpen] = useState(false)
  const [isMobileSidebarOpen, setIsMobileSidebarOpen] = useState(false)

  return (
    <div className="dark min-h-screen flex bg-[#060918] text-slate-100 selection:bg-[#22D3EE] selection:text-[#060918] relative overflow-x-hidden">
      {/* Décor d'ambiance discret cohérent avec la page d'accueil */}
      <div className="fixed inset-0 pointer-events-none z-0">
        <div className="absolute inset-0 ql-moroccan-lattice opacity-35" />
        <div className="absolute -top-32 left-1/4 w-[420px] h-[420px] rounded-full bg-[#6366F1]/12 blur-[130px]" />
        <div className="absolute bottom-0 right-1/5 w-[380px] h-[380px] rounded-full bg-[#06B6D4]/10 blur-[130px]" />
      </div>

      {/* Sidebar latérale responsive */}
      <StudentSidebar
        isMobileOpen={isMobileSidebarOpen}
        onCloseMobile={() => setIsMobileSidebarOpen(false)}
      />

      {/* Zone de contenu principale */}
      <div className="relative z-10 flex-1 flex flex-col min-w-0">
        <StudentHeader
          onOpenSearch={() => setIsSearchOpen(true)}
          onOpenMobileMenu={() => setIsMobileSidebarOpen(true)}
        />

        <main className="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
          <Outlet />
        </main>
      </div>

      <SearchModal isOpen={isSearchOpen} onClose={() => setIsSearchOpen(false)} />

      {/* Bouton flottant du chatbot RAG (masqué sur /student/ai-assistant) */}
      <ChatbotWidget />
    </div>
  )
}
