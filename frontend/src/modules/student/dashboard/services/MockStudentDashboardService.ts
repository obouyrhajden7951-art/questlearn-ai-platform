/**
 * MOCK STUDENT DASHBOARD SERVICE — QuestLearn AI
 * Phase 9 — Données réalistes pour l'espace étudiant
 */

import type { StudentDashboardData } from '../types/student-dashboard.types'
import { calculateLevelFromXP, getRandomMotivationalQuote } from '../utils/gamificationRules'

const delay = (ms = 200) => new Promise((resolve) => setTimeout(resolve, ms))

export const MOCK_STUDENT_DASHBOARD: StudentDashboardData = {
  welcomeMessage: {
    prenom: 'Lucas',
    parcoursActif: 'Parcours Cybersécurité & Défense Applicative',
    motivationalQuote: getRandomMotivationalQuote(1),
    dateJour: new Date().toLocaleDateString('fr-FR', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    }),
  },
  gamification: {
    level: 3,
    levelTitle: 'Initié du Code',
    currentXP: 1350,
    nextLevelXP: 1800,
    levelProgressPercent: calculateLevelFromXP(1350).progressPercent,
    starsBalance: 7,
    completedChallengesCount: 8,
    badgesCount: 5,
    streakDays: 4,
    badges: [
      {
        id: 'b-1',
        title: 'Premier Pas',
        description: 'A validé son premier chapitre avec succès.',
        iconName: 'Footprints',
        unlockedAt: '2026-11-15T10:00:00Z',
        category: 'SPECIAL',
      },
      {
        id: 'b-2',
        title: 'Chasseur de Failles',
        description: 'A résolu 5 défis de type injection sans indice.',
        iconName: 'ShieldAlert',
        unlockedAt: '2026-11-20T14:30:00Z',
        category: 'CHALLENGE',
      },
      {
        id: 'b-3',
        title: 'Flamme Ardente',
        description: 'Série de 3 jours consécutifs d’apprentissage.',
        iconName: 'Flame',
        unlockedAt: '2026-11-26T09:00:00Z',
        category: 'STREAK',
      },
      {
        id: 'b-4',
        title: 'Cryptologue Débutant',
        description: 'Maîtrise validée du chiffrement asymétrique RSA.',
        iconName: 'Key',
        unlockedAt: '2026-11-27T16:15:00Z',
        category: 'MASTERY',
      },
    ],
  },
  courses: {
    coursEnCours: {
      idCours: 1,
      titre: 'Sécurité Web & OWASP Top 10',
      description: 'Maîtrisez la détection et la correction des vulnérabilités web critiques.',
      progressionPourcentage: 65,
      chapitreActuel: 'Chapitre 2 : Requêtes Préparées & Injections SQL',
      derniereLecon: {
        idLecon: 104,
        titre: 'Prévention des SQLi avec PDO::prepare()',
        dureeMinutes: 12,
      },
      prochainsChapitres: [
        'Chapitre 3 : Contrôle d’accès défaillant (BOLA / IDOR)',
        'Chapitre 4 : Configuration de sécurité & En-têtes HTTP',
      ],
      statut: 'EN_COURS',
    },
    autresCours: [
      {
        idCours: 2,
        titre: 'Cryptographie Appliquée & PKI',
        description: 'Comprendre et implémenter les mécanismes de chiffrement moderne.',
        progressionPourcentage: 40,
        chapitreActuel: 'Chapitre 2 : Chiffrement RSA & Signatures',
        derniereLecon: {
          idLecon: 202,
          titre: 'Génération et échange de paires de clés',
          dureeMinutes: 15,
        },
        prochainsChapitres: ['Chapitre 3 : Handshake TLS 1.3'],
        statut: 'EN_COURS',
      },
      {
        idCours: 3,
        titre: 'Algorithmique & Structures Python',
        description: 'Optimisation de code, complexité algorithmique et manipulation de données.',
        progressionPourcentage: 100,
        chapitreActuel: 'Terminé',
        derniereLecon: {
          idLecon: 305,
          titre: 'Bilan final et structures avancées',
          dureeMinutes: 20,
        },
        prochainsChapitres: [],
        statut: 'TERMINE',
      },
      {
        idCours: 4,
        titre: 'Sécurité des Conteneurs & Docker Hardening',
        description: 'Isolation des processus, signatures d’images et bonnes pratiques.',
        progressionPourcentage: 0,
        chapitreActuel: 'Chapitre 1 : Fondations des namespaces Linux',
        derniereLecon: {
          idLecon: 401,
          titre: 'Introduction à l’isolation Linux',
          dureeMinutes: 10,
        },
        prochainsChapitres: ['Chapitre 2 : Dockerfile sécurisé et distroless'],
        statut: 'DISPONIBLE',
      },
    ],
  },
  challenges: {
    recommandes: [
      {
        idDefi: 101,
        titreDefi: 'Diagnostic des Failles XSS Réfléchies',
        descriptionCourte: 'Identifier les vecteurs d’injection JavaScript et sélectionner les protections.',
        typeDefi: 'QCM',
        difficulte: 'MOYEN',
        pointsXP: 120,
        etoilesRecompense: 2,
        statut: 'DISPONIBLE',
        isRecommended: true,
        recommendationReason: 'Recommandé suite à votre révision du Chapitre 1 sur les encodages HTML.',
      },
      {
        idDefi: 102,
        titreDefi: 'Échange de Clés RSA & Vérification de Signature',
        descriptionCourte: 'Exercice pratique sur les rôles des clés publique et privée.',
        typeDefi: 'TEXTE_COURT',
        difficulte: 'DIFFICILE',
        pointsXP: 180,
        etoilesRecompense: 3,
        statut: 'EN_COURS',
        isRecommended: true,
        recommendationReason: 'Consolide la dernière leçon consultée sur la cryptographie asymétrique.',
      },
    ],
    disponibles: [
      {
        idDefi: 104,
        titreDefi: 'Vidéo Interactive : Décryptage du Handshake TLS 1.3',
        descriptionCourte: 'Visionnage guidé avec questions de palier pour comprendre la négociation sécurisée.',
        typeDefi: 'VIDEO_INTERACTIVE',
        difficulte: 'FACILE',
        pointsXP: 90,
        etoilesRecompense: 1,
        statut: 'DISPONIBLE',
      },
      {
        idDefi: 105,
        titreDefi: 'Optimisation d’un Script de Recherche en Python',
        descriptionCourte: 'Réduire la complexité temporelle d’un algorithme de recherche de doublons.',
        typeDefi: 'EXERCICE_PRATIQUE',
        difficulte: 'MOYEN',
        pointsXP: 150,
        etoilesRecompense: 2,
        statut: 'DISPONIBLE',
      },
    ],
    enCours: [
      {
        idDefi: 103,
        titreDefi: 'Audit Collectif : Sécurisation d’une API Authentification',
        descriptionCourte: 'Défi de groupe consistant à corriger un contrôleur vulnérable aux injections SQL.',
        typeDefi: 'DEFI_GROUPE',
        difficulte: 'EXPERT',
        pointsXP: 300,
        etoilesRecompense: 5,
        statut: 'EN_COURS',
      },
    ],
  },
  recentActivities: [
    {
      id: 'act-1',
      type: 'DEFI_REUSSI',
      titre: 'Défi validé : Injection SQL & Bypass d’Auth',
      description: 'Score obtenu : 9.5/10 au premier essai.',
      date: '2026-11-28T16:45:00Z',
      xpGagnes: 150,
      etoilesGagnees: 2,
    },
    {
      id: 'act-2',
      type: 'LECON_TERMINEE',
      titre: 'Leçon terminée : Syntaxe PDO::prepare()',
      description: 'Chapitre 2 du cours Sécurité Web.',
      date: '2026-11-28T15:20:00Z',
      xpGagnes: 50,
    },
    {
      id: 'act-3',
      type: 'BADGE_OBTENU',
      titre: 'Nouveau Badge : Cryptologue Débutant',
      description: 'Félicitations pour votre persévérance !',
      date: '2026-11-27T16:15:00Z',
    },
    {
      id: 'act-4',
      type: 'PROGRESSION_COURS',
      titre: 'Palier franchi : 60% du cours Sécurité Web',
      description: 'Vous avancez à un excellent rythme.',
      date: '2026-11-27T11:00:00Z',
      xpGagnes: 100,
    },
  ],
  aiCompanion: {
    idPersonnage: 1,
    nom: 'Ada — L’Archiviste Cybergénétique',
    role: 'Spécialiste de la Sécurité des Systèmes & Algorithmes',
    description:
      'Compagnon IA analytique inspirée par Ada Lovelace, experte en détection de failles logiques et cryptographie.',
    currentAdvice:
      '« Attention lors de l’utilisation de PDO::query() avec des variables concaténées : privilégiez toujours PDO::prepare() et bindValue() pour garantir une neutralisation totale. »',
    hasChatbotAccess: true,
    hasLessonHelpAccess: true,
  },
  weeklyGoals: [
    {
      id: 'wg-1',
      titre: 'Valider 4 leçons de sécurité',
      description: 'Maintenir un rythme soutenu dans votre cours principal.',
      cible: 4,
      actuel: 3,
      unite: 'leçons',
      progressionPourcentage: 75,
      statut: 'EN_COURS',
      recompenseXP: 100,
      recompenseEtoiles: 1,
    },
    {
      id: 'wg-2',
      titre: 'Réussir 2 défis techniques',
      description: 'Mettre en pratique les connaissances théoriques.',
      cible: 2,
      actuel: 2,
      unite: 'défis',
      progressionPourcentage: 100,
      statut: 'ATTEINT',
      recompenseXP: 150,
      recompenseEtoiles: 2,
    },
    {
      id: 'wg-3',
      titre: 'Étudier au moins 60 minutes',
      description: 'Temps cumulé sur les leçons et exercices.',
      cible: 60,
      actuel: 48,
      unite: 'minutes',
      progressionPourcentage: 80,
      statut: 'EN_COURS',
      recompenseXP: 80,
      recompenseEtoiles: 1,
    },
  ],
}

export const mockStudentDashboardService = {
  async getDashboardData(): Promise<StudentDashboardData> {
    await delay(180)
    return structuredClone(MOCK_STUDENT_DASHBOARD)
  },
}
