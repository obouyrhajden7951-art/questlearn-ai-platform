import { useState } from 'react'
import { Outlet } from 'react-router-dom'
import { StudentSidebar } from './StudentSidebar'
import { StudentHeader } from './StudentHeader'
import { SearchModal } from './SearchModal'
import { StudentCommentsBar } from './StudentCommentsBar'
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

        {/* Fin de page étudiant : commentaires des utilisateurs + crédits des créateurs */}
        <footer className="w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-10 space-y-4">
          <StudentCommentsBar />
          <div className="text-center space-y-1 pt-2">
            <p className="text-[11px] font-bold uppercase tracking-widest text-[#22D3EE]">Créateurs de QuestLearn AI</p>
            <p className="text-xs text-slate-400">HAMZA ID EL BAZ · MALAKE LHADAOI · MARIYAM · Oumaima · FERDAOUSSE</p>
          </div>
        </footer>
      </div>

      <SearchModal isOpen={isSearchOpen} onClose={() => setIsSearchOpen(false)} />

      {/* Bouton flottant du chatbot RAG (masqué sur /student/ai-assistant) */}
      <ChatbotWidget />
    </div>
  )
}
