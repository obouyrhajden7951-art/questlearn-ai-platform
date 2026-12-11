import { useState } from 'react'
import { Outlet, useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { AIAvatar } from '@/components/ai/AIAvatar'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import {
  ArrowLeft,
  Volume2,
  VolumeX,
  Star,
  Clock,
  Sparkles,
  Maximize2,
  HelpCircle,
} from 'lucide-react'

export const GameLayout = () => {
  const navigate = useNavigate()
  const { user } = useAuthStore()
  const [isMuted, setIsMuted] = useState(false)
  const [isExitDialogOpen, setIsExitDialogOpen] = useState(false)
  const [isHelpOpen, setIsHelpOpen] = useState(false)

  const handleExit = () => {
    setIsExitDialogOpen(false)
    navigate('/student/dashboard')
  }

  const toggleFullscreen = () => {
    if (!document.fullscreenElement) {
      document.documentElement.requestFullscreen().catch(() => {})
    } else {
      document.exitFullscreen().catch(() => {})
    }
  }

  return (
    <div className="min-h-screen flex flex-col bg-[#070A12] text-[#F8FAFC] selection:bg-[#06B6D4] selection:text-black">
      {/* HUD Gaming Topbar */}
      <header className="h-16 border-b border-[#1F2937]/80 bg-[#0B0F19]/90 backdrop-blur-md px-4 sm:px-6 flex items-center justify-between z-30">
        <div className="flex items-center gap-4">
          <Button
            variant="ghost"
            size="sm"
            onClick={() => setIsExitDialogOpen(true)}
            leftIcon={<ArrowLeft className="w-4 h-4" />}
            className="text-gray-400 hover:text-white"
          >
            <span className="hidden sm:inline">Quitter la salle</span>
          </Button>

          <div className="h-4 w-px bg-gray-800 hidden sm:block" />

          {/* Mission & Room Details */}
          <div className="flex items-center gap-2">
            <span className="text-xs font-black tracking-widest text-[#06B6D4] uppercase">
              ESCAPE GAME 3D
            </span>
            <Badge variant="accent" size="sm">
              Salle 01
            </Badge>
          </div>
        </div>

        {/* Center Timer / Objective indicator */}
        <div className="hidden md:flex items-center gap-4 px-4 py-1.5 rounded-full bg-[#111827] border border-[#1F2937] text-xs font-semibold">
          <div className="flex items-center gap-1.5 text-gray-300">
            <Clock className="w-3.5 h-3.5 text-[#06B6D4]" />
            <span>Chronomètre : 14:32</span>
          </div>
          <span>•</span>
          <div className="flex items-center gap-1.5 text-[#F59E0B]">
            <Star className="w-3.5 h-3.5 fill-[#F59E0B]" />
            <span>5 / 5 Étoiles intactes</span>
          </div>
        </div>

        {/* Right HUD Controls */}
        <div className="flex items-center gap-2">
          {/* Sound Toggle */}
          <button
            onClick={() => setIsMuted((prev) => !prev)}
            className="p-2 rounded-xl text-gray-400 hover:text-white hover:bg-white/5 transition-colors cursor-pointer"
            title={isMuted ? 'Activer le son' : 'Couper le son'}
          >
            {isMuted ? <VolumeX className="w-4 h-4 text-[#EF4444]" /> : <Volume2 className="w-4 h-4 text-[#06B6D4]" />}
          </button>

          {/* Fullscreen Button */}
          <button
            onClick={toggleFullscreen}
            className="p-2 rounded-xl text-gray-400 hover:text-white hover:bg-white/5 transition-colors cursor-pointer hidden sm:block"
            title="Plein écran"
          >
            <Maximize2 className="w-4 h-4" />
          </button>

          {/* AI Ada Companion Trigger */}
          <button
            onClick={() => setIsHelpOpen((prev) => !prev)}
            className="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#06B6D4]/15 border border-[#06B6D4]/40 text-[#06B6D4] hover:bg-[#06B6D4]/25 transition-all text-xs font-bold cursor-pointer"
          >
            <AIAvatar size="sm" isThinking={false} />
            <span className="hidden sm:inline">Conseil Ada</span>
          </button>
        </div>
      </header>

      {/* Main Game Stage Container */}
      <main className="flex-1 flex flex-col relative overflow-hidden">
        <Outlet />
      </main>

      {/* Exit confirmation dialog */}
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
