import { useCallback, useEffect, useState } from 'react'
import { Outlet, useMatch, useNavigate } from 'react-router-dom'
import { BookOpen, Clock, Maximize2, Minimize2, MapPin, Moon, Star, Sun, Volume2, VolumeX, ArrowLeft } from 'lucide-react'
import { AIAvatar } from '@/components/ai/AIAvatar'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { cn } from '@/lib/utils'
import { useThemeStore } from '@/stores/useThemeStore'
import type { GameHudInfo } from '@/modules/student/game/hooks/useGameHud'
import '@/styles/game-hud.css'

const formatClock = (totalSeconds: number) => {
  const m = Math.floor(totalSeconds / 60)
  const s = totalSeconds % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
}

export const GameLayout = () => {
  const navigate = useNavigate()
  const { theme, toggleTheme } = useThemeStore()
  const isDark = theme === 'dark'
  const isRoom = useMatch('/student/game/rooms/:roomId') !== null

  const [isMuted, setIsMuted] = useState(false)
  const [isFullscreen, setIsFullscreen] = useState(false)
  const [isExitDialogOpen, setIsExitDialogOpen] = useState(false)
  const [adaOpen, setAdaOpen] = useState(true)
  const [hud, setHudState] = useState<GameHudInfo>({})
  const [elapsed, setElapsed] = useState(0)

  const setHud = useCallback((info: GameHudInfo) => setHudState(info), [])

  // Chronomètre de la session de jeu
  useEffect(() => {
    const id = window.setInterval(() => setElapsed((s) => s + 1), 1000)
    return () => window.clearInterval(id)
  }, [])

  useEffect(() => {
    const onChange = () => setIsFullscreen(Boolean(document.fullscreenElement))
    document.addEventListener('fullscreenchange', onChange)
    return () => document.removeEventListener('fullscreenchange', onChange)
  }, [])

  const toggleFullscreen = () => {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen().catch(() => {})
    } else {
      document.exitFullscreen().catch(() => {})
    }
  }

  const handleExit = () => {
    setIsExitDialogOpen(false)
    navigate('/student/dashboard')
  }

  const location = hud.location ?? 'Hall des salles'
  const progression = hud.progression

  return (
    <div className="ql-app-bg min-h-screen flex flex-col text-[var(--color-text-primary)] selection:bg-[#06B6D4] selection:text-black">
      {/* Barre supérieure compacte : flotte sur l'image dans une salle, sinon reste en haut de page */}
      <header
        className={cn(
          'z-30 flex items-center justify-between gap-2 px-3 sm:px-4 py-2 pointer-events-none',
          isRoom
            ? 'absolute inset-x-0 top-0 bg-gradient-to-b from-black/55 to-transparent'
            : 'relative bg-[var(--ql-card-bg)] backdrop-blur-xl border-b border-[var(--ql-card-border)]'
        )}
      >
        {/* Gauche : quitter | marque | lieu */}
        <div className="gl-glass pointer-events-auto flex items-center h-11 rounded-full pl-1 pr-4 min-w-0">
          <button
            type="button"
            onClick={() => setIsExitDialogOpen(true)}
            className="gl-nav-btn gl-focus h-9 px-3 rounded-full text-sm text-white/85 hover:text-white"
            aria-label="Quitter la salle"
          >
            <ArrowLeft className="w-4 h-4" />
            <span className="hidden sm:inline">Quitter la salle</span>
          </button>
          <span className="h-5 w-px bg-white/15 mx-1.5 hidden sm:block" />
          <span className="flex items-center gap-2 text-sm font-bold text-white shrink-0">
            <BookOpen className="w-5 h-5 text-amber-300" />
            <span className="hidden sm:inline">QuestLearn AI</span>
          </span>
          <span className="h-5 w-px bg-white/15 mx-3 hidden md:block" />
          <span className="hidden md:flex items-center gap-1.5 text-sm text-white/90 min-w-0">
            <MapPin className="w-4 h-4 text-white/70 shrink-0" />
            <span className="truncate">{location}</span>
          </span>
        </div>

        {/* Centre : chronomètre + étoiles */}
        <div className="gl-glass pointer-events-auto hidden md:flex items-center h-11 rounded-full px-4 gap-4 text-sm font-semibold">
          <span className="flex items-center gap-2 text-white tabular-nums" aria-label="Chronomètre">
            <Clock className="w-5 h-5 text-sky-400" />
            {formatClock(elapsed)}
          </span>
          <span className="h-5 w-px bg-white/15" />
          <span className="flex items-center gap-2 text-amber-300">
            <Star className="w-5 h-5 fill-amber-300" />
            5 / 5 Étoiles
          </span>
        </div>

        {/* Droite : progression, son, plein écran, Ada */}
        <div className="flex items-center gap-2 pointer-events-auto">
          {progression !== undefined && (
            <div className="gl-glass hidden lg:flex flex-col justify-center h-11 rounded-full px-5 w-52 gap-1">
              <span className="text-[11px] leading-none text-center text-white/90 font-semibold">
                Progression : {progression}%
              </span>
              <div
                className="h-1.5 rounded-full bg-white/15 overflow-hidden"
                role="progressbar"
                aria-valuenow={progression}
                aria-valuemin={0}
                aria-valuemax={100}
              >
                <div
                  className="h-full rounded-full bg-gradient-to-r from-amber-400 to-amber-300"
                  style={{ width: `${progression}%` }}
                />
              </div>
            </div>
          )}

          <button
            type="button"
            onClick={toggleTheme}
            className="gl-glass gl-nav-btn gl-focus w-11 h-11 rounded-full"
            title={isDark ? 'Passer en mode clair' : 'Passer en mode sombre'}
            aria-label={isDark ? 'Passer en mode clair' : 'Passer en mode sombre'}
          >
            {isDark ? <Sun className="w-5 h-5 text-amber-300" /> : <Moon className="w-5 h-5 text-sky-300" />}
          </button>

          <button
            type="button"
            onClick={() => setIsMuted((v) => !v)}
            className="gl-glass gl-nav-btn gl-focus w-11 h-11 rounded-full"
            title={isMuted ? 'Activer le son' : 'Couper le son'}
            aria-label={isMuted ? 'Activer le son' : 'Couper le son'}
          >
            {isMuted ? <VolumeX className="w-5 h-5 text-red-400" /> : <Volume2 className="w-5 h-5" />}
          </button>

          <button
            type="button"
            onClick={toggleFullscreen}
            className="gl-glass gl-nav-btn gl-focus hidden sm:inline-flex w-11 h-11 rounded-full"
            title={isFullscreen ? 'Quitter le plein écran' : 'Plein écran'}
            aria-label={isFullscreen ? 'Quitter le plein écran' : 'Plein écran'}
          >
            {isFullscreen ? <Minimize2 className="w-5 h-5" /> : <Maximize2 className="w-5 h-5" />}
          </button>

          <button
            type="button"
            onClick={() => setAdaOpen(!adaOpen)}
            aria-pressed={adaOpen}
            className="gl-glass gl-nav-btn gl-focus h-11 rounded-full pl-1.5 pr-4 text-sm"
          >
            <AIAvatar size="sm" isThinking={false} />
            <span className="hidden sm:inline">Conseil Ada</span>
          </button>
        </div>
      </header>

      <main className={cn('flex-1 flex flex-col relative overflow-hidden', !isRoom && 'student-shell')}>
        <Outlet context={{ setHud, adaOpen, setAdaOpen }} />
      </main>

      <ConfirmationDialog
        isOpen={isExitDialogOpen}
        onClose={() => setIsExitDialogOpen(false)}
        onConfirm={handleExit}
        title="Quitter la mission d'Escape Game ?"
        message="Votre progression dans cette étape sera sauvegardée. Vous pourrez reprendre là où vous vous êtes arrêté."
        confirmText="Quitter vers l'espace étudiant"
        cancelText="Reprendre l'évasion"
        variant="warning"
      />
    </div>
  )
}
