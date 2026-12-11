import { mockAuthService, MOCK_CREDENTIALS } from '../features/auth/services/MockAuthService'
import { loginSchema } from '../features/auth/validation/auth.schema'

async function runAuthTests() {
  console.log('--- TEST 1: ADMIN Login ---')
  const adminRes = await mockAuthService.login({
    email: MOCK_CREDENTIALS.ADMIN.email,
    motDePasse: MOCK_CREDENTIALS.ADMIN.password,
  })
  if (adminRes.utilisateur.role !== 'ADMIN') throw new Error('Échec rôle ADMIN')
  console.log('✓ Succès ADMIN Login:', adminRes.utilisateur.email, adminRes.utilisateur.role)

  console.log('--- TEST 2: STUDENT Login ---')
  const studentRes = await mockAuthService.login({
    email: MOCK_CREDENTIALS.STUDENT.email,
    motDePasse: MOCK_CREDENTIALS.STUDENT.password,
  })
  if (studentRes.utilisateur.role !== 'ETUDIANT') throw new Error('Échec rôle ETUDIANT')
  console.log('✓ Succès STUDENT Login:', studentRes.utilisateur.email, studentRes.utilisateur.role)

  console.log('--- TEST 3: Invalid Credentials ---')
  try {
    await mockAuthService.login({ email: 'faux@test.com', motDePasse: 'mauvais' })
    throw new Error('Aurait dû échouer sur mauvais identifiants')
  } catch (err: any) {
    if (err.status === 401) {
      console.log('✓ Succès 401 Rejet identifiants invalides')
    } else {
      throw err
    }
  }

  console.log('--- TEST 4: Zod Validation ---')
  const validCheck = loginSchema.safeParse({ email: 'test@domain.com', motDePasse: '123456' })
  if (!validCheck.success) throw new Error('Échec Zod valide')
  const invalidEmailCheck = loginSchema.safeParse({ email: 'pas-un-email', motDePasse: '123456' })
  if (invalidEmailCheck.success) throw new Error('Zod aurait dû rejeter email invalide')
  const shortPassCheck = loginSchema.safeParse({ email: 'test@domain.com', motDePasse: '123' })
  if (shortPassCheck.success) throw new Error('Zod aurait dû rejeter mot de passe < 6 caractères')
  console.log('✓ Succès Validation Zod (email valide/invalide, mot de passe requis)')

  console.log('--- TEST 5: Password Reset Simulation ---')
  const resetRes = await mockAuthService.requestPasswordReset('student@questlearn.test')
  if (!resetRes.success) throw new Error('Échec réinitialisation simulée')
  console.log('✓ Succès Simulation récupération:', resetRes.message)

  console.log('--- TEST 6: Logout ---')
  await mockAuthService.logout()
  console.log('✓ Succès Logout')

  console.log('\n=== TOUS LES TESTS D’AUTHENTIFICATION SONT VALIDÉS (6/6) ===')
}

runAuthTests().catch((e) => {
  console.error('ERREUR TEST:', e)
  process.exit(1)
})
