/**
 * MOCK AI ANALYSIS SERVICE — QuestLearn AI
 * Phase 7 — Données simulées réalistes pour le développement et la démo
 */

import type {
  StudentPedagogicalOverview,
  StudentPedagogicalDataSnapshot,
  AIAnalysisRecord,
  AIStatsOverview,
} from '../types/ai-analysis.types'

const MOCK_STUDENTS: StudentPedagogicalOverview[] = [
  {
    idUtilisateur: 101,
    nom: 'Martin',
    prenom: 'Lucas',
    email: 'lucas.martin@questlearn.test',
    groupes: ['Promo Cybersécurité 2026', 'Groupe Alpha'],
    progression: 45,
    total_tentatives: 8,
    tentatives_echouees: 4,
    difficultes_actives: 3,
    needs_attention: true,
    latest_analysis: {
      id: 1,
      date: '2026-11-27T14:30:00Z',
      status: 'TERMINEE',
      performance_level: 'EN_DIFFICULTE',
      summary: 'Blocage persistant sur les échanges asymétriques RSA et la manipulation des clés.',
      provider: 'mock',
    },
  },
  {
    idUtilisateur: 102,
    nom: 'Bernard',
    prenom: 'Emma',
    email: 'emma.bernard@questlearn.test',
    groupes: ['Licence Informatique S3'],
    progression: 88,
    total_tentatives: 15,
    tentatives_echouees: 1,
    difficultes_actives: 0,
    needs_attention: false,
    latest_analysis: {
      id: 2,
      date: '2026-11-26T09:15:00Z',
      status: 'TERMINEE',
      performance_level: 'AVANCE',
      summary: 'Excellente maîtrise des architectures et des protocoles de routage.',
      provider: 'mock',
    },
  },
  {
    idUtilisateur: 103,
    nom: 'Dubois',
    prenom: 'Thomas',
    email: 'thomas.dubois@questlearn.test',
    groupes: ['Promo Cybersécurité 2026'],
    progression: 62,
    total_tentatives: 11,
    tentatives_echouees: 3,
    difficultes_actives: 2,
    needs_attention: false,
    latest_analysis: null,
  },
  {
    idUtilisateur: 104,
    nom: 'Leroy',
    prenom: 'Chloé',
    email: 'chloe.leroy@questlearn.test',
    groupes: ['Licence Informatique S3', 'Groupe Beta'],
    progression: 35,
    total_tentatives: 6,
    tentatives_echouees: 3,
    difficultes_actives: 3,
    needs_attention: true,
    latest_analysis: {
      id: 3,
      date: '2026-11-25T16:45:00Z',
      status: 'TERMINEE',
      performance_level: 'CRITIQUE',
      summary: 'Risque de décrochage sur les structures de données en mémoire vive (cache & pointeurs).',
      provider: 'mock',
    },
  },
  {
    idUtilisateur: 105,
    nom: 'Dupont',
    prenom: 'Alexandre',
    email: 'alex.dupont@questlearn.test',
    groupes: ['Promo Cybersécurité 2026'],
    progression: 70,
    total_tentatives: 9,
    tentatives_echouees: 2,
    difficultes_actives: 1,
    needs_attention: false,
    latest_analysis: null,
  },
  {
    idUtilisateur: 106,
    nom: 'Benali',
    prenom: 'Sarah',
    email: 'sarah.benali@questlearn.test',
    groupes: ['Master 1 IA & Big Data'],
    progression: 92,
    total_tentatives: 14,
    tentatives_echouees: 0,
    difficultes_actives: 0,
    needs_attention: false,
    latest_analysis: {
      id: 4,
      date: '2026-11-28T08:00:00Z',
      status: 'TERMINEE',
      performance_level: 'AVANCE',
      summary: 'Parfaite intégration des modèles de régression et des perceptrons multicouches.',
      provider: 'mock',
    },
  },
  {
    idUtilisateur: 107,
    nom: 'Moreau',
    prenom: 'Maxime',
    email: 'maxime.moreau@questlearn.test',
    groupes: ['Licence Informatique S3'],
    progression: 20,
    total_tentatives: 4,
    tentatives_echouees: 3,
    difficultes_actives: 2,
    needs_attention: true,
    latest_analysis: null,
  },
  {
    idUtilisateur: 108,
    nom: 'Roux',
    prenom: 'Camille',
    email: 'camille.roux@questlearn.test',
    groupes: ['Master 1 IA & Big Data'],
    progression: 55,
    total_tentatives: 7,
    tentatives_echouees: 2,
    difficultes_actives: 1,
    needs_attention: false,
    latest_analysis: null,
  },
]

let analysisHistory: AIAnalysisRecord[] = [
  {
    id: 1,
    created_at: '2026-11-27T14:30:00Z',
    student_id: 101,
    student_name: 'Lucas Martin',
    student_email: 'lucas.martin@questlearn.test',
    admin_id: 1,
    admin_name: 'Super Admin',
    provider: 'gemini (simulé)',
    model: 'gemini-1.5-flash',
    status: 'TERMINEE',
    duration_seconds: 1.45,
    pedagogical_data_snapshot: {
      etudiant: {
        id: 101,
        nom: 'Martin',
        prenom: 'Lucas',
        email: 'lucas.martin@questlearn.test',
        groupes: ['Promo Cybersécurité 2026', 'Groupe Alpha'],
        date_inscription: '2026-09-01',
      },
      progression: {
        etapes_total: 10,
        etapes_validees: 4,
        pourcentage_global: 45,
      },
      evaluations: {
        total_tentatives: 8,
        tentatives_reussies: 4,
        tentatives_echouees: 4,
        score_moyen: 4.8,
        temps_moyen_secondes: 340,
        historique_recent: [
          { defi: 'Chiffrement Asymétrique RSA', score: 3.5, statut: 'ABANDONNEE', temps_secondes: 420, date: '2026-11-27' },
          { defi: 'Signature Numérique', score: 4.0, statut: 'ABANDONNEE', temps_secondes: 380, date: '2026-11-26' },
        ],
      },
      difficultes_detectees: [
        { notion: 'Factorisation de grands entiers', description: 'Blocage sur le principe mathématique de RSA', niveau: 'ELEVE', occurrences: 3, statut: 'A_TRAITER' },
        { notion: 'Paires de clés publiques/privées', description: 'Confusion sur le rôle respectif des clés lors du chiffrement et de la signature', niveau: 'MOYEN', occurrences: 2, statut: 'EN_COURS' },
      ],
      maitrise_notions: [
        { nom_notion: 'Chiffrement symétrique AES', niveau: 'ACQUISE', score_moyen: 8.5 },
        { nom_notion: 'Fonctions de hachage SHA-256', niveau: 'EN_COURS', score_moyen: 6.2 },
        { nom_notion: 'RSA & Asymétrique', niveau: 'NON_ACQUISE', score_moyen: 3.8 },
      ],
    },
    analysis: {
      summary: "Lucas Martin éprouve des difficultés significatives à assimiler le principe asymétrique (RSA). Bien que le chiffrement symétrique soit acquis, la distinction entre chiffrement et signature numérique génère des erreurs récurrentes. Un accompagnement structuré est recommandé avant les examens.",
      performance_level: 'EN_DIFFICULTE',
      mastered_concepts: ['Chiffrement symétrique AES', 'Fonctions de hachage SHA-256 (notions de base)'],
      weak_concepts: ['Paires de clés asymétriques', 'Factorisation RSA', 'Signature numérique vs Chiffrement'],
      recurring_errors: [
        "Utilisation de la clé publique au lieu de la clé privée pour signer un document",
        "Confusion entre confidentialité (chiffrement) et authenticité (signature)",
      ],
      learning_difficulties: [
        "Surcharge cognitive lors des énigmes manipulant plusieurs clés en parallèle",
        "Manque de visualisation géométrique ou pas-à-pas de l'échange de clés",
      ],
      recommendations: [
        "Assigner le module interactif 'Schéma pas-à-pas de l'échange Alice & Bob'.",
        "Proposer un quiz de renforcement de 5 questions exclusivement focalisé sur le rôle des clés.",
        "Activer un premier indice gratuit sur le défi RSA pour débloquer l'apprentissage.",
      ],
      chapters_to_review: ['Chapitre 2 : Cryptographie Asymétrique & PKI'],
      suggested_difficulty: 'FACILE',
      confidence: 0.94,
      data_limitations: [
        "Seulement 2 défis asymétriques tentés jusqu'à présent.",
      ],
    },
  },
]

function delay(ms = 400): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, ms + Math.random() * 200))
}

export const mockAIAnalysisService = {
  async getStats(): Promise<AIStatsOverview> {
    await delay(300)
    const total = analysisHistory.length
    const analyzedIds = new Set(analysisHistory.map((a) => a.student_id))
    const needingAttention = MOCK_STUDENTS.filter((s) => s.needs_attention).length

    return {
      total_analyses: total,
      students_analyzed: analyzedIds.size,
      students_needing_attention: needingAttention,
      students_at_risk_in_db: 3,
      provider_configured: false, // Indique que le provider réel n'a pas de clé dans l'environnement local
      provider_name: 'gemini (mode simulation)',
      model_name: 'gemini-1.5-flash',
      latest_analyses: [...analysisHistory].slice(0, 5),
    }
  },

  async getStudents(search = '', status = 'ALL'): Promise<StudentPedagogicalOverview[]> {
    await delay(350)
    return MOCK_STUDENTS.filter((s) => {
      const matchSearch =
        s.nom.toLowerCase().includes(search.toLowerCase()) ||
        s.prenom.toLowerCase().includes(search.toLowerCase()) ||
        s.email.toLowerCase().includes(search.toLowerCase()) ||
        s.groupes.some((g) => g.toLowerCase().includes(search.toLowerCase()))

      let matchStatus = true
      if (status === 'ANALYZED') matchStatus = Boolean(s.latest_analysis)
      if (status === 'PENDING') matchStatus = !s.latest_analysis
      if (status === 'ATTENTION') matchStatus = s.needs_attention

      return matchSearch && matchStatus
    })
  },

  async getStudentPreview(id: number): Promise<{
    pedagogical_data: StudentPedagogicalDataSnapshot
    system_prompt_preview: string
    provider_configured: boolean
    provider_name: string
    model_name: string
  }> {
    await delay(300)
    const student = MOCK_STUDENTS.find((s) => s.idUtilisateur === id)
    if (!student) {
      throw new Error('Étudiant introuvable')
    }

    const snapshot: StudentPedagogicalDataSnapshot = {
      etudiant: {
        id: student.idUtilisateur,
        nom: student.nom,
        prenom: student.prenom,
        email: student.email,
        groupes: student.groupes,
        date_inscription: '2026-09-01',
      },
      progression: {
        etapes_total: 10,
        etapes_validees: Math.round((student.progression / 100) * 10),
        pourcentage_global: student.progression,
      },
      evaluations: {
        total_tentatives: student.total_tentatives,
        tentatives_reussies: student.total_tentatives - student.tentatives_echouees,
        tentatives_echouees: student.tentatives_echouees,
        score_moyen: student.progression > 60 ? 7.8 : 4.5,
        temps_moyen_secondes: 280,
        historique_recent: [
          { defi: 'Architecture Von Neumann', score: 8.0, statut: 'TERMINEE', temps_secondes: 190, date: '2026-11-20' },
          { defi: 'Cryptographie & Hashes', score: student.needs_attention ? 3.5 : 8.5, statut: student.needs_attention ? 'ABANDONNEE' : 'TERMINEE', temps_secondes: 340, date: '2026-11-24' },
        ],
      },
      difficultes_detectees: student.needs_attention
        ? [
            { notion: 'Protocoles asymétriques & PKI', description: 'Confusion des rôles des clés et de la signature', niveau: 'ELEVE', occurrences: 3, statut: 'A_TRAITER' },
            { notion: 'Gestion de la charge mémoire', description: 'Difficulté à ordonner les niveaux de cache', niveau: 'MOYEN', occurrences: 2, statut: 'EN_COURS' },
          ]
        : [],
      maitrise_notions: [
        { nom_notion: 'Modèle Von Neumann', niveau: 'ACQUISE', score_moyen: 8.8 },
        { nom_notion: 'Chiffrement AES', niveau: student.needs_attention ? 'EN_COURS' : 'ACQUISE', score_moyen: student.needs_attention ? 5.8 : 8.5 },
      ],
    }

    return {
      pedagogical_data: snapshot,
      system_prompt_preview: "Tu es l'assistant pédagogique expert de la plateforme QuestLearn AI...",
      provider_configured: false,
      provider_name: 'gemini (mode simulation)',
      model_name: 'gemini-1.5-flash',
    }
  },

  async analyzeStudent(id: number, forceMock = true): Promise<AIAnalysisRecord> {
    await delay(1200) // Simule le temps de traitement de l'IA (1.2s)
    const preview = await this.getStudentPreview(id)
    const student = preview.pedagogical_data.etudiant

    const performanceLevel =
      preview.pedagogical_data.evaluations.tentatives_echouees >= 3
        ? 'EN_DIFFICULTE'
        : preview.pedagogical_data.progression.pourcentage_global >= 80
        ? 'AVANCE'
        : 'MOYEN'

    const record: AIAnalysisRecord = {
      id: analysisHistory.length + 1,
      created_at: new Date().toISOString(),
      student_id: student.id,
      student_name: `${student.prenom} ${student.nom}`,
      student_email: student.email,
      admin_id: 1,
      admin_name: 'Super Admin',
      provider: 'mock (mode démo)',
      model: 'gemini-1.5-flash-simulated',
      status: 'TERMINEE',
      duration_seconds: 1.25,
      pedagogical_data_snapshot: preview.pedagogical_data,
      analysis: {
        summary: `Analyse pédagogique générée pour ${student.prenom} ${student.nom}. L'étudiant présente un niveau ${performanceLevel.toLowerCase()} avec ${preview.pedagogical_data.evaluations.tentatives_reussies} réussites sur ${preview.pedagogical_data.evaluations.total_tentatives} tentatives globales.`,
        performance_level: performanceLevel,
        mastered_concepts: ['Modèle Von Neumann', 'Syntaxe et requêtes de base'],
        weak_concepts:
          performanceLevel === 'EN_DIFFICULTE'
            ? ['Protocoles asymétriques & PKI', 'Gestion de la charge mémoire']
            : ['Algorithmes de compression avancés'],
        recurring_errors:
          performanceLevel === 'EN_DIFFICULTE'
            ? ["Erreur d'inversion des clés publiques et privées lors du chiffrement asymétrique"]
            : ["Hésitation sur les conditions d'arrêt des boucles de récursion"],
        learning_difficulties: [
          "Surcharge cognitive lors des défis chronométrés à choix multiples",
        ],
        recommendations: [
          "Organiser une séance d'exercices d'application guidés.",
          "Attribuer 2 indices supplémentaires pour les étapes du chapitre 3.",
          "Recommander la relecture de la fiche de synthèse sur la cryptographie.",
        ],
        chapters_to_review: ['Chapitre 2 : Sécurité Applicative', 'Chapitre 3 : Architecture Système'],
        suggested_difficulty: performanceLevel === 'EN_DIFFICULTE' ? 'FACILE' : 'MOYENNE',
        confidence: 0.93,
        data_limitations: [
          "Analyse basée sur un échantillon de tentatives récentes.",
        ],
      },
    }

    analysisHistory.unshift(record)

    // Mettre à jour l'étudiant dans la liste en mémoire
    const targetStudent = MOCK_STUDENTS.find((s) => s.idUtilisateur === id)
    if (targetStudent) {
      targetStudent.latest_analysis = {
        id: record.id,
        date: record.created_at,
        status: record.status,
        performance_level: record.analysis?.performance_level || 'MOYEN',
        summary: record.analysis?.summary,
        provider: record.provider,
      }
      if (performanceLevel === 'AVANCE') {
        targetStudent.needs_attention = false
      }
    }

    return record
  },

  async getStudentHistory(id: number): Promise<AIAnalysisRecord[]> {
    await delay(300)
    return analysisHistory.filter((a) => a.student_id === id)
  },

  async getAnalysis(id: number): Promise<AIAnalysisRecord | null> {
    await delay(250)
    return analysisHistory.find((a) => a.id === id) || null
  },
}
