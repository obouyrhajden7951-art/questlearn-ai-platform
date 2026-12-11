import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { forgotPasswordSchema, type ForgotPasswordFormValues } from './validation/auth.schema'
import { authService } from './services/authService'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { Button } from '@/components/ui/Button'
import { Alert } from '@/components/ui/Alert'
import { Badge } from '@/components/ui/Badge'
import { Mail, ArrowLeft, Gamepad2, Info } from 'lucide-react'

export const ForgotPasswordPage = () => {
  const [isSubmitted, setIsSubmitted] = useState(false)
  const [submittedEmail, setSubmittedEmail] = useState('')
  const [isLoading, setIsLoading] = useState(false)
  const [submitError, setSubmitError] = useState<string | null>(null)

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<ForgotPasswordFormValues>({
    resolver: zodResolver(forgotPasswordSchema),
  })

  const onSubmit = async (data: ForgotPasswordFormValues) => {
    setIsLoading(true)
    setSubmitError(null)
    try {
      await authService.requestPasswordReset(data.email)
      setSubmittedEmail(data.email)
      setIsSubmitted(true)
    } catch (err) {
      setSubmitError(err instanceof Error ? err.message : 'Impossible d’envoyer l’e-mail de réinitialisation. Réessayez dans un instant.')
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <div className="min-h-screen flex items-center justify-center p-4 bg-[#F8FAFC] dark:bg-[#0B0F19]">
      <Card className="max-w-md w-full p-6 sm:p-8 space-y-6 shadow-xl border-[#E2E8F0] dark:border-[#1F2937]">
        <CardHeader className="text-center p-0">
          <div className="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#6366F1] to-[#8B5CF6] flex items-center justify-center text-white mx-auto mb-3 shadow-md shadow-[#6366F1]/20">
            <Gamepad2 className="w-6 h-6" />
          </div>
          <CardTitle className="text-2xl font-black text-[#0F172A] dark:text-white">
            Récupération de mot de passe
          </CardTitle>
          <CardDescription className="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
            Indiquez l'adresse email de votre compte pour réinitialiser vos accès d'apprentissage.
          </CardDescription>
        </CardHeader>

        <CardContent className="p-0">
          {isSubmitted ? (
            <div className="space-y-4">
              <Alert variant="info" title="Demande envoyée">
                <p className="text-xs text-gray-600 dark:text-gray-300">
                  Si un compte existe pour <strong>{submittedEmail}</strong>, un lien de réinitialisation vient d’être envoyé à cette adresse (validité limitée).
                </p>
                <p className="text-[11px] text-gray-400 mt-1.5 flex items-center gap-1 italic">
                  <Info className="w-3.5 h-3.5 shrink-0" />
                  Pensez à vérifier vos courriers indésirables. Le lien ne peut être utilisé qu’une seule fois.
                </p>
              </Alert>

              <Link to="/login" className="block w-full">
                <Button variant="secondary" className="w-full" leftIcon={<ArrowLeft className="w-4 h-4" />}>
                  Retourner à la connexion
                </Button>
              </Link>
            </div>
          ) : (
            <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
              <Input
                label="Adresse Email"
                type="email"
                autoComplete="email"
                placeholder="ex: student@questlearn.test"
                leftIcon={<Mail className="w-4 h-4" />}
                error={errors.email?.message}
                {...register('email')}
              />

              {submitError && (
                <Alert variant="error" title="Envoi impossible">
                  <p className="text-xs">{submitError}</p>
                </Alert>
              )}

              <Button
                type="submit"
                variant="primary"
                className="w-full"
                size="lg"
                isLoading={isLoading}
              >
                Envoyer les instructions
              </Button>

              <div className="text-center pt-2">
                <Link
                  to="/login"
                  className="text-xs font-semibold text-[#6366F1] hover:underline inline-flex items-center gap-1.5"
                >
                  <ArrowLeft className="w-3.5 h-3.5" />
                  <span>Retour à la page de connexion</span>
                </Link>
              </div>
            </form>
          )}
        </CardContent>
      </Card>
    </div>
  )
}
