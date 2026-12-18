import React from 'react'
import { Cpu, Server, Network, Code2, Shield, Sparkles, Bot } from 'lucide-react'

export type RoomThemeKey = 'architecture' | 'os' | 'network' | 'programming' | 'security' | 'ai'

export function inferRoomTheme(title: string): RoomThemeKey {
  const lower = title.toLowerCase()
  if (lower.includes('architecture') || lower.includes('binaire') || lower.includes('assembleur') || lower.includes('matériel')) {
    return 'architecture'
  }
  if (lower.includes('système') || lower.includes('exploitation') || lower.includes('os') || lower.includes('linux')) {
    return 'os'
  }
  if (lower.includes('réseau') || lower.includes('protocole') || lower.includes('tcp')) {
    return 'network'
  }
  if (lower.includes('programmation') || lower.includes('algorithm') || lower.includes('python') || lower.includes('code')) {
    return 'programming'
  }
  return 'security'
}

const THEME_CONFIG: Record<
  RoomThemeKey,
  {
    gradient: string
    border: string
    accentText: string
    iconBg: string
    badgeLabel: string
    Icon: React.FC<{ className?: string }>
  }
> = {
  architecture: {
    gradient: 'from-[#0F1B44] via-[#13183D] to-[#080E24]',
    border: 'border-[#22D3EE]/35',
    accentText: 'text-[#22D3EE]',
    iconBg: 'bg-[#06B6D4]/20 text-[#22D3EE] border-[#22D3EE]/40',
    badgeLabel: 'Architecture des ordinateurs',
    Icon: Cpu,
  },
  os: {
    gradient: 'from-[#1B123E] via-[#121636] to-[#080E24]',
    border: 'border-[#A78BFA]/35',
    accentText: 'text-[#C4B5FD]',
    iconBg: 'bg-[#8B5CF6]/20 text-[#C4B5FD] border-[#A78BFA]/40',
    badgeLabel: "Systèmes d'exploitation",
    Icon: Server,
  },
  network: {
    gradient: 'from-[#0C243C] via-[#10183A] to-[#070C20]',
    border: 'border-[#38BDF8]/35',
    accentText: 'text-[#38BDF8]',
    iconBg: 'bg-[#0EA5E9]/20 text-[#38BDF8] border-[#38BDF8]/40',
    badgeLabel: 'Réseaux informatiques',
    Icon: Network,
  },
  programming: {
    gradient: 'from-[#261910] via-[#141736] to-[#080E24]',
    border: 'border-[#FBBF24]/35',
    accentText: 'text-[#FBBF24]',
    iconBg: 'bg-[#F59E0B]/20 text-[#FBBF24] border-[#FBBF24]/40',
    badgeLabel: 'Programmation',
    Icon: Code2,
  },
  security: {
    gradient: 'from-[#16133B] via-[#0F1938] to-[#080E24]',
    border: 'border-[#6366F1]/35',
    accentText: 'text-[#A5B4FC]',
    iconBg: 'bg-[#6366F1]/20 text-[#A5B4FC] border-[#6366F1]/40',
    badgeLabel: 'Cybersécurité & IA',
    Icon: Shield,
  },
  ai: {
    gradient: 'from-[#1C1240] via-[#121636] to-[#080E24]',
    border: 'border-[#8B5CF6]/35',
    accentText: 'text-[#C4B5FD]',
    iconBg: 'bg-[#8B5CF6]/20 text-[#C4B5FD] border-[#A78BFA]/40',
    badgeLabel: 'Intelligence artificielle',
    Icon: Bot,
  },
}

interface RoomIllustrationProps {
  title: string
  theme?: RoomThemeKey
  locked?: boolean
  className?: string
}

/**
 * Illustration vectorielle futuriste d'inspiration marocaine pour chaque salle / cours.
 */
export const RoomIllustration: React.FC<RoomIllustrationProps> = ({
  title,
  theme,
  locked = false,
  className = 'h-36',
}) => {
  const key = theme || inferRoomTheme(title)
  const cfg = THEME_CONFIG[key]
  const Icon = cfg.Icon

  return (
    <div
      className={`relative w-full overflow-hidden rounded-2xl bg-gradient-to-br ${cfg.gradient} border ${cfg.border} flex items-center justify-center ${
        locked ? 'grayscale-[55%] opacity-80' : ''
      } ${className}`}
    >
      {/* Motif géométrique zellige */}
      <div className="absolute inset-0 ql-moroccan-lattice opacity-60" />

      {/* Arche marocaine lumineuse */}
      <svg
        viewBox="0 0 280 120"
        className="absolute inset-0 w-full h-full opacity-35 pointer-events-none"
        preserveAspectRatio="none"
        aria-hidden="true"
      >
        <path
          d="M 40 120 L 40 58 Q 40 16 140 16 Q 240 16 240 58 L 240 120"
          fill="none"
          stroke="currentColor"
          strokeWidth="1.5"
          className={cfg.accentText}
        />
        <circle cx="140" cy="62" r="38" fill="none" stroke="currentColor" strokeDasharray="4 4" className={cfg.accentText} />
      </svg>

      {/* Emblème central */}
      <div className="relative z-10 flex flex-col items-center gap-2 px-4 text-center">
        <div
          className={`w-12 h-12 rounded-2xl border flex items-center justify-center shadow-lg ${cfg.iconBg}`}
        >
          <Icon className="w-6 h-6" />
        </div>
        <span className="inline-flex items-center gap-1 text-[10px] font-extrabold uppercase tracking-wider px-2.5 py-0.5 rounded-full bg-[var(--ql-panel)] border border-white/10 text-slate-200">
          <Sparkles className="w-2.5 h-2.5 text-[#FBBF24]" />
          {cfg.badgeLabel}
        </span>
      </div>
    </div>
  )
}
