import { useState } from 'react'
import type { CSSProperties } from 'react'
import { Outlet } from 'react-router-dom'
import { StudentSidebar } from './StudentSidebar'
import { StudentHeader } from './StudentHeader'
import { SearchModal } from './SearchModal'
import { StudentCommentsBar } from './StudentCommentsBar'
import { CampusBackground } from './CampusBackground'
import { ChatbotWidget } from '@/modules/student/ai/components/ChatbotWidget'
import studentBgUrl from '@/assets/theme/dashboard-bg.jpg'

export const StudentLayout = () => {
  const [isSearchOpen, setIsSearchOpen] = useState(false)
  const [isSidebarOpen, setIsSidebarOpen] = useState(false)

  return (
    <div className="student-shell min-h-screen flex text-[var(--color-text-primary)] selection:bg-[#2F6BFF] selection:text-white relative overflow-x-hidden transition-colors duration-300">
      {/* Image de fond de l'espace étudiant */}
      <div
        aria-hidden="true"
        className="ql-student-bg"
        style={{ '--ql-student-bg-url': `url(${studentBgUrl})` } as CSSProperties}
      />

      {/* Menu latéral masqué par défaut (ouvert via le bouton du header) */}
      <StudentSidebar isOpen={isSidebarOpen} onClose={() => setIsSidebarOpen(false)} />

      {/* Zone de contenu principale */}
      <div className="relative z-10 flex-1 flex flex-col min-w-0">
        <StudentHeader
          onOpenSearch={() => setIsSearchOpen(true)}
          onToggleMenu={() => setIsSidebarOpen((open) => !open)}
          isMenuOpen={isSidebarOpen}
        />

        <main className="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-8 sm:pb-10">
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