import React, { useState } from 'react'
import { Link } from 'react-router-dom'
import {
  Sparkles,
  Compass,
  Star,
  BookOpen,
  Trophy,
  Cpu,
  MessageCircle,
  ArrowRight,
  ShieldCheck,
} from 'lucide-react'
import academyBg from '@/assets/home/academy-bg.jpg'
import {
  MoroccanGuideCharacter,
  GUIDE_CHARACTERS,
  type GuideCharacterId,
} from '@/components/characters/MoroccanGuides'
import { useAuthStore } from '@/stores/useAuthStore'

const DIALOGUE_SCRIPTS: Record<GuideCharacterId, string[]> = {
  male: [
    GUIDE_CHARACTERS.male.defaultQuote,
    "Chaque salle de l'académie renferme des indices et des défis progressifs. Prêt à relever la première quête ?",
  ],
  female: [
    GUIDE_CHARACTERS.female.defaultQuote,
    "Besoin d'un éclairage sur une notion de cours ? Notre tuteur intelligent te guide pas à pas sans brûler les étapes.",
  ],
}

export const HomeHero: React.FC = () => {
  const { isAuthenticated, user } = useAuthStore()
  const [activeGuide, setActiveGuide] = useState<GuideCharacterId>('male')
  const [dialogueStep, setDialogueStep] = useState<Record<GuideCharacterId, number>>({
    male: 0,
    female: 0,
  })

  const handleGuideClick = (id: GuideCharacterId) => {
    if (activeGuide === id) {
      setDialogueStep((prev) => ({
        ...prev,
        [id]: (prev[id] + 1) % DIALOGUE_SCRIPTS[id].length,
      }))
    } else {
      setActiveGuide(id)
    }
  }

  const startDestination =
    isAuthenticated && user
      ? user.role === 'ADMIN'
        ? '/admin/dashboard'
        : '/student/dashboard'
      : '/register'

  const scrollToExperience = () => {
    const target = document.getElementById('experience')
    if (target) {
      target.scrollIntoView({ behavior: 'smooth', block: 'start' })
    }
  }

  return (
    <section
      id="accueil"
      className="relative min-h-[min(92vh,840px)] flex items-center pt-24 pb-16 lg:pt-28 lg:pb-20 overflow-hidden bg-[#060918]"
    >
      {/* Décor immersif : académie futuriste marocaine + couches lumineuses */}
      <div className="absolute inset-0 pointer-events-none">
        <img
          src={academyBg}
          alt=""
          aria-hidden="true"
          className="w-full h-full object-cover object-center opacity-45 scale-105"
        />
        <div className="absolute inset-0 bg-gradient-to-r from-[#060918]/95 via-[#060918]/80 to-[#0B1028]/55" />
        <div className="absolute inset-0 bg-gradient-to-t from-[#060918] via-transparent to-[#060918]/80" />
        <div className="absolute inset-0 ql-moroccan-lattice opacity-60" />

        {/* Halos colorés (bleu nuit, violet, turquoise, or) */}
        <div className="absolute -top-24 -left-24 w-[420px] h-[420px] rounded-full bg-[#6366F1]/25 blur-[110px]" />
        <div className="absolute top-1/4 right-1/4 w-[380px] h-[380px] rounded-full bg-[#06B6D4]/20 blur-[120px]" />
        <div className="absolute bottom-0 right-10 w-[320px] h-[320px] rounded-full bg-[#F59E0B]/15 blur-[110px]" />

        {/* Particules lumineuses */}
        <span className="ql-particle absolute top-[22%] left-[12%] w-1.5 h-1.5 rounded-full bg-[#22D3EE]" />
        <span
          className="ql-particle absolute top-[35%] left-[44%] w-2 h-2 rounded-full bg-[#FBBF24]"
          style={{ animationDelay: '1.3s' }}
        />
        <span
          className="ql-particle absolute top-[68%] right-[16%] w-1.5 h-1.5 rounded-full bg-[#A78BFA]"
          style={{ animationDelay: '2.1s' }}
        />
        <span
          className="ql-particle absolute top-[18%] right-[22%] w-1.5 h-1.5 rounded-full bg-[#FBBF24]"
          style={{ animationDelay: '3.2s' }}
        />
      </div>

      {/* Contenu principal */}
      <div className="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-center">
        {/* COLONNE GAUCHE : Accroche & CTAs */}
        <div className="lg:col-span-6 min-w-0 w-full space-y-6 sm:space-y-7 text-center lg:text-left">
          <div className="inline-flex items-center gap-2 px-3.5 sm:px-4 py-1.5 rounded-full bg-[#0D1633]/90 border border-[#22D3EE]/35 text-[#22D3EE] text-[11px] sm:text-xs font-bold tracking-wide shadow-lg shadow-[#06B6D4]/10 max-w-full overflow-hidden">
            <Sparkles className="w-3.5 h-3.5 text-[#FBBF24] shrink-0" />
            <span className="truncate">Académie Éducative Interactive • IA & Escape Game</span>
          </div>

          <h1 className="text-3xl sm:text-5xl xl:text-6xl font-black text-white leading-[1.08] tracking-tight">
            Apprends. Explore.{' '}
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-[#22D3EE] via-[#A78BFA] to-[#FBBF24]">
              Débloque ton potentiel.
            </span>
          </h1>

          <p className="text-base sm:text-lg text-slate-300 leading-relaxed max-w-xl mx-auto lg:mx-0">
            <strong className="text-white font-semibold">QuestLearn AI</strong> transforme tes
            cours universitaires en une véritable aventure interactive. Parcours des salles
            mystérieuses, résous des énigmes stimulantes, progresse avec l'intelligence artificielle
            et collectionne étoiles et badges de maîtrise.
          </p>

          {/* Boutons d'action */}
          <div className="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4 pt-1">
            <Link
              to={startDestination}
              className="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-7 py-4 rounded-2xl text-base font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#22D3EE] hover:brightness-110 shadow-[0_12px_35px_-5px_rgba(245,158,11,0.5)] hover:-translate-y-0.5 transition-all"
            >
              <span>Commencer l'aventure</span>
              <ArrowRight className="w-5 h-5" />
            </Link>

            <button
              type="button"
              onClick={scrollToExperience}
              className="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-6 py-4 rounded-2xl text-base font-bold text-white bg-[#101836]/80 hover:bg-[#17224A] border border-[#8B5CF6]/40 hover:border-[#22D3EE]/60 backdrop-blur-md hover:-translate-y-0.5 transition-all cursor-pointer"
            >
              <Compass className="w-5 h-5 text-[#22D3EE]" />
              <span>Découvrir QuestLearn</span>
            </button>
          </div>

          {/* Barre HUD compacte de repères */}
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3 pt-2 sm:pt-4 max-w-lg mx-auto lg:mx-0">
            <div className="rounded-2xl bg-[#0B1228]/80 border border-white/10 p-3 backdrop-blur-md text-left">
              <div className="flex items-center gap-1.5 text-[#FBBF24] text-xs font-extrabold">
                <Star className="w-3.5 h-3.5 fill-[#FBBF24]" />
                <span>+5 Étoiles</span>
              </div>
              <p className="text-[11px] text-slate-400 mt-0.5">Capital de départ</p>
            </div>

            <div className="rounded-2xl bg-[#0B1228]/80 border border-white/10 p-3 backdrop-blur-md text-left">
              <div className="flex items-center gap-1.5 text-[#22D3EE] text-xs font-extrabold">
                <Cpu className="w-3.5 h-3.5" />
                <span>IA Adaptative</span>
              </div>
              <p className="text-[11px] text-slate-400 mt-0.5">Tuteur & suivi ciblé</p>
            </div>

            <div className="rounded-2xl bg-[#0B1228]/80 border border-white/10 p-3 backdrop-blur-md text-left">
              <div className="flex items-center gap-1.5 text-[#A78BFA] text-xs font-extrabold">
                <ShieldCheck className="w-3.5 h-3.5" />
                <span>5 Étapes Clés</span>
              </div>
              <p className="text-[11px] text-slate-400 mt-0.5">Cours → Escape Game</p>
            </div>
          </div>
        </div>

        {/* COLONNE DROITE : Scène des deux personnages 3D + éléments flottants */}
        <div className="lg:col-span-6 min-w-0 relative flex flex-col items-center">
          {/* Cadre scénique holographique d'inspiration marocaine */}
          <div className="relative w-full max-w-[580px] rounded-[2rem] border border-[#22D3EE]/25 bg-gradient-to-b from-[#11193B]/65 via-[#0B1028]/70 to-[#070B1C]/90 backdrop-blur-xl px-3 pt-6 pb-5 sm:px-7 sm:pt-8 shadow-[0_24px_70px_-12px_rgba(6,182,212,0.28)]">
            {/* Arche géométrique lumineuse en haut */}
            <div
              aria-hidden="true"
              className="pointer-events-none absolute inset-x-8 top-3 h-24 rounded-t-full border-t border-x border-[#F59E0B]/25"
            />

            {/* Éléments flottants éducatifs & gamifiés */}
            <div className="ql-float-slow hidden sm:flex items-center gap-2 absolute -top-4 -left-4 z-20 px-3.5 py-2 rounded-2xl bg-[#0D1633]/95 border border-[#F59E0B]/45 shadow-lg shadow-[#F59E0B]/20">
              <Star className="w-4 h-4 text-[#FBBF24] fill-[#FBBF24]" />
              <span className="text-xs font-extrabold text-white">Étoiles & Indices</span>
            </div>

            <div className="ql-float-reverse hidden sm:flex items-center gap-2 absolute top-[38%] -right-6 z-20 px-3.5 py-2 rounded-2xl bg-[#0D1633]/95 border border-[#22D3EE]/45 shadow-lg shadow-[#06B6D4]/20">
              <BookOpen className="w-4 h-4 text-[#22D3EE]" />
              <span className="text-xs font-extrabold text-white">Cours Numériques</span>
            </div>

            <div className="ql-float-slow hidden sm:flex items-center gap-2 absolute top-[45%] -left-6 z-20 px-3 py-2 rounded-2xl bg-[#140E2C]/95 border border-[#A78BFA]/45 shadow-lg shadow-[#8B5CF6]/20">
              <Trophy className="w-4 h-4 text-[#A78BFA]" />
              <span className="text-xs font-bold text-slate-100">Badges & XP</span>
            </div>

            {/* Bulle de dialogue active centrée en haut de la scène (évite tout décalage mobile/desktop) */}
            <div className="relative z-20 mb-3 rounded-2xl px-4 py-3 backdrop-blur-xl border border-white/15 bg-[#090F26]/90 shadow-lg">
              <div className="flex items-center justify-between gap-2 mb-1">
                <span className="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-white">
                  <span
                    className={`w-2 h-2 rounded-full animate-pulse ${
                      activeGuide === 'male' ? 'bg-[#22D3EE]' : 'bg-[#FBBF24]'
                    }`}
                  />
                  {GUIDE_CHARACTERS[activeGuide].name} — {GUIDE_CHARACTERS[activeGuide].role}
                </span>
              </div>
              <p className="text-xs text-slate-200 leading-relaxed">
                « {DIALOGUE_SCRIPTS[activeGuide][dialogueStep[activeGuide]]} »
              </p>
            </div>

            {/* Deux guides humains 3D côte à côte */}
            <div className="relative z-10 grid grid-cols-2 gap-2 sm:gap-4 items-end pt-2">
              <MoroccanGuideCharacter
                character="male"
                size="lg"
                active={activeGuide === 'male'}
                onClick={() => handleGuideClick('male')}
              />

              <MoroccanGuideCharacter
                character="female"
                size="lg"
                active={activeGuide === 'female'}
                onClick={() => handleGuideClick('female')}
              />
            </div>

            {/* Barre d'interaction dialogue */}
            <div className="relative z-20 mt-4 pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs">
              <span className="inline-flex items-center gap-1.5 text-slate-300">
                <MessageCircle className="w-3.5 h-3.5 text-[#22D3EE]" />
                <span>Clique sur un guide pour échanger</span>
              </span>
              <div className="flex items-center gap-1.5">
                <button
                  type="button"
                  onClick={() => handleGuideClick('male')}
                  className={`px-2.5 py-1 rounded-lg font-semibold transition-colors cursor-pointer ${
                    activeGuide === 'male'
                      ? 'bg-[#06B6D4]/25 text-[#22D3EE] border border-[#22D3EE]/50'
                      : 'bg-white/5 text-slate-400 hover:text-white'
                  }`}
                >
                  Tarik
                </button>
                <button
                  type="button"
                  onClick={() => handleGuideClick('female')}
                  className={`px-2.5 py-1 rounded-lg font-semibold transition-colors cursor-pointer ${
                    activeGuide === 'female'
                      ? 'bg-[#8B5CF6]/25 text-[#C4B5FD] border border-[#A78BFA]/50'
                      : 'bg-white/5 text-slate-400 hover:text-white'
                  }`}
                >
                  Salma
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}
