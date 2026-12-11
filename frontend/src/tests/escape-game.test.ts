/**
 * TESTS AUTOMATISÉS — PHASE 11 : ESCAPE GAME IMMERSIF ÉTUDIANT
 * Exécution via tsx : npx tsx src/tests/escape-game.test.ts
 */

import { mockGameService } from '../modules/student/game/services/MockGameService'
import { studentGameService } from '../modules/student/game/services/StudentGameService'

function assert(condition: boolean, message: string) {
  if (!condition) {
    console.error(`❌ ÉCHEC : ${message}`)
    process.exit(1)
  }
  console.log(`✓ ${message}`)
}

async function runTests() {
  console.log('\n=== DÉBUT DES TESTS PHASE 11 — ESCAPE GAME IMMERSIF ÉTUDIANT ===\n')

  mockGameService.resetForTests()

  // Test 1: Chargement de l'univers de jeu
  const world = await studentGameService.getGameWorld()
  assert(Boolean(world && world.idMonde), '[Test 1] Récupération réussie de l’univers de jeu')

  // Test 2: Présence des métadonnées de progression et niveau
  assert(
    world.totalSalles === 5 && world.sallesTerminees === 1 && world.sallesDebloquees === 3,
    '[Test 2] Métriques exactes des salles (5 au total, 1 terminée, 3 débloquées)'
  )
  assert(
    world.niveauEtudiant === 3 && world.xpActuel > 1000 && world.etoilesTotal >= 8,
    '[Test 3] Statistiques joueur conformes (Niveau 3, XP > 1000, 8 Étoiles)'
  )

  // Test 4: Identification de la salle courante
  assert(
    world.salleCouranteId === 2,
    '[Test 4] Salle courante correctement identifiée : Salle 02 (Atelier Assembleur)'
  )

  // Test 5: Distinction des 4 statuts des salles
  const completedRoom = world.salles.find((s) => s.idSalle === 1)
  const inProgressRoom = world.salles.find((s) => s.idSalle === 2)
  const availableRoom = world.salles.find((s) => s.idSalle === 3)
  const lockedRoom = world.salles.find((s) => s.idSalle === 4)

  assert(completedRoom?.statut === 'COMPLETED', '[Test 5] Salle 01 a le statut COMPLETED')
  assert(inProgressRoom?.statut === 'IN_PROGRESS', '[Test 6] Salle 02 a le statut IN_PROGRESS')
  assert(availableRoom?.statut === 'AVAILABLE', '[Test 7] Salle 03 a le statut AVAILABLE')
  assert(lockedRoom?.statut === 'LOCKED', '[Test 8] Salle 04 a le statut LOCKED')

  // Test 9: Accès autorisé pour une salle débloquée
  const accessRoom2 = await studentGameService.canAccessRoom(2)
  assert(accessRoom2.canAccess === true, '[Test 9] Accès autorisé à la Salle 02')

  // Test 10: Blocage strict pour une salle verrouillée avec motif clair
  const accessRoom4 = await studentGameService.canAccessRoom(4)
  assert(
    accessRoom4.canAccess === false && Boolean(accessRoom4.reason),
    '[Test 10] Accès strictement bloqué pour la Salle 04 verrouillée avec justification explicite'
  )

  // Test 11: Consultation détaillée d'une salle avec objectifs et missions
  const room2Details = await studentGameService.getRoomById(2)
  assert(
    Boolean(room2Details && room2Details.missions.length === 2),
    '[Test 11] Consultation détaillée de la Salle 02 : 2 missions intégrées'
  )
  assert(
    Boolean(room2Details?.objectifsPedagogiques && room2Details.objectifsPedagogiques.length >= 3),
    '[Test 12] Salle 02 comporte au moins 3 objectifs pédagogiques d’évasion'
  )

  // Test 13: Présence du cours théorique rattaché (cohérence Phase 10)
  assert(
    room2Details?.coursAssocie?.titreCours.includes('Architecture des Ordinateurs') ?? false,
    '[Test 13] Rattachement cohérent au cours « Architecture des Ordinateurs & Systèmes Numériques »'
  )

  // Test 14: Guide Compagnon IA et conseils contextuels
  const companion = await studentGameService.getAICompanion()
  assert(
    Boolean(companion && companion.nom === 'Ada' && companion.messagesContextuels[2]),
    '[Test 14] Guide Compagnon IA Ada disponible avec conseil contextuel pour la Salle 02'
  )

  // Test 15: Vérification de la structure de mission
  const missionAlpha = room2Details?.missions[0]
  assert(
    Boolean(
      missionAlpha &&
      missionAlpha.titreMission &&
      missionAlpha.difficulte &&
      missionAlpha.objectifPedagogique
    ),
    '[Test 15] Structure de mission conforme et prête pour l’accueil de la Phase 12'
  )

  console.log('\n=== TOUS LES TESTS DE L’ESCAPE GAME SONT VALIDÉS (15/15) ===\n')
}

runTests().catch((err) => {
  console.error('Erreur inattendue :', err)
  process.exit(1)
})
