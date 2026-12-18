import React from 'react'
import guideMaleImg from '@/assets/characters/guide-male.png'
import guideFemaleImg from '@/assets/characters/guide-female.png'
import { cn } from '@/lib/utils'

export type GuideCharacterId = 'male' | 'female'

export interface GuideCharacterProfile {
  id: GuideCharacterId
  name: string
  role: string
  traits: string[]
  accent: 'cyan' | 'purple'
  imageSrc: string
  alt: string
  defaultQuote: string
}

export const GUIDE_CHARACTERS: Record<GuideCharacterId, GuideCharacterProfile> = {
  male: {
    id: 'male',
    name: 'Tarik',
    role: 'Guide Exploration & Logique',
    traits: ['Exploration', 'Logique', 'Découverte'],
    accent: 'cyan',
    imageSrc: guideMaleImg,
    alt: 'Tarik, guide masculin marocain en djellaba futuriste bleu nuit et turquoise',
    defaultQuote:
      "Bienvenue à l'Académie ! Explore chaque salle, décrypte les énigmes logiques et trace ton propre chemin de maîtrise.",
  },
  female: {
    id: 'female',
    name: 'Salma',
    role: 'Guide Créativité & Intelligence IA',
    traits: ['Créativité', 'Intelligence', 'Curiosité'],
    accent: 'purple',
    imageSrc: guideFemaleImg,
    alt: 'Salma, guide féminine marocaine en caftan modernisé violet, turquoise et or',
    defaultQuote:
      "Chaque chapitre est une nouvelle quête ! L'IA adapte les défis à ton rythme pour transformer ta curiosité en étoiles.",
  },
}

export interface MoroccanGuideCharacterProps {
  character: GuideCharacterId
  size?: 'sm' | 'md' | 'lg' | 'xl'
  animated?: boolean
  active?: boolean
  speechBubble?: string
  showNameplate?: boolean
  onClick?: () => void
  className?: string
  imageClassName?: string
}

const SIZE_CLASSES: Record<NonNullable<MoroccanGuideCharacterProps['size']>, string> = {
  sm: 'h-36 sm:h-44',
  md: 'h-52 sm:h-60',
  lg: 'h-64 sm:h-72 lg:h-80',
  xl: 'h-72 sm:h-84 lg:h-[23rem]',
}

/**
 * Composant réutilisable représentant l'un des deux guides humains 3D marocains de QuestLearn AI.
 * Intègre respiration subtile, clignement/éclat lumineux discret, socle énergétique et bulle de dialogue optionnelle.
 */
export const MoroccanGuideCharacter: React.FC<MoroccanGuideCharacterProps> = ({
  character,
  size = 'lg',
  animated = true,
  active = false,
  speechBubble,
  showNameplate = true,
  onClick,
  className,
  imageClassName,
}) => {
  const profile = GUIDE_CHARACTERS[character]
  const isCyan = profile.accent === 'cyan'

  return (
    <div
      className={cn(
        'relative flex flex-col items-center select-none group min-w-0 w-full',
        onClick && 'cursor-pointer',
        className
      )}
      onClick={onClick}
      role={onClick ? 'button' : undefined}
      tabIndex={onClick ? 0 : undefined}
      onKeyDown={
        onClick
          ? (e) => {
              if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault()
                onClick()
              }
            }
          : undefined
      }
      aria-label={onClick ? `Écouter ${profile.name}, ${profile.role}` : undefined}
    >
      {/* Bulle de dialogue interactive */}
      {speechBubble && (
        <div
          className={cn(
            'relative z-20 mb-3 w-full max-w-[175px] sm:max-w-[250px] rounded-2xl px-3 py-2 sm:px-3.5 sm:py-2.5 text-xs leading-relaxed backdrop-blur-xl border shadow-xl transition-all duration-300',
            isCyan
              ? 'bg-[#0C152C]/90 border-[#22D3EE]/50 text-[#E0F2FE] shadow-[#06B6D4]/20'
              : 'bg-[#170F2E]/90 border-[#A78BFA]/50 text-[#EDE9FE] shadow-[#8B5CF6]/20'
          )}
        >
          <div className="flex items-center gap-1.5 mb-1">
            <span
              className={cn(
                'w-1.5 h-1.5 rounded-full animate-pulse',
                isCyan ? 'bg-[#22D3EE]' : 'bg-[#FBBF24]'
              )}
            />
            <span className="font-bold tracking-wide text-[11px] uppercase text-white">
              {profile.name}
            </span>
          </div>
          <p className="text-[11px] sm:text-xs text-slate-200 leading-snug">{speechBubble}</p>
          <span
            className={cn(
              'absolute -bottom-1.5 left-1/2 -translate-x-1/2 w-3 h-3 rotate-45 border-r border-b',
              isCyan
                ? 'bg-[#0C152C] border-[#22D3EE]/50'
                : 'bg-[#170F2E] border-[#A78BFA]/50'
            )}
          />
        </div>
      )}

      {/* Halo arrière du personnage */}
      <div className="relative flex items-end justify-center">
        <div
          className={cn(
            'absolute inset-x-4 top-6 bottom-6 rounded-full blur-2xl transition-opacity duration-500 pointer-events-none',
            isCyan
              ? 'bg-gradient-to-t from-[#06B6D4]/30 via-[#6366F1]/20 to-transparent'
              : 'bg-gradient-to-t from-[#8B5CF6]/35 via-[#F59E0B]/15 to-transparent',
            active ? 'opacity-100 scale-105' : 'opacity-65 group-hover:opacity-95'
          )}
        />

        {/* Conteneur animé (respiration + flottement subtil + transition hover) */}
        <div
          className={cn(
            'relative z-10 transition-transform duration-500 ease-out origin-bottom',
            animated && (character === 'male' ? 'ql-guide-breathe-male' : 'ql-guide-breathe-female'),
            active ? 'scale-[1.03]' : 'group-hover:scale-[1.02]'
          )}
        >
          <img
            src={profile.imageSrc}
            alt={profile.alt}
            draggable={false}
            className={cn(
              'w-auto object-contain drop-shadow-[0_18px_28px_rgba(4,8,24,0.85)]',
              SIZE_CLASSES[size],
              imageClassName
            )}
          />

          {/* Lueur de clignement/présence subtile sur l'accessoire tech */}
          <span
            aria-hidden="true"
            className={cn(
              'pointer-events-none absolute w-2.5 h-2.5 rounded-full blur-[1px] ql-guide-glint',
              character === 'male'
                ? 'top-[28%] right-[31%] bg-[#22D3EE]/80'
                : 'top-[32%] left-[21%] bg-[#FBBF24]/80'
            )}
          />
        </div>

        {/* Socle lumineux au sol */}
        <div
          aria-hidden="true"
          className={cn(
            'absolute -bottom-1.5 w-28 sm:w-44 h-5 rounded-full blur-[2px] border transition-all duration-300',
            isCyan
              ? 'bg-[#06B6D4]/20 border-[#22D3EE]/40 shadow-[0_0_24px_rgba(6,182,212,0.45)]'
              : 'bg-[#8B5CF6]/20 border-[#A78BFA]/40 shadow-[0_0_24px_rgba(139,92,246,0.45)]',
            active && 'scale-110'
          )}
        />
      </div>

      {/* Plaquette de nom style jeu vidéo */}
      {showNameplate && (
        <div
          className={cn(
            'mt-3 w-full max-w-[165px] sm:max-w-[210px] px-2.5 sm:px-3 py-1.5 rounded-xl border backdrop-blur-md text-center transition-all duration-300',
            active
              ? isCyan
                ? 'bg-[#0C152C]/95 border-[#22D3EE]/70 shadow-md shadow-[#06B6D4]/25'
                : 'bg-[#170F2E]/95 border-[#A78BFA]/70 shadow-md shadow-[#8B5CF6]/25'
              : 'bg-[#0B1124]/90 border-white/10 group-hover:border-white/25'
          )}
        >
          <div className="flex items-center justify-center gap-1.5">
            <span className="text-xs font-extrabold text-white tracking-wide">
              {profile.name}
            </span>
            <span
              className={cn(
                'text-[10px] font-bold px-1.5 py-0.5 rounded-md',
                isCyan
                  ? 'bg-[#06B6D4]/20 text-[#22D3EE]'
                  : 'bg-[#F59E0B]/20 text-[#FBBF24]'
              )}
            >
              {profile.traits[0]}
            </span>
          </div>
          <p className="text-[10px] text-slate-300/90 mt-0.5">{profile.role}</p>
        </div>
      )}
    </div>
  )
}
