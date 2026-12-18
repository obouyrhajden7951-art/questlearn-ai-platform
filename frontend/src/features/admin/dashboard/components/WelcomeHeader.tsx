/**
 * WelcomeHeader — QuestLearn AI Admin Dashboard
 * Bandeau d'information (date + état système), salutation et accès aux détails.
 */

import { Info, ArrowRight, RefreshCw } from 'lucide-react'
import { Link } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { cn } from '@/lib/utils'

function formatDate(): string {
  const d = new Intl.DateTimeFormat('fr-FR', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  }).format(new Date())
  return d.charAt(0).toUpperCase() + d.slice(1)
}

interface WelcomeHeaderProps {
  /** true : les données du tableau de bord se sont chargées ; false : erreur de chargement */
  systemOk?: boolean
  source?: 'api' | 'mock'
  lastRefresh?: Date | null
  isLoading?: boolean
  onRefresh?: () => void
}

export const WelcomeHeader = ({
  systemOk = true,
  source = 'api',
  lastRefresh,
  isLoading,
  onRefresh,
}: WelcomeHeaderProps) => {
  const user = useAuthStore((s) => s.user)
  const displayName = user?.prenom || 'Administrateur'

  return (
    <div className="space-y-5">
      {/* Bandeau : date + état du système */}
      <div className="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-2xl px-4 py-3 bg-[#2F6BFF]/10 dark:bg-[#2F6BFF]/12 border border-[#2F6BFF]/15">
        <span className="flex items-center gap-2.5 text-sm font-semibold text-[var(--color-text-primary)]">
          <span className="w-6 h-6 rounded-full bg-[#2F6BFF] text-white flex items-center justify-center shrink-0">
            <Info className="w-3.5 h-3.5" />
          </span>
          Aujourd'hui : {formatDate()}
        </span>

        <span className="ml-auto flex items-center gap-3 text-xs font-semibold text-[var(--color-text-secondary)]">
          {source === 'mock' && (
            <span className="px-2 py-0.5 rounded-full bg-[#F59E0B]/15 text-[#B45309] dark:text-[#FBBF24] border border-[#F59E0B]/30">
              Données de démonstration
            </span>
          )}
          {lastRefresh && (
            <span className="hidden sm:inline text-[var(--color-text-muted)]">
              Mis à jour à {lastRefresh.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })}
            </span>
          )}
          {onRefresh && (
            <button
              type="button"
              onClick={onRefresh}
              aria-label="Rafraîchir les données"
              className="p-1 rounded-lg hover:bg-[#2F6BFF]/15 text-[var(--color-text-secondary)] cursor-pointer"
            >
              <RefreshCw className={cn('w-3.5 h-3.5', isLoading && 'animate-spin')} />
            </button>
          )}
          <span className="flex items-center gap-2">
            <span className={cn('w-2 h-2 rounded-full', systemOk ? 'bg-[#22C55E] shadow-[0_0_8px_#22C55E]' : 'bg-[#EF4444]')} />
            {systemOk ? 'Système opérationnel' : 'Données indisponibles'}
          </span>
        </span>
      </div>

      {/* Salutation */}
      <div className="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div className="space-y-1">
          <h1 className="text-3xl sm:text-4xl font-black text-[var(--color-text-primary)] tracking-tight">
            Bonjour, {displayName} <span aria-hidden="true">👋</span>
          </h1>
          <p className="text-sm sm:text-base text-[var(--color-text-secondary)]">
            Voici l'état actuel de votre plateforme QuestLearn AI
          </p>
        </div>

        <Link
          to="/admin/statistics"
          className="inline-flex items-center gap-2 self-start sm:self-auto px-5 py-2.5 rounded-full text-sm font-semibold border border-[var(--ql-card-border)] bg-[var(--ql-card-bg)] text-[#2F6BFF] dark:text-[#6EA0FF] hover:border-[#2F6BFF]/60 shadow-sm transition-colors"
        >
          Voir plus de détails <ArrowRight className="w-4 h-4" />
        </Link>
      </div>
    </div>
  )
}
