import { useEffect, useRef, useState } from 'react'
import { Link } from 'react-router-dom'
import { storageService } from '@/services/storage.service'
import { authService } from './services/authService'
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Alert } from '@/components/ui/Alert'
import { Gamepad2, Loader2 } from 'lucide-react'

const ERROR_MESSAGES: Record<string, string> = {
  google_not_configured: 'La connexion Google n’est pas encore configurée sur ce serveur (identifiants Google manquants côté administrateur). Utilisez l’e-mail et le mot de passe ci-dessous.',
  google_refusee: 'La connexion Google a été annulée. Réessayez ou utilisez l’e-mail et le mot de passe.',
  state_invalide: 'La connexion Google a expiré avant la confirmation. Veuillez réessayer.',
  code_manquant: 'La connexion Google est incomplète. Veuillez réessayer.',
  echange_token: 'Google n’a pas pu valider l’échange de connexion. Veuillez réessayer dans un instant.',
  profil_indisponible: 'Le profil Google est momentanément indisponible. Veuillez réessayer dans un instant.',
  email_non_verifie: 'L’adresse e-mail Google n’est pas vérifiée par Google : connexion refusée pour votre sécurité.',
  compte_desactive: 'Ce compte est désactivé. Contactez votre administrateur.',
}

/**
 * Page de retour OAuth Google : le token Sanctum arrive dans le fragment d'URL (#token=…),
 * il est stocké localement puis la session est reconstituée (/auth/me) avant redirection
 * vers le tableau de bord du rôle. Aucune donnée fictive : en cas d'erreur, message explicite.
 */
export const AuthGoogleCallbackPage = () => {
  const [error, setError] = useState<string | null>(null)
  const startedRef = useRef(false)

  useEffect(() => {
    if (startedRef.current) return
    startedRef.current = true

    const params = new URLSearchParams(window.location.hash.replace(/^#/, ''))
    const token = params.get('token')
    const errorCode = params.get('error')

    if (errorCode) {
      setError(ERROR_MESSAGES[errorCode] ?? 'La connexion Google a échoué. Veuillez réessayer.')
      return
    }
    if (!token) {
      setError('La connexion Google est incomplète : aucun jeton reçu. Veuillez réessayer.')
      return
    }

    storageService.setToken(token, true)
    authService
      .restoreSession()
      .then((session) => {
        if (!session) {
          storageService.clearAll()
          setError('La session Google n’a pas pu être établie. Veuillez réessayer.')
          return
        }
        window.location.href = session.utilisateur.role === 'ADMIN' ? '/admin/dashboard' : '/student/dashboard'
      })
      .catch(() => {
        storageService.clearAll()
        setError('La session Google n’a pas pu être établie. Veuillez réessayer.')
      })
  }, [])

  return (
    <div className="min-h-screen flex items-center justify-center p-4 bg-[#F8FAFC] dark:bg-[#0B0F19]">
      <Card className="max-w-md w-full p-6 sm:p-8 space-y-6 shadow-xl border-[#E2E8F0] dark:border-[#1F2937]">
        <CardHeader className="text-center p-0">
          <div className="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#6366F1] to-[#8B5CF6] flex items-center justify-center text-white mx-auto mb-3 shadow-md shadow-[#6366F1]/20">
            <Gamepad2 className="w-6 h-6" />
          </div>
          <CardTitle className="text-2xl font-black text-[#0F172A] dark:text-white">
            Connexion Google
          </CardTitle>
        </CardHeader>
        <CardContent className="p-0">
          {error ? (
            <div className="space-y-4">
              <Alert variant="error" title="Connexion Google impossible">
                <p className="text-xs">{error}</p>
              </Alert>
              <div className="flex gap-2">
                <Link to="/login" className="flex-1">
                  <Button variant="primary" className="w-full">Se connecter par e-mail</Button>
                </Link>
                <Link to="/forgot-password" className="flex-1">
                  <Button variant="secondary" className="w-full">Mot de passe oublié ?</Button>
                </Link>
              </div>
            </div>
          ) : (
            <div className="flex items-center justify-center gap-2 py-6 text-sm text-gray-500">
              <Loader2 className="w-4 h-4 animate-spin" />
              <span>Connexion à Google en cours…</span>
            </div>
          )}
        </CardContent>
      </Card>
    </div>
  )
}
