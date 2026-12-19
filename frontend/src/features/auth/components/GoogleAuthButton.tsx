import React from 'react'
import { APP_CONFIG } from '@/lib/constants'

/**
 * Bouton « Continuer avec Google » : simple lien vers l'endpoint Laravel
 * qui initie le flux OAuth (le secret client ne quitte jamais le serveur).
 * L'origine du frontend est transmise (return_url) pour que le retour OAuth
 * revienne sur la bonne adresse locale (ex. Vite :5173) ; le backend la
 * valide strictement avant de la mémoriser avec le state anti-CSRF.
 */
export const GoogleAuthButton: React.FC<{ label?: string }> = ({ label = 'Continuer avec Google' }) => {
  const returnUrl = typeof window !== 'undefined' ? `${window.location.origin}/auth/google/callback` : ''
  const href = `${APP_CONFIG.API_BASE_URL.replace(/\/$/, '')}/auth/google/redirect${returnUrl ? `?return_url=${encodeURIComponent(returnUrl)}` : ''}`

  return (
    <a
      href={href}
      className="flex w-full items-center justify-center gap-3 rounded-xl bg-white px-4 py-3 text-sm font-bold text-slate-700 shadow-sm ring-1 ring-black/10 transition hover:bg-slate-50"
    >
      <span
        aria-hidden="true"
        className="flex h-5 w-5 items-center justify-center rounded-full text-[13px] font-black leading-none"
        style={{
          color: '#4285F4',
          boxShadow: 'inset 0 0 0 2px #4285F4',
        }}
      >
        G
      </span>
      {label}
    </a>
  )
}
