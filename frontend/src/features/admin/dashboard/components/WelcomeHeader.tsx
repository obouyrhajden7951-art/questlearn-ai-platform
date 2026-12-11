/**
 * WelcomeHeader — QuestLearn AI Admin Dashboard
 * Phase 4 — Affiche le message de bienvenue personnalisé, la date, et les actions rapides d'en-tête
 */

import { Bell, UserPlus, Calendar } from 'lucide-react'
import { Link } from 'react-router-dom'
import { Button } from '@/components/ui/Button'
import { useAuthStore } from '@/stores/useAuthStore'

function formatDate(): string {
  return new Intl.DateTimeFormat('fr-FR', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  }).format(new Date())
}

function getGreeting(): string {
  const hour = new Date().getHours()
  if (hour < 12) return 'Bonjour'
  if (hour < 18) return 'Bon après-midi'
  return 'Bonsoir'
}

export const WelcomeHeader = ({ etudiantsActifs, alertes }: { etudiantsActifs?: number; alertes?: number }) => {
  const user = useAuthStore((s) => s.user)
  const displayName = user ? `${user.prenom} ${user.nom}` : 'Administrateur'
  const dateStr = formatDate()

  // Capitalize first letter
  const dateFormatted = dateStr.charAt(0).toUpperCase() + dateStr.slice(1)

  return (
    <div className="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
      <div className="space-y-1">
        <div className="flex items-center gap-2 text-xs font-semibold text-[#6C63FF] dark:text-[#8B5CF6] uppercase tracking-widest">
          <Calendar className="w-3.5 h-3.5" />
          <span>{dateFormatted}</span>
        </div>
        <h1 className="text-2xl sm:text-3xl font-black text-[#20243A] dark:text-white tracking-tight">
          {getGreeting()}, {displayName} 👋
        </h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 max-w-lg">
          Voici l'état de votre plateforme aujourd'hui.
          {etudiantsActifs !== undefined && <> {etudiantsActifs} étudiant{etudiantsActifs > 1 ? 's' : ''} actif{etudiantsActifs > 1 ? 's' : ''}.</>}
          {alertes !== undefined && alertes > 0 && <> {alertes} alerte{alertes > 1 ? 's' : ''} pédagogique{alertes > 1 ? 's' : ''} en attente.</>}
        </p>
      </div>

      <div className="flex items-center gap-2.5 shrink-0">
        <Link to="/admin/students">
          <Button
            variant="outline"
            size="sm"
            leftIcon={<Bell className="w-3.5 h-3.5" />}
            className="relative"
          >
            Notifications
            {alertes !== undefined && alertes > 0 && (
              <span className="absolute -top-1.5 -right-1.5 w-4 h-4 text-[9px] font-black bg-[#EF4444] text-white rounded-full flex items-center justify-center">
                {alertes}
              </span>
            )}
          </Button>
        </Link>
        <Link to="/admin/students">
          <Button variant="primary" size="sm" leftIcon={<UserPlus className="w-3.5 h-3.5" />}>
            Ajouter un étudiant
          </Button>
        </Link>
      </div>
    </div>
  )
}
