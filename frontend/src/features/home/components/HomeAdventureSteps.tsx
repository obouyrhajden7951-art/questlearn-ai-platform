import React from 'react'
import { Compass, BookOpen, Puzzle, Swords, Star } from 'lucide-react'

interface AdventureStep {
  number: string
  title: string
  description: string
  reward: string
  icon: React.ComponentType<{ className?: string }>
  accentClass: string
  borderHoverClass: string
  badgeClass: string
}

const ADVENTURE_STEPS: AdventureStep[] = [
  {
    number: '01',
    title: "Découvre ton univers d'apprentissage",
    description:
      'Entre dans une académie futuriste structurée en parcours clairs, avec ton profil et tes objectifs visibles dès le départ.',
    reward: 'Niveau 1 • Accueil',
    icon: Compass,
    accentClass: 'from-[#06B6D4]/25 to-[#6366F1]/25 text-[#22D3EE]',
    borderHoverClass: 'hover:border-[#22D3EE]/60 hover:shadow-[#06B6D4]/20',
    badgeClass: 'bg-[#06B6D4]/15 text-[#22D3EE] border-[#22D3EE]/30',
  },
  {
    number: '02',
    title: 'Explore les cours et les chapitres',
    description:
      'Maîtrise les concepts fondamentaux grâce à des chapitres organisés, des leçons claires et des supports téléchargeables.',
    reward: 'Savoir • Chapitres',
    icon: BookOpen,
    accentClass: 'from-[#6366F1]/25 to-[#8B5CF6]/25 text-[#A5B4FC]',
    borderHoverClass: 'hover:border-[#6366F1]/60 hover:shadow-[#6366F1]/20',
    badgeClass: 'bg-[#6366F1]/15 text-[#A5B4FC] border-[#6366F1]/30',
  },
  {
    number: '03',
    title: 'Résous des énigmes et des quiz',
    description:
      "Pénètre dans les salles de l'Escape Game pédagogique, teste ta compréhension et débloque chaque porte par ta réflexion.",
    reward: 'Énigmes • Salles',
    icon: Puzzle,
    accentClass: 'from-[#8B5CF6]/25 to-[#EC4899]/20 text-[#C4B5FD]',
    borderHoverClass: 'hover:border-[#8B5CF6]/60 hover:shadow-[#8B5CF6]/20',
    badgeClass: 'bg-[#8B5CF6]/15 text-[#C4B5FD] border-[#8B5CF6]/30',
  },
  {
    number: '04',
    title: 'Relève des défis',
    description:
      'Passe à la pratique avec des défis individuels ou de groupe évalués avec précision et accompagnés d’indices gradués.',
    reward: 'Défis • Maîtrise',
    icon: Swords,
    accentClass: 'from-[#06B6D4]/25 to-[#10B981]/20 text-[#34D399]',
    borderHoverClass: 'hover:border-[#10B981]/60 hover:shadow-[#10B981]/20',
    badgeClass: 'bg-[#10B981]/15 text-[#34D399] border-[#10B981]/30',
  },
  {
    number: '05',
    title: 'Gagne des étoiles et débloque des récompenses',
    description:
      'Accumule des étoiles, monte en niveau d’expérience, débloque des badges d’honneur et suis ton évolution continue.',
    reward: 'Étoiles & Badges',
    icon: Star,
    accentClass: 'from-[#F59E0B]/30 to-[#FBBF24]/20 text-[#FBBF24]',
    borderHoverClass: 'hover:border-[#FBBF24]/60 hover:shadow-[#F59E0B]/25',
    badgeClass: 'bg-[#F59E0B]/15 text-[#FBBF24] border-[#FBBF24]/30',
  },
]

export const HomeAdventureSteps: React.FC = () => {
  return (
    <section
      id="experience"
      className="relative py-20 sm:py-24 bg-[var(--hp-surface)] border-t border-white/5 overflow-hidden"
    >
      <div className="absolute inset-0 ql-moroccan-lattice opacity-35 pointer-events-none" />
      <div className="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {/* En-tête de section */}
        <div className="ql-reveal text-center max-w-3xl mx-auto mb-14 space-y-4">
          <span className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#8B5CF6]/15 border border-[#8B5CF6]/35 text-[#C4B5FD] text-xs font-bold uppercase tracking-wider">
            Comment ça marche ?
          </span>
          <h2 className="text-3xl sm:text-4xl lg:text-5xl font-black text-white tracking-tight">
            Les 5 étapes de ton{' '}
            <span className="text-transparent bg-clip-text bg-gradient-to-r from-[#0A7FC4] dark:from-[#22D3EE] to-[#D97706] dark:to-[#FBBF24]">
              aventure pédagogique
            </span>
          </h2>
          <p className="text-sm sm:text-base text-slate-300 leading-relaxed">
            Chaque étape te rapproche de la maîtrise complète : apprends les bases, entre dans
            l'arène des énigmes et transforme tes efforts en récompenses concrètes.
          </p>
        </div>

        {/* Cartes des 5 étapes style jeu vidéo */}
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-5">
          {ADVENTURE_STEPS.map((step, index) => {
            const Icon = step.icon
            return (
              <article
                key={step.number}
                style={{ transitionDelay: `${index * 70}ms` }}
                className={`ql-reveal group relative rounded-3xl bg-gradient-to-b from-[var(--hp-surface)]/90 to-[var(--hp-surface)]/95 border border-white/10 p-6 flex flex-col justify-between shadow-lg transition-all duration-300 hover:-translate-y-1.5 ${step.borderHoverClass}`}
              >
                <div>
                  {/* En-tête quête */}
                  <div className="flex items-center justify-between mb-5">
                    <div
                      className={`w-12 h-12 rounded-2xl bg-gradient-to-br ${step.accentClass} border border-white/10 flex items-center justify-center group-hover:scale-110 transition-transform`}
                    >
                      <Icon className="w-6 h-6" />
                    </div>
                    <span className="font-mono text-2xl font-black text-white/15 group-hover:text-white/35 transition-colors">
                      {step.number}
                    </span>
                  </div>

                  <h3 className="text-base font-extrabold text-white mb-2.5 leading-snug">
                    {step.title}
                  </h3>
                  <p className="text-xs sm:text-sm text-slate-300/90 leading-relaxed">
                    {step.description}
                  </p>
                </div>

                {/* Pied de carte */}
                <div className="mt-6 pt-4 border-t border-white/10 flex items-center justify-between">
                  <span
                    className={`inline-flex items-center px-2.5 py-1 rounded-lg border text-[11px] font-bold ${step.badgeClass}`}
                  >
                    {step.reward}
                  </span>
                  <span className="text-[11px] font-semibold text-slate-400">
                    Étape {index + 1}/5
                  </span>
                </div>
              </article>
            )
          })}
        </div>
      </div>
    </section>
  )
}
