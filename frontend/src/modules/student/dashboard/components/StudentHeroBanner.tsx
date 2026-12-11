import React, { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Play, Sparkles, MapPin, Calendar, Compass, MessageCircle } from 'lucide-react'
import {
  MoroccanGuideCharacter,
  GUIDE_CHARACTERS,
  type GuideCharacterId,
} from '@/components/characters/MoroccanGuides'

interface StudentHeroBannerProps {
  prenom: string
  nom?: string
  parcoursActif: string
  quote: string
  dateJour: string
  levelTitle: string
  level: number
  overallProgress: number
}

export const StudentHeroBanner: React.FC<StudentHeroBannerProps> = ({
  prenom,
  nom,
  parcoursActif,
  quote,
  dateJour,
  levelTitle,
  level,
  overallProgress,
}) => {
  const navigate = useNavigate()
  const [activeGuide, setActiveGuide] = useState<GuideCharacterId>('male')

  const fullName = [prenom, nom].filter(Boolean).join(' ')
  const guideQuote =
    activeGuide === 'male'
      ? `Prêt pour une nouvelle étape, ${prenom} ? Chaque salle validée te rapproche du rang supérieur !`
      : quote

  return (
    <div className="relative overflow-hidden rounded-[2rem] border border-[#22D3EE]/25 bg-gradient-to-br from-[#0F183D]/95 via-[#0B1128]/95 to-[#120D2A]/95 p-6 sm:p-8 shadow-[0_24px_60px_-18px_rgba(6,182,212,0.25)]">
      {/* Motif & halos subtils */}
      <div className="absolute inset-0 ql-moroccan-lattice opacity-40 pointer-events-none" />
      <div className="absolute -top-24 -right-24 w-80 h-80 rounded-full bg-[#06B6D4]/15 blur-3xl pointer-events-none" />
      <div className="absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-[#8B5CF6]/15 blur-3xl pointer-events-none" />

      <div className="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-center">
        {/* Colonne gauche : Identité joueur, progression & actions */}
        <div className="lg:col-span-7 space-y-4 min-w-0">
          <div className="flex flex-wrap items-center gap-2">
            <span className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#06B6D4]/15 border border-[#22D3EE]/35 text-[#22D3EE] text-xs font-extrabold">
              <Sparkles className="w-3.5 h-3.5 text-[#FBBF24]" />
              Niveau {level} • {levelTitle}
            </span>
            <span className="text-xs text-slate-400 flex items-center gap-1.5 font-medium">
              <Calendar className="w-3.5 h-3.5 text-slate-500" /> {dateJour}
            </span>
          </div>

          <h1 className="text-2xl sm:text-3xl lg:text-4xl font-black text-white leading-tight tracking-tight">
            Bienvenue,{' '}
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-[#22D3EE] via-[#A78BFA] to-[#FBBF24]">
              {fullName}
            </span>
          </h1>

          <div className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/5 border border-white/10 text-xs font-semibold text-[#E0F2FE] max-w-full">
            <Compass className="w-4 h-4 text-[#22D3EE] shrink-0" />
            <span className="truncate">{parcoursActif}</span>
          </div>

          {/* Barre de progression générale */}
          <div className="max-w-md space-y-1.5 pt-1">
            <div className="flex items-center justify-between text-xs font-bold">
              <span className="text-slate-300">Progression générale</span>
              <span className="text-[#22D3EE]">{overallProgress}%</span>
            </div>
            <div className="h-2.5 w-full rounded-full bg-white/10 overflow-hidden p-0.5 border border-white/10">
              <div
                className="h-full rounded-full bg-gradient-to-r from-[#06B6D4] via-[#8B5CF6] to-[#FBBF24] transition-all duration-500"
                style={{ width: `${Math.min(100, Math.max(0, overallProgress))}%` }}
              />
            </div>
          </div>

          {/* CTAs principaux */}
          <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2">
            <button
              type="button"
              onClick={() => navigate('/student/learning-path')}
              className="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#22D3EE] hover:brightness-110 shadow-[0_10px_28px_-6px_rgba(245,158,11,0.45)] hover:-translate-y-0.5 transition-all cursor-pointer"
            >
              <Play className="w-4 h-4 fill-current" />
              <span>Continuer mon parcours</span>
            </button>

            <button
              type="button"
              onClick={() => navigate('/student/game')}
              className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-2xl text-sm font-bold text-white bg-white/5 hover:bg-white/10 border border-[#8B5CF6]/40 hover:border-[#22D3EE]/50 transition-all cursor-pointer"
            >
              <MapPin className="w-4 h-4 text-[#22D3EE]" />
              <span>Entrer dans l'Escape Game</span>
            </button>
          </div>
        </div>

        {/* Colonne droite : Compagnons guides marocains avec bulle d'accueil */}
        <div className="lg:col-span-5 min-w-0">
          <div className="rounded-3xl bg-[#070C1F]/80 border border-white/10 p-4 backdrop-blur-md">
            <div className="rounded-2xl bg-[#0B1228]/90 border border-white/10 px-3.5 py-2.5 mb-3">
              <div className="flex items-center justify-between gap-2 mb-1">
                <span className="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-white">
                  <span
                    className={`w-2 h-2 rounded-full ${
                      activeGuide === 'male' ? 'bg-[#22D3EE]' : 'bg-[#FBBF24]'
                    }`}
                  />
                  {GUIDE_CHARACTERS[activeGuide].name}
                </span>
                <div className="flex items-center gap-1">
                  <button
                    type="button"
                    onClick={() => setActiveGuide('male')}
                    className={`px-2 py-0.5 rounded-md text-[10px] font-bold transition-colors cursor-pointer ${
                      activeGuide === 'male'
                        ? 'bg-[#06B6D4]/25 text-[#22D3EE]'
                        : 'text-slate-400 hover:text-white'
                    }`}
                  >
                    Tarik
                  </button>
                  <button
                    type="button"
                    onClick={() => setActiveGuide('female')}
                    className={`px-2 py-0.5 rounded-md text-[10px] font-bold transition-colors cursor-pointer ${
                      activeGuide === 'female'
                        ? 'bg-[#8B5CF6]/25 text-[#C4B5FD]'
                        : 'text-slate-400 hover:text-white'
                    }`}
                  >
                    Salma
                  </button>
                </div>
              </div>
              <p className="text-xs text-slate-200 leading-relaxed flex items-start gap-1.5">
                <MessageCircle className="w-3.5 h-3.5 text-[#22D3EE] shrink-0 mt-0.5" />
                <span>« {guideQuote} »</span>
              </p>
            </div>

            <div className="grid grid-cols-2 gap-2 items-end">
              <MoroccanGuideCharacter
                character="male"
                size="sm"
                active={activeGuide === 'male'}
                showNameplate={false}
                onClick={() => setActiveGuide('male')}
              />
              <MoroccanGuideCharacter
                character="female"
                size="sm"
                active={activeGuide === 'female'}
                showNameplate={false}
                onClick={() => setActiveGuide('female')}
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
