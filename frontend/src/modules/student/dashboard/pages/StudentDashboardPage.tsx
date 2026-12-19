import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { useStudentLevelStore } from '@/stores/useStudentLevelStore'
import { studentDashboardService } from '../services/StudentDashboardService'
import { StudentHeroBanner } from '../components/StudentHeroBanner'
import { GamificationSection } from '../components/GamificationSection'
import { LearningPathSection } from '../components/LearningPathSection'
import { ChallengesSection } from '../components/ChallengesSection'
import { RecentActivitySection } from '../components/RecentActivitySection'
import { AICompanionWidget } from '../components/AICompanionWidget'
import { WeeklyGoalsSection } from '../components/WeeklyGoalsSection'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import type { StudentDashboardData } from '../types/student-dashboard.types'

export const StudentDashboardPage: React.FC = () => {
  const { user } = useAuthStore()
  const navigate = useNavigate()
  const [data, setData] = useState<StudentDashboardData | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const load = async () => {
      setLoading(true)
      try {
        const res = await studentDashboardService.getDashboard()
        setData(res.data)
        // Synchronise la barre de niveau (header, sidebar, hero) avec l'XP réel de l'étudiant
        useStudentLevelStore.getState().setTotalXP(res.data.gamification.currentXP)
      } catch {
        setData(null)
      } finally {
        setLoading(false)
      }
    }
    load()
  }, [])

  if (loading) {
    return (
      <StudentLoadingScreen
        guide="male"
        message="Chargement de ton tableau de bord et de tes quêtes..."
      />
    )
  }

  if (!data) {
    return (
      <div className="p-12 text-center text-slate-400 ql-card rounded-3xl">
        <p className="text-sm">Impossible de charger le tableau de bord étudiant.</p>
      </div>
    )
  }

  const prenomEtudiant = user?.prenom || data.welcomeMessage.prenom
  const nomEtudiant = user?.nom
  const startedCourses = [data.courses.coursEnCours, ...data.courses.autresCours].filter(
    (c) => c.statut === 'EN_COURS' || c.statut === 'TERMINE'
  ).length

  const allCourses = [data.courses.coursEnCours, ...data.courses.autresCours]
  const overallProgress =
    allCourses.length > 0
      ? Math.round(
          allCourses.reduce((acc, c) => acc + c.progressionPourcentage, 0) / allCourses.length
        )
      : 0

  return (
    <div className="space-y-8 animate-fadeIn">
      {/* 1. Bannière personnalisée + Guides marocains + cartes d'accès rapide */}
      <div className="space-y-4">
        <StudentHeroBanner
          prenom={prenomEtudiant}
          nom={nomEtudiant}
          parcoursActif={data.welcomeMessage.parcoursActif}
          quote={data.welcomeMessage.motivationalQuote}
          dateJour={data.welcomeMessage.dateJour}
          starsBalance={data.gamification.starsBalance}
        />

        {/* 2. Progression & Gamification */}
        <GamificationSection
          profile={data.gamification}
          startedCoursesCount={startedCourses}
          overallProgressPercent={overallProgress}
        />
      </div>

      {/* Prochaines activités à réaliser */}
      {data.nextActivities && data.nextActivities.length > 0 && (
        <div className="p-6 rounded-3xl ql-card-cyan space-y-4">
          <h2 className="text-base font-black text-white">Prochaines activités recommandées</h2>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-3">
            {data.nextActivities.map((act, idx) => (
              <button
                key={`${act.route}-${idx}`}
                type="button"
                onClick={() => navigate(act.route)}
                className="text-left p-4 rounded-2xl bg-white/5 border border-white/10 hover:border-[#22D3EE] transition-all flex items-center justify-between gap-3 cursor-pointer"
              >
                <div>
                  <div className="text-[11px] font-bold uppercase text-[#22D3EE]">{act.type.replace('_', ' ')}</div>
                  <div className="text-sm font-bold text-white">{act.titre}</div>
                  <div className="text-xs text-slate-400">{act.sousTitre}</div>
                </div>
                <span className="text-xs font-extrabold text-[#FBBF24]">{act.pourcentage}%</span>
              </button>
            ))}
          </div>
        </div>
      )}

      {/* 3. Section importante : Ta prochaine aventure t'attend + Missions */}
      <ChallengesSection
        recommandes={data.challenges.recommandes}
        disponibles={data.challenges.disponibles}
        enCours={data.challenges.enCours}
      />

      {/* 4. Section : Continue ton aventure (cours récemment consultés) */}
      <LearningPathSection
        coursEnCours={data.courses.coursEnCours}
        autresCours={data.courses.autresCours}
      />

      {/* 5. Grille 2 colonnes : Activités récentes + Objectifs & Assistant IA */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div className="lg:col-span-7">
          <RecentActivitySection activities={data.recentActivities} />
        </div>

        <div className="lg:col-span-5 space-y-6">
          <WeeklyGoalsSection goals={data.weeklyGoals} />

          <AICompanionWidget
            companion={data.aiCompanion}
            onOpenChatbot={() => navigate('/student/ai-assistant')}
          />
        </div>
      </div>
    </div>
  )
}