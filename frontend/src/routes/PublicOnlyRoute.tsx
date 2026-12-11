import { Navigate, Outlet } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'

/**
 * Garde interdisant l'accès aux pages publiques d'authentification (/login, /forgot-password)
 * aux utilisateurs déjà connectés, en les redirigeant automatiquement vers leur tableau de bord.
 */
export const PublicOnlyRoute = () => {
  const { isAuthenticated, user } = useAuthStore()

  if (isAuthenticated && user) {
    if (user.role === 'ADMIN') {
      return <Navigate to="/admin/dashboard" replace />
    }
    return <Navigate to="/student/dashboard" replace />
  }

  return <Outlet />
}
