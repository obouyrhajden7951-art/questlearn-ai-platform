import { useState, useRef, useEffect } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { Avatar } from '@/components/ui/Avatar'
import { Badge } from '@/components/ui/Badge'
import { LogOut, User, Settings, Shield, GraduationCap, ChevronDown } from 'lucide-react'

export const UserProfileDropdown = () => {
  const [isOpen, setIsOpen] = useState(false)
  const { user, logout } = useAuthStore()
  const navigate = useNavigate()
  const menuRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    const handleClickOutside = (event: MouseEvent) => {
      if (menuRef.current && !menuRef.current.contains(event.target as Node)) {
        setIsOpen(false)
      }
    }
    if (isOpen) document.addEventListener('mousedown', handleClickOutside)
    return () => document.removeEventListener('mousedown', handleClickOutside)
  }, [isOpen])

  if (!user) return null

  const handleLogout = () => {
    logout()
    navigate('/login')
  }

  const profileLink = user.role === 'ADMIN' ? '/admin/settings' : '/student/profile'

  return (
    <div ref={menuRef} className="relative inline-block">
      <button
        type="button"
        onClick={() => setIsOpen((prev) => !prev)}
        className="flex items-center gap-2 p-1.5 rounded-xl hover:bg-gray-100 dark:hover:bg-[#1F2937] transition-colors cursor-pointer select-none"
      >
        <Avatar name={`${user.prenom} ${user.nom}`} size="sm" status="online" />
        <div className="hidden sm:flex flex-col text-left">
          <span className="text-xs font-bold text-[#0F172A] dark:text-[#F8FAFC] leading-none">
            {user.prenom} {user.nom}
          </span>
          <span className="text-[10px] text-gray-500 capitalize">{user.role.toLowerCase()}</span>
        </div>
        <ChevronDown className="w-3.5 h-3.5 text-gray-400 hidden sm:block" />
      </button>

      {isOpen && (
        <div className="absolute right-0 mt-2 w-56 bg-white dark:bg-[#111827] border border-[#E2E8F0] dark:border-[#1F2937] rounded-2xl shadow-2xl p-1.5 z-50 animate-in fade-in zoom-in-95 duration-150">
          <div className="px-3 py-2.5 border-b border-[#E2E8F0] dark:border-[#1F2937]">
            <p className="text-xs font-bold text-[#0F172A] dark:text-[#F8FAFC]">
              {user.prenom} {user.nom}
            </p>
            <p className="text-[11px] text-gray-500 truncate">{user.email}</p>
            <div className="mt-1.5">
              <Badge variant={user.role === 'ADMIN' ? 'danger' : 'primary'} size="sm">
                {user.role === 'ADMIN' ? (
                  <><Shield className="w-3 h-3 mr-1" /> Superviseur</>
                ) : (
                  <><GraduationCap className="w-3 h-3 mr-1" /> Apprenant</>
                )}
              </Badge>
            </div>
          </div>

          <div className="py-1">
            <Link
              to={profileLink}
              onClick={() => setIsOpen(false)}
              className="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-[#1F2937] rounded-xl transition-colors"
            >
              <User className="w-4 h-4 text-gray-400" />
              <span>Mon Profil</span>
            </Link>

            {user.role === 'ADMIN' && (
              <Link
                to="/admin/settings"
                onClick={() => setIsOpen(false)}
                className="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-[#1F2937] rounded-xl transition-colors"
              >
                <Settings className="w-4 h-4 text-gray-400" />
                <span>Paramètres Plateforme</span>
              </Link>
            )}
          </div>

          <div className="pt-1 border-t border-[#E2E8F0] dark:border-[#1F2937]">
            <button
              onClick={handleLogout}
              className="w-full flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-[#EF4444] hover:bg-[#EF4444]/10 rounded-xl transition-colors cursor-pointer"
            >
              <LogOut className="w-4 h-4" />
              <span>Déconnexion</span>
            </button>
          </div>
        </div>
      )}
    </div>
  )
}
