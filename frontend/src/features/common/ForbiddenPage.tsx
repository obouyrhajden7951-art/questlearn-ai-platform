import { Link, useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { Card } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { ShieldAlert, ArrowLeft, Home } from 'lucide-react'

export const ForbiddenPage = () => {
  const { user } = useAuthStore()
  const navigate = useNavigate()

  const targetDashboard = user?.role === 'ADMIN' ? '/admin/dashboard' : '/student/dashboard'

  return (
    <div className="min-h-screen flex items-center justify-center p-4 bg-[#F8FAFC] dark:bg-[#050B24]">
      <Card className="max-w-md w-full text-center p-8 space-y-6">
        <div className="w-16 h-16 rounded-3xl bg-[#EF4444]/15 border border-[#EF4444]/30 flex items-center justify-center text-[#EF4444] mx-auto">
          <ShieldAlert className="w-8 h-8" />
        </div>

        <div>
          <span className="text-xs font-black tracking-widest text-[#EF4444] uppercase">Erreur 403</span>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white mt-1">
            Accès Restreint
          </h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-2">
            Votre profil actuel ne dispose pas des privilèges nécessaires pour consulter cette section.
          </p>
        </div>

        <div className="flex flex-col gap-2 pt-2">
          {user ? (
            <Button
              variant="primary"
              onClick={() => navigate(targetDashboard)}
              leftIcon={<Home className="w-4 h-4" />}
            >
              Retourner à mon Espace ({user.role})
            </Button>
          ) : (
            <Link to="/login">
              <Button variant="primary" className="w-full">
                Se connecter
              </Button>
            </Link>
          )}

          <Button
            variant="ghost"
            onClick={() => navigate(-1)}
            leftIcon={<ArrowLeft className="w-4 h-4" />}
          >
            Page précédente
          </Button>
        </div>
      </Card>
    </div>
  )
}
