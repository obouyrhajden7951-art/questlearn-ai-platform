/**
 * MOCK CHALLENGE SERVICE — QuestLearn AI
 * Phase 8 — Données simulées réalistes et opérations en mémoire
 */

import type {
  Challenge,
  ChallengeAttempt,
  ChallengeFormData,
  ChallengeHint,
  ChallengeQuestion,
  ChallengeStatus,
  GroupChallengeSubmission,
  GroupValidationStatus,
} from '../types/challenges.types'
import { MAX_HINTS_PER_CHALLENGE, validateHintsRule } from '../utils/challengeRules'

const delay = (ms = 250) => new Promise((resolve) => setTimeout(resolve, ms))

let nextChallengeId = 200
let nextQuestionId = 900
let nextOptionId = 3000
let nextHintId = 500

const INITIAL_CHALLENGES: Challenge[] = [
  {
    idDefi: 101,
    idSalle: 1,
    salleNom: 'Salle 1 : Le Pare-Feu Brisé',
    idCours: 1,
    coursTitre: 'Sécurité Web & OWASP Top 10',
    idChapitre: 1,
    chapitreTitre: 'Chapitre 1 : Injections & XSS',
    notions: ['XSS Réfléchie', 'Encodage HTML', 'CSP'],
    titreDefi: 'Diagnostic des Failles XSS Réfléchies',
    descriptionCourte:
      'Identifier les vecteurs d’injection JavaScript et sélectionner les mécanismes de protection adaptés.',
    consigne:
      'Analysez les extraits de code PHP et JavaScript proposés, puis répondez aux questions du QCM pour sécuriser le formulaire de recherche.',
    objectifPedagogique:
      'Comprendre la différence entre XSS réfléchie, stockée et DOM-based, et appliquer l’échappement contextuel.',
    typeDefi: 'QCM',
    difficulte: 'MOYEN',
    dureeEstimeeMinutes: 15,
    dureeMaximaleMinutes: 25,
    tentativesMax: 3,
    scoreMinimum: 7.0,
    pointsRecompense: 120,
    criteresReussite: 'Score minimal de 7/10 sans dépasser 3 tentatives.',
    statut: 'PUBLIE',
    nbTentatives: 42,
    tauxReussite: 76.2,
    dateCreation: '2026-11-10T09:00:00Z',
    dateModification: '2026-11-22T14:30:00Z',
    questions: [
      {
        idQuestion: 801,
        idDefi: 101,
        enonceQuestionDefi:
          'Quelle fonction PHP permet d’échapper correctement les caractères spéciaux HTML avant affichage dans un attribut ou une balise ?',
        typeQuestionDefi: 'QCM_UNIQUE',
        baremeQuestionDefi: 5,
        ordreQuestionDefi: 1,
        explicationPedagogique:
          'htmlspecialchars() avec ENT_QUOTES et UTF-8 neutralise <, >, ", \' et &.',
        options: [
          {
            idOption: 2001,
            idQuestion: 801,
            texteOptionReponse: "htmlspecialchars($input, ENT_QUOTES, 'UTF-8')",
            estCorrecteOptionReponse: true,
          },
          {
            idOption: 2002,
            idQuestion: 801,
            texteOptionReponse: 'addslashes($input)',
            estCorrecteOptionReponse: false,
          },
          {
            idOption: 2003,
            idQuestion: 801,
            texteOptionReponse: 'md5($input)',
            estCorrecteOptionReponse: false,
          },
        ],
      },
      {
        idQuestion: 802,
        idDefi: 101,
        enonceQuestionDefi:
          'Quelles mesures complètent efficacement l’échappement HTML contre les attaques XSS ? (Plusieurs réponses possibles)',
        typeQuestionDefi: 'QCM_MULTIPLE',
        baremeQuestionDefi: 5,
        ordreQuestionDefi: 2,
        explicationPedagogique:
          'Une Content-Security-Policy stricte et les cookies HttpOnly limitent l’impact d’une faille XSS.',
        options: [
          {
            idOption: 2004,
            idQuestion: 802,
            texteOptionReponse: 'Définir une politique Content-Security-Policy (CSP)',
            estCorrecteOptionReponse: true,
          },
          {
            idOption: 2005,
            idQuestion: 802,
            texteOptionReponse: 'Activer le flag HttpOnly sur les cookies de session',
            estCorrecteOptionReponse: true,
          },
          {
            idOption: 2006,
            idQuestion: 802,
            texteOptionReponse: 'Désactiver HTTPS en développement',
            estCorrecteOptionReponse: false,
          },
        ],
      },
    ],
    indices: [
      {
        idIndice: 401,
        idDefi: 101,
        contenuIndice: 'Pensez à la fonction PHP dédiée à la conversion des entités HTML.',
        ordreIndice: 1,
        coutEtoiles: 0,
        conditionDisponibilite: 'Disponible dès le début de la tentative',
      },
      {
        idIndice: 402,
        idDefi: 101,
        contenuIndice: 'Les en-têtes HTTP comme CSP et le flag HttpOnly réduisent la surface d’attaque.',
        ordreIndice: 2,
        coutEtoiles: 1,
        conditionDisponibilite: 'Après 1 erreur ou 5 minutes',
      },
    ],
  },
  {
    idDefi: 102,
    idSalle: 2,
    salleNom: 'Salle 2 : Le Coffre Asymétrique',
    idCours: 2,
    coursTitre: 'Cryptographie Appliquée & PKI',
    idChapitre: 4,
    chapitreTitre: 'Chapitre 2 : Chiffrement RSA & Signatures',
    notions: ['RSA', 'Clé Publique', 'Signature Numérique'],
    titreDefi: 'Échange de Clés RSA & Vérification de Signature',
    descriptionCourte:
      'Exercice pratique d’identification des rôles des clés publique et privée dans un échange chiffré.',
    consigne:
      'Expliquez étape par étape quelle clé utiliser pour chiffrer un secret destiné à Alice, puis comment signer le message.',
    objectifPedagogique:
      'Distinguer confidentialité (clé publique du destinataire) et authenticité (clé privée de l’émetteur).',
    typeDefi: 'TEXTE_COURT',
    difficulte: 'DIFFICILE',
    dureeEstimeeMinutes: 20,
    dureeMaximaleMinutes: 30,
    tentativesMax: 3,
    scoreMinimum: 6.5,
    pointsRecompense: 180,
    criteresReussite: 'Mentionner les deux clés appropriées avec justification.',
    statut: 'PUBLIE',
    nbTentatives: 29,
    tauxReussite: 58.6,
    dateCreation: '2026-11-12T10:15:00Z',
    questions: [
      {
        idQuestion: 803,
        idDefi: 102,
        enonceQuestionDefi:
          'Avec quelle clé devez-vous chiffrer un message pour que seule Alice puisse le déchiffrer ?',
        typeQuestionDefi: 'TEXTE',
        baremeQuestionDefi: 10,
        ordreQuestionDefi: 1,
        explicationPedagogique: 'On chiffre avec la clé publique d’Alice ; seule sa clé privée permet de déchiffrer.',
        options: [],
      },
    ],
    indices: [
      {
        idIndice: 403,
        idDefi: 102,
        contenuIndice: 'Rappelez-vous que seule Alice possède sa clé secrète pour lire le message.',
        ordreIndice: 1,
        coutEtoiles: 0,
        conditionDisponibilite: 'Disponible dès le début',
      },
    ],
  },
  {
    idDefi: 103,
    idSalle: 3,
    salleNom: 'Salle 3 : Laboratoire SQL',
    idCours: 1,
    coursTitre: 'Sécurité Web & OWASP Top 10',
    idChapitre: 2,
    chapitreTitre: 'Chapitre 2 : Requêtes Préparées & SQLi',
    notions: ['PDO', 'Requêtes Préparées', 'Injection SQL'],
    titreDefi: 'Audit Collectif : Sécurisation d’une API Authentification',
    descriptionCourte:
      'Défi de groupe consistant à corriger un contrôleur vulnérable aux injections SQL et soumettre le rapport.',
    consigne:
      'En équipe, analysez le module d’authentification, remplacez les concaténations SQL par des requêtes préparées PDO et soumettez votre correctif.',
    objectifPedagogique:
      'Collaborer sur un audit de sécurité réel et produire un correctif vérifiable.',
    typeDefi: 'DEFI_GROUPE',
    difficulte: 'EXPERT',
    dureeEstimeeMinutes: 45,
    dureeMaximaleMinutes: 60,
    tentativesMax: 2,
    scoreMinimum: 8.0,
    pointsRecompense: 300,
    criteresReussite: 'Validation du livrable par l’administrateur pédagogique.',
    statut: 'PUBLIE',
    nbTentatives: 14,
    tauxReussite: 71.4,
    dateCreation: '2026-11-15T11:30:00Z',
    questions: [],
    indices: [
      {
        idIndice: 404,
        idDefi: 103,
        contenuIndice: 'Utilisez $pdo->prepare(...) avec des paramètres nommés :email.',
        ordreIndice: 1,
        coutEtoiles: 0,
        conditionDisponibilite: 'Disponible dès le début',
      },
      {
        idIndice: 405,
        idDefi: 103,
        contenuIndice: 'Vérifiez également la vérification du hash avec password_verify().',
        ordreIndice: 2,
        coutEtoiles: 1,
        conditionDisponibilite: 'Après 15 minutes',
      },
      {
        idIndice: 406,
        idDefi: 103,
        contenuIndice: 'Ne retournez jamais le message d’erreur SQL brut dans la réponse JSON.',
        ordreIndice: 3,
        coutEtoiles: 2,
        conditionDisponibilite: 'Dernier recours avant validation',
      },
    ],
  },
  {
    idDefi: 104,
    idSalle: 4,
    salleNom: 'Salle 4 : Flux Vidéo TLS',
    idCours: 2,
    coursTitre: 'Cryptographie Appliquée & PKI',
    idChapitre: 5,
    chapitreTitre: 'Chapitre 3 : Handshake TLS 1.3',
    notions: ['TLS 1.3', 'Certificat X.509'],
    titreDefi: 'Vidéo Interactive : Décryptage du Handshake TLS 1.3',
    descriptionCourte:
      'Visionnage guidé avec points d’arrêt pour comprendre l’établissement d’une session sécurisée.',
    consigne:
      'Regardez la séquence vidéo et répondez aux questions intégrées à chaque palier du handshake.',
    objectifPedagogique: 'Maîtriser l’ordre d’échange des messages ClientHello et ServerHello.',
    typeDefi: 'VIDEO_INTERACTIVE',
    difficulte: 'FACILE',
    dureeEstimeeMinutes: 12,
    dureeMaximaleMinutes: 20,
    tentativesMax: 5,
    scoreMinimum: 6.0,
    pointsRecompense: 90,
    criteresReussite: 'Valider au moins 6/10 aux questions de palier.',
    statut: 'A_VALIDER',
    nbTentatives: 0,
    tauxReussite: 0,
    dateCreation: '2026-11-24T16:00:00Z',
    questions: [
      {
        idQuestion: 804,
        idDefi: 104,
        enonceQuestionDefi: 'Quel message initie la connexion TLS 1.3 côté navigateur ?',
        typeQuestionDefi: 'QCM_UNIQUE',
        baremeQuestionDefi: 10,
        ordreQuestionDefi: 1,
        explicationPedagogique: 'Le client envoie toujours ClientHello en premier avec ses suites cryptographiques.',
        options: [
          {
            idOption: 2007,
            idQuestion: 804,
            texteOptionReponse: 'ClientHello',
            estCorrecteOptionReponse: true,
          },
          {
            idOption: 2008,
            idQuestion: 804,
            texteOptionReponse: 'ServerFinished',
            estCorrecteOptionReponse: false,
          },
        ],
      },
    ],
    indices: [],
  },
  {
    idDefi: 105,
    idCours: 3,
    coursTitre: 'Algorithmique & Structures Python',
    idChapitre: 7,
    chapitreTitre: 'Chapitre 1 : Complexité & Boucles',
    notions: ['Complexité O(n)', 'Optimisation'],
    titreDefi: 'Optimisation d’un Script de Recherche en Python',
    descriptionCourte:
      'Exercice pratique visant à réduire la complexité d’un algorithme de recherche de doublons.',
    consigne:
      'Remplacez la double boucle O(n²) par une structure de type set() afin d’atteindre O(n).',
    objectifPedagogique: 'Utiliser les tables de hachage pour optimiser les recherches.',
    typeDefi: 'EXERCICE_PRATIQUE',
    difficulte: 'MOYEN',
    dureeEstimeeMinutes: 25,
    dureeMaximaleMinutes: 40,
    tentativesMax: 3,
    scoreMinimum: 7.0,
    pointsRecompense: 150,
    criteresReussite: 'Passage des tests de performance sur 100 000 éléments.',
    statut: 'BROUILLON',
    nbTentatives: 0,
    tauxReussite: 0,
    dateCreation: '2026-11-26T08:45:00Z',
    questions: [],
    indices: [],
  },
  {
    idDefi: 106,
    idCours: 1,
    coursTitre: 'Sécurité Web & OWASP Top 10',
    idChapitre: 1,
    chapitreTitre: 'Chapitre 1 : Injections & XSS',
    notions: ['CSP', 'En-têtes HTTP'],
    titreDefi: 'Ancien Quiz En-têtes HTTP (V1)',
    descriptionCourte: 'Version archivée du quiz sur les en-têtes de sécurité HTTP.',
    consigne: 'Répondez aux questions sur X-Frame-Options et HSTS.',
    objectifPedagogique: 'Configurer les en-têtes de sécurité serveur.',
    typeDefi: 'QCM',
    difficulte: 'FACILE',
    dureeEstimeeMinutes: 10,
    dureeMaximaleMinutes: 15,
    tentativesMax: 3,
    scoreMinimum: 5.0,
    pointsRecompense: 60,
    criteresReussite: 'Score >= 5/10',
    statut: 'ARCHIVE',
    nbTentatives: 65,
    tauxReussite: 89.2,
    dateCreation: '2026-10-01T10:00:00Z',
    questions: [],
    indices: [],
  },
]

const INITIAL_ATTEMPTS: ChallengeAttempt[] = [
  {
    idTentative: 5001,
    idUtilisateur: 101,
    etudiantNom: 'Lucas Martin',
    etudiantEmail: 'lucas.martin@questlearn.test',
    idGroupe: 1,
    groupeNom: 'Promo Cybersécurité 2026',
    idDefi: 101,
    defiTitre: 'Diagnostic des Failles XSS Réfléchies',
    defiType: 'QCM',
    dateDebutTentative: '2026-11-27T10:00:00Z',
    dateFinTentative: '2026-11-27T10:14:20Z',
    dureeSecondes: 860,
    nbEssais: 2,
    scoreTentative: 5.0,
    scoreMinimum: 7.0,
    statutTentative: 'ECHOUEE',
    reponses: [
      {
        idReponse: 9001,
        idQuestion: 801,
        questionEnonce:
          'Quelle fonction PHP permet d’échapper correctement les caractères spéciaux HTML ?',
        reponseFournie: "htmlspecialchars($input, ENT_QUOTES, 'UTF-8')",
        estCorrecte: true,
        pointsObtenus: 5,
        numeroEssai: 1,
      },
      {
        idReponse: 9002,
        idQuestion: 802,
        questionEnonce: 'Quelles mesures complètent efficacement l’échappement HTML ?',
        reponseFournie: 'Désactiver HTTPS en développement',
        estCorrecte: false,
        pointsObtenus: 0,
        numeroEssai: 2,
        erreurPedagogique:
          'Confusion entre le chiffrement du transport (HTTPS) et la politique de sécurité du navigateur (CSP/HttpOnly).',
      },
    ],
  },
  {
    idTentative: 5002,
    idUtilisateur: 102,
    etudiantNom: 'Emma Bernard',
    etudiantEmail: 'emma.bernard@questlearn.test',
    idGroupe: 2,
    groupeNom: 'Licence Informatique S3',
    idDefi: 101,
    defiTitre: 'Diagnostic des Failles XSS Réfléchies',
    defiType: 'QCM',
    dateDebutTentative: '2026-11-27T11:20:00Z',
    dateFinTentative: '2026-11-27T11:28:10Z',
    dureeSecondes: 490,
    nbEssais: 1,
    scoreTentative: 10.0,
    scoreMinimum: 7.0,
    statutTentative: 'REUSSIE',
    reponses: [
      {
        idReponse: 9003,
        idQuestion: 801,
        questionEnonce:
          'Quelle fonction PHP permet d’échapper correctement les caractères spéciaux HTML ?',
        reponseFournie: "htmlspecialchars($input, ENT_QUOTES, 'UTF-8')",
        estCorrecte: true,
        pointsObtenus: 5,
        numeroEssai: 1,
      },
      {
        idReponse: 9004,
        idQuestion: 802,
        questionEnonce: 'Quelles mesures complètent efficacement l’échappement HTML ?',
        reponseFournie: 'CSP + Cookies HttpOnly',
        estCorrecte: true,
        pointsObtenus: 5,
        numeroEssai: 1,
      },
    ],
  },
  {
    idTentative: 5003,
    idUtilisateur: 103,
    etudiantNom: 'Chloé Petit',
    etudiantEmail: 'chloe.petit@questlearn.test',
    idGroupe: 1,
    groupeNom: 'Promo Cybersécurité 2026',
    idDefi: 102,
    defiTitre: 'Échange de Clés RSA & Vérification de Signature',
    defiType: 'TEXTE_COURT',
    dateDebutTentative: '2026-11-27T15:00:00Z',
    dateFinTentative: '2026-11-27T15:18:45Z',
    dureeSecondes: 1125,
    nbEssais: 1,
    scoreTentative: 8.5,
    scoreMinimum: 6.5,
    statutTentative: 'REUSSIE',
    reponses: [
      {
        idReponse: 9005,
        idQuestion: 803,
        questionEnonce:
          'Avec quelle clé devez-vous chiffrer un message pour que seule Alice puisse le déchiffrer ?',
        reponseFournie:
          'Il faut utiliser la clé publique d’Alice pour chiffrer afin que seule sa clé privée puisse déchiffrer.',
        estCorrecte: true,
        pointsObtenus: 8.5,
        numeroEssai: 1,
      },
    ],
  },
  {
    idTentative: 5004,
    idUtilisateur: 101,
    etudiantNom: 'Lucas Martin',
    etudiantEmail: 'lucas.martin@questlearn.test',
    idGroupe: 1,
    groupeNom: 'Promo Cybersécurité 2026',
    idDefi: 102,
    defiTitre: 'Échange de Clés RSA & Vérification de Signature',
    defiType: 'TEXTE_COURT',
    dateDebutTentative: '2026-11-28T09:10:00Z',
    dureeSecondes: 320,
    nbEssais: 1,
    scoreTentative: 0,
    scoreMinimum: 6.5,
    statutTentative: 'EN_COURS',
    reponses: [],
  },
]

const INITIAL_GROUP_SUBMISSIONS: GroupChallengeSubmission[] = [
  {
    idSoumission: 701,
    idGroupe: 1,
    groupeNom: 'Promo Cybersécurité 2026 — Équipe Alpha',
    idDefi: 103,
    defiTitre: 'Audit Collectif : Sécurisation d’une API Authentification',
    participants: ['Lucas Martin', 'Chloé Petit', 'Hugo Moreau'],
    dateSoumission: '2026-11-27T17:45:00Z',
    livrables: 'AuthController_patched.php + Rapport_OWASP_Alpha.pdf',
    reponsesResume:
      'Toutes les requêtes SQL utilisent désormais PDO::prepare() avec liaison stricte des paramètres et gestion des exceptions sans fuite de stacktrace.',
    progressionPourcentage: 100,
    statutValidation: 'EN_ATTENTE',
    isSimulated: true,
  },
  {
    idSoumission: 702,
    idGroupe: 2,
    groupeNom: 'Licence Informatique S3 — Équipe Beta',
    idDefi: 103,
    defiTitre: 'Audit Collectif : Sécurisation d’une API Authentification',
    participants: ['Emma Bernard', 'Nathan Lefèvre'],
    dateSoumission: '2026-11-26T16:10:00Z',
    livrables: 'LoginPatch_v2.php',
    reponsesResume:
      'Requêtes préparées appliquées sur la connexion, mais la route de réinitialisation contient encore une interpolation.',
    progressionPourcentage: 80,
    statutValidation: 'CORRECTION_DEMANDEE',
    commentaireAdmin: 'Merci de corriger également la méthode resetPassword() avant validation finale.',
    dateDecision: '2026-11-27T09:00:00Z',
    isSimulated: true,
  },
  {
    idSoumission: 703,
    idGroupe: 3,
    groupeNom: 'Promo Cybersécurité 2026 — Équipe Gamma',
    idDefi: 103,
    defiTitre: 'Audit Collectif : Sécurisation d’une API Authentification',
    participants: ['Léa Dubois', 'Thomas Girard'],
    dateSoumission: '2026-11-25T14:20:00Z',
    livrables: 'PR #42 - Security Hardening',
    reponsesResume: 'Correctif complet avec tests unitaires PHPUnit fournis.',
    progressionPourcentage: 100,
    statutValidation: 'VALIDE',
    commentaireAdmin: 'Excellent travail, couverture de tests complète.',
    dateDecision: '2026-11-26T10:30:00Z',
    isSimulated: true,
  },
]

let challengesStore: Challenge[] = structuredClone(INITIAL_CHALLENGES)
const attemptsStore: ChallengeAttempt[] = structuredClone(INITIAL_ATTEMPTS)
const groupSubmissionsStore: GroupChallengeSubmission[] = structuredClone(INITIAL_GROUP_SUBMISSIONS)

export const mockChallengeService = {
  resetForTests() {
    challengesStore = structuredClone(INITIAL_CHALLENGES)
  },

  async getAll(): Promise<Challenge[]> {
    await delay(150)
    return structuredClone(challengesStore)
  },

  async getById(id: number): Promise<Challenge | null> {
    await delay(120)
    const found = challengesStore.find((c) => c.idDefi === id)
    return found ? structuredClone(found) : null
  },

  async create(data: ChallengeFormData): Promise<Challenge> {
    await delay(200)
    const newChallenge: Challenge = {
      idDefi: nextChallengeId++,
      idSalle: data.idSalle,
      salleNom: data.idSalle ? `Salle #${data.idSalle}` : undefined,
      idCours: data.idCours,
      coursTitre: `Cours #${data.idCours}`,
      idChapitre: data.idChapitre,
      chapitreTitre: `Chapitre #${data.idChapitre}`,
      notions: data.notions || [],
      titreDefi: data.titreDefi.trim(),
      descriptionCourte: data.descriptionCourte.trim(),
      consigne: data.consigne.trim(),
      objectifPedagogique: data.objectifPedagogique.trim(),
      typeDefi: data.typeDefi,
      difficulte: data.difficulte,
      dureeEstimeeMinutes: data.dureeEstimeeMinutes,
      dureeMaximaleMinutes: data.dureeMaximaleMinutes,
      tentativesMax: data.tentativesMax,
      scoreMinimum: data.scoreMinimum,
      pointsRecompense: data.pointsRecompense,
      criteresReussite: data.criteresReussite.trim(),
      statut: data.statut,
      nbTentatives: 0,
      tauxReussite: 0,
      dateCreation: new Date().toISOString(),
      questions: [],
      indices: [],
    }
    challengesStore.unshift(newChallenge)
    return structuredClone(newChallenge)
  },

  async update(id: number, data: Partial<ChallengeFormData>): Promise<Challenge> {
    await delay(180)
    const index = challengesStore.findIndex((c) => c.idDefi === id)
    if (index === -1) throw new Error(`Défi #${id} introuvable.`)

    challengesStore[index] = {
      ...challengesStore[index],
      ...data,
      dateModification: new Date().toISOString(),
    }
    return structuredClone(challengesStore[index])
  },

  async updateStatus(id: number, statut: ChallengeStatus): Promise<Challenge> {
    await delay(150)
    const index = challengesStore.findIndex((c) => c.idDefi === id)
    if (index === -1) throw new Error(`Défi #${id} introuvable.`)
    challengesStore[index].statut = statut
    challengesStore[index].dateModification = new Date().toISOString()
    return structuredClone(challengesStore[index])
  },

  async remove(id: number): Promise<void> {
    await delay(150)
    challengesStore = challengesStore.filter((c) => c.idDefi !== id)
  },

  async saveQuestions(defiId: number, questions: ChallengeQuestion[]): Promise<ChallengeQuestion[]> {
    await delay(180)
    const challenge = challengesStore.find((c) => c.idDefi === defiId)
    if (!challenge) throw new Error(`Défi #${defiId} introuvable.`)

    const normalized = questions.map((q, idx) => ({
      ...q,
      idQuestion: q.idQuestion > 0 ? q.idQuestion : nextQuestionId++,
      idDefi: defiId,
      ordreQuestionDefi: idx + 1,
      options: q.options.map((opt) => ({
        ...opt,
        idOption: opt.idOption > 0 ? opt.idOption : nextOptionId++,
        idQuestion: q.idQuestion > 0 ? q.idQuestion : nextQuestionId,
      })),
    }))

    challenge.questions = normalized
    challenge.dateModification = new Date().toISOString()
    return structuredClone(normalized)
  },

  async saveHints(defiId: number, hints: ChallengeHint[]): Promise<ChallengeHint[]> {
    await delay(150)
    const challenge = challengesStore.find((c) => c.idDefi === defiId)
    if (!challenge) throw new Error(`Défi #${defiId} introuvable.`)

    if (hints.length > MAX_HINTS_PER_CHALLENGE) {
      throw new Error(`Maximum ${MAX_HINTS_PER_CHALLENGE} indices autorisés par défi.`)
    }
    const validation = validateHintsRule(hints)
    if (!validation.valid) {
      throw new Error(validation.errors[0])
    }

    const normalized = hints.map((h) => ({
      ...h,
      idIndice: h.idIndice > 0 ? h.idIndice : nextHintId++,
      idDefi: defiId,
    }))
    challenge.indices = normalized
    challenge.dateModification = new Date().toISOString()
    return structuredClone(normalized)
  },

  async getAttempts(): Promise<ChallengeAttempt[]> {
    await delay(150)
    return structuredClone(attemptsStore)
  },

  async getAttemptById(id: number): Promise<ChallengeAttempt | null> {
    await delay(100)
    const found = attemptsStore.find((a) => a.idTentative === id)
    return found ? structuredClone(found) : null
  },

  async getGroupSubmissions(): Promise<GroupChallengeSubmission[]> {
    await delay(150)
    return structuredClone(groupSubmissionsStore)
  },

  async decideGroupSubmission(
    idSoumission: number,
    statutValidation: GroupValidationStatus,
    commentaireAdmin?: string
  ): Promise<GroupChallengeSubmission> {
    await delay(180)
    const index = groupSubmissionsStore.findIndex((s) => s.idSoumission === idSoumission)
    if (index === -1) throw new Error(`Soumission #${idSoumission} introuvable.`)

    groupSubmissionsStore[index] = {
      ...groupSubmissionsStore[index],
      statutValidation,
      commentaireAdmin,
      dateDecision: new Date().toISOString(),
    }
    return structuredClone(groupSubmissionsStore[index])
  },
}
