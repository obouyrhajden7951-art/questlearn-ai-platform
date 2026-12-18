import React from 'react'
import { Sparkles, Trophy, Star, Shield, ArrowRight, Compass } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import type { GameWorldState } from '../types/game.types'

interface GameWorldHeaderProps {
  worldState: GameWorldState
  onContinue: (roomId: number) => void
}

export const GameWorldHeader: React.FC<GameWorldHeaderProps> = ({ worldState, onContinue }) => {
  return (
    <div className="relative overflow-hidden rounded-3xl bg-[var(--ql-card-bg)] border border-[var(--ql-card-border)] p-6 sm:p-8 shadow-2xl backdrop-blur-xl">
      {/* Halo lumineux d'ambiance */}
      <div className="absolute -top-24 -right-24 w-96 h-96 bg-cyan-500/10 rounded-full blur-3xl pointer-events-none" />
      <div className="absolute -bottom-24 -left-24 w-96 h-96 bg-purple-500/10 rounded-full blur-3xl pointer-events-none" />

      <div className="relative z-10 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-6">
        {/* Titre & Histoire */}
        <div className="space-y-3 max-w-2xl">
          <div className="flex flex-wrap items-center gap-2">
            <Badge variant="accent" size="sm" className="bg-cyan-500/10 text-cyan-400 border border-cyan-500/30">
              <Compass className="w-3.5 h-3.5 mr-1 animate-pulse" />
              Secteur Principal : Matrix-Alpha
            </Badge>
            <Badge variant="default" size="sm" className="text-slate-300 border-white/15 bg-white/5">
              Niveau {worldState.niveauEtudiant} • {worldState.titreEtudiant}
            </Badge>
          </div>

          <h1 className="text-2xl sm:text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-[#0B1A4A] via-[#1D4ED8] to-[#0891B2] dark:from-white dark:via-cyan-100 dark:to-cyan-400 tracking-tight">
            {worldState.titreMonde}
          </h1>

          <p className="text-sm sm:text-base text-slate-400 leading-relaxed">
            {worldState.introductionHistoire}
          </p>
        </div>

        {/* Action Reprendre la progression */}
        <div className="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-3 w-full lg:w-auto">
          <Button
            size="lg"
            variant="accent"
            onClick={() => onContinue(worldState.salleCouranteId)}
            rightIcon={<ArrowRight className="w-5 h-5" />}
            className="bg-gradient-to-r from-cyan-500 to-blue-600 hover:from-cyan-400 hover:to-blue-500 text-black font-extrabold shadow-lg shadow-cyan-500/25 px-8 py-6 rounded-2xl cursor-pointer"
          >
            Reprendre l'Évasion (Salle 0{worldState.salleCouranteId})
          </Button>
          <span className="text-xs text-center text-slate-500">
            Dernière étape en cours de synchronisation
          </span>
        </div>
      </div>

      {/* Barre de métriques rapides */}
      <div className="grid grid-cols-2 sm:grid-cols-4 gap-4 mt-8 pt-6 border-t border-white/10">
        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-xl bg-cyan-500/10 border border-cyan-500/20 flex items-center justify-center text-cyan-400">
            <Trophy className="w-5 h-5" />
          </div>
          <div>
            <div className="text-xs text-slate-400 font-medium">Salles Terminées</div>
            <div className="text-lg font-bold text-white">
              {worldState.sallesTerminees} / {worldState.totalSalles}
            </div>
          </div>
        </div>

        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-center text-amber-400">
            <Star className="w-5 h-5 fill-amber-400" />
          </div>
          <div>
            <div className="text-xs text-slate-400 font-medium">Étoiles Collectées</div>
            <div className="text-lg font-bold text-amber-400">{worldState.etoilesTotal} ⭐</div>
          </div>
        </div>

        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-xl bg-purple-500/10 border border-purple-500/20 flex items-center justify-center text-purple-400">
            <Sparkles className="w-5 h-5" />
          </div>
          <div>
            <div className="text-xs text-slate-400 font-medium">Expérience Totale</div>
            <div className="text-lg font-bold text-white">{worldState.xpActuel} XP</div>
          </div>
        </div>

        <div className="flex items-center gap-3">
          <div className="w-10 h-10 rounded-xl bg-emerald-500/10 border border-emerald-500/20 flex items-center justify-center text-emerald-400">
            <Shield className="w-5 h-5" />
          </div>
          <div>
            <div className="text-xs text-slate-400 font-medium">Salles Débloquées</div>
            <div className="text-lg font-bold text-emerald-400">
              {worldState.sallesDebloquees} / {worldState.totalSalles}
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
