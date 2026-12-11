/**
 * SUITE DE TESTS AUTOMATISÉE — MODULE DÉFIS PÉDAGOGIQUES (PHASE 8)
 * QuestLearn AI
 */

import { mockChallengeService } from '../modules/admin/challenges/services/MockChallengeService'
import {
  validateHintsRule,
  validateQuestionRule,
  validateChallengeForm,
  sanitizeQuestionsForStudentPreview,
  computeChallengeStats,
  MAX_HINTS_PER_CHALLENGE,
} from '../modules/admin/challenges/utils/challengeRules'
import type {
  ChallengeFormData,
  ChallengeHint,
  ChallengeQuestion,
} from '../modules/admin/challenges/types/challenges.types'

async function runChallengeTests() {
  console.log('=== DÉBUT DES TESTS PHASE 8 — GESTION DES DÉFIS PÉDAGOGIQUES ===\n')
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

  // 1. Chargement de la liste des défis
  mockChallengeService.resetForTests()
  const initialChallenges = await mockChallengeService.getAll()
  assert(initialChallenges.length >= 6, 'Chargement de la liste initiale des défis (>= 6 défis)')

  // 2. Recherche et filtres par statut et type
  const published = initialChallenges.filter((c) => c.statut === 'PUBLIE')
  assert(published.length >= 3, 'Filtrage correct des défis au statut PUBLIE')

  const qcmChallenges = initialChallenges.filter((c) => c.typeDefi === 'QCM')
  assert(qcmChallenges.length >= 2, 'Filtrage par type QCM')

  // 3. Calcul des statistiques (KPIs)
  const stats = computeChallengeStats(initialChallenges)
  assert(
    stats.total === initialChallenges.length &&
      stats.publies === published.length &&
      stats.enAttenteValidation >= 1,
    'Calcul cohérent des statistiques globales (total, publiés, en attente)'
  )

  // 4. Création d'un nouveau défi
  const newChallengeData: ChallengeFormData = {
    titreDefi: 'Nouveau Défi Cryptographie AES-256',
    descriptionCourte: 'Exercice complet sur les modes de chiffrement CBC et GCM.',
    consigne: 'Sélectionnez le mode de chiffrement assurant l’intégrité et l’authenticité.',
    objectifPedagogique: 'Comprendre l’avantage d’AEAD avec AES-GCM.',
    typeDefi: 'QCM',
    difficulte: 'DIFFICILE',
    dureeEstimeeMinutes: 20,
    dureeMaximaleMinutes: 30,
    tentativesMax: 3,
    scoreMinimum: 7,
    pointsRecompense: 150,
    criteresReussite: 'Score minimum de 7/10',
    statut: 'BROUILLON',
    idCours: 2,
    idChapitre: 4,
    notions: ['AES', 'CBC', 'GCM'],
  }
  const created = await mockChallengeService.create(newChallengeData)
  assert(created.idDefi >= 200 && created.titreDefi.includes('AES-256'), 'Création d’un défi avec ID auto-généré')

  // 5. Modification du défi
  const updated = await mockChallengeService.update(created.idDefi, {
    titreDefi: 'Nouveau Défi Cryptographie AES-256 (Mis à jour)',
    difficulte: 'EXPERT',
  })
  assert(
    updated.titreDefi.includes('Mis à jour') && updated.difficulte === 'EXPERT',
    'Mise à jour des métadonnées du défi'
  )

  // 6. Archivage d'un défi
  const archived = await mockChallengeService.updateStatus(created.idDefi, 'ARCHIVE')
  assert(archived.statut === 'ARCHIVE', 'Archivage avec succès du défi')

  // 7. Validation formulaire défi (règles métier)
  const invalidForm = validateChallengeForm({
    ...newChallengeData,
    titreDefi: 'abc', // trop court (< 4)
    scoreMinimum: 12, // dépasse 10
    dureeMaximaleMinutes: 5, // inférieure à dureeEstimee (20)
  })
  assert(
    Boolean(invalidForm.titreDefi) &&
      Boolean(invalidForm.scoreMinimum) &&
      Boolean(invalidForm.dureeMaximaleMinutes),
    'Validation stricte du formulaire de défi (titre court, score > 10, durée max < estimée)'
  )

  // 8. Éditeur de questions QCM : validation question sans proposition correcte
  const invalidQuestion: ChallengeQuestion = {
    idQuestion: 1,
    idDefi: created.idDefi,
    enonceQuestionDefi: 'Question test sans réponse correcte ?',
    typeQuestionDefi: 'QCM_UNIQUE',
    baremeQuestionDefi: 5,
    ordreQuestionDefi: 1,
    options: [
      { idOption: 1, idQuestion: 1, texteOptionReponse: 'Choix A', estCorrecteOptionReponse: false },
      { idOption: 2, idQuestion: 1, texteOptionReponse: 'Choix B', estCorrecteOptionReponse: false },
    ],
  }
  const qErrors = validateQuestionRule(invalidQuestion)
  assert(
    qErrors.some((e) => e.includes('correcte')),
    'Détection d’une question QCM sans aucune bonne réponse'
  )

  // 9. Éditeur de questions QCM : validation choix unique avec réponses multiples
  const multiCorrectInSingle: ChallengeQuestion = {
    ...invalidQuestion,
    options: [
      { idOption: 1, idQuestion: 1, texteOptionReponse: 'Choix A', estCorrecteOptionReponse: true },
      { idOption: 2, idQuestion: 1, texteOptionReponse: 'Choix B', estCorrecteOptionReponse: true },
    ],
  }
  const singleErr = validateQuestionRule(multiCorrectInSingle)
  assert(
    singleErr.some((e) => e.includes('seule bonne réponse')),
    'Rejet de réponses multiples pour une question à choix unique'
  )

  // 10. Sauvegarde des questions d’un défi
  const validQuestions: ChallengeQuestion[] = [
    {
      idQuestion: 0,
      idDefi: created.idDefi,
      enonceQuestionDefi: 'Quel mode AES intègre une authentification (AEAD) ?',
      typeQuestionDefi: 'QCM_UNIQUE',
      baremeQuestionDefi: 10,
      ordreQuestionDefi: 1,
      explicationPedagogique: 'GCM fournit confidentialité et intégrité avec GMAC.',
      options: [
        { idOption: 0, idQuestion: 0, texteOptionReponse: 'GCM', estCorrecteOptionReponse: true },
        { idOption: 0, idQuestion: 0, texteOptionReponse: 'CBC', estCorrecteOptionReponse: false },
      ],
    },
  ]
  const savedQuestions = await mockChallengeService.saveQuestions(created.idDefi, validQuestions)
  assert(
    savedQuestions.length === 1 && savedQuestions[0].idQuestion > 0,
    'Enregistrement des questions avec génération des IDs et ordre'
  )

  // 11. Sécurité aperçu étudiant : aucune bonne réponse ni explication divulguée
  const studentView = sanitizeQuestionsForStudentPreview(savedQuestions)
  const hasLeak = studentView.some(
    (q: any) =>
      q.explicationPedagogique !== undefined ||
      q.options.some((opt: any) => opt.estCorrecteOptionReponse !== undefined)
  )
  assert(
    !hasLeak && studentView[0].options[0].texteOptionReponse === 'GCM',
    'Sécurisation de l’aperçu étudiant : aucune bonne réponse ou explication divulguée'
  )

  // 12. Règle des 3 indices : validation de la limite maximale (<= 3)
  const fourHints: ChallengeHint[] = [
    { idIndice: 1, idDefi: created.idDefi, contenuIndice: 'Indice 1', ordreIndice: 1, coutEtoiles: 0, conditionDisponibilite: 'Immédiat' },
    { idIndice: 2, idDefi: created.idDefi, contenuIndice: 'Indice 2', ordreIndice: 2, coutEtoiles: 1, conditionDisponibilite: 'Après 5m' },
    { idIndice: 3, idDefi: created.idDefi, contenuIndice: 'Indice 3', ordreIndice: 3, coutEtoiles: 2, conditionDisponibilite: 'Après 10m' },
    { idIndice: 4, idDefi: created.idDefi, contenuIndice: 'Indice 4', ordreIndice: 1 as any, coutEtoiles: 3, conditionDisponibilite: 'Interdit' },
  ]
  const hintsValidation = validateHintsRule(fourHints)
  assert(
    !hintsValidation.valid && hintsValidation.errors.some((e) => e.includes(String(MAX_HINTS_PER_CHALLENGE))),
    'Règle des 3 indices : rejet d’un 4ème indice'
  )

  // 13. Règle des 3 indices : ordres obligatoires 1, 2, 3 sans doublons
  const duplicateOrderHints: ChallengeHint[] = [
    { idIndice: 1, idDefi: created.idDefi, contenuIndice: 'Indice A', ordreIndice: 1, coutEtoiles: 0, conditionDisponibilite: 'Immédiat' },
    { idIndice: 2, idDefi: created.idDefi, contenuIndice: 'Indice B', ordreIndice: 1, coutEtoiles: 1, conditionDisponibilite: 'Erreur' },
  ]
  const duplicateCheck = validateHintsRule(duplicateOrderHints)
  assert(
    !duplicateCheck.valid && duplicateCheck.errors.some((e) => e.includes('plusieurs fois')),
    'Règle des indices : détection d’ordres dupliqués'
  )

  // 14. Sauvegarde des indices conformes
  const validHints: ChallengeHint[] = [
    { idIndice: 0, idDefi: created.idDefi, contenuIndice: 'Pensez à Galois/Counter Mode.', ordreIndice: 1, coutEtoiles: 0, conditionDisponibilite: 'Début' },
    { idIndice: 0, idDefi: created.idDefi, contenuIndice: 'Le tag d’authentification fait la différence.', ordreIndice: 2, coutEtoiles: 1, conditionDisponibilite: 'Après 1 échec' },
  ]
  const savedHints = await mockChallengeService.saveHints(created.idDefi, validHints)
  assert(savedHints.length === 2 && savedHints[0].idIndice > 0, 'Enregistrement de 2 indices valides')

  // 15. Suivi des tentatives : consultation de l’historique
  const attempts = await mockChallengeService.getAttempts()
  assert(attempts.length >= 4, 'Consultation de l’historique des tentatives (>= 4)')

  // 16. Suivi des tentatives : consultation du détail des réponses d’une tentative
  const detailAttempt = await mockChallengeService.getAttemptById(5001)
  assert(
    detailAttempt !== null &&
      detailAttempt.reponses.length >= 2 &&
      detailAttempt.reponses[1].erreurPedagogique !== undefined,
    'Consultation du détail d’une tentative avec réponses et diagnostic d’erreur pédagogique'
  )

  // 17. Validation des challenges de groupe : consultation des soumissions
  const groupSubmissions = await mockChallengeService.getGroupSubmissions()
  assert(groupSubmissions.length >= 3, 'Récupération des soumissions de challenges de groupe (>= 3)')

  // 18. Validation d'un challenge de groupe avec commentaire
  const validatedSubmission = await mockChallengeService.decideGroupSubmission(
    701,
    'VALIDE',
    'Validation avec félicitations du jury'
  )
  assert(
    Boolean(
      validatedSubmission.statutValidation === 'VALIDE' &&
        validatedSubmission.commentaireAdmin?.includes('félicitations')
    ),
    'Validation d’une soumission collective avec enregistrement du commentaire'
  )

  // 19. Demande de correction d'un challenge de groupe
  const correctionSubmission = await mockChallengeService.decideGroupSubmission(
    702,
    'CORRECTION_DEMANDEE',
    'Corriger la faille restante sur le mot de passe'
  )
  assert(
    Boolean(correctionSubmission.statutValidation === 'CORRECTION_DEMANDEE' &&
      correctionSubmission.dateDecision !== undefined),
    'Demande de correction d’un livrable de groupe avec horodatage'
  )

  console.log(`\n=== TOUS LES TESTS DES DÉFIS SONT VALIDÉS (${passed}/${total}) ===`)
}

runChallengeTests().catch((err) => {
  console.error('Échec lors de l’exécution des tests de défis:', err)
  process.exit(1)
})
