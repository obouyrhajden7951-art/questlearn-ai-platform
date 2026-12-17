/**
 * STUDENT DASHBOARD SERVICE — QuestLearn AI
 * Connecteur 100% API backend Laravel (/api/etudiant/dashboard, /api/etudiant/cours/catalogue,
 * /api/etudiant/defis, /api/etudiant/gamification/*).
 * Aucune donnée fictive n'est injectée en production.
 */

import { apiClient, isMockEnabled } from '@/services/api'
import type { StudentDashboardData, StudentCourseProgress, StudentChallengeItem } from '../types/student-dashboard.types'
import { mockStudentDashboardService } from './MockStudentDashboardService'
import { calculateLevelFromXP } from '../utils/gamificationRules'

class StudentDashboardService {
  async getDashboard(): Promise<{ data: StudentDashboardData; source: 'api' | 'mock' }> {
    try {
      const [dashRes, xpRes, badgesRes, catalogRes, defisRes] = await Promise.all([
        apiClient.get('/etudiant/dashboard'),
        apiClient.get('/etudiant/gamification/xp').catch(() => null),
        apiClient.get('/etudiant/gamification/badges/obtained').catch(() => null),
        apiClient.get('/etudiant/cours/catalogue').catch(() => null),
        apiClient.get('/etudiant/defis').catch(() => null),
      ])

      const apiData = dashRes.data?.data
      if (!apiData || !apiData.indicateurs) {
        if (isMockEnabled()) {
          return { data: await mockStudentDashboardService.getDashboardData(), source: 'mock' }
        }
        throw new Error('Réponse dashboard vide')
      }

      const indicateurs = apiData.indicateurs
      const totalXP = Number(xpRes?.data?.data?.totalXP ?? 0)
      const levelInfo = calculateLevelFromXP(totalXP)

      const obtainedBadges = Array.isArray(badgesRes?.data?.data)
        ? badgesRes.data.data
            .filter((b: any) => b?.badge)
            .map((b: any) => ({
              id: String(b.badge.idBadge),
              title: b.badge.nom,
              description: b.badge.description || '',
              iconName: b.badge.icone || 'Award',
              unlockedAt: b.dateObtention || new Date().toISOString(),
              category: b.badge.categorie || 'SPECIAL',
            }))
        : []

      const recentActivities = Array.isArray(apiData.activites_recentes)
        ? apiData.activites_recentes.map((a: any) => ({
            id: String(a.idActivite),
            type: a.type || 'PROGRESSION_COURS',
            titre: a.description || a.type,
            description: a.description || '',
            date: a.date || new Date().toISOString(),
          }))
        : []

      const catalogCourses: any[] = Array.isArray(catalogRes?.data?.data) ? catalogRes.data.data : []
      const mappedCourses: StudentCourseProgress[] = catalogCourses
        .filter((c) => c.estAccessible)
        .map((c) => ({
          idCours: Number(c.idCours),
          titre: String(c.titreCours || 'Cours'),
          description: String(c.descriptionCours || ''),
          progressionPourcentage: Number(c.progressionPourcentage ?? 0),
          chapitreActuel: `${c.nombreChapitres ?? 0} chapitre(s)`,
          derniereLecon: { idLecon: 0, titre: 'Reprendre le parcours', dureeMinutes: 15 },
          prochainsChapitres: Array.isArray(c.objectifsPedagogiques) ? c.objectifsPedagogiques.slice(0, 3) : [],
          statut: 'EN_COURS',
        }))

      const emptyCoursePlaceholder: StudentCourseProgress = {
        idCours: 0,
        titre: 'Catalogue des cours',
        description: 'Explore les cours disponibles et débloque ton prochain chapitre.',
        progressionPourcentage: 0,
        chapitreActuel: 'Aucun cours en cours',
        derniereLecon: { idLecon: 0, titre: 'Voir le catalogue', dureeMinutes: 0 },
        prochainsChapitres: [],
        statut: 'DISPONIBLE',
      }

      const rawDefis: any[] = Array.isArray(defisRes?.data?.data) ? defisRes.data.data : []
      const mappedChallenges: StudentChallengeItem[] = rawDefis.map((d) => ({
        idDefi: Number(d.idDefi),
        titreDefi: String(d.titreDefi || 'Défi'),
        descriptionCourte: String(d.consigne || ''),
        typeDefi: (d.typeDefi as any) || 'QCM',
        difficulte: (d.niveauDifficulte as any) || 'MOYEN',
        pointsXP: 50,
        etoilesRecompense: 5,
        statut: 'DISPONIBLE',
        isRecommended: true,
        recommendationReason: d.salle?.nomSalle ? `Salle : ${d.salle.nomSalle}` : undefined,
      }))

      const mappedData: StudentDashboardData = {
        welcomeMessage: {
          prenom: String(apiData.prenom || 'Étudiant'),
          parcoursActif: mappedCourses[0]?.titre || 'Parcours QuestLearn AI',
          motivationalQuote: 'Chaque chapitre validé débloque de nouveaux défis Escape Game.',
          dateJour: new Date().toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }),
        },
        gamification: {
          level: levelInfo.level,
          levelTitle: levelInfo.title,
          currentXP: totalXP,
          nextLevelXP: levelInfo.nextLevelXP,
          levelProgressPercent: levelInfo.progressPercent,
          starsBalance: Number(indicateurs.solde_etoiles ?? 0),
          completedChallengesCount: Number(indicateurs.defis_reussis ?? 0),
          badgesCount: obtainedBadges.length,
          streakDays: 0,
          badges: obtainedBadges,
        },
        courses: {
          coursEnCours: mappedCourses[0] ?? emptyCoursePlaceholder,
          autresCours: mappedCourses.slice(1),
        },
        challenges: {
          recommandes: mappedChallenges.slice(0, 3),
          disponibles: mappedChallenges,
          enCours: [],
        },
        recentActivities,
        nextActivities: Array.isArray(apiData.prochaines_activites) ? apiData.prochaines_activites : [],
        aiCompanion: {
          idPersonnage: 1,
          nom: 'Tuteur RAG QuestLearn',
          role: 'Assistant pédagogique',
          description: 'Aide basée uniquement sur vos cours et chapitres autorisés.',
          currentAdvice: 'Consultez les documents PDF et posez vos questions depuis chaque leçon.',
          hasChatbotAccess: true,
          hasLessonHelpAccess: true,
        },
        weeklyGoals: [
          {
            id: 'goal-challenges',
            titre: 'Défis réussis',
            description: 'Valide les défis de tes salles Escape Game.',
            cible: Math.max(1, Number(indicateurs.defis_reussis ?? 0) + Number(indicateurs.salles_restantes ?? 1)),
            actuel: Number(indicateurs.defis_reussis ?? 0),
            unite: 'défis',
            progressionPourcentage: Number(indicateurs.taux_reussite ?? 0),
            statut: Number(indicateurs.salles_restantes ?? 1) === 0 ? 'ATTEINT' : 'EN_COURS',
            recompenseXP: 100,
            recompenseEtoiles: 5,
          },
        ],
      }

      return { data: mappedData, source: 'api' }
    } catch (error) {
      if (isMockEnabled()) {
        return { data: await mockStudentDashboardService.getDashboardData(), source: 'mock' }
      }
      throw error
    }
  }
}

export const studentDashboardService = new StudentDashboardService()
