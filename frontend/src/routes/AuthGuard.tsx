import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'

/**
 * Garde d'authentification (AuthGuard)
 * Bloque l'accès aux pages protégées pour les utilisateurs non authentifiés
 * et mémorise l'URL d'origine pour redirection post-connexion.
 */
export const AuthGuard = () => {
  const { isAuthenticated, user } = useAuthStore()
  const location = useLocation()

  if (!isAuthenticated || !user) {
    return <Navigate to="/login" state={{ from: location }} replace />
  }

  return <Outlet />
}
