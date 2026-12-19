import { Routes, Route, Navigate } from 'react-router-dom'
import { AuthGuard } from './AuthGuard'
import { RoleGuard } from './RoleGuard'
import { PublicOnlyRoute } from './PublicOnlyRoute'

// Layouts
import { MainLayout } from '@/components/layout/MainLayout'
import { AdminLayout } from '@/components/layout/AdminLayout'
import { StudentLayout } from '@/components/layout/StudentLayout'
import { GameLayout } from '@/components/layout/GameLayout'

// Public & Common Pages
import { HomePage } from '@/features/home/HomePage'
import { LoginPage } from '@/features/auth/LoginPage'
import { RegisterPage } from '@/features/auth/RegisterPage'
import { ForgotPasswordPage } from '@/features/auth/ForgotPasswordPage'
import { ResetPasswordPage } from '@/features/auth/ResetPasswordPage'
import { AuthGoogleCallbackPage } from '@/features/auth/AuthGoogleCallbackPage'
import { DesignSystemPage } from '@/features/design-system/DesignSystemPage'
import { ForbiddenPage } from '@/features/common/ForbiddenPage'
import { NotFoundPage } from '@/features/common/NotFoundPage'

// Admin Views
import { AdminDashboardPage } from '@/features/admin/dashboard/pages/AdminDashboardPage'
import { AdminStudentsView } from '@/features/admin/views/AdminStudentsView'
import { AdminGroupsView } from '@/features/admin/views/AdminGroupsView'
import { CoursesListPage } from '@/features/admin/courses/pages/CoursesListPage'
import { CourseFormPage } from '@/features/admin/courses/pages/CourseFormPage'
import { CourseDetailPage } from '@/features/admin/courses/pages/CourseDetailPage'
import { ResourcesPage } from '@/features/admin/courses/pages/ResourcesPage'
import { AdminChaptersView } from '@/features/admin/views/AdminChaptersView'
import { AdminAiAnalysisPage } from '@/features/admin/ai-analysis/pages/AdminAiAnalysisPage'
import { AgentIAPage } from '@/features/admin/agent/pages/AgentIAPage'
import { ChallengesListPage } from '@/modules/admin/challenges/pages/ChallengesListPage'
import { ChallengeFormPage } from '@/modules/admin/challenges/pages/ChallengeFormPage'
import { ChallengeDetailPage } from '@/modules/admin/challenges/pages/ChallengeDetailPage'
import { ChallengeAttemptsPage } from '@/modules/admin/challenges/pages/ChallengeAttemptsPage'
import { ChallengeValidationPage } from '@/modules/admin/challenges/pages/ChallengeValidationPage'
import { RoomsPage } from '@/modules/admin/rooms/pages/RoomsPage'
import { AdminExamsView } from '@/features/admin/views/AdminExamsView'
import { AdminStatisticsView } from '@/features/admin/views/AdminStatisticsView'
import { AdminPositioningPage } from '@/features/admin/positioning/pages/AdminPositioningPage'
import { AdminSettingsView } from '@/features/admin/views/AdminSettingsView'
import { AdminFeedbackPage } from '@/features/admin/feedback/AdminFeedbackPage'

// Student Views
import { StudentDashboardPage } from '@/modules/student/dashboard/pages/StudentDashboardPage'
import { StudentLearningPathPage } from '@/modules/student/learning/pages/StudentLearningPathPage'
import { StudentCoursesCatalogPage } from '@/modules/student/learning/pages/StudentCoursesCatalogPage'
import { StudentCourseDetailPage } from '@/modules/student/learning/pages/StudentCourseDetailPage'
import { StudentChapterDetailPage } from '@/modules/student/learning/pages/StudentChapterDetailPage'
import { LessonLearningPage } from '@/modules/student/learning/pages/LessonLearningPage'
import { GameStudioPage } from '@/features/simulation-studio/GameStudioPage'
import { StudentSimulationPage } from '@/features/simulation-studio/StudentSimulationPage'
import { GameWorldPage } from '@/modules/student/game/pages/GameWorldPage'
import { GameRoomPage } from '@/modules/student/game/pages/GameRoomPage'
import { GameMissionPage } from '@/modules/student/game/pages/GameMissionPage'
import { StudentMissionsView } from '@/features/student/views/StudentMissionsView'
import { StudentGameView } from '@/features/student/views/StudentGameView'
import { StudentChallengesView } from '@/features/student/views/StudentChallengesView'
import { StudentResultsView } from '@/features/student/views/StudentResultsView'
import { StudentProfileView } from '@/features/student/views/StudentProfileView'
import { StudentGroupsView } from '@/features/student/views/StudentGroupsView'
import { StudentPositioningPage } from '@/modules/student/positioning/pages/StudentPositioningPage'
import { StudentAIAssistantPage } from '@/modules/student/ai/pages/StudentAIAssistantPage'
import { StudentRewardsPage } from '@/modules/student/rewards/pages/StudentRewardsPage'

export const AppRoutes = () => {
  return (
    <Routes>
      {/* 1. PAGE D'ACCUEIL IMMERSIVE (Expérience dédiée) */}
      <Route path="/" element={<HomePage />} />

      {/* 1b. PUBLIC ROUTES (Accessible à tous via MainLayout) */}
      <Route element={<MainLayout />}>
        <Route path="/design-system" element={<DesignSystemPage />} />
      </Route>

      {/* Routes d'authentification réservées aux utilisateurs NON CONNECTÉS (pages plein écran) */}
      <Route element={<PublicOnlyRoute />}>
        <Route path="/register" element={<RegisterPage />} />
        <Route path="/login" element={<LoginPage />} />
        <Route path="/forgot-password" element={<ForgotPasswordPage />} />
      </Route>
      <Route path="/reset-password" element={<ResetPasswordPage />} />
      <Route path="/auth/google/callback" element={<AuthGoogleCallbackPage />} />

      {/* 2. SYSTEM ERROR ROUTES */}
      <Route path="/403" element={<ForbiddenPage />} />
      <Route path="/404" element={<NotFoundPage />} />

      {/* 3. ADMIN PROTECTED ROUTES (AdminLayout) */}
      <Route element={<AuthGuard />}>
        <Route element={<RoleGuard allowedRoles={['ADMIN']} />}>
          <Route path="/admin" element={<Navigate to="/admin/dashboard" replace />} />
          <Route element={<AdminLayout />}>
            <Route path="/admin/dashboard" element={<AdminDashboardPage />} />
            <Route path="/admin/students" element={<AdminStudentsView />} />
            <Route path="/admin/groups" element={<AdminGroupsView />} />
            <Route path="/admin/courses" element={<CoursesListPage />} />
            <Route path="/admin/courses/new" element={<CourseFormPage />} />
            <Route path="/admin/courses/:id" element={<CourseDetailPage />} />
            <Route path="/admin/courses/:id/edit" element={<CourseFormPage />} />
            <Route path="/admin/chapters" element={<AdminChaptersView />} />
            <Route path="/admin/resources" element={<ResourcesPage />} />
            <Route path="/admin/ai-analysis" element={<AdminAiAnalysisPage />} />
            <Route path="/admin/agent" element={<AgentIAPage />} />
            <Route path="/admin/game-studio" element={<GameStudioPage />} />
            <Route path="/admin/challenges" element={<ChallengesListPage />} />
            <Route path="/admin/rooms" element={<RoomsPage />} />
            <Route path="/admin/challenges/new" element={<ChallengeFormPage />} />
            <Route path="/admin/challenges/attempts" element={<ChallengeAttemptsPage />} />
            <Route path="/admin/challenges/validation" element={<ChallengeValidationPage />} />
            <Route path="/admin/challenges/:id" element={<ChallengeDetailPage />} />
            <Route path="/admin/challenges/:id/edit" element={<ChallengeFormPage />} />
            <Route path="/admin/exams" element={<AdminExamsView />} />
            <Route path="/admin/statistics" element={<AdminStatisticsView />} />
            <Route path="/admin/positioning" element={<AdminPositioningPage />} />
            <Route path="/admin/feedback" element={<AdminFeedbackPage />} />
            <Route path="/admin/settings" element={<AdminSettingsView />} />
          </Route>
        </Route>
      </Route>

      {/* 4. STUDENT PROTECTED ROUTES (StudentLayout) */}
      <Route element={<AuthGuard />}>
        <Route element={<RoleGuard allowedRoles={['ETUDIANT']} />}>
          <Route path="/student" element={<Navigate to="/student/dashboard" replace />} />
          <Route element={<StudentLayout />}>
            <Route path="/student/dashboard" element={<StudentDashboardPage />} />
            <Route path="/student/learning-path" element={<StudentLearningPathPage />} />
            <Route path="/student/courses" element={<StudentCoursesCatalogPage />} />
            <Route path="/student/courses/:id" element={<StudentCourseDetailPage />} />
            <Route path="/student/courses/:id/chapters/:chapterId" element={<StudentChapterDetailPage />} />
            <Route path="/student/lessons/:id" element={<LessonLearningPage />} />
            <Route path="/student/missions" element={<StudentMissionsView />} />
            <Route path="/student/challenges" element={<StudentChallengesView />} />
            <Route path="/student/simulations/:id" element={<StudentSimulationPage />} />
            <Route path="/student/ai-assistant" element={<StudentAIAssistantPage />} />
            <Route path="/student/rewards" element={<StudentRewardsPage />} />
            <Route path="/student/results" element={<StudentResultsView />} />
            <Route path="/student/groups" element={<StudentGroupsView />} />
            <Route path="/student/profile" element={<StudentProfileView />} />
            <Route path="/student/positioning" element={<StudentPositioningPage />} />
          </Route>

          {/* Escape Game HUD Layout (Plein écran immersif) */}
          <Route element={<GameLayout />}>
            <Route path="/student/game" element={<GameWorldPage />} />
            <Route path="/student/game/rooms/:roomId" element={<GameRoomPage />} />
            <Route path="/student/game/mission/:missionId" element={<GameMissionPage />} />
          </Route>
        </Route>
      </Route>

      {/* 5. CATCH-ALL -> 404 */}
      <Route path="*" element={<NotFoundPage />} />
    </Routes>
  )
}
