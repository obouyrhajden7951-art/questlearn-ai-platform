import React, { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import { Menu, X, Sparkles, LogIn, Gamepad2, ArrowRight } from 'lucide-react'
import { useAuthStore } from '@/stores/useAuthStore'
import { cn } from '@/lib/utils'

const NAV_ITEMS = [
  { href: '#accueil', label: 'Accueil' },
  { href: '#experience', label: 'Comment ça marche ?' },
  { href: '#fonctionnalites', label: 'Fonctionnalités' },
  { href: '#a-propos', label: 'À propos' },
]

export const HomeNavbar: React.FC = () => {
  const { isAuthenticated, user } = useAuthStore()
  const [scrolled, setScrolled] = useState(false)
  const [mobileOpen, setMobileOpen] = useState(false)

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 18)
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  const dashboardRoute = user?.role === 'ADMIN' ? '/admin/dashboard' : '/student/dashboard'

  const handleAnchorClick = (e: React.MouseEvent<HTMLAnchorElement>, href: string) => {
    e.preventDefault()
    setMobileOpen(false)
    const target = document.querySelector(href)
    if (target) {
      target.scrollIntoView({ behavior: 'smooth', block: 'start' })
    }
  }

  return (
    <header
      className={cn(
        'fixed top-0 inset-x-0 z-50 transition-all duration-300',
        scrolled
          ? 'bg-[#060918]/85 backdrop-blur-xl border-b border-white/10 shadow-[0_8px_32px_rgba(3,7,24,0.65)]'
          : 'bg-gradient-to-b from-[#060918]/85 via-[#060918]/40 to-transparent border-b border-transparent'
      )}
    >
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 sm:h-20 flex items-center justify-between gap-4">
        {/* Logo QuestLearn AI */}
        <a
          href="#accueil"
          onClick={(e) => handleAnchorClick(e, '#accueil')}
          className="flex items-center gap-3 group shrink-0"
        >
          <div className="relative w-10 h-10 rounded-xl bg-gradient-to-tr from-[#6366F1] via-[#8B5CF6] to-[#06B6D4] p-[1px] shadow-lg shadow-[#06B6D4]/20 group-hover:scale-105 transition-transform">
            <div className="w-full h-full rounded-[11px] bg-[#080D21] flex items-center justify-center">
              <Gamepad2 className="w-5 h-5 text-[#22D3EE]" />
            </div>
          </div>
          <div className="flex items-center gap-2">
            <span className="font-black text-lg sm:text-xl text-white tracking-tight">
              Quest<span className="text-[#22D3EE]">Learn</span>
            </span>
            <span className="text-[10px] font-extrabold tracking-widest uppercase px-1.5 py-0.5 rounded-md bg-gradient-to-r from-[#F59E0B]/20 to-[#8B5CF6]/20 border border-[#F59E0B]/40 text-[#FBBF24]">
              AI
            </span>
          </div>
        </a>

        {/* Liens centraux desktop */}
        <nav className="hidden lg:flex items-center gap-1" aria-label="Navigation principale">
          {NAV_ITEMS.map((item) => (
            <a
              key={item.href}
              href={item.href}
              onClick={(e) => handleAnchorClick(e, item.href)}
              className="px-3.5 py-2 rounded-xl text-sm font-medium text-slate-300 hover:text-white hover:bg-white/5 transition-colors"
            >
              {item.label}
            </a>
          ))}
        </nav>

        {/* Actions droite */}
        <div className="hidden md:flex items-center gap-3 shrink-0">
          {isAuthenticated && user ? (
            <Link
              to={dashboardRoute}
              className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-[#6366F1] via-[#8B5CF6] to-[#06B6D4] hover:brightness-110 shadow-lg shadow-[#6366F1]/25 transition-all"
            >
              <span>Mon espace ({user.prenom})</span>
              <ArrowRight className="w-4 h-4" />
            </Link>
          ) : (
            <>
              <Link
                to="/login"
                className="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold text-slate-200 hover:text-white border border-white/15 hover:border-[#22D3EE]/50 bg-white/5 hover:bg-white/10 transition-all"
              >
                <LogIn className="w-4 h-4 text-[#22D3EE]" />
                <span>Se connecter</span>
              </Link>
              <Link
                to="/register"
                className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-[#060918] bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#22D3EE] hover:brightness-110 shadow-lg shadow-[#F59E0B]/25 transition-all"
              >
                <Sparkles className="w-4 h-4" />
                <span>Commencer l'aventure</span>
              </Link>
            </>
          )}
        </div>

        {/* Bouton menu mobile */}
        <button
          type="button"
          onClick={() => setMobileOpen((prev) => !prev)}
          className="lg:hidden p-2 rounded-xl text-slate-200 hover:text-white bg-white/5 border border-white/10"
          aria-label={mobileOpen ? 'Fermer le menu' : 'Ouvrir le menu'}
          aria-expanded={mobileOpen}
        >
          {mobileOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
        </button>
      </div>

      {/* Menu Mobile */}
      {mobileOpen && (
        <div className="lg:hidden bg-[#080D21]/95 backdrop-blur-2xl border-b border-white/10 px-4 pb-5 pt-2 space-y-2">
          {NAV_ITEMS.map((item) => (
            <a
              key={item.href}
              href={item.href}
              onClick={(e) => handleAnchorClick(e, item.href)}
              className="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-slate-200 hover:text-white hover:bg-white/5"
            >
              {item.label}
            </a>
          ))}
          <div className="pt-3 border-t border-white/10 flex flex-col sm:flex-row gap-2.5">
            {isAuthenticated && user ? (
              <Link
                to={dashboardRoute}
                onClick={() => setMobileOpen(false)}
                className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-[#6366F1] to-[#06B6D4]"
              >
                <span>Mon espace ({user.prenom})</span>
                <ArrowRight className="w-4 h-4" />
              </Link>
            ) : (
              <>
                <Link
                  to="/login"
                  onClick={() => setMobileOpen(false)}
                  className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold text-white border border-white/15 bg-white/5"
                >
                  <LogIn className="w-4 h-4 text-[#22D3EE]" />
                  <span>Se connecter</span>
                </Link>
                <Link
                  to="/register"
                  onClick={() => setMobileOpen(false)}
                  className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-sm font-bold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE]"
                >
                  <Sparkles className="w-4 h-4" />
                  <span>Commencer l'aventure</span>
                </Link>
              </>
            )}
          </div>
        </div>
      )}
    </header>
  )
}
