import { Navigate, Outlet } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import type { UserRole } from '@/types/user.types'

export interface RoleGuardProps {
  allowedRoles: UserRole[]
}

/**
 * Garde de contrôle d'accès basé sur les rôles (RoleGuard / RBAC)
 * Redirige vers /403 si le rôle de l'utilisateur ne correspond pas aux privilèges requis.
 */
export const RoleGuard = ({ allowedRoles }: RoleGuardProps) => {
  const { user } = useAuthStore()

  if (!user || !allowedRoles.includes(user.role)) {
    return <Navigate to="/403" replace />
  }

  return <Outlet />
}
