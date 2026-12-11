import React, { useEffect, useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import {
  Swords,
  Star,
  Zap,
  Target,
  Play,
  CheckCircle2,
  Lock,
  Sparkles,
  HelpCircle,
  Puzzle,
  Gamepad2,
} from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import { MoroccanGuideCharacter } from '@/components/characters/MoroccanGuides'
import { apiClient, isMockEnabled } from '@/services/api'
import { MOCK_STUDENT_DASHBOARD } from '@/modules/student/dashboard/services/MockStudentDashboardService'

type QuestStatus = 'DISPONIBLE' | 'EN_COURS' | 'TERMINEE' | 'VERROUILLEE'
type QuestKind = 'QUIZ' | 'ENIGME' | 'DEFI'

interface QuestItem {
  id: number
  titre: string
  description: string
  objectif: string
  kind: QuestKind
  difficulte: 'FACILE' | 'MOYEN' | 'DIFFICILE' | 'EXPERT'
  statut: QuestStatus
  progression: number
  pointsXP: number
  etoiles: number
  salleId?: number
}

const KIND_LABELS: Record<QuestKind, { label: string; Icon: React.FC<{ className?: string }> }> = {
  QUIZ: { label: 'Quiz', Icon: HelpCircle },
  ENIGME: { label: 'Énigme', Icon: Puzzle },
  DEFI: { label: 'Défi', Icon: Swords },
}

export const StudentMissionsView: React.FC = () => {
  const navigate = useNavigate()
  const [quests, setQuests] = useState<QuestItem[]>([])
  const [loading, setLoading] = useState(true)
  const [statusFilter, setStatusFilter] = useState<'ALL' | QuestStatus>('ALL')
  const [kindFilter, setKindFilter] = useState<'ALL' | QuestKind>('ALL')

  useEffect(() => {
    const loadQuests = async () => {
      setLoading(true)
      try {
        const res = await apiClient.get('/etudiant/defis')
        const raw = res.data?.data ?? []
        if (Array.isArray(raw) && raw.length > 0) {
          const mapped: QuestItem[] = raw.map((d: any) => ({
            id: Number(d.idDefi ?? d.id),
            titre: d.titreDefi || d.nomDefi || 'Mission',
            description: d.consigne || d.consigneDefi || d.descriptionDefi || 'Relève ce défi pédagogique.',
            objectif: d.objectifPedagogique || 'Valider les notions clés du chapitre.',
            kind:
              d.typeDefi === 'QCM'
                ? 'QUIZ'
                : d.typeDefi === 'TEXTE_COURT'
                  ? 'ENIGME'
                  : 'DEFI',
            difficulte: d.difficulte || 'MOYEN',
            statut:
              d.statutTentative === 'REUSSIE'
                ? 'TERMINEE'
                : d.statutTentative === 'EN_COURS'
                  ? 'EN_COURS'
                  : 'DISPONIBLE',
            progression: d.statutTentative === 'REUSSIE' ? 100 : d.statutTentative === 'EN_COURS' ? 50 : 0,
            pointsXP: Number(d.pointsXP ?? 120),
            etoiles: Number(d.etoilesRecompense ?? 2),
            salleId: d.idSalle ?? 1,
          }))
          setQuests(mapped)
          setLoading(false)
          return
        }
      } catch {
        // Fallback mock uniquement si mode mock actif
      }

      if (isMockEnabled()) {
        const allMock = [
          ...MOCK_STUDENT_DASHBOARD.challenges.enCours,
          ...MOCK_STUDENT_DASHBOARD.challenges.recommandes,
          ...MOCK_STUDENT_DASHBOARD.challenges.disponibles,
        ]
        const mapped: QuestItem[] = allMock.map((c, idx) => ({
          id: c.idDefi,
          titre: c.titreDefi,
          description: c.descriptionCourte,
          objectif:
            c.recommendationReason ||
            'Consolider ta maîtrise pratique et débloquer la salle suivante.',
          kind: c.typeDefi === 'QCM' ? 'QUIZ' : c.typeDefi === 'TEXTE_COURT' ? 'ENIGME' : 'DEFI',
          difficulte: c.difficulte,
          statut: c.statut === 'EN_COURS' ? 'EN_COURS' : idx === 4 ? 'TERMINEE' : 'DISPONIBLE',
          progression: c.statut === 'EN_COURS' ? 55 : idx === 4 ? 100 : 0,
          pointsXP: c.pointsXP,
          etoiles: c.etoilesRecompense,
          salleId: (idx % 3) + 1,
        }))
        setQuests(mapped)
      }
      setLoading(false)
    }

    loadQuests()
  }, [])

  const filteredQuests = useMemo(() => {
    return quests.filter((q) => {
      if (statusFilter !== 'ALL' && q.statut !== statusFilter) return false
      if (kindFilter !== 'ALL' && q.kind !== kindFilter) return false
      return true
    })
  }, [quests, statusFilter, kindFilter])

  const counts = useMemo(() => {
    return {
      total: quests.length,
      disponible: quests.filter((q) => q.statut === 'DISPONIBLE').length,
      enCours: quests.filter((q) => q.statut === 'EN_COURS').length,
      terminee: quests.filter((q) => q.statut === 'TERMINEE').length,
    }
  }, [quests])

  if (loading) {
    return (
      <StudentLoadingScreen
        guide="male"
        message="Ouverture de ton journal de quêtes et défis..."
      />
    )
  }

  return (
    <div className="space-y-7 animate-fadeIn">
      {/* Header Journal de Quêtes */}
      <div className="relative overflow-hidden rounded-[2rem] border border-[#8B5CF6]/30 bg-gradient-to-br from-[#140F34]/95 via-[#0B1128]/95 to-[#09152B]/95 p-6 sm:p-8 shadow-xl">
        <div className="absolute inset-0 ql-moroccan-lattice opacity-35 pointer-events-none" />
        <div className="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
          <div className="lg:col-span-8 space-y-3">
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#8B5CF6]/20 border border-[#A78BFA]/40 text-[#EDE9FE] text-xs font-bold">
              <Swords className="w-3.5 h-3.5 text-[#FBBF24]" />
              <span>Journal de Quêtes & Défis</span>
            </div>

            <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
              Mes missions et défis
            </h1>
            <p className="text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed">
              Relève des quiz, énigmes et défis pratiques pour gagner de l'expérience XP et des étoiles. Les règles officielles de validation et d'indices s'appliquent à chaque tentative.
            </p>

            {/* Compteurs rapides */}
            <div className="flex flex-wrap items-center gap-2.5 pt-1">
              <span className="px-3 py-1 rounded-xl bg-white/5 border border-white/10 text-xs font-bold text-slate-200">
                {counts.disponible} disponibles
              </span>
              <span className="px-3 py-1 rounded-xl bg-[#06B6D4]/15 border border-[#22D3EE]/30 text-xs font-bold text-[#22D3EE]">
                {counts.enCours} en cours
              </span>
              <span className="px-3 py-1 rounded-xl bg-[#10B981]/15 border border-[#10B981]/30 text-xs font-bold text-[#10B981]">
                {counts.terminee} terminées
              </span>
            </div>
          </div>

          <div className="lg:col-span-4 hidden sm:flex justify-center">
            <div className="w-52">
              <MoroccanGuideCharacter
                character="male"
                size="sm"
                showNameplate={false}
                speechBubble="Choisis ta quête ! Utilise tes étoiles avec stratégie pour les indices."
              />
            </div>
          </div>
        </div>
      </div>

      {/* Filtres Statut + Catégorie (Quiz / Énigmes / Défis) */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-3 p-4 rounded-2xl ql-card">
        <div className="flex flex-wrap items-center gap-2">
          {(
            [
              { id: 'ALL', label: 'Toutes' },
              { id: 'DISPONIBLE', label: 'Disponibles' },
              { id: 'EN_COURS', label: 'En cours' },
              { id: 'TERMINEE', label: 'Terminées' },
            ] as const
          ).map((tab) => (
            <button
              key={tab.id}
              type="button"
              onClick={() => setStatusFilter(tab.id)}
              className={`px-3.5 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer ${
                statusFilter === tab.id
                  ? 'bg-[#22D3EE] text-[#060918]'
                  : 'bg-white/5 text-slate-300 hover:bg-white/10'
              }`}
            >
              {tab.label}
            </button>
          ))}
        </div>

        <div className="flex flex-wrap items-center gap-2">
          {(
            [
              { id: 'ALL', label: 'Tous types' },
              { id: 'QUIZ', label: 'Quiz' },
              { id: 'ENIGME', label: 'Énigmes' },
              { id: 'DEFI', label: 'Défis' },
            ] as const
          ).map((tab) => (
            <button
              key={tab.id}
              type="button"
              onClick={() => setKindFilter(tab.id)}
              className={`px-3 py-1.5 rounded-xl text-xs font-semibold border transition-all cursor-pointer ${
                kindFilter === tab.id
                  ? 'bg-[#8B5CF6]/25 border-[#A78BFA]/60 text-white'
                  : 'bg-transparent border-white/10 text-slate-400 hover:text-white'
              }`}
            >
              {tab.label}
            </button>
          ))}
        </div>
      </div>

      {/* Liste des missions */}
      {filteredQuests.length === 0 ? (
        <div className="p-12 rounded-3xl ql-card text-center space-y-2 text-slate-400">
          <Sparkles className="w-8 h-8 mx-auto text-[#A78BFA]" />
          <p className="text-sm font-bold text-white">Aucune mission dans cette catégorie</p>
          <p className="text-xs">Essaie un autre filtre ou explore le mode Escape Game.</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          {filteredQuests.map((quest) => {
            const KindInfo = KIND_LABELS[quest.kind]
            const KindIcon = KindInfo.Icon
            const isDone = quest.statut === 'TERMINEE'
            const isLocked = quest.statut === 'VERROUILLEE'

            return (
              <div
                key={quest.id}
                className={`p-5 rounded-3xl flex flex-col justify-between gap-4 border transition-all ${
                  quest.statut === 'EN_COURS'
                    ? 'ql-card-cyan border-[#22D3EE]/45'
                    : isDone
                      ? 'ql-card border-[#10B981]/35'
                      : 'ql-card hover:border-[#8B5CF6]/45'
                }`}
              >
                <div className="space-y-3">
                  <div className="flex flex-wrap items-center justify-between gap-2">
                    <span className="inline-flex items-center gap-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-white/5 border border-white/10 text-slate-200">
                      <KindIcon className="w-3.5 h-3.5 text-[#22D3EE]" />
                      {KindInfo.label}
                    </span>

                    <div className="flex items-center gap-1.5">
                      <Badge
                        variant={
                          quest.difficulte === 'FACILE'
                            ? 'success'
                            : quest.difficulte === 'MOYEN'
                              ? 'cyan'
                              : quest.difficulte === 'DIFFICILE'
                                ? 'warning'
                                : 'danger'
                        }
                        size="sm"
                      >
                        {quest.difficulte}
                      </Badge>
                      <Badge
                        variant={
                          isDone ? 'success' : quest.statut === 'EN_COURS' ? 'cyan' : 'primary'
                        }
                        size="sm"
                      >
                        {isDone
                          ? 'Terminée'
                          : quest.statut === 'EN_COURS'
                            ? 'En cours'
                            : 'Disponible'}
                      </Badge>
                    </div>
                  </div>

                  <h3 className="text-base font-bold text-white leading-snug">{quest.titre}</h3>
                  <p className="text-xs text-slate-300 line-clamp-2">{quest.description}</p>

                  <div className="p-3 rounded-2xl bg-[#070C1F]/70 border border-white/10 flex items-start gap-2 text-[11px] text-slate-300">
                    <Target className="w-3.5 h-3.5 text-[#A78BFA] shrink-0 mt-0.5" />
                    <span className="line-clamp-2">{quest.objectif}</span>
                  </div>
                </div>

                <div className="space-y-3 pt-2 border-t border-white/10">
                  <div className="space-y-1">
                    <div className="flex justify-between text-[11px] font-bold text-slate-400">
                      <span>Progression</span>
                      <span className="text-[#22D3EE]">{quest.progression}%</span>
                    </div>
                    <ProgressBar
                      value={quest.progression}
                      variant={isDone ? 'success' : 'accent'}
                      size="sm"
                    />
                  </div>

                  <div className="flex items-center justify-between gap-2">
                    <div className="flex items-center gap-2.5 text-xs font-bold">
                      <span className="inline-flex items-center gap-1 text-[#10B981]">
                        <Zap className="w-3.5 h-3.5" /> +{quest.pointsXP} XP
                      </span>
                      <span className="inline-flex items-center gap-1 text-[#FBBF24]">
                        <Star className="w-3.5 h-3.5 fill-[#FBBF24]" /> +{quest.etoiles}
                      </span>
                    </div>

                    {isLocked ? (
                      <span className="inline-flex items-center gap-1 text-xs text-slate-400 font-semibold">
                        <Lock className="w-3.5 h-3.5" /> Verrouillée
                      </span>
                    ) : (
                      <button
                        type="button"
                        onClick={() => navigate('/student/challenges', { state: { challengeId: quest.id } })}
                        className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all cursor-pointer"
                      >
                        {isDone ? (
                          <>
                            <CheckCircle2 className="w-3.5 h-3.5" />
                            <span>Revoir</span>
                          </>
                        ) : (
                          <>
                            <Play className="w-3.5 h-3.5 fill-current" />
                            <span>{quest.statut === 'EN_COURS' ? 'Continuer' : 'Lancer'}</span>
                          </>
                        )}
                      </button>
                    )}
                  </div>
                </div>
              </div>
            )
          })}
        </div>
      )}

      {/* Accès Escape Game */}
      <div className="p-5 rounded-3xl ql-card-cyan flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div className="flex items-center gap-3">
          <div className="w-11 h-11 rounded-2xl bg-[#06B6D4]/20 border border-[#22D3EE]/40 flex items-center justify-center text-[#22D3EE] shrink-0">
            <Gamepad2 className="w-5 h-5" />
          </div>
          <div>
            <h4 className="text-sm font-extrabold text-white">
              Envie d'exploration 3D ?
            </h4>
            <p className="text-xs text-slate-300">
              Résous les énigmes directement dans les salles immersives de l'Escape Game.
            </p>
          </div>
        </div>
        <button
          type="button"
          onClick={() => navigate('/student/game')}
          className="px-5 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] cursor-pointer shrink-0"
        >
          Ouvrir l'Escape Game
        </button>
      </div>
    </div>
  )
}
