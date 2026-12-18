import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import {
  Compass,
  Play,
  CheckCircle2,
  Lock,
  ArrowRight,
  BookOpen,
  Target,
  Sparkles,
  Gamepad2,
  ShieldCheck,
} from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import { RoomIllustration, type RoomThemeKey } from '@/components/learning/RoomIllustration'
import { MoroccanGuideCharacter } from '@/components/characters/MoroccanGuides'
import { studentLearningService } from '../services/StudentLearningService'
import { studentGameService } from '@/modules/student/game/services/StudentGameService'
import type { StudentLearningPath } from '../types/learning.types'
import type { GameWorldState } from '@/modules/student/game/types/game.types'

interface AcademyRoomCard {
  id: number
  code: string
  titre: string
  salleNom: string
  theme: RoomThemeKey
  niveau: string
  chapitresCount: number
  progression: number
  statut: 'COMPLETED' | 'IN_PROGRESS' | 'AVAILABLE' | 'LOCKED'
  conditionDeblocage?: string
  courseId?: number
  roomId?: number
}

const THEMES: RoomThemeKey[] = ['architecture', 'os', 'network', 'programming', 'ai']
const themeForIndex = (i: number): RoomThemeKey => THEMES[i % THEMES.length]

export const StudentLearningPathPage: React.FC = () => {
  const navigate = useNavigate()
  const [path, setPath] = useState<StudentLearningPath | null>(null)
  const [world, setWorld] = useState<GameWorldState | null>(null)
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const load = async () => {
      setLoading(true)
      const [pathRes, worldRes] = await Promise.all([
        studentLearningService.getLearningPath(),
        studentGameService.getGameWorld().catch(() => null),
      ])
      setPath(pathRes.data)
      setWorld(worldRes)
      setLoading(false)
    }
    load()
  }, [])

  if (loading) {
    return (
      <StudentLoadingScreen
        guide="male"
        message="Tarik cartographie les salles de ton parcours RPG..."
      />
    )
  }

  if (!path) return null

  const coursRecommande =
    path.cours.find((c) => c.idCours === path.coursRecommandeId) || path.cours[0]

  // Donn?es dynamiques : salles r?elles du parcours (monde de jeu), sinon fallback sur les cours.
  const serverRooms = world?.salles ?? []
  const rpgRooms: AcademyRoomCard[] = serverRooms.length > 0
    ? serverRooms.map((room, idx) => {
        const linkedCourse = path.cours[idx]
        return {
          id: room.idSalle,
          code: String(room.ordreSalle || idx + 1).padStart(2, '0'),
          titre: room.titreSalle || room.nomSalle || `Salle ${idx + 1}`,
          salleNom: room.nomSalle || `Salle ${String(idx + 1).padStart(2, '0')}`,
          theme: themeForIndex(idx),
          niveau: `Niveau ${room.ordreSalle || idx + 1}`,
          chapitresCount: linkedCourse?.nbChapitres ?? 0,
          progression: Math.round(Number(room.progressionPourcentage ?? 0)),
          statut: room.statut,
          conditionDeblocage: room.conditionDeblocage || `Validez la salle pr?c?dente pour d?bloquer cette salle.`,
          courseId: linkedCourse?.idCours,
          roomId: room.idSalle,
        }
      })
    : path.cours.map((cours, idx) => {
        const statut: AcademyRoomCard['statut'] =
          cours.statut === 'TERMINE' ? 'COMPLETED'
          : cours.statut === 'EN_COURS' ? 'IN_PROGRESS'
          : cours.statut === 'VERROUILLE' ? 'LOCKED'
          : 'AVAILABLE'
        return {
          id: cours.idCours,
          code: String(idx + 1).padStart(2, '0'),
          titre: cours.titre,
          salleNom: `Salle ${String(idx + 1).padStart(2, '0')}`,
          theme: themeForIndex(idx),
          niveau: `Niveau ${idx + 1}`,
          chapitresCount: cours.nbChapitres || 0,
          progression: Math.round(Number(cours.progressionPourcentage ?? 0)),
          statut,
          conditionDeblocage: `Validez le module pr?c?dent pour d?bloquer ce module.`,
          courseId: cours.idCours,
          roomId: undefined,
        }
      })

  const unlockedCount = rpgRooms.filter((r) => r.statut !== 'LOCKED').length

  return (
    <div className="space-y-8 animate-fadeIn">
      {/* 1. En-tête RPG du Parcours */}
      <div className="relative overflow-hidden rounded-[2rem] border border-[#22D3EE]/25 bg-gradient-to-br from-[#0F183D]/95 via-[#0B1128]/95 to-[#150E2E]/95 p-6 sm:p-8 shadow-xl">
        <div className="absolute inset-0 ql-moroccan-lattice opacity-40 pointer-events-none" />
        <div className="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
          <div className="lg:col-span-8 space-y-3.5">
            <div className="flex flex-wrap items-center gap-2">
              <Badge variant="cyan" size="sm">
                <Compass className="w-3 h-3 mr-1" /> Carte RPG du Parcours
              </Badge>
              <Badge variant="primary" size="sm">
                {path.niveauRequis}
              </Badge>
              <span className="text-xs font-bold text-[#FBBF24]">
                {unlockedCount} / {rpgRooms.length} salles débloquées
              </span>
            </div>

            <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
              {path.titre}
            </h1>
            <p className="text-xs sm:text-sm text-slate-300 leading-relaxed max-w-2xl">
              {path.description}
            </p>

            <div className="max-w-lg space-y-1.5 pt-1">
              <div className="flex justify-between text-xs font-bold text-slate-300">
                <span>Progression globale du parcours</span>
                <span className="text-[#22D3EE]">{path.progressionGlobale}%</span>
              </div>
              <ProgressBar value={path.progressionGlobale} variant="accent" size="md" />
            </div>

            {coursRecommande && (
              <div className="flex flex-wrap items-center gap-3 pt-2">
                <button
                  type="button"
                  onClick={() => navigate(`/student/courses/${coursRecommande.idCours}`)}
                  className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all cursor-pointer"
                >
                  <Play className="w-4 h-4 fill-current" />
                  <span>Poursuivre : {coursRecommande.titre}</span>
                </button>
                <button
                  type="button"
                  onClick={() => navigate('/student/game')}
                  className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-white/5 hover:bg-white/10 border border-white/15 transition-all cursor-pointer"
                >
                  <Gamepad2 className="w-4 h-4 text-[#22D3EE]" />
                  <span>Ouvrir l'Escape Game</span>
                </button>
              </div>
            )}
          </div>

          {/* Guide Tarik en encouragement */}
          <div className="lg:col-span-4 hidden sm:flex justify-center">
            <div className="w-56">
              <MoroccanGuideCharacter
                character="male"
                size="sm"
                showNameplate={false}
                speechBubble="Chaque salle validée débloque la suivante et renforce ton niveau !"
              />
            </div>
          </div>
        </div>
      </div>

      {/* 2. Salles d'apprentissage RPG */}
      <div className="space-y-4">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div>
            <h2 className="text-lg font-black text-white flex items-center gap-2">
              <Sparkles className="w-5 h-5 text-[#FBBF24]" />
              <span>Salles d'apprentissage de l'Académie</span>
            </h2>
            <p className="text-xs text-slate-400">
              Progresse étape par étape selon les règles de déblocage du parcours.
            </p>
          </div>
          <span className="inline-flex items-center gap-1.5 text-xs text-slate-300 font-semibold">
            <ShieldCheck className="w-4 h-4 text-[#10B981]" />
            Déblocage progressif actif
          </span>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-5">
          {rpgRooms.map((room) => {
            const isLocked = room.statut === 'LOCKED'
            const isDone = room.statut === 'COMPLETED'
            const isActive = room.statut === 'IN_PROGRESS'

            return (
              <div
                key={room.id}
                className={`rounded-3xl p-5 transition-all flex flex-col justify-between gap-4 border ${
                  isLocked
                    ? 'bg-[var(--ql-panel)] border-white/10 opacity-85'
                    : isActive
                      ? 'ql-card-cyan border-[#22D3EE]/50'
                      : isDone
                        ? 'ql-card border-[#10B981]/35'
                        : 'ql-card border-white/15 hover:border-[#22D3EE]/40'
                }`}
              >
                <div className="space-y-4">
                  <RoomIllustration title={room.titre} theme={room.theme} locked={isLocked} />

                  <div className="space-y-2">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <span className="text-[11px] font-bold uppercase tracking-wider text-[#22D3EE]">
                        {room.salleNom} • {room.niveau}
                      </span>
                      <Badge
                        variant={
                          isDone ? 'success' : isActive ? 'cyan' : isLocked ? 'default' : 'primary'
                        }
                        size="sm"
                      >
                        {isDone
                          ? 'Terminée'
                          : isActive
                            ? 'En cours'
                            : isLocked
                              ? 'Verrouillée'
                              : 'Débloquée'}
                      </Badge>
                    </div>

                    <h3 className="text-base sm:text-lg font-black text-white">{room.titre}</h3>

                    <div className="flex items-center gap-3 text-xs text-slate-400">
                      <span className="inline-flex items-center gap-1">
                        <BookOpen className="w-3.5 h-3.5 text-[#A78BFA]" />
                        {room.chapitresCount} chapitres
                      </span>
                      <span>•</span>
                      <span>Progression : {room.progression}%</span>
                    </div>

                    <ProgressBar
                      value={room.progression}
                      variant={isDone ? 'success' : isLocked ? 'primary' : 'accent'}
                      size="sm"
                    />
                  </div>
                </div>

                {isLocked ? (
                  <div className="p-3 rounded-2xl bg-white/5 border border-white/10 flex items-center gap-2.5 text-xs text-slate-300">
                    <Lock className="w-4 h-4 text-[#FBBF24] shrink-0" />
                    <span>{room.conditionDeblocage}</span>
                  </div>
                ) : (
                  <div className="flex flex-wrap items-center gap-2.5 pt-1">
                    <button
                      type="button"
                      onClick={() => room.roomId ? navigate(`/student/game/rooms/${room.roomId}`) : room.courseId && navigate(`/student/courses/${room.courseId}`)}
                      className="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] hover:brightness-110 transition-all cursor-pointer"
                    >
                      {isDone ? (
                        <>
                          <CheckCircle2 className="w-4 h-4" />
                          <span>{room.roomId ? 'Revoir la salle' : 'Revoir le module'}</span>
                        </>
                      ) : (
                        <>
                          <Play className="w-3.5 h-3.5 fill-current" />
                          <span>{room.roomId ? 'Entrer dans la salle' : 'Continuer le module'}</span>
                        </>
                      )}
                    </button>

                    {room.courseId && (
                      <button
                        type="button"
                        onClick={() => navigate(`/student/courses/${room.courseId}`)}
                        className="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl text-xs font-bold text-slate-200 bg-white/5 hover:bg-white/10 border border-white/15 transition-all cursor-pointer"
                      >
                        <span>Cours</span>
                        <ArrowRight className="w-3.5 h-3.5" />
                      </button>
                    )}
                  </div>
                )}
              </div>
            )
          })}
        </div>
      </div>

      {/* 3. Prochains objectifs clés */}
      <div className="p-6 rounded-3xl ql-card space-y-3">
        <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-2">
          <Target className="w-4 h-4 text-[#10B981]" />
          <span>Prochains objectifs clés</span>
        </h3>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-3">
          {path.objectifsProchains.map((obj, i) => (
            <div
              key={i}
              className="p-3.5 rounded-2xl bg-white/5 border border-white/10 text-xs text-slate-200 flex items-start gap-2.5"
            >
              <span className="w-5 h-5 rounded-full bg-[#10B981]/20 text-[#10B981] text-[11px] font-black flex items-center justify-center shrink-0">
                {i + 1}
              </span>
              <span>{obj}</span>
            </div>
          ))}
        </div>
      </div>

      {/* 4. Tous les modules du parcours */}
      <div className="space-y-4">
        <div className="flex items-center justify-between">
          <h2 className="text-base font-black text-white flex items-center gap-2">
            <BookOpen className="w-5 h-5 text-[#A78BFA]" />
            <span>Chapitres & modules associés</span>
          </h2>
          <button
            type="button"
            onClick={() => navigate('/student/courses')}
            className="inline-flex items-center gap-1 text-xs font-bold text-[#22D3EE] hover:underline cursor-pointer"
          >
            <span>Catalogue complet</span>
            <ArrowRight className="w-4 h-4" />
          </button>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {path.cours.map((cours) => {
            const isTermine = cours.statut === 'TERMINE'
            const isVerrouille = cours.statut === 'VERROUILLE'

            return (
              <div
                key={cours.idCours}
                className="p-5 rounded-2xl ql-card flex flex-col justify-between gap-4 hover:border-[#22D3EE]/35 transition-colors"
              >
                <div className="space-y-2">
                  <div className="flex items-center justify-between gap-2">
                    <span className="text-[11px] font-bold text-[#A78BFA] uppercase">
                      {cours.categorie}
                    </span>
                    <Badge variant={isTermine ? 'success' : 'cyan'} size="sm">
                      {isTermine ? 'Terminé' : isVerrouille ? 'Verrouillé' : 'Accessible'}
                    </Badge>
                  </div>
                  <h3 className="text-sm font-bold text-white">{cours.titre}</h3>
                  <p className="text-xs text-slate-400 line-clamp-2">{cours.descriptionCourte}</p>
                </div>

                <div className="space-y-3">
                  <div className="space-y-1">
                    <div className="flex justify-between text-[11px] text-slate-400 font-bold">
                      <span>{cours.nbChapitres} chapitres</span>
                      <span className="text-[#22D3EE]">{cours.progressionPourcentage}%</span>
                    </div>
                    <ProgressBar
                      value={cours.progressionPourcentage}
                      variant={isTermine ? 'success' : 'primary'}
                      size="sm"
                    />
                  </div>

                  <button
                    type="button"
                    disabled={isVerrouille}
                    onClick={() => navigate(`/student/courses/${cours.idCours}`)}
                    className="w-full inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl text-xs font-bold bg-white/5 hover:bg-[#22D3EE]/15 text-white border border-white/10 hover:border-[#22D3EE]/40 transition-all disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                  >
                    <span>{isTermine ? 'Revoir le cours' : 'Continuer'}</span>
                    <ArrowRight className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
            )
          })}
        </div>
      </div>
    </div>
  )
}
