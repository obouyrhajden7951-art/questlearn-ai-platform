/**
 * TESTS — ACTIVITÉS D'UNE SALLE (QCM, vidéo interactive, jeu de simulation)
 * Exécution via tsx : npx tsx src/tests/game-activities.test.ts
 */

import { buildRoomActivities } from '../modules/student/game/services/StudentGameService'

function assert(condition: boolean, message: string) {
  if (!condition) {
    console.error(`❌ ÉCHEC : ${message}`)
    process.exit(1)
  }
  console.log(`✅ ${message}`)
}

// 1. Trois activités, toujours dans l'ordre QCM, vidéo, simulation
const vide = buildRoomActivities([], [], 1)
assert(vide.length === 3, 'Une salle sans contenu affiche quand même 3 activités')
assert(vide.map((a) => a.kind).join(',') === 'QCM,VIDEO,SIMULATION', 'Ordre : QCM, vidéo, simulation')
assert(vide.every((a) => !a.available && !a.target), 'Sans contenu publié, aucune activité n’est disponible')

// 2. Les défis alimentent le QCM et la vidéo, la simulation alimente le jeu
const complet = buildRoomActivities(
  [
    { idDefi: 7, typeDefi: 'QCM' },
    { idDefi: 8, typeDefi: 'VIDEO_INTERACTIVE' },
    { idDefi: 9, typeDefi: 'TEXTE_COURT' },
  ],
  [{ id: 4, idChapitre: 1 }],
  1,
)
assert(complet[0].source === 'DEFI' && complet[0].target?.type === 'DEFI' && complet[0].target.idDefi === 7, 'QCM : généré par Défi (défi 7)')
assert(complet[1].source === 'DEFI' && complet[1].target?.type === 'DEFI' && complet[1].target.idDefi === 8, 'Vidéo : générée par Défi (défi 8)')
assert(complet[2].source === 'SIMULATION' && complet[2].target?.type === 'SIMULATION' && complet[2].target.idSimulation === 4, 'Jeu : généré par Simulation (simulation 4)')
assert(complet.every((a) => a.available), 'Les 3 activités sont disponibles')

// 3. Un type de défi sans carte (texte court) n'est jamais affiché comme QCM ou vidéo
const texte = buildRoomActivities([{ idDefi: 9, typeDefi: 'TEXTE_COURT' }], [], 1)
assert(!texte[0].available && !texte[1].available, 'Un défi texte court n’alimente ni le QCM ni la vidéo')

// 4. La simulation doit correspondre au chapitre de la salle
const autreChapitre = buildRoomActivities([], [{ id: 4, idChapitre: 2 }], 1)
assert(!autreChapitre[2].available, 'Une simulation d’un autre chapitre n’est pas proposée')
const sansChapitre = buildRoomActivities([], [{ id: 4, idChapitre: 2 }], undefined)
assert(sansChapitre[2].available, 'Sans chapitre associé, la première simulation publiée est proposée')

console.log('\n🎉 Tous les tests des activités de salle sont passés.')

// 4. Un jeu lié à une salle ne s'affiche que dans cette salle ; un jeu sans salle reste lié au chapitre
const jeux = [{ id: 5, idChapitre: 1, idSalle: 10 }, { id: 6, idChapitre: 1, idSalle: null }]
const simulationId = (idSalle: number, list = jeux): number | undefined => {
  const target = buildRoomActivities([], list, 1, idSalle)[2].target
  return target?.type === 'SIMULATION' ? target.idSimulation : undefined
}
assert(simulationId(10) === 5, 'Salle 10 : son jeu lié (simulation 5)')
assert(simulationId(11) === 6, 'Autre salle : repli sur le jeu du chapitre non lié (simulation 6)')
assert(simulationId(11, [jeux[0]]) === undefined, 'Le jeu lié à la salle 10 n’apparaît pas dans la salle 11')
