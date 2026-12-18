import { useState } from 'react'
import { Outlet } from 'react-router-dom'
import { StudentSidebar } from './StudentSidebar'
import { StudentHeader } from './StudentHeader'
import { SearchModal } from './SearchModal'
import { CampusBackground } from './CampusBackground'
import { ChatbotWidget } from '@/modules/student/ai/components/ChatbotWidget'

export const StudentLayout = () => {
  const [isSearchOpen, setIsSearchOpen] = useState(false)
  const [isMobileSidebarOpen, setIsMobileSidebarOpen] = useState(false)

  return (
    <div className="student-shell ql-app-bg min-h-screen flex text-[var(--color-text-primary)] selection:bg-[#2F6BFF] selection:text-white relative overflow-x-hidden transition-colors duration-300">
      {/* Image de campus (fond) */}
      <CampusBackground />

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
