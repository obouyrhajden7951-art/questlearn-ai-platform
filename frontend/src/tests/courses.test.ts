/**
 * TESTS DE VALIDATION PÉDAGOGIQUE — Phase 6
 * Exécute l'ensemble des scénarios de test CRUD et fonctionnels
 */

import { mockCourseService } from '../features/admin/courses/services/MockCourseService'

async function runCourseTests() {
  console.log('=== DÉBUT DES TESTS PHASE 6 — GESTION DES COURS & RESSOURCES ===\n')
  let passed = 0
  let total = 0

  const assert = (condition: boolean, message: string) => {
    total++
    if (condition) {
      console.log(`✓ [Test ${total}] ${message}`)
      passed++
    } else {
      console.error(`✗ [Test ${total}] ÉCHEC : ${message}`)
      throw new Error(`Test failed: ${message}`)
    }
  }

  // 1. Chargement de la liste initiale des cours
  const initialCourses = await mockCourseService.getCourses()
  assert(initialCourses.length >= 7, 'Chargement de la liste des cours (>= 7 cours initiaux)')

  // 2. Vérification des statistiques et métadonnées
  const course1 = initialCourses.find((c) => c.idCours === 1)
  assert(Boolean(course1 && course1.totalChapitres === 5), 'Calcul correct du nombre de chapitres pour le cours 1')

  // 3. Récupération d'un cours détaillé avec chapitres et leçons
  const detailedCourse = await mockCourseService.getCourse(1)
  assert(
    Boolean(detailedCourse && detailedCourse.chapitres && detailedCourse.chapitres.length === 5),
    'Récupération du cours détaillé avec chapitres imbriqués'
  )
  assert(
    Boolean(detailedCourse?.chapitres?.[0]?.lecons && detailedCourse.chapitres[0].lecons.length > 0),
    'Vérification des leçons attachées au premier chapitre'
  )

  // 4. Création d'un nouveau cours
  const newCourse = await mockCourseService.createCourse({
    titreCours: 'Intelligence Artificielle Générative',
    descriptionCours: 'Apprenez à maîtriser les LLMs, le prompt engineering et les modèles multimodaux.',
    categorie: 'IA_ML',
    imageCouverture: '/mock/covers/gen-ai.jpg',
    objectifsPedagogiques: ['Comprendre les Transformers', 'Maîtriser les embeddings'],
    niveauDifficulte: 'AVANCE',
    dureeEstimee: '15h',
    prerequis: ['Python', 'Algèbre linéaire'],
    statutCours: 'BROUILLON',
  })
  assert(Boolean(newCourse && newCourse.idCours > 100), 'Création d\'un nouveau cours avec ID auto-incrémenté')

  // 5. Modification du cours créé
  const updatedCourse = await mockCourseService.updateCourse(newCourse.idCours, {
    titreCours: 'IA Générative & LLMs Avancés',
    dureeEstimee: '20h',
  })
  assert(
    Boolean(updatedCourse && updatedCourse.titreCours === 'IA Générative & LLMs Avancés'),
    'Mise à jour des métadonnées du cours'
  )

  // 6. Archivage du cours
  const archiveSuccess = await mockCourseService.archiveCourse(newCourse.idCours)
  assert(archiveSuccess, 'Archivage avec succès du cours')
  const archivedCheck = await mockCourseService.getCourse(newCourse.idCours)
  assert(archivedCheck?.statutCours === 'ARCHIVE', 'Vérification du statut ARCHIVE après archivage')

  // 7. Création d'un chapitre pour un cours
  const newChapter = await mockCourseService.createChapter(1, {
    titreChapitre: 'Architecture GPU et Calcul Parallèle',
    descriptionChapitre: 'Introduction aux architectures SIMD, SIMT et aux cœurs CUDA',
    objectifsPedagogiques: ['Comprendre le parallélisme massif', 'Explorer CUDA'],
    dureeEstimee: '1h30',
    statutChapitre: 'PUBLIE',
  })
  assert(Boolean(newChapter && newChapter.idChapitre > 500), 'Création d\'un nouveau chapitre')

  // 8. Modification du chapitre
  const updatedChapter = await mockCourseService.updateChapter(newChapter.idChapitre, {
    titreChapitre: 'Architectures GPU & Cœurs Tensor',
  })
  assert(
    Boolean(updatedChapter && updatedChapter.titreChapitre === 'Architectures GPU & Cœurs Tensor'),
    'Mise à jour du chapitre'
  )

  // 9. Réordonnancement des chapitres
  const chaptersBefore = await mockCourseService.getChapters(1)
  const reorderedIds = chaptersBefore.map((c) => c.idChapitre).reverse()
  await mockCourseService.reorderChapters(1, reorderedIds)
  const chaptersAfter = await mockCourseService.getChapters(1)
  assert(chaptersAfter[0].idChapitre === reorderedIds[0], 'Réordonnancement des chapitres avec succès')

  // 10. Création d'une leçon dans le nouveau chapitre
  const newLesson = await mockCourseService.createLesson(newChapter.idChapitre, {
    titreLecon: 'Introduction aux Cœurs Tensor',
    descriptionLecon: 'Accélération matérielle des opérations matricielles',
    contenuLecon: '# Les Cœurs Tensor\n\nFonctionnement et multiplication matricielle accélérée.',
    typeContenu: 'TEXTE',
    dureeEstimee: '25 min',
    statutLecon: 'PUBLIE',
  })
  assert(Boolean(newLesson && newLesson.idLecon > 1000), 'Création d\'une leçon avec contenu Markdown')

  // 11. Modification de la leçon
  const updatedLesson = await mockCourseService.updateLesson(newLesson.idLecon, {
    dureeEstimee: '30 min',
    statutLecon: 'BROUILLON',
  })
  assert(
    Boolean(updatedLesson && updatedLesson.dureeEstimee === '30 min' && updatedLesson.statutLecon === 'BROUILLON'),
    'Mise à jour de la leçon (durée et statut)'
  )

  // 12. Suppression de la leçon
  const deleteLessonSuccess = await mockCourseService.deleteLesson(newLesson.idLecon)
  assert(deleteLessonSuccess, 'Suppression d\'une leçon')

  // 13. Suppression du chapitre
  const deleteChapterSuccess = await mockCourseService.deleteChapter(newChapter.idChapitre)
  assert(deleteChapterSuccess, 'Suppression d\'un chapitre')

  // 14. Bibliothèque de ressources : récupération
  const resourcesList = await mockCourseService.getResources()
  assert(resourcesList.length >= 10, 'Récupération de la bibliothèque de ressources (>= 10 ressources)')

  // 15. Suppression d'une ressource
  const firstResId = resourcesList[0].idRessource
  const deleteResourceSuccess = await mockCourseService.deleteResource(firstResId)
  assert(deleteResourceSuccess, 'Suppression d\'une ressource')
  const resourcesAfter = await mockCourseService.getResources()
  assert(resourcesAfter.length === resourcesList.length - 1, 'Vérification du décompte des ressources après suppression')

  console.log(`\n=== TOUS LES TESTS DE GESTION DES COURS SONT VALIDÉS (${passed}/${total}) ===\n`)
}

runCourseTests().catch((err) => {
  console.error('Erreur tests:', err)
  process.exit(1)
})
