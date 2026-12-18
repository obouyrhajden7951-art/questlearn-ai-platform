import { useState } from 'react'
import { useNavigate, useLocation, Link } from 'react-router-dom'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { loginSchema, type LoginFormValues } from '../validation/auth.schema'
import { authService } from '../services/authService'
import { MOCK_CREDENTIALS } from '../services/MockAuthService'
import { isMockEnabled } from '@/services/api'
import { useAuthStore } from '@/stores/useAuthStore'
import { Input } from '@/components/ui/Input'
import { PasswordInput } from '@/components/ui/PasswordInput'
import { Checkbox } from '@/components/ui/Checkbox'
import { Alert } from '@/components/ui/Alert'
import {
  Mail,
  ArrowRight,
  ShieldCheck,
  GraduationCap,
  Sparkles,
  Loader2,
  KeyRound,
} from 'lucide-react'

export const LoginForm = () => {
  const navigate = useNavigate()
  const location = useLocation()
  const { setAuth } = useAuthStore()

  const [authError, setAuthError] = useState<string | null>(null)
  const [isLoading, setIsLoading] = useState(false)
  const mockActive = isMockEnabled()

  const {
    register,
    handleSubmit,
    setValue,
    formState: { errors },
  } = useForm<LoginFormValues>({
    resolver: zodResolver(loginSchema),
    defaultValues: {
      email: '',
      motDePasse: '',
      rememberMe: true,
    },
  })

  const onSubmit = async (data: LoginFormValues) => {
    setIsLoading(true)
    setAuthError(null)

    try {
      const response = await authService.login({
        email: data.email,
        motDePasse: data.motDePasse,
        rememberMe: data.rememberMe,
      })

      setAuth(response.utilisateur, response.token, data.rememberMe ?? true)

      const from = (location.state as { from?: { pathname?: string } })?.from?.pathname
      const role = response.utilisateur.role

      const isAllowedFrom =
        from &&
        from !== '/login' &&
        ((role === 'ADMIN' && !from.startsWith('/student')) ||
          (role === 'ETUDIANT' && !from.startsWith('/admin')))

      if (isAllowedFrom) {
        navigate(from, { replace: true })
      } else if (role === 'ADMIN') {
        navigate('/admin/dashboard', { replace: true })
      } else {
        navigate('/student/dashboard', { replace: true })
      }
    } catch (err: unknown) {
      const error = err as { message?: string }
      setAuthError(error.message || 'Identifiants invalides. Veuillez vérifier vos accès.')
    } finally {
      setIsLoading(false)
    }
  }

  const handlePrefillAccount = (accountType: 'ADMIN' | 'STUDENT') => {
    const creds = accountType === 'ADMIN' ? MOCK_CREDENTIALS.ADMIN : MOCK_CREDENTIALS.STUDENT
    setValue('email', creds.email, { shouldValidate: true })
    setValue('motDePasse', creds.password, { shouldValidate: true })
    setAuthError(null)
  }

  return (
    <div className="space-y-5">
      {authError && (
        <Alert
          variant="error"
          title="Échec d'authentification"
          className="bg-red-50 dark:bg-red-950/50 border-red-500/40 text-red-800 dark:text-red-200"
        >
          {authError}
        </Alert>
      )}

      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <div className="space-y-1.5">
          <label
            htmlFor="login-email"
            className="block text-xs font-bold uppercase tracking-wider text-[#13245C] dark:text-slate-300"
          >
            Adresse e-mail
          </label>
          <Input
            id="login-email"
            type="email"
            autoComplete="email"
            placeholder="etudiant@questlearn.ai"
            leftIcon={<Mail className="w-4 h-4 text-[#2F6BFF] dark:text-[#22D3EE]" />}
            error={errors.email?.message}
            className="bg-white dark:bg-[#070C1F]/80 border-[#B9C9EE] dark:border-white/15 text-[#081445] dark:text-white placeholder-[#6577A4] dark:placeholder-slate-500 focus:border-[#2F6BFF] dark:focus:border-[#22D3EE] focus:ring-[#2F6BFF]/25 dark:focus:ring-[#22D3EE]/25"
            {...register('email')}
          />
        </div>

        <div className="space-y-1.5">
          <div className="flex items-center justify-between gap-2">
            <label
              htmlFor="login-password"
              className="text-xs font-bold uppercase tracking-wider text-[#13245C] dark:text-slate-300"
            >
              Mot de passe
            </label>
            <Link
              to="/forgot-password"
              className="text-xs text-[#1F57E6] dark:text-[#22D3EE] hover:text-[#2F6BFF] dark:hover:text-[#67E8F9] hover:underline font-semibold transition-colors"
            >
              Mot de passe oublié ?
            </Link>
          </div>
          <PasswordInput
            id="login-password"
            autoComplete="current-password"
            placeholder="••••••••••••"
            leftIcon={<KeyRound className="w-4 h-4 text-[#7C3AED] dark:text-[#A78BFA]" />}
            error={errors.motDePasse?.message}
            className="bg-white dark:bg-[#070C1F]/80 border-[#B9C9EE] dark:border-white/15 text-[#081445] dark:text-white placeholder-[#6577A4] dark:placeholder-slate-500 focus:border-[#2F6BFF] dark:focus:border-[#22D3EE] focus:ring-[#2F6BFF]/25 dark:focus:ring-[#22D3EE]/25"
            {...register('motDePasse')}
          />
        </div>

        <div className="flex items-center justify-between pt-1">
          <Checkbox
            id="login-remember-me"
            label="Se souvenir de moi"
            description="Maintenir ma session active sur cet appareil"
            className="border-[#B9C9EE] dark:border-white/20 bg-white dark:bg-[#070C1F] checked:bg-[#2F6BFF] dark:checked:bg-[#06B6D4] checked:border-[#2F6BFF] dark:checked:border-[#22D3EE]"
            {...register('rememberMe')}
          />
        </div>

        <button
          type="submit"
          disabled={isLoading}
          className="w-full mt-2 inline-flex items-center justify-center gap-2.5 px-6 py-3.5 rounded-2xl text-sm sm:text-base font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#22D3EE] hover:brightness-110 shadow-[0_12px_35px_-6px_rgba(245,158,11,0.45)] hover:-translate-y-0.5 active:scale-[0.99] transition-all disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer"
        >
          {isLoading ? (
            <>
              <Loader2 className="w-5 h-5 animate-spin" />
              <span>Connexion à l'académie...</span>
            </>
          ) : (
            <>
              <Sparkles className="w-4 h-4" />
              <span>Entrer dans l'aventure</span>
              <ArrowRight className="w-4 h-4" />
            </>
          )}
        </button>
      </form>

      {/* Accès de test pré-remplissage (visible uniquement en mode Mock de développement) */}
      {mockActive && (
        <div className="pt-4 border-t border-[#D5E0F7] dark:border-white/10 space-y-2.5">
          <div className="flex items-center justify-between text-[11px]">
            <span className="font-bold uppercase tracking-wider text-[#30427D] dark:text-slate-400">
              Comptes de démonstration
            </span>
            <span className="px-2 py-0.5 rounded-full bg-[#2F6BFF]/10 dark:bg-[#22D3EE]/10 border border-[#2F6BFF]/30 dark:border-[#22D3EE]/30 text-[#1F57E6] dark:text-[#22D3EE] font-semibold">
              Mode Démo
            </span>
          </div>

          <div className="grid grid-cols-2 gap-2.5">
            <button
              type="button"
              onClick={() => handlePrefillAccount('STUDENT')}
              className="p-2.5 rounded-xl border border-[#C7D6F5] dark:border-white/10 bg-white dark:bg-[#070C1F]/70 hover:border-[#2F6BFF]/60 dark:hover:border-[#22D3EE]/50 hover:bg-[#EAF1FF] dark:hover:bg-[#0E1838]/80 transition-all text-left cursor-pointer group"
            >
              <div className="flex items-center gap-1.5 mb-0.5">
                <GraduationCap className="w-3.5 h-3.5 text-[#2F6BFF] dark:text-[#22D3EE]" />
                <span className="text-xs font-bold text-[#081445] dark:text-white">Étudiant</span>
              </div>
              <p className="text-[10px] text-[#44547F] dark:text-slate-400 font-mono truncate">
                student@questlearn.test
              </p>
            </button>

            <button
              type="button"
              onClick={() => handlePrefillAccount('ADMIN')}
              className="p-2.5 rounded-xl border border-[#C7D6F5] dark:border-white/10 bg-white dark:bg-[#070C1F]/70 hover:border-[#7C3AED]/60 dark:hover:border-[#A78BFA]/50 hover:bg-[#F3EEFF] dark:hover:bg-[#181038]/80 transition-all text-left cursor-pointer group"
            >
              <div className="flex items-center gap-1.5 mb-0.5">
                <ShieldCheck className="w-3.5 h-3.5 text-[#7C3AED] dark:text-[#A78BFA]" />
                <span className="text-xs font-bold text-[#081445] dark:text-white">Admin</span>
              </div>
              <p className="text-[10px] text-[#44547F] dark:text-slate-400 font-mono truncate">
                admin@questlearn.test
              </p>
            </button>
          </div>
        </div>
      )}
    </div>
  )
}
