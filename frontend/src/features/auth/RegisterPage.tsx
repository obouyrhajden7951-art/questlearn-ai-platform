import { useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { authService } from '@/services/auth.service'
import { useAuthStore } from '@/stores/useAuthStore'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Input } from '@/components/ui/Input'
import { PasswordInput } from '@/components/ui/PasswordInput'
import { Button } from '@/components/ui/Button'
import { Alert } from '@/components/ui/Alert'
import { Sparkles, User, Mail, ArrowRight } from 'lucide-react'

const registerSchema = z
  .object({
    nom: z.string().min(2, 'Le nom doit comporter au moins 2 caractères'),
    prenom: z.string().min(2, 'Le prénom doit comporter au moins 2 caractères'),
    email: z.string().email('Adresse e-mail invalide'),
    motDePasse: z.string().min(8, 'Le mot de passe doit comporter au moins 8 caractères'),
    motDePasseConfirmation: z.string(),
  })
  .refine((data) => data.motDePasse === data.motDePasseConfirmation, {
    message: 'Les mots de passe ne correspondent pas',
    path: ['motDePasseConfirmation'],
  })

type RegisterFormValues = z.infer<typeof registerSchema>

export const RegisterPage = () => {
  const navigate = useNavigate()
  const { setAuth } = useAuthStore()
  const [errorMsg, setErrorMsg] = useState<string | null>(null)
  const [isLoading, setIsLoading] = useState(false)

  const {
    register,
    handleSubmit,
    formState: { errors },
  } = useForm<RegisterFormValues>({
    resolver: zodResolver(registerSchema),
  })

  const onSubmit = async (data: RegisterFormValues) => {
    setIsLoading(true)
    setErrorMsg(null)
    try {
      const response = await authService.register({
        ...data,
        role: 'ETUDIANT',
      })
      setAuth(response.utilisateur, response.token)
      navigate('/student/dashboard', { replace: true })
    } catch (err: unknown) {
      const error = err as { response?: { data?: { message?: string } } }
      setErrorMsg(error.response?.data?.message || "Erreur lors de l'inscription.")
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <div className="flex items-center justify-center min-h-[75vh] px-4 py-8">
      <Card className="max-w-md w-full p-6 sm:p-8 space-y-6 shadow-xl border-[#E2E8F0] dark:border-[#1B2B5E]">
        <CardHeader className="text-center p-0">
          <div className="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#6366F1] to-[#06B6D4] flex items-center justify-center text-white mx-auto mb-3 shadow-md shadow-[#6366F1]/20">
            <Sparkles className="w-6 h-6" />
          </div>
          <CardTitle className="text-2xl font-black text-[#0F172A] dark:text-white">
            Rejoindre QuestLearn AI
          </CardTitle>
          <CardDescription className="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
            Commencez avec 5 étoiles de dotation et lancez votre premier défi !
          </CardDescription>
        </CardHeader>

        <CardContent className="p-0">
          {errorMsg && (
            <Alert variant="error" className="mb-4">
              {errorMsg}
            </Alert>
          )}

          <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
            <div className="grid grid-cols-2 gap-3">
              <Input
                label="Prénom"
                placeholder="Alex"
                leftIcon={<User className="w-4 h-4" />}
                error={errors.prenom?.message}
                {...register('prenom')}
              />
              <Input
                label="Nom"
                placeholder="Dupont"
                error={errors.nom?.message}
                {...register('nom')}
              />
            </div>

            <Input
              label="Adresse Email"
              type="email"
              placeholder="alex.dupont@etudiant.fr"
              leftIcon={<Mail className="w-4 h-4" />}
              error={errors.email?.message}
              {...register('email')}
            />

            <PasswordInput
              label="Mot de passe"
              placeholder="••••••••"
              error={errors.motDePasse?.message}
              {...register('motDePasse')}
            />

            <PasswordInput
              label="Confirmation"
              placeholder="••••••••"
              error={errors.motDePasseConfirmation?.message}
              {...register('motDePasseConfirmation')}
            />

            <Button
              type="submit"
              variant="accent"
              className="w-full mt-2 font-bold"
              size="lg"
              isLoading={isLoading}
              rightIcon={<ArrowRight className="w-4 h-4" />}
            >
              Créer mon compte Étudiant
            </Button>
          </form>

          <div className="text-center mt-6 text-xs text-gray-500">
            Déjà inscrit ?{' '}
            <Link to="/login" className="text-[#6366F1] hover:underline font-bold">
              Se connecter
            </Link>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
