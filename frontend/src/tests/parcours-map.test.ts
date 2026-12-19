/**
 * TESTS — CARTE INTERACTIVE DU PARCOURS
 * Exécution via tsx : npx tsx src/tests/parcours-map.test.ts
 */

import {
  chapitreState,
  prochaineDestination,
  salleState,
  type ParcoursMapRow,
} from '../modules/student/learning/utils/parcoursMap'

function assert(condition: boolean, message: string) {
  if (!condition) {
    console.error(`❌ ÉCHEC : ${message}`)
    process.exit(1)
  }
  console.log(`✅ ${message}`)
}

const row = (overrides: Partial<ParcoursMapRow>): ParcoursMapRow => ({
  idChapitre: 1,
  titreChapitre: 'Chapitre',
  statut: 'DEBLOQUEE',
  ...overrides,
})

// 1. Statuts de chapitre
assert(chapitreState(row({ statut: 'VERROUILLEE' })) === 'locked', 'Chapitre verrouillé → locked')
assert(chapitreState(row({ statut: 'DEBLOQUEE' })) === 'available', 'Chapitre disponible → available')
assert(chapitreState(row({ statut: 'EN_COURS' })) === 'active', 'Chapitre en cours → active')
assert(chapitreState(row({ statut: 'TERMINEE' })) === 'done', 'Chapitre terminé → done')

// 2. Statuts de salle
assert(
  salleState(row({ escapeGame: { statutSalle: 'VALIDEE' } })) === 'done',
  'Salle validée → done',
)
assert(
  salleState(row({ escapeGame: { statutSalle: 'EN_COURS' } })) === 'active',
  'Salle en cours → active',
)
assert(
  salleState(row({ escapeGame: { statutSalle: 'ECHOUEE' } })) === 'active',
  'Salle échouée → active (rejouable)',
)
assert(
  salleState(row({ escapeGame: { statutSalle: 'VERROUILLEE' } })) === 'locked',
  'Salle verrouillée → locked',
)
assert(
  salleState(row({ escapeGame: { statutSalle: 'DISPONIBLE' } })) === 'available',
  'Salle disponible → available',
)
assert(salleState(row({})) === null, 'Sans salle → aucun état')

// 3. Prochaine destination : premier chapitre non terminé
const chapitres = [
  row({ idChapitre: 1, statut: 'TERMINEE' }),
  row({ idChapitre: 2, statut: 'EN_COURS' }),
  row({ idChapitre: 3, statut: 'VERROUILLEE' }),
]
assert(prochaineDestination(chapitres)?.idChapitre === 2, 'La prochaine destination est le chapitre 2')
assert(prochaineDestination([row({ idChapitre: 9, statut: 'TERMINEE' })]) === null, 'Tout terminé → aucune destination')

console.log('\n🎉 Tous les tests de la carte du parcours sont passés.')
