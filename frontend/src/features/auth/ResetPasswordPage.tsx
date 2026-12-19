import { useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { resetPasswordSchema, type ResetPasswordFormValues } from './validation/auth.schema'
import { authService } from './services/authService'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Button } from '@/components/ui/Button'
import { Alert } from '@/components/ui/Alert'
import { ArrowLeft, Gamepad2, KeyRound } from 'lucide-react'
import { ThemeToggle } from '@/components/layout/ThemeToggle'

export const ResetPasswordPage = () => {
  const [searchParams] = useSearchParams()
  const [isLoading, setIsLoading] = useState(false)
  const [submitError, setSubmitError] = useState<string | null>(null)
  const [success, setSuccess] = useState(false)
  const token = searchParams.get('token') ?? ''
  const email = searchParams.get('email') ?? ''

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<ResetPasswordFormValues>({
    resolver: zodResolver(resetPasswordSchema),
  })

  const onSubmit = async (data: ResetPasswordFormValues) => {
    setIsLoading(true)
    setSubmitError(null)
    try {
      await authService.resetPassword({
        token,
        email,
        password: data.password,
        password_confirmation: data.password_confirmation,
      })
      setSuccess(true)
    } catch (error) {
      setSubmitError(error instanceof Error ? error.message : 'Le lien est invalide ou expiré.')
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <div className="relative min-h-screen flex items-center justify-center p-4 bg-[#EEF3FF] dark:bg-[#050B24]">
      <div className="absolute top-4 right-4 z-10">
        <ThemeToggle variant="segmented" />
      </div>
      <Card className="max-w-md w-full p-6 sm:p-8 space-y-6 shadow-xl border-[#E2E8F0] dark:border-[#1B2B5E]">
        <CardHeader className="text-center p-0">
          <div className="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#6366F1] to-[#8B5CF6] flex items-center justify-center text-white mx-auto mb-3 shadow-md shadow-[#6366F1]/20">
            <Gamepad2 className="w-6 h-6" />
          </div>
          <CardTitle className="text-2xl font-black text-[#0F172A] dark:text-white">
            Nouveau mot de passe
          </CardTitle>
          <CardDescription className="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
            Choisissez un mot de passe d’au moins 12 caractères pour {email || 'votre compte'}.
          </CardDescription>
        </CardHeader>

        <CardContent className="p-0">
          {!token || !email ? (
            <div className="space-y-4">
              <Alert variant="error" title="Lien incomplet">
                <p className="text-xs">Ce lien est incomplet. Demandez-en un nouveau.</p>
              </Alert>
              <Link to="/forgot-password" className="block w-full">
                <Button variant="secondary" className="w-full">Demander un nouveau lien</Button>
              </Link>
            </div>
          ) : success ? (
            <div className="space-y-4">
              <Alert variant="success" title="Mot de passe modifié">
                <p className="text-xs">Vous pouvez maintenant vous connecter avec votre nouveau mot de passe.</p>
              </Alert>
              <Link to="/login" className="block w-full">
                <Button variant="primary" className="w-full" leftIcon={<ArrowLeft className="w-4 h-4" />}>
                  Retour à la connexion
                </Button>
              </Link>
            </div>
          ) : (
            <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
              <Input
                label="Nouveau mot de passe"
                type="password"
                autoComplete="new-password"
                leftIcon={<KeyRound className="w-4 h-4" />}
                error={errors.password?.message}
                {...register('password')}
              />
              <Input
                label="Confirmer le mot de passe"
                type="password"
                autoComplete="new-password"
                leftIcon={<KeyRound className="w-4 h-4" />}
                error={errors.password_confirmation?.message}
                {...register('password_confirmation')}
              />
              {submitError && (
                <Alert variant="error" title="Réinitialisation impossible">
                  <p className="text-xs">{submitError}</p>
                </Alert>
              )}
              <Button type="submit" variant="primary" className="w-full" size="lg" isLoading={isLoading}>
                Réinitialiser mon mot de passe
              </Button>
            </form>
          )}
        </CardContent>
      </Card>
    </div>
  )
}
