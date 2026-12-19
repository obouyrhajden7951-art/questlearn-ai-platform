import { useState } from 'react'
import { useNavigate, Link } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { authService } from '@/services/auth.service'
import { useAuthStore } from '@/stores/useAuthStore'
import { Alert } from '@/components/ui/Alert'
import { ThemeToggle } from '@/components/layout/ThemeToggle'
import { MoroccanGuideCharacter } from '@/components/characters/MoroccanGuides'
import registerBg from '@/assets/theme/register-bg.jpg'
import {
  Gamepad2,
  Sparkles,
  User,
  IdCard,
  Mail,
  Lock,
  Eye,
  EyeOff,
  UserPlus,
  ArrowRight,
  Palette,
  Rocket,
  Loader2,
  Phone,
  GraduationCap,
  Building2,
  Clock,
} from 'lucide-react'
import { cn } from '@/lib/utils'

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

/* ───────── Champ de formulaire « verre » (style maquette) ───────── */
interface GlassFieldProps extends React.InputHTMLAttributes<HTMLInputElement> {
  label: string
  icon: React.ReactNode
  error?: string
  trailing?: React.ReactNode
}

const GlassField = ({ label, icon, error, trailing, id, className, ...props }: GlassFieldProps) => {
  const fieldId = id ?? `register-${label.toLowerCase().replace(/\s+/g, '-')}`
  return (
    <div className="flex flex-col gap-1.5 min-w-0">
      <label
        htmlFor={fieldId}
        className="flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-wide text-[#1B1F6B] dark:text-slate-100"
      >
        <span className="text-[#2B2F9E] dark:text-[#A5B4FC]">{icon}</span>
        {label}
      </label>
      <div className="relative">
        <input
          id={fieldId}
          className={cn(
            'w-full h-11 rounded-2xl px-4 text-sm outline-none transition-all',
            'bg-white/70 text-[#1B1F6B] placeholder-[#8A93C9] border border-white/80 shadow-[inset_0_1px_2px_rgba(80,90,200,0.08)]',
            'focus:bg-white/90 focus:border-[#6366F1] focus:ring-2 focus:ring-[#6366F1]/25',
            'dark:bg-[#0B1228]/60 dark:text-white dark:placeholder-slate-400 dark:border-white/15 dark:focus:bg-[#0B1228]/80',
            trailing ? 'pr-11' : '',
            error && 'border-[#EF4444] focus:border-[#EF4444] focus:ring-[#EF4444]/20',
            className
          )}
          aria-invalid={!!error}
          {...props}
        />
        {trailing && <div className="absolute inset-y-0 right-3 flex items-center">{trailing}</div>}
      </div>
      {error && <p className="text-[11px] font-semibold text-[#EF4444]">{error}</p>}
    </div>
  )
}

const PasswordField = ({
  label,
  error,
  ...props
}: Omit<GlassFieldProps, 'icon' | 'trailing' | 'type'>) => {
  const [visible, setVisible] = useState(false)
  return (
    <GlassField
      label={label}
      icon={<Lock className="w-3.5 h-3.5" />}
      error={error}
      type={visible ? 'text' : 'password'}
      trailing={
        <button
          type="button"
          tabIndex={-1}
          onClick={() => setVisible((v) => !v)}
          className="text-[#3B3FA8] dark:text-slate-300 hover:opacity-80 cursor-pointer"
          aria-label={visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe'}
        >
          {visible ? <EyeOff className="w-4 h-4" /> : <Eye className="w-4 h-4" />}
        </button>
      }
      {...props}
    />
  )
}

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
    <div className="relative min-h-screen flex flex-col overflow-x-hidden text-[#1B1F6B] dark:text-slate-100 selection:bg-[#6366F1] selection:text-white">
      {/* Image de fond plein écran */}
      <div aria-hidden="true" className="fixed inset-0 z-0 pointer-events-none">
        <img src={registerBg} alt="" className="w-full h-full object-cover object-center" />
        <div className="absolute inset-0 bg-gradient-to-b from-white/10 via-transparent to-[#4C1D95]/20 dark:from-[#050B24]/65 dark:via-[#050B24]/50 dark:to-[#050B24]/80 transition-colors" />
      </div>

      {/* Barre de navigation flottante en verre */}
      <header className="relative z-20 px-3 sm:px-6 pt-3 sm:pt-4">
        <div className="max-w-7xl mx-auto h-14 sm:h-16 px-3 sm:px-6 flex items-center justify-between gap-3 rounded-2xl border border-white/60 dark:border-white/15 bg-white/55 dark:bg-[#0B1228]/60 backdrop-blur-xl shadow-[0_8px_30px_-12px_rgba(60,70,200,0.35)]">
          <Link to="/" className="flex items-center gap-2.5 group shrink-0">
            <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-[#7C3AED] to-[#4F46E5] flex items-center justify-center text-white shadow-md shadow-[#6366F1]/30 group-hover:scale-105 transition-transform">
              <Gamepad2 className="w-5 h-5" />
            </div>
            <span className="font-black text-lg tracking-tight text-[#14186B] dark:text-white">
              Quest<span className="text-[#4F46E5] dark:text-[#A5B4FC]">Learn</span>
            </span>
            <span className="text-[10px] font-extrabold tracking-widest px-1.5 py-0.5 rounded-md bg-[#4F46E5]/10 border border-[#4F46E5]/30 text-[#4F46E5] dark:text-[#A5B4FC]">
              AI
            </span>
          </Link>

          <Link
            to="/design-system"
            className="hidden md:inline-flex items-center gap-1.5 text-xs font-semibold text-[#2B2F9E] dark:text-slate-200 hover:underline"
          >
            <Palette className="w-3.5 h-3.5 text-[#4F46E5] dark:text-[#A5B4FC]" />
            Design System
          </Link>

          <div className="flex items-center gap-2 sm:gap-3">
            <ThemeToggle variant="segmented" className="scale-90 sm:scale-100" />
            <Link
              to="/login"
              className="hidden sm:inline text-xs font-bold text-[#14186B] dark:text-white hover:underline"
            >
              Connexion
            </Link>
            <span className="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-[#7C3AED] to-[#2F6BFF] shadow-md shadow-[#6366F1]/30">
              <Rocket className="w-3.5 h-3.5" />
              Commencer
            </span>
          </div>
        </div>
      </header>

      {/* Contenu : personnages à gauche + carte d'inscription centrée */}
      <main className="relative z-10 flex-1 flex items-center justify-center px-4 py-8 sm:py-10">
        {/* Personnages (grand écran uniquement) */}
        <div
          aria-hidden="true"
          className="hidden xl:flex absolute left-[2%] bottom-0 items-end gap-2 pointer-events-none"
        >
          <MoroccanGuideCharacter character="male" size="lg" showNameplate={false} />
          <MoroccanGuideCharacter character="female" size="lg" showNameplate={false} />
        </div>

        <section className="relative w-full max-w-[460px] rounded-[2rem] border border-white/80 dark:border-white/20 bg-white/45 dark:bg-[#0B1228]/55 backdrop-blur-2xl p-6 sm:p-8 shadow-[0_30px_80px_-20px_rgba(70,60,220,0.45)] ring-1 ring-white/40 dark:ring-white/5">
          <div className="flex items-center justify-center gap-3 mb-3" aria-hidden="true">
            <span className="h-px w-16 bg-gradient-to-r from-transparent to-[#6366F1]/60" />
            <div className="w-14 h-14 rounded-2xl bg-gradient-to-br from-[#7C3AED] to-[#3B82F6] flex items-center justify-center text-white shadow-lg shadow-[#6366F1]/40">
              <Sparkles className="w-7 h-7" />
            </div>
            <span className="h-px w-16 bg-gradient-to-l from-transparent to-[#6366F1]/60" />
          </div>

          <div className="text-center mb-5">
            <h1 className="text-2xl sm:text-[1.7rem] font-black tracking-tight text-[#14186B] dark:text-white">
              Rejoindre <span className="text-[#4F46E5] dark:text-[#A5B4FC]">QuestLearn AI</span>
            </h1>
            <p className="mt-1.5 text-xs sm:text-sm font-medium text-[#3B3FA8] dark:text-slate-300 leading-relaxed">
              Créez votre compte étudiant. L’accès aux cours et défis est activé après validation administrative.
            </p>
            <div className="mx-auto mt-3 h-[3px] w-20 rounded-full bg-gradient-to-r from-[#7C3AED] to-[#22D3EE]" />
          </div>

          {pendingMessage ? (
            <div className="space-y-4 text-center py-4">
              <div className="w-14 h-14 rounded-2xl bg-amber-500/15 text-amber-500 flex items-center justify-center mx-auto">
                <Clock className="w-7 h-7" />
              </div>
              <h2 className="text-lg font-extrabold text-[#14186B] dark:text-white">
                Demande en attente de validation
              </h2>
              <p className="text-sm text-[#3B3FA8] dark:text-slate-300 leading-relaxed">{pendingMessage}</p>
              <button
                type="button"
                onClick={() => navigate('/login')}
                className="w-full h-12 rounded-full inline-flex items-center justify-center gap-2 text-sm font-bold text-white bg-gradient-to-r from-[#7C3AED] via-[#5B6CFF] to-[#22A7F0] cursor-pointer"
              >
                Aller à la page de connexion
                <ArrowRight className="w-4 h-4" />
              </button>
            </div>
          ) : (
            <>
          {errorMsg && (
            <Alert variant="error" className="mb-4">
              {errorMsg}
            </Alert>
          )}

          <form onSubmit={handleSubmit(onSubmit)} className="space-y-3.5" noValidate>
            <div className="grid grid-cols-2 gap-3">
              <GlassField
                label="Prénom"
                placeholder="Alex"
                autoComplete="given-name"
                icon={<User className="w-3.5 h-3.5" />}
                error={errors.prenom?.message}
                {...register('prenom')}
              />
              <GlassField
                label="Nom"
                placeholder="Dupont"
                autoComplete="family-name"
                icon={<IdCard className="w-3.5 h-3.5" />}
                error={errors.nom?.message}
                {...register('nom')}
              />
            </div>

            <GlassField
              label="Adresse email"
              type="email"
              placeholder="alex.dupont@etudiant.fr"
              autoComplete="email"
              icon={<Mail className="w-3.5 h-3.5" />}
              error={errors.email?.message}
              {...register('email')}
            />

            <div className="grid grid-cols-2 gap-3">
              <GlassField
                label="Téléphone"
                placeholder="Optionnel"
                autoComplete="tel"
                icon={<Phone className="w-3.5 h-3.5" />}
                error={errors.telephone?.message}
                {...register('telephone')}
              />
              <GlassField
                label="Niveau d'étude"
                placeholder="Optionnel"
                icon={<GraduationCap className="w-3.5 h-3.5" />}
                error={errors.niveauEtude?.message}
                {...register('niveauEtude')}
              />
            </div>

            <GlassField
              label="Établissement / Filière"
              placeholder="Optionnel"
              icon={<Building2 className="w-3.5 h-3.5" />}
              error={errors.etablissement?.message}
              {...register('etablissement')}
            />

            <PasswordField
              label="Mot de passe"
              placeholder="••••••••"
              autoComplete="new-password"
              error={errors.motDePasse?.message}
              {...register('motDePasse')}
            />

            <PasswordField
              label="Confirmation"
              placeholder="••••••••"
              autoComplete="new-password"
              error={errors.motDePasseConfirmation?.message}
              {...register('motDePasseConfirmation')}
            />

            <button
              type="submit"
              disabled={isLoading}
              className="w-full mt-2 h-12 rounded-full inline-flex items-center justify-center gap-2 text-sm font-bold text-white bg-gradient-to-r from-[#7C3AED] via-[#5B6CFF] to-[#22A7F0] shadow-lg shadow-[#6366F1]/40 hover:brightness-110 active:scale-[0.99] disabled:opacity-70 disabled:cursor-not-allowed transition-all cursor-pointer"
            >
              {isLoading ? (
                <Loader2 className="w-4 h-4 animate-spin" />
              ) : (
                <UserPlus className="w-4 h-4" />
              )}
              Créer mon compte Étudiant
              {!isLoading && <ArrowRight className="w-4 h-4" />}
            </button>
          </form>
            </>
          )}

          <p className="text-center mt-5 text-xs font-medium text-[#3B3FA8] dark:text-slate-300">
            Déjà inscrit ?{' '}
            <Link to="/login" className="font-extrabold text-[#2F4BE0] dark:text-[#93C5FD] hover:underline">
              Se connecter
            </Link>
          </p>
        </section>
      </main>
    </div>
  )
}
