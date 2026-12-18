import React from 'react'
import { Target, CheckCircle2, Trophy, Sparkles } from 'lucide-react'
import type { GameWorldState } from '../types/game.types'

interface GameProgressProps {
  worldState: GameWorldState
}

export const GameProgress: React.FC<GameProgressProps> = ({ worldState }) => {
  return (
    <div className="rounded-2xl border border-[var(--ql-card-border)] bg-[var(--ql-card-bg)] backdrop-blur-md p-5 space-y-4">
      <div className="flex items-center justify-between">
        <h3 className="text-sm font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
          <Trophy className="w-4 h-4 text-cyan-400" />
          Progression Globale du Complexe
        </h3>
        <span className="text-sm font-black text-cyan-400">
          {worldState.progressionGlobalePourcentage}%
        </span>
      </div>

      {/* Barre de progression principale */}
      <div className="space-y-1.5">
        <div className="w-full h-2 bg-slate-500/25 rounded-full overflow-hidden">
          <div
            className="h-full bg-gradient-to-r from-cyan-500 via-blue-500 to-emerald-400 rounded-full transition-all duration-700"
            style={{ width: `${worldState.progressionGlobalePourcentage}%` }}
          />
        </div>
        <div className="flex justify-between text-xs text-slate-500">
          <span>{worldState.sallesTerminees} salles complétées</span>
          <span>{worldState.totalSalles - worldState.sallesTerminees} restantes</span>
        </div>
      </div>

      {/* Objectifs clés du parcours */}
      <div className="space-y-2 pt-2 border-t border-white/10">
        <div className="text-xs font-semibold text-slate-400 flex items-center gap-1.5">
          <Target className="w-3.5 h-3.5 text-cyan-400" />
          Missions prioritaires
        </div>
        <ul className="space-y-1.5">
          {worldState.objectifsParcours.map((obj, idx) => (
            <li
              key={idx}
              className="flex items-center gap-2 text-xs text-slate-300 bg-white/5 p-2 rounded-lg border border-white/10"
            >
              <Sparkles className="w-3.5 h-3.5 text-amber-400 shrink-0" />
              <span className="truncate">{obj}</span>
            </li>
          ))}
        </ul>
      </div>
    </div>
  )
}
