import React from 'react'
import {
  BrainCircuit,
  SlidersHorizontal,
  BotMessageSquare,
  Puzzle,
  TrendingUp,
  Award,
} from 'lucide-react'

interface FeatureItem {
  title: string
  description: string
  tag: string
  icon: React.ComponentType<{ className?: string }>
  iconColor: string
  glowColor: string
}

const FEATURES: FeatureItem[] = [
  {
    title: "Apprentissage personnalisé grâce à l'IA",
    description:
      'Analyse intelligente de tes forces et points à consolider pour orienter tes révisions vers ce qui compte vraiment.',
    tag: 'Personnalisation',
    icon: BrainCircuit,
    iconColor: 'text-[#22D3EE] bg-[#06B6D4]/15 border-[#22D3EE]/30',
    glowColor: 'hover:border-[#22D3EE]/45',
  },
  {
    title: 'Difficulté adaptative',
    description:
      'Les défis et rappels pédagogiques s’ajustent à ta maîtrise des notions afin de maintenir un challenge stimulant sans blocage.',
    tag: 'Adaptatif',
    icon: SlidersHorizontal,
    iconColor: 'text-[#A78BFA] bg-[#8B5CF6]/15 border-[#A78BFA]/30',
    glowColor: 'hover:border-[#A78BFA]/45',
  },
  {
    title: 'Assistant pédagogique intelligent',
    description:
      'Pose tes questions à tout moment et obtiens des explications structurées, appuyées sur les contenus officiels de tes cours.',
    tag: 'Tuteur IA',
    icon: BotMessageSquare,
    iconColor: 'text-[#60A5FA] bg-[#3B82F6]/15 border-[#60A5FA]/30',
    glowColor: 'hover:border-[#60A5FA]/45',
  },
  {
    title: 'Défis et énigmes interactifs',
    description:
      'Des salles immersives avec missions séquentielles, QCM analytiques et indices gradués déductibles de ton capital d’étoiles.',
    tag: 'Escape Game',
    icon: Puzzle,
    iconColor: 'text-[#FBBF24] bg-[#F59E0B]/15 border-[#FBBF24]/30',
    glowColor: 'hover:border-[#FBBF24]/45',
  },
  {
    title: 'Système de progression',
    description:
      'Suis ton avancement par cours, chapitre, salle et score d’expérience (XP) avec un tableau de bord clair et motivant.',
    tag: 'Progression XP',
    icon: TrendingUp,
    iconColor: 'text-[#34D399] bg-[#10B981]/15 border-[#34D399]/30',
    glowColor: 'hover:border-[#34D399]/45',
  },
  {
    title: 'Badges et récompenses',
    description:
      'Débloque des distinctions visuelles et valorise chaque palier atteint tout au long de ton parcours universitaire.',
    tag: 'Récompenses',
    icon: Award,
    iconColor: 'text-[#F472B6] bg-[#EC4899]/15 border-[#F472B6]/30',
    glowColor: 'hover:border-[#F472B6]/45',
  },
]

export const HomeFeatures: React.FC = () => {
  return (
    <section
      id="fonctionnalites"
      className="relative py-20 sm:py-24 bg-[var(--hp-bg)] border-t border-white/5 overflow-hidden"
    >
      {/* Lueurs diffuses */}
      <div
        aria-hidden="true"
        className="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[620px] h-[360px] rounded-full bg-[#6366F1]/10 blur-[130px]"
      />

      <div className="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div className="ql-reveal text-center max-w-3xl mx-auto mb-14 space-y-4">
          <span className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#06B6D4]/15 border border-[#22D3EE]/35 text-[#22D3EE] text-xs font-bold uppercase tracking-wider">
            Fonctionnalités Clés
          </span>
          <h2 className="text-3xl sm:text-4xl lg:text-5xl font-black text-white tracking-tight">
            Une forge numérique conçue pour{' '}
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-[#6D3FE0] dark:from-[#A78BFA] via-[#0A7FC4] dark:via-[#22D3EE] to-[#D97706] dark:to-[#FBBF24]">
              réussir autrement
            </span>
          </h2>
          <p className="text-sm sm:text-base text-slate-300 leading-relaxed">
            L'alliance entre l'exigence académique universitaire, le suivi intelligent par IA et la
            motivation d'un univers de jeu immersif.
          </p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {FEATURES.map((feat, idx) => {
            const Icon = feat.icon
            return (
              <article
                key={feat.title}
                style={{ transitionDelay: `${idx * 65}ms` }}
                className={`ql-reveal group rounded-3xl bg-[var(--hp-surface)]/85 border border-white/10 p-7 backdrop-blur-md shadow-xl transition-all duration-300 hover:-translate-y-1 ${feat.glowColor}`}
              >
                <div className="flex items-start justify-between gap-3 mb-5">
                  <div
                    className={`w-12 h-12 rounded-2xl border flex items-center justify-center group-hover:scale-110 transition-transform ${feat.iconColor}`}
                  >
                    <Icon className="w-6 h-6" />
                  </div>
                  <span className="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-white/5 text-slate-300 border border-white/10">
                    {feat.tag}
                  </span>
                </div>

                <h3 className="text-lg font-extrabold text-white mb-2.5">{feat.title}</h3>
                <p className="text-sm text-slate-300/90 leading-relaxed">{feat.description}</p>
              </article>
            )
          })}
        </div>
      </div>
    </section>
  )
}
