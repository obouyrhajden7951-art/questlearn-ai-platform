import { useState, useEffect } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { Search, X, BookOpen, Users, Swords, Map, ArrowRight, Bot, Trophy, LayoutDashboard } from 'lucide-react'

export interface SearchModalProps {
  isOpen: boolean
  onClose: () => void
}

export const SearchModal = ({ isOpen, onClose }: SearchModalProps) => {
  const [query, setQuery] = useState('')
  const navigate = useNavigate()
  const { user } = useAuthStore()

  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault()
        onClose()
      }
      if (e.key === 'Escape') {
        onClose()
      }
    }
    if (isOpen) {
      window.addEventListener('keydown', handleKeyDown)
    }
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [isOpen, onClose])

  if (!isOpen) return null

  const studentItems = [
    { title: 'Tableau de bord', category: 'Accueil', to: '/student/dashboard', icon: LayoutDashboard },
    { title: 'Mon Parcours RPG', category: 'Parcours', to: '/student/learning-path', icon: Map },
    { title: 'Mes Cours & Leçons', category: 'Apprentissage', to: '/student/courses', icon: BookOpen },
    { title: 'Mes Missions & Défis', category: 'Quêtes', to: '/student/missions', icon: Swords },
    { title: 'Assistant Pédagogique IA', category: 'Tuteur RAG', to: '/student/ai-assistant', icon: Bot },
    { title: 'Mes Récompenses & Badges', category: 'Gamification', to: '/student/rewards', icon: Trophy },
    { title: 'Escape Game 3D — Salles', category: 'Jeu', to: '/student/game', icon: Map },
  ]

  const adminItems = [
    { title: 'Gestion des Étudiants', category: 'Admin', to: '/admin/students', icon: Users },
    { title: 'Gestion des Cours', category: 'Admin', to: '/admin/courses', icon: BookOpen },
    { title: 'Défis & Missions', category: 'Pédagogie', to: '/admin/challenges', icon: Swords },
  ]

  const searchItems = user?.role === 'ADMIN' ? adminItems : studentItems

  const filtered = query.trim()
    ? searchItems.filter((i) => i.title.toLowerCase().includes(query.toLowerCase()) || i.category.toLowerCase().includes(query.toLowerCase()))
    : searchItems

  const handleSelect = (to: string) => {
    navigate(to)
    onClose()
  }

  return (
    <div className="fixed inset-0 z-50 flex items-start justify-center pt-20 p-4 bg-black/60 backdrop-blur-sm animate-in fade-in duration-150">
      <div className="w-full max-w-xl bg-white dark:bg-[#0C1739] border border-[#E2E8F0] dark:border-[#1B2B5E] rounded-2xl shadow-2xl overflow-hidden animate-in zoom-in-95 duration-150">
        <div className="flex items-center px-4 py-3.5 border-b border-[#E2E8F0] dark:border-[#1B2B5E]">
          <Search className="w-5 h-5 text-gray-400 mr-3" />
          <input
            type="text"
            autoFocus
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Rechercher des cours, étudiants, défis, parcours..."
            className="w-full bg-transparent text-sm text-[#0F172A] dark:text-white placeholder-gray-400 outline-none"
          />
          <button
            onClick={onClose}
            className="p-1 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <div className="p-2 max-h-80 overflow-y-auto">
          {filtered.length === 0 ? (
            <p className="p-6 text-center text-xs text-gray-400">Aucun résultat trouvé pour "{query}"</p>
          ) : (
            <div className="space-y-1">
              {filtered.map((item, idx) => {
                const Icon = item.icon
                return (
                  <button
                    key={idx}
                    onClick={() => handleSelect(item.to)}
                    className="w-full flex items-center justify-between p-3 rounded-xl hover:bg-gray-100 dark:hover:bg-[#1B2B5E] text-left transition-colors cursor-pointer group"
                  >
                    <div className="flex items-center gap-3">
                      <div className="p-2 rounded-lg bg-gray-100 dark:bg-[#050B24] text-[#2F6BFF] group-hover:scale-105 transition-transform">
                        <Icon className="w-4 h-4" />
                      </div>
                      <div>
                        <p className="text-sm font-semibold text-[#0F172A] dark:text-[#F8FAFC]">{item.title}</p>
                        <p className="text-[11px] text-gray-500">{item.category}</p>
                      </div>
                    </div>
                    <ArrowRight className="w-4 h-4 text-gray-400 group-hover:text-[#2F6BFF] group-hover:translate-x-0.5 transition-all" />
                  </button>
                )
              })}
            </div>
          )}
        </div>

        <div className="px-4 py-2.5 bg-gray-50 dark:bg-[#050B24] border-t border-[#E2E8F0] dark:border-[#1B2B5E] flex items-center justify-between text-[11px] text-gray-500">
          <span>Appuyez sur <kbd className="px-1.5 py-0.5 rounded bg-gray-200 dark:bg-gray-800 font-mono text-[10px]">Entrée</kbd> pour sélectionner</span>
          <span><kbd className="px-1.5 py-0.5 rounded bg-gray-200 dark:bg-gray-800 font-mono text-[10px]">Échap</kbd> pour fermer</span>
        </div>
      </div>
    </div>
  )
}
