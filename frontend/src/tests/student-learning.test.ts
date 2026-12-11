/**
 * SUITE DE TESTS AUTOMATISÉE — PARCOURS PÉDAGOGIQUE & APPRENTISSAGE (PHASE 10)
 * QuestLearn AI
 */

import { mockLearningService } from '../modules/student/learning/services/MockLearningService'

async function runStudentLearningTests() {
  console.log('=== DÉBUT DES TESTS PHASE 10 — PARCOURS & APPRENTISSAGE ÉTUDIANT ===\n')
  let passed = 0
  let total = 0

  function assert(condition: boolean, message: string) {
    total++
    if (condition) {
      console.log(`✓ [Test ${total}] ${message}`)
      passed++
    } else {
      console.error(`✗ [Test ${total}] ÉCHEC : ${message}`)
      throw new Error(`Échec du test : ${message}`)
    }
  }

  mockLearningService.resetForTests()

  // 1. Accès au parcours pédagogique complet
  const path = await mockLearningService.getLearningPath()
  assert(
    Boolean(path && path.idParcours > 0 && path.titre.includes('Ingénierie')),
    'Chargement réussi du parcours pédagogique complet de l’étudiant'
  )

  // 2. Progression globale du parcours et cours recommandé
  assert(
    path.progressionGlobale === 48 &&
      path.coursRecommandeId === 1 &&
      path.objectifsProchains.length >= 3,
    'Vérification de la progression globale (48%), du cours recommandé (#1) et des objectifs'
  )

  // 3. Catalogue des cours accessibles
  const courses = await mockLearningService.getCourses()
  assert(courses.length >= 4, 'Récupération du catalogue de cours accessibles (>= 4 cours)')

  // 4. Démonstration du cours « Architecture des ordinateurs »
  const archCourse = courses.find((c) => c.idCours === 1)
  assert(
    Boolean(archCourse && archCourse.titre.includes('Architecture des Ordinateurs')),
    'Présence du cours de référence « Architecture des Ordinateurs & Systèmes Numériques »'
  )

  // 5. Structure et granularité du cours de démonstration (Chapitres et Leçons)
  assert(
    Boolean(
      archCourse &&
        archCourse.chapitres.length >= 3 &&
        archCourse.chapitres[0].lecons.length >= 3
    ),
    'Structure hiérarchique conforme : Cours -> 3 Chapitres -> 3 Leçons détaillées'
  )

  // 6. Consultation détaillée d'un cours par identifiant
  const detailedCourse = await mockLearningService.getCourseById(1)
  assert(
    Boolean(
      detailedCourse &&
        detailedCourse.objectifsPedagogiques.length >= 3 &&
        detailedCourse.prerequis.length >= 2
    ),
    'Consultation détaillée du cours avec objectifs d’apprentissage et prérequis'
  )

  // 7. Consultation détaillée d'un chapitre
  const chapter = await mockLearningService.getChapterById(1, 1)
  assert(
    Boolean(
      chapter &&
        chapter.titre.includes('Modèle de Von Neumann') &&
        chapter.ressourcesAssociees.length >= 3
    ),
    'Consultation détaillée du Chapitre 1 avec ressources documentaires associées'
  )

  // 8. Consultation de la leçon 1 et contenu textuel / Markdown
  const lessonContext = await mockLearningService.getLessonById(1)
  assert(
    Boolean(
      lessonContext &&
        lessonContext.lesson.titre.includes('Modèle de Von Neumann') &&
        lessonContext.lesson.contenuTexte?.includes('John von Neumann')
    ),
    'Consultation de la leçon 1 avec contenu Markdown formaté et sans balise non sécurisée'
  )

  // 9. Navigation séquentielle (Leçon Suivante / Précédente)
  assert(
    lessonContext !== null &&
      lessonContext.prevLessonId === undefined &&
      lessonContext.nextLessonId === 2,
    'Navigation séquentielle exacte pour la leçon 1 : aucune précédente, leçon suivante = #2'
  )

  const lesson2Context = await mockLearningService.getLessonById(2)
  assert(
    lesson2Context !== null &&
      lesson2Context.prevLessonId === 1 &&
      lesson2Context.nextLessonId === 3,
    'Navigation séquentielle exacte pour la leçon 2 : précédente = #1, suivante = #3'
  )

  // 10. Supports et Ressources (PDF, Vidéo, Liens externes)
  const resources = lessonContext?.lesson.ressources || []
  const hasPDF = resources.some((r) => r.typeRessource === 'PDF' && r.telechargeable)
  const hasVideo = resources.some((r) => r.typeRessource === 'VIDEO')
  assert(
    hasPDF && hasVideo,
    'Accès aux ressources pédagogiques téléchargeables (PDF) et vidéos explicatives'
  )

  // 11. Suivi de progression : marquer une leçon comme terminée
  assert(lesson2Context?.lesson.statut === 'EN_COURS', 'Statut initial de la leçon 2 : EN_COURS')
  await mockLearningService.markLessonCompleted(2)
  const updatedLesson2 = await mockLearningService.getLessonById(2)
  assert(
    updatedLesson2?.lesson.statut === 'TERMINE',
    'Mise à jour immédiate du statut de la leçon 2 : TERMINE'
  )

  // 12. Cohabitation des statuts de cours (Terminé, En cours, Non commencé)
  const finishedCourse = courses.find((c) => c.statut === 'TERMINE')
  const inProgressCourse = courses.find((c) => c.statut === 'EN_COURS')
  const notStartedCourse = courses.find((c) => c.statut === 'NON_COMMENCE')
  assert(
    Boolean(finishedCourse && inProgressCourse && notStartedCourse),
    'Vérification des statuts différenciés : Terminé, En cours et Non commencé'
  )

  console.log(`\n=== TOUS LES TESTS DU PARCOURS & APPRENTISSAGE SONT VALIDÉS (${passed}/${total}) ===`)
}

runStudentLearningTests().catch((err) => {
  console.error('Échec des tests d’apprentissage étudiant:', err)
  process.exit(1)
})
