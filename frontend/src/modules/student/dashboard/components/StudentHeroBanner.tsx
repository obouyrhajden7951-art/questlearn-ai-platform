import React, { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import {
  Rocket,
  Play,
  GraduationCap,
  Star,
  Brain,
  Trophy,
  Gamepad2,
  Video,
  ClipboardCheck,
  BarChart3,
  ArrowRight,
  Calendar,
  Compass,
  MessageCircle,
  Gamepad,
  BookOpen,
} from 'lucide-react'
import {
  MoroccanGuideCharacter,
  GUIDE_CHARACTERS,
  type GuideCharacterId,
} from '@/components/characters/MoroccanGuides'
import { StudentLevelBar } from '@/components/gamification/StudentLevelBar'

interface StudentHeroBannerProps {
  prenom: string
  nom?: string
  parcoursActif: string
  quote: string
  dateJour: string
  starsBalance: number
}

const QUICK_ACCESS = [
  {
    to: '/student/game',
    title: 'Escape Game 3D',
    text: "Explore et apprends en t'amusant",
    icon: Gamepad2,
    tint: 'from-[#2F6BFF]/25 to-[#2F6BFF]/5 text-[#2F6BFF] dark:text-[#6EA0FF]',
  },
  {
    to: '/student/courses',
    title: 'Vidéos Interactives',
    text: 'Découvre les concepts autrement',
    icon: Video,
    tint: 'from-[#06B6D4]/25 to-[#06B6D4]/5 text-[#0891B2] dark:text-[#22D3EE]',
  },
  {
    to: '/student/missions',
    title: 'QCM & Défis',
    text: 'Teste tes connaissances',
    icon: ClipboardCheck,
    tint: 'from-[#6366F1]/25 to-[#6366F1]/5 text-[#4F46E5] dark:text-[#A5B4FC]',
  },
  {
    to: '/student/results',
    title: 'Suivi de Progression',
    text: 'Visualise tes progrès',
    icon: BarChart3,
    tint: 'from-[#8B5CF6]/25 to-[#8B5CF6]/5 text-[#7C3AED] dark:text-[#C4B5FD]',
  },
]

export const StudentHeroBanner: React.FC<StudentHeroBannerProps> = ({
  prenom,
  nom,
  parcoursActif,
  quote,
  dateJour,
  starsBalance,
}) => {
  const navigate = useNavigate()
  const [activeGuide, setActiveGuide] = useState<GuideCharacterId>('male')

  const fullName = [prenom, nom].filter(Boolean).join(' ')
  const guideQuote =
    activeGuide === 'male'
      ? `Prêt pour une nouvelle étape, ${prenom} ? Chaque salle validée te rapproche du rang supérieur !`
      : quote

  return (
    <section className="space-y-6">
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        {/* ── Colonne gauche : message d'accueil & actions ── */}
        <div className="lg:col-span-7 space-y-5 min-w-0 pt-2">
          <div className="flex flex-wrap items-center gap-3">
            <span className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full border border-[#F5B83D]/60 bg-[#F5B83D]/10 text-[#9A6B00] dark:text-[#FBD27A] text-xs font-bold">
              <GraduationCap className="w-4 h-4" />
              Plateforme d'apprentissage interactive
            </span>
            <span className="text-xs text-[var(--color-text-secondary)] flex items-center gap-1.5 font-medium">
              <Calendar className="w-3.5 h-3.5" /> {dateJour}
            </span>
          </div>

          <h1 className="text-4xl sm:text-5xl lg:text-[3.4rem] font-black leading-[1.05] tracking-tight text-[var(--color-text-primary)]">
            Apprends. Explore.
            <br />
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-[#2F6BFF] to-[#38BDF8] dark:from-[#4D9BFF] dark:to-[#7DD3FC]">
              Débloque ton
            </span>
            <br />
            <span className="relative inline-block text-transparent bg-clip-text bg-gradient-to-r from-[#F5B83D] to-[#E8920C]">
              potentiel.
              <span className="absolute left-0 right-0 -bottom-1 h-[5px] rounded-full bg-gradient-to-r from-[#F5B83D] to-transparent opacity-80" />
            </span>
          </h1>

          <p className="max-w-xl text-base text-[var(--color-text-secondary)] leading-relaxed">
            Bienvenue, <strong className="text-[var(--color-text-primary)]">{fullName}</strong>.{' '}
            <strong className="text-[var(--color-text-primary)]">QuestLearn AI</strong> transforme tes cours
            universitaires en une aventure interactive. Parcours des salles mystérieuses, résous des défis et
            progresse avec l'intelligence artificielle.
          </p>

          <div className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-[var(--ql-input-bg)] border border-[var(--ql-card-border)] text-xs font-semibold text-[var(--color-text-secondary)] max-w-full">
            <Compass className="w-4 h-4 text-[#2F6BFF] shrink-0" />
            <span className="truncate">{parcoursActif}</span>
          </div>

          {/* CTAs */}
          <div className="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-1">
            <button
              type="button"
              onClick={() => navigate('/student/learning-path')}
              className="inline-flex items-center justify-center gap-2.5 px-7 py-3.5 rounded-2xl text-sm font-extrabold text-[#1A1200] bg-gradient-to-r from-[#FBBF24] to-[#F5A524] hover:brightness-110 shadow-[0_12px_30px_-8px_rgba(245,165,36,0.6)] hover:-translate-y-0.5 transition-all cursor-pointer"
            >
              <Rocket className="w-4 h-4" />
              <span>Commencer l'aventure</span>
              <ArrowRight className="w-4 h-4" />
            </button>

            <button
              type="button"
              onClick={() => navigate('/student/game')}
              className="inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-2xl text-sm font-bold bg-[var(--ql-card-bg)] border border-[var(--ql-card-border)] hover:border-[#2F6BFF]/60 text-[var(--color-text-primary)] transition-all cursor-pointer shadow-sm"
            >
              <Play className="w-4 h-4 fill-current" />
              <span>Entrer dans l'Escape Game</span>
            </button>
          </div>

          {/* Chiffres clés */}
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-3 max-w-xl">
            <div className="flex items-center gap-3">
              <Star className="w-7 h-7 fill-[#F5B83D] text-[#F5B83D] shrink-0" />
              <div className="leading-tight">
                <p className="text-sm font-extrabold text-[#B7791F] dark:text-[#FBBF24]">{starsBalance} Étoiles</p>
                <p className="text-[11px] text-[var(--color-text-muted)]">Capital disponible</p>
              </div>
            </div>
            <div className="flex items-center gap-3">
              <Brain className="w-7 h-7 text-[#2F6BFF] dark:text-[#4D9BFF] shrink-0" />
              <div className="leading-tight">
                <p className="text-sm font-extrabold text-[#2F6BFF] dark:text-[#6EA0FF]">IA Adaptative</p>
                <p className="text-[11px] text-[var(--color-text-muted)]">Tutorat personnalisé</p>
              </div>
            </div>
            <div className="flex items-center gap-3">
              <Trophy className="w-7 h-7 text-[#F5B83D] shrink-0" />
              <div className="leading-tight">
                <p className="text-sm font-extrabold text-[#B7791F] dark:text-[#FBBF24]">5 Étapes Clés</p>
                <p className="text-[11px] text-[var(--color-text-muted)]">Cours → Escape Game</p>
              </div>
            </div>
          </div>
        </div>

        {/* ── Colonne droite : niveau actuel + guides ── */}
        <div className="lg:col-span-5 min-w-0 space-y-4">
          <StudentLevelBar variant="card" />

          <div className="rounded-3xl bg-[var(--ql-card-bg)] border border-[var(--ql-card-border)] shadow-[var(--ql-card-shadow)] p-4 backdrop-blur-md">
            <div className="rounded-2xl bg-[var(--ql-input-bg)] border border-[var(--ql-card-border)] px-3.5 py-2.5 mb-3">
              <div className="flex items-center justify-between gap-2 mb-1">
                <span className="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wider text-[var(--color-text-primary)]">
                  <span
                    className={`w-2 h-2 rounded-full ${activeGuide === 'male' ? 'bg-[#2F6BFF]' : 'bg-[#F5B83D]'}`}
                  />
                  {GUIDE_CHARACTERS[activeGuide].name}
                </span>
                <div className="flex items-center gap-1">
                  {(['male', 'female'] as const).map((id) => (
                    <button
                      key={id}
                      type="button"
                      onClick={() => setActiveGuide(id)}
                      className={`px-2 py-0.5 rounded-md text-[10px] font-bold transition-colors cursor-pointer ${
                        activeGuide === id
                          ? 'bg-[#2F6BFF]/15 text-[#2F6BFF] dark:text-[#6EA0FF]'
                          : 'text-[var(--color-text-muted)] hover:text-[var(--color-text-primary)]'
                      }`}
                    >
                      {id === 'male' ? 'Tarik' : 'Salma'}
                    </button>
                  ))}
                </div>
              </div>
              <p className="text-xs text-[var(--color-text-secondary)] leading-relaxed flex items-start gap-1.5">
                <MessageCircle className="w-3.5 h-3.5 text-[#2F6BFF] shrink-0 mt-0.5" />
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

            <div className="flex flex-wrap gap-2 mt-3">
              <button
                type="button"
                onClick={() => navigate('/student/rewards')}
                className="inline-flex items-center gap-2 px-3.5 py-2 rounded-full text-xs font-bold bg-[#0B1B4A] text-[#FFFFFF] border border-white/15 hover:brightness-125 transition cursor-pointer"
              >
                <Gamepad className="w-4 h-4 text-[#F5B83D]" /> Badges &amp; XP
              </button>
              <button
                type="button"
                onClick={() => navigate('/student/courses')}
                className="inline-flex items-center gap-2 px-3.5 py-2 rounded-full text-xs font-bold bg-gradient-to-r from-[#4F46E5] to-[#7C3AED] text-white hover:brightness-110 transition cursor-pointer"
              >
                <BookOpen className="w-4 h-4" /> Cours Numériques
              </button>
            </div>
          </div>
        </div>
      </div>

      {/* ── Accès rapides ── */}
      <div className="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {QUICK_ACCESS.map((item) => {
          const Icon = item.icon
          return (
            <button
              key={item.to}
              type="button"
              onClick={() => navigate(item.to)}
              className="group flex items-center gap-4 p-4 rounded-2xl text-left bg-[var(--ql-card-bg)] border border-[var(--ql-card-border)] shadow-[var(--ql-card-shadow)] hover:-translate-y-0.5 hover:border-[#2F6BFF]/50 transition-all cursor-pointer backdrop-blur-md"
            >
              <span className={`w-12 h-12 rounded-xl bg-gradient-to-br ${item.tint} flex items-center justify-center shrink-0`}>
                <Icon className="w-6 h-6" />
              </span>
              <span className="min-w-0 flex-1">
                <span className="block text-sm font-extrabold text-[var(--color-text-primary)]">{item.title}</span>
                <span className="block text-xs text-[var(--color-text-secondary)] leading-snug">{item.text}</span>
              </span>
              <span className="w-8 h-8 rounded-full border border-[var(--ql-card-border)] flex items-center justify-center text-[var(--color-text-secondary)] group-hover:bg-[#2F6BFF] group-hover:text-white group-hover:border-[#2F6BFF] transition-colors shrink-0">
                <ArrowRight className="w-4 h-4" />
              </span>
            </button>
          )
        })}
      </div>
    </section>
  )
}
