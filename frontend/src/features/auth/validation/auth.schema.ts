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

export const resetPasswordSchema = z
  .object({
    password: z
      .string()
      .min(8, 'Le mot de passe doit comporter au moins 8 caractères'),
    password_confirmation: z.string().min(1, 'La confirmation est requise'),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: 'Les mots de passe ne correspondent pas',
    path: ['password_confirmation'],
  })

export type ResetPasswordFormValues = z.infer<typeof resetPasswordSchema>
