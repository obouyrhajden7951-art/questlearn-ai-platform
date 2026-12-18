import React, { useState } from 'react'
import { Link } from 'react-router-dom'
import {
  GraduationCap,
  Star,
  BookOpen,
  Trophy,
  Rocket,
  Play,
  Target,
  Headphones,
  ArrowRight,
  BarChart3,
  Play as PlayIcon,
} from 'lucide-react'
import heroBg from '@/assets/home/home-bg.jpg'
import heroBgDay from '@/assets/home/academy-day.jpg'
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
    document.getElementById('experience')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }

  const stats = [
    { icon: Star, iconClass: 'text-[#F59E0B] dark:text-[#FBBF24] fill-[#F59E0B] dark:fill-[#FBBF24]', title: '+5 Étoiles', text: 'Capital de départ', titleClass: 'text-[#C2620A] dark:text-[#FBBF24]' },
    { icon: BarChart3, iconClass: 'text-[#1F6FE5] dark:text-[#38BDF8]', title: 'IA Adaptative', text: 'Tuteur & suivi ciblé', titleClass: 'text-[#1553C9] dark:text-[#38BDF8]' },
    { icon: Trophy, iconClass: 'text-[#F59E0B] dark:text-[#FBBF24]', title: '5 Étapes Clés', text: 'Cours → Escape Game', titleClass: 'text-[#C2620A] dark:text-[#FBBF24]' },
  ]

  return (
    <section
      id="accueil"
      className="relative min-h-[100svh] w-full flex items-center overflow-hidden pt-[88px] lg:pt-[140px] pb-8 lg:pb-10"
    >
      {/* Arrière-plan plein écran : campus de nuit */}
      <div aria-hidden="true" className="absolute inset-0">
        <img
          src={heroBgDay}
          alt=""
          className="dark:hidden absolute inset-0 w-full h-full object-cover object-center select-none"
          draggable={false}
        />
        <img
          src={heroBg}
          alt=""
          className="hidden dark:block absolute inset-0 w-full h-full object-cover object-center select-none"
          draggable={false}
        />
        <div className="dark:hidden absolute inset-0 bg-gradient-to-r from-white/75 via-white/40 to-white/5" />
        <div className="hidden dark:block absolute inset-0 bg-gradient-to-r from-[var(--hp-bg)]/45 via-transparent to-transparent" />
        <div className="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-t from-[var(--hp-bg)] to-transparent" />
      </div>

      <div className="relative z-10 w-full max-w-[1680px] mx-auto px-4 sm:px-6 lg:px-14 grid grid-cols-1 lg:grid-cols-[1.02fr_1fr] gap-10 xl:gap-16 items-center">
        {/* COLONNE GAUCHE */}
        <div className="min-w-0 w-full space-y-[clamp(1rem,2.4vh,1.75rem)] text-center lg:text-left">
          <div className="inline-flex items-center gap-2.5 px-4 py-2 rounded-full bg-[var(--hp-surface)]/80 border border-[#4F8BFF]/30 backdrop-blur-md text-[#1553C9] dark:text-[#FBBF24] text-xs sm:text-sm font-bold max-w-full">
            <GraduationCap className="w-5 h-5 shrink-0" />
            <span className="truncate">Académie Éducative Interactive – IA &amp; Escape Game</span>
          </div>

          <h1 className="font-black leading-[1.02] tracking-tight text-[clamp(2.3rem,min(4.5vw,8.2vh),5.2rem)]">
            <span className="block text-white lg:whitespace-nowrap">Apprends. Explore.</span>
            <span className="block text-transparent bg-clip-text bg-gradient-to-r from-[#0891D1] dark:from-[#22D3EE] via-[#2F6BFF] dark:via-[#3B82F6] to-[#6D3FE0] dark:to-[#8B5CF6]">
              Débloque ton
            </span>
            <span className="relative inline-block text-transparent bg-clip-text bg-gradient-to-r from-[#F59E0B] dark:from-[#FBBF24] to-[#E07B00] dark:to-[#F59E0B]">
              potentiel.
              <svg
                aria-hidden="true"
                viewBox="0 0 300 14"
                preserveAspectRatio="none"
                className="absolute left-0 -bottom-1 w-[88%] h-3"
              >
                <path d="M2 9 C 70 2, 170 2, 298 8" fill="none" stroke="#F59E0B" strokeWidth="3.5" strokeLinecap="round" />
              </svg>
            </span>
          </h1>

          <p className="text-[clamp(1rem,1.3vw,1.2rem)] text-slate-200 leading-relaxed max-w-[40rem] mx-auto lg:mx-0">
            <strong className="text-white font-semibold">QuestLearn AI</strong> transforme tes cours
            universitaires en une véritable aventure interactive. Parcours des salles mystérieuses,
            résous des énigmes stimulantes, progresse avec l'intelligence artificielle et
            collectionne étoiles et badges de maîtrise.
          </p>

          <div className="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4">
            <Link
              to={startDestination}
              className="inline-flex items-center justify-center gap-3 w-full sm:w-auto px-8 py-4 rounded-full text-base font-extrabold text-[#2A1B00] bg-gradient-to-r from-[#FBBF24] to-[#F59E0B] hover:brightness-110 shadow-[0_10px_34px_-6px_rgba(245,158,11,0.65)] transition-all"
            >
              <Rocket className="w-5 h-5" />
              <span>Commencer l'aventure</span>
              <ArrowRight className="w-5 h-5" />
            </Link>
            <button
              type="button"
              onClick={scrollToExperience}
              className="inline-flex items-center justify-center gap-3 w-full sm:w-auto px-8 py-4 rounded-full text-base font-bold text-white bg-[var(--hp-surface)]/55 border border-[#6366F1]/60 hover:border-[#38BDF8] backdrop-blur-md transition-all cursor-pointer"
            >
              <Play className="w-5 h-5 fill-white" />
              <span>Découvrir QuestLearn</span>
            </button>
          </div>

          <div className="flex flex-wrap items-stretch justify-center lg:justify-start gap-3 sm:gap-4 pt-1">
            {stats.map(({ icon: Icon, iconClass, title, text, titleClass }) => (
              <div
                key={title}
                className="flex items-center gap-3 pl-4 pr-6 py-3 rounded-2xl bg-[var(--hp-surface)]/60 border border-[#4F8BFF]/30 backdrop-blur-md text-left"
              >
                <Icon className={`w-8 h-8 shrink-0 ${iconClass}`} />
                <div className="leading-tight">
                  <p className={`text-base font-extrabold ${titleClass}`}>{title}</p>
                  <p className="text-xs text-slate-200 dark:text-slate-300 font-medium mt-0.5">{text}</p>
                </div>
              </div>
            ))}
          </div>
        </div>

        {/* COLONNE DROITE : panneau vitré avec les deux guides */}
        <div className="min-w-0 relative flex justify-center lg:justify-end">
          <div className="relative w-full max-w-[700px] rounded-[1.75rem] border border-[#4F8BFF]/45 bg-[#FFFFFF]/72 dark:bg-[#0A1650]/25 backdrop-blur-[3px] px-4 pt-14 pb-4 sm:px-6 shadow-[0_24px_80px_-16px_rgba(47,107,255,0.45)]">
            {/* Onglet « Étoiles & Indices » */}
            <div className="ql-float-slow absolute -top-px left-6 flex items-center gap-2.5 px-5 py-2.5 rounded-b-2xl rounded-t-xl bg-[var(--hp-surface)]/85 border border-[#4F8BFF]/45 backdrop-blur-md">
              <Star className="w-6 h-6 text-[#FBBF24] fill-[#FBBF24]" />
              <span className="text-base font-extrabold text-white">Étoiles &amp; Indices</span>
            </div>

            {/* Bulle du guide actif */}
            <div className="relative z-20 flex items-start gap-4 rounded-2xl px-5 py-4 border border-white/15 bg-[var(--hp-surface)]/75 backdrop-blur-md">
              <Target className="w-11 h-11 shrink-0 text-[#38BDF8]" strokeWidth={1.6} />
              <div className="min-w-0">
                <p className="text-sm font-extrabold uppercase tracking-wide text-white">
                  {GUIDE_CHARACTERS[activeGuide].name} — {GUIDE_CHARACTERS[activeGuide].role}
                </p>
                <p className="mt-1 text-[13px] text-slate-200 leading-relaxed">
                  « {DIALOGUE_SCRIPTS[activeGuide][dialogueStep[activeGuide]]} »
                </p>
              </div>
            </div>

            {/* Puces flottantes */}
            <div className="ql-float-slow hidden sm:flex items-center gap-2.5 absolute top-[44%] -left-5 z-20 px-4 py-2.5 rounded-full bg-[var(--hp-surface)]/90 border border-[#4F8BFF]/45 shadow-lg">
              <Trophy className="w-5 h-5 text-[#FBBF24]" />
              <span className="text-sm font-bold text-white">Badges &amp; XP</span>
            </div>
            <div className="ql-float-reverse hidden sm:flex items-center gap-2.5 absolute top-[56%] -right-5 z-20 px-4 py-2.5 rounded-full bg-[#4F46E5]/90 border border-[#818CF8]/60 shadow-lg">
              <PlayIcon className="w-5 h-5 text-white fill-white" />
              <span className="text-sm font-bold text-white">Cours Numériques</span>
            </div>

            {/* Les deux guides */}
            <div className="relative z-10 grid grid-cols-2 gap-2 sm:gap-4 items-end pt-3">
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

            {/* Barre d'interaction */}
            <div className="relative z-20 mt-4 px-4 py-3 rounded-2xl border border-white/15 bg-[var(--hp-surface)]/70 backdrop-blur-md flex flex-wrap items-center justify-between gap-3 text-sm">
              <span className="inline-flex items-center gap-2.5 text-slate-100">
                <Headphones className="w-5 h-5 text-[#38BDF8]" />
                <span>Clique sur un guide pour échanger</span>
              </span>
              <div className="flex items-center gap-2">
                {(['male', 'female'] as GuideCharacterId[]).map((id) => (
                  <button
                    key={id}
                    type="button"
                    onClick={() => handleGuideClick(id)}
                    className={`px-5 py-1.5 rounded-full font-bold border transition-colors cursor-pointer ${
                      activeGuide === id
                        ? 'bg-[#2F6BFF] border-[#60A5FA] text-white shadow-[0_0_16px_rgba(47,107,255,0.6)]'
                        : 'bg-transparent border-[#6366F1]/60 text-slate-100 hover:border-[#60A5FA]'
                    }`}
                  >
                    {GUIDE_CHARACTERS[id].name}
                  </button>
                ))}
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  )
}
