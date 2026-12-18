import { Link, useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { useThemeStore } from '@/stores/useThemeStore'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import {
  Gamepad2,
  LogOut,
  Sparkles,
  Shield,
  GraduationCap,
  Star,
  Database,
  Sun,
  Moon,
  Palette,
} from 'lucide-react'
import { isMockEnabled } from '@/services/api'

export const Navbar = () => {
  const { user, isAuthenticated, logout } = useAuthStore()
  const { theme, toggleTheme } = useThemeStore()
  const navigate = useNavigate()

  const handleLogout = () => {
    logout()
    navigate('/login')
  }

  return (
    <header className="sticky top-0 z-40 w-full border-b border-[#E2E6F0] dark:border-[#1F3068] bg-white/80 dark:bg-[#050B24]/80 backdrop-blur-xl transition-colors">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        {/* Brand */}
        <Link to="/" className="flex items-center gap-3 group">
          <div className="w-10 h-10 rounded-xl bg-gradient-to-tr from-[#2F6BFF] via-[#8B5CF6] to-[#22D3EE] flex items-center justify-center text-white shadow-md shadow-[#2F6BFF]/30 group-hover:scale-105 transition-transform">
            <Gamepad2 className="w-6 h-6" />
          </div>
          <div>
            <div className="flex items-center gap-2">
              <span className="font-extrabold text-lg text-[#20243A] dark:text-white tracking-tight">
                Quest<span className="text-[#2F6BFF] dark:text-[#8B5CF6]">Learn</span>
              </span>
              <span className="text-[10px] font-black tracking-widest text-[#2F6BFF] bg-[#2F6BFF]/10 border border-[#2F6BFF]/30 px-1.5 py-0.5 rounded">
                AI
              </span>
            </div>
          </div>
        </Link>

        {/* Center Navigation Links */}
        <div className="hidden md:flex items-center gap-3">
          <Link to="/design-system">
            <Button variant="ghost" size="sm" leftIcon={<Palette className="w-3.5 h-3.5 text-[#2F6BFF]" />}>
              Design System
            </Button>
          </Link>

          {isMockEnabled() && (
            <Badge variant="accent" size="sm" className="normal-case">
              <Database className="w-3 h-3 mr-1" /> Mock Engine Actif
            </Badge>
          )}
        </div>

        {/* User Actions & Theme Toggle */}
        <div className="flex items-center gap-2 sm:gap-3">
          {/* Theme switcher button */}
          <button
            type="button"
            onClick={toggleTheme}
            className="p-2 rounded-xl text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-white/5 transition-colors cursor-pointer"
            aria-label="Basculer le thème"
            title={`Basculer en mode ${theme === 'dark' ? 'clair' : 'sombre'}`}
          >
            {theme === 'dark' ? <Sun className="w-4 h-4 text-[#F59E0B]" /> : <Moon className="w-4 h-4 text-[#2F6BFF]" />}
          </button>

          {isAuthenticated && user ? (
            <div className="flex items-center gap-3">
              {/* Stars for student */}
              {user.role === 'ETUDIANT' && (
                <div className="flex items-center gap-1.5 px-3 py-1 bg-[#F59E0B]/10 border border-[#F59E0B]/30 rounded-full text-[#F59E0B] font-bold text-xs">
                  <Star className="w-3.5 h-3.5 fill-[#F59E0B] animate-pulse" />
                  <span>{user.soldeEtoiles ?? 5}</span>
                </div>
              )}

              {/* Role badge */}
              <div className="hidden sm:flex items-center gap-2">
                <span className="text-xs text-gray-500 dark:text-gray-400">
                  {user.prenom}
                </span>
                <Badge variant={user.role === 'ADMIN' ? 'danger' : 'primary'} size="sm">
                  {user.role === 'ADMIN' ? (
                    <><Shield className="w-3 h-3 mr-1" /> Admin</>
                  ) : (
                    <><GraduationCap className="w-3 h-3 mr-1" /> Étudiant</>
                  )}
                </Badge>
              </div>

              {/* Logout button */}
              <Button
                variant="ghost"
                size="sm"
                onClick={handleLogout}
                leftIcon={<LogOut className="w-4 h-4" />}
                className="text-gray-400 hover:text-[#EF4444]"
              >
                <span className="hidden sm:inline">Déconnexion</span>
              </Button>
            </div>
          ) : (
            <div className="flex items-center gap-2">
              <Button
                variant="ghost"
                size="sm"
                onClick={() => navigate('/login')}
              >
                Connexion
              </Button>
              <Button
                variant="primary"
                size="sm"
                onClick={() => navigate('/register')}
                leftIcon={<Sparkles className="w-3.5 h-3.5" />}
              >
                Commencer
              </Button>
            </div>
          )}
        </div>
      </div>
    </header>
  )
}
