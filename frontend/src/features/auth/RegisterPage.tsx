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
import { Sparkles, User, Mail, ArrowRight, Phone, GraduationCap, Building2, Clock } from 'lucide-react'

const registerSchema = z
  .object({
    nom: z.string().min(2, 'Le nom doit comporter au moins 2 caractères'),
    prenom: z.string().min(2, 'Le prénom doit comporter au moins 2 caractères'),
    email: z.string().email('Adresse e-mail invalide'),
    telephone: z.string().max(30, 'Numéro trop long').optional(),
    niveauEtude: z.string().max(100, 'Niveau trop long').optional(),
    etablissement: z.string().max(150, 'Établissement trop long').optional(),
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
  const [pendingMessage, setPendingMessage] = useState<string | null>(null)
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
      if (response.token) {
        setAuth(response.utilisateur, response.token)
        navigate('/student/dashboard', { replace: true })
        return
      }
      setPendingMessage(
        response.message ||
          'Votre demande d’inscription a bien été enregistrée. Elle est actuellement en attente de validation par un administrateur.'
      )
    } catch (err: unknown) {
      const error = err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } }
      const firstValidation = error.response?.data?.errors
        ? Object.values(error.response.data.errors).flat()[0]
        : undefined
      setErrorMsg(firstValidation || error.response?.data?.message || "Erreur lors de l'inscription.")
    } finally {
      setIsLoading(false)
    }
  }

  return (
    <div className="flex items-center justify-center min-h-[75vh] px-4 py-8">
      <Card className="max-w-lg w-full p-6 sm:p-8 space-y-6 shadow-xl border-[#E2E8F0] dark:border-[#1F2937]">
        <CardHeader className="text-center p-0">
          <div className="w-12 h-12 rounded-2xl bg-gradient-to-tr from-[#6366F1] to-[#06B6D4] flex items-center justify-center text-white mx-auto mb-3 shadow-md shadow-[#6366F1]/20">
            <Sparkles className="w-6 h-6" />
          </div>
          <CardTitle className="text-2xl font-black text-[#0F172A] dark:text-white">
            Rejoindre QuestLearn AI
          </CardTitle>
          <CardDescription className="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
            Créez votre compte étudiant. L’accès aux cours et défis est activé après validation administrative.
          </CardDescription>
        </CardHeader>

        <CardContent className="p-0">
          {pendingMessage ? (
            <div className="space-y-4 text-center py-4">
              <div className="w-14 h-14 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center mx-auto">
                <Clock className="w-7 h-7" />
              </div>
              <h2 className="text-lg font-extrabold text-[#0F172A] dark:text-white">
                Demande en attente de validation
              </h2>
              <p className="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                {pendingMessage}
              </p>
              <div className="pt-2">
                <Button variant="primary" className="w-full font-bold" onClick={() => navigate('/login')}>
                  Aller à la page de connexion
                </Button>
              </div>
            </div>
          ) : (
            <>
              {errorMsg && (
                <Alert variant="error" className="mb-4">
                  {errorMsg}
                </Alert>
              )}

              <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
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

                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <Input
                    label="Téléphone (optionnel)"
                    placeholder="+212 6..."
                    leftIcon={<Phone className="w-4 h-4" />}
                    error={errors.telephone?.message}
                    {...register('telephone')}
                  />
                  <Input
                    label="Niveau d'étude (optionnel)"
                    placeholder="L2, Master 1, BTS..."
                    leftIcon={<GraduationCap className="w-4 h-4" />}
                    error={errors.niveauEtude?.message}
                    {...register('niveauEtude')}
                  />
                </div>

                <Input
                  label="Établissement / Filière (optionnel)"
                  placeholder="Université / École..."
                  leftIcon={<Building2 className="w-4 h-4" />}
                  error={errors.etablissement?.message}
                  {...register('etablissement')}
                />

                <PasswordInput
                  label="Mot de passe"
                  placeholder="••••••••"
                  error={errors.motDePasse?.message}
                  {...register('motDePasse')}
                />

                <PasswordInput
                  label="Confirmation du mot de passe"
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
                  Envoyer ma demande d'inscription
                </Button>
              </form>

              <div className="text-center mt-6 text-xs text-gray-500">
                Déjà inscrit ?{' '}
                <Link to="/login" className="text-[#6366F1] hover:underline font-bold">
                  Se connecter
                </Link>
              </div>
            </>
          )}
        </CardContent>
      </Card>
    </div>
  )
}
