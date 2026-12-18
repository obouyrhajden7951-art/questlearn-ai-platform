import React, { useEffect, useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { Menu, X, Sparkles, LogIn, ArrowRight, Search, BookOpen, Star, House } from 'lucide-react'
import { useAuthStore } from '@/stores/useAuthStore'
import { cn } from '@/lib/utils'
import { ThemeToggle } from '@/components/layout/ThemeToggle'
import { NotificationPopover } from '@/components/layout/NotificationPopover'
import { UserProfileDropdown } from '@/components/layout/UserProfileDropdown'
import { SearchModal } from '@/components/layout/SearchModal'

const NAV_ITEMS = [
  { href: '#accueil', label: 'Accueil', icon: House },
  { href: '#experience', label: 'Comment ça marche ?' },
  { href: '#fonctionnalites', label: 'Fonctionnalités' },
  { href: '#a-propos', label: 'À propos' },
]

export const HomeNavbar: React.FC = () => {
  const { isAuthenticated, user } = useAuthStore()
  const navigate = useNavigate()
  const [scrolled, setScrolled] = useState(false)
  const [mobileOpen, setMobileOpen] = useState(false)
  const [searchOpen, setSearchOpen] = useState(false)
  const [activeHref, setActiveHref] = useState('#accueil')

  useEffect(() => {
    const onScroll = () => {
      setScrolled(window.scrollY > 18)
      // Section active : la dernière dont le haut est passé sous l'en-tête
      let current = NAV_ITEMS[0].href
      for (const item of NAV_ITEMS) {
        const el = document.querySelector(item.href)
        if (el && el.getBoundingClientRect().top <= 160) current = item.href
      }
      setActiveHref(current)
    }
    onScroll()
    window.addEventListener('scroll', onScroll, { passive: true })
    return () => window.removeEventListener('scroll', onScroll)
  }, [])

  const dashboardRoute = user?.role === 'ADMIN' ? '/admin/dashboard' : '/student/dashboard'

  const handleAnchorClick = (e: React.MouseEvent<HTMLAnchorElement>, href: string) => {
    e.preventDefault()
    setMobileOpen(false)
    document.querySelector(href)?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }

  // La recherche rapide liste les pages de l'espace connecté : un visiteur passe par la connexion
  const handleSearch = () => {
    if (isAuthenticated && user) setSearchOpen(true)
    else navigate('/login')
  }

  const MonEspace = ({ className }: { className?: string }) => (
    <Link
      to={dashboardRoute}
      className={cn(
        'inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-full text-sm font-extrabold text-[#2A1B00] bg-gradient-to-r from-[#FBBF24] to-[#F59E0B] hover:brightness-110 shadow-[0_8px_24px_-6px_rgba(245,158,11,0.6)] transition-all',
        className
      )}
    >
      <span>Mon espace ({user?.prenom})</span>
      <ArrowRight className="w-4 h-4" />
    </Link>
  )

  return (
    <header
      className={cn(
        'fixed top-0 inset-x-0 z-50 transition-all duration-300',
        scrolled
          ? 'bg-[var(--hp-bg)]/85 backdrop-blur-xl border-b border-white/10 shadow-[0_8px_32px_rgba(3,7,24,0.55)]'
          : 'bg-transparent border-b border-transparent'
      )}
    >
      <div className="w-full max-w-[1680px] mx-auto px-4 sm:px-6 lg:px-14">
        {/* Rangée 1 : logo, recherche, thème, notifications, profil */}
        <div className="h-16 lg:h-[76px] flex items-center gap-4 lg:gap-8">
          <a href="#accueil" onClick={(e) => handleAnchorClick(e, '#accueil')} className="flex items-center gap-3 shrink-0">
            <span className="relative">
              <BookOpen className="w-9 h-9 text-[#38BDF8] drop-shadow-[0_0_10px_rgba(56,189,248,0.7)]" strokeWidth={1.8} />
              <Star className="absolute -top-1.5 left-1/2 -translate-x-1/2 w-3.5 h-3.5 fill-[#FBBF24] text-[#FBBF24]" />
            </span>
            <span className="font-bold text-xl sm:text-2xl text-white tracking-tight">
              Quest<span className="text-[#38BDF8]">Learn</span> <span className="text-[#FBBF24]">AI</span>
            </span>
          </a>

          <button
            type="button"
            onClick={handleSearch}
            aria-label="Rechercher un cours, un défi"
            className="hidden md:flex flex-1 max-w-[660px] h-11 items-center gap-3 px-4 rounded-full bg-[var(--hp-surface)]/55 border border-[#4F8BFF]/35 backdrop-blur-md text-sm text-slate-300 hover:border-[#38BDF8]/70 transition-colors cursor-pointer text-left min-w-0"
          >
            <Search className="w-[18px] h-[18px] shrink-0 text-slate-100" />
            <span className="truncate">Rechercher un cours, un défi...</span>
          </button>

          <div className="ml-auto flex items-center gap-3 sm:gap-4 shrink-0">
            <ThemeToggle variant="segmented" />
            {isAuthenticated && user && (
              <>
                <span className="hidden sm:block w-px h-8 bg-white/15" aria-hidden="true" />
                <NotificationPopover />
                <div className="hidden sm:block">
                  <UserProfileDropdown />
                </div>
              </>
            )}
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
        </div>

        {/* Rangée 2 (desktop) : onglets de navigation + accès à l'espace */}
        <div className="hidden lg:flex items-center justify-between h-14">
          <nav className="flex items-center gap-2 xl:pl-[calc(24rem)]" aria-label="Navigation principale">
            {NAV_ITEMS.map((item) => {
              const active = activeHref === item.href
              const Icon = item.icon
              return (
                <a
                  key={item.href}
                  href={item.href}
                  onClick={(e) => handleAnchorClick(e, item.href)}
                  aria-current={active ? 'true' : undefined}
                  className={cn(
                    'relative inline-flex items-center gap-2 px-4 py-3 text-[15px] font-medium transition-colors',
                    active ? 'text-white' : 'text-slate-300 hover:text-white'
                  )}
                >
                  {Icon && <Icon className={cn('w-5 h-5', active && 'text-[#38BDF8]')} />}
                  {item.label}
                  {active && <span className="absolute left-3 right-3 -bottom-px h-0.5 rounded-full bg-[#38BDF8] shadow-[0_0_10px_#38BDF8]" />}
                </a>
              )
            })}
          </nav>

          {isAuthenticated && user ? (
            <MonEspace />
          ) : (
            <div className="flex items-center gap-3">
              <Link
                to="/login"
                className="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold text-slate-100 border border-[#B9C9EE] dark:border-white/20 hover:border-[#38BDF8]/60 bg-[#FFFFFF]/75 dark:bg-white/5 dark:hover:bg-white/10 transition-all"
              >
                <LogIn className="w-4 h-4 text-[#38BDF8]" />
                <span>Se connecter</span>
              </Link>
              <Link
                to="/register"
                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-sm font-extrabold text-[#2A1B00] bg-gradient-to-r from-[#FBBF24] to-[#F59E0B] hover:brightness-110 shadow-[0_8px_24px_-6px_rgba(245,158,11,0.6)] transition-all"
              >
                <Sparkles className="w-4 h-4" />
                <span>Commencer l'aventure</span>
              </Link>
            </div>
          )}
        </div>
      </div>

      {/* Menu mobile / tablette */}
      {mobileOpen && (
        <div className="lg:hidden bg-[var(--hp-surface)]/95 backdrop-blur-2xl border-b border-white/10 px-4 pb-5 pt-2 space-y-2">
          <button
            type="button"
            onClick={() => {
              setMobileOpen(false)
              handleSearch()
            }}
            className="w-full flex items-center gap-3 h-11 px-4 rounded-full bg-white/5 border border-white/15 text-sm text-slate-300 text-left"
          >
            <Search className="w-4 h-4" />
            Rechercher un cours, un défi...
          </button>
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
              <MonEspace className="w-full" />
            ) : (
              <>
                <Link
                  to="/login"
                  onClick={() => setMobileOpen(false)}
                  className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full text-sm font-semibold text-white border border-white/20 bg-white/5"
                >
                  <LogIn className="w-4 h-4 text-[#38BDF8]" />
                  <span>Se connecter</span>
                </Link>
                <Link
                  to="/register"
                  onClick={() => setMobileOpen(false)}
                  className="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full text-sm font-extrabold text-[#2A1B00] bg-gradient-to-r from-[#FBBF24] to-[#F59E0B]"
                >
                  <Sparkles className="w-4 h-4" />
                  <span>Commencer l'aventure</span>
                </Link>
              </>
            )}
          </div>
        </div>
      )}

      <SearchModal isOpen={searchOpen} onClose={() => setSearchOpen(false)} />
    </header>
  )
}
