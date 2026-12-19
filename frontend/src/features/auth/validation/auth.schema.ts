import { z } from 'zod'

export const loginSchema = z.object({
  email: z
    .string()
    .min(1, 'L’adresse email est requise')
    .email('Format d’adresse email invalide'),
  motDePasse: z
    .string()
    .min(1, 'Le mot de passe est requis')
    .min(6, 'Le mot de passe doit comporter au moins 6 caractères'),
  rememberMe: z.boolean().optional(),
})

export type LoginFormValues = z.infer<typeof loginSchema>

export const forgotPasswordSchema = z.object({
  email: z
    .string()
    .min(1, 'L’adresse email est requise')
    .email('Format d’adresse email invalide'),
})

export type ForgotPasswordFormValues = z.infer<typeof forgotPasswordSchema>

export const resetPasswordSchema = z.object({
  password: z
    .string()
    .min(12, 'Le mot de passe doit comporter au moins 12 caractères'),
  password_confirmation: z.string().min(1, 'Confirmez votre nouveau mot de passe'),
}).refine((values) => values.password === values.password_confirmation, {
  path: ['password_confirmation'],
  message: 'Les mots de passe ne correspondent pas',
})

export type ResetPasswordFormValues = z.infer<typeof resetPasswordSchema>
