import React, { useEffect, useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { SearchInput } from '@/components/ui/SearchInput'
import { RoomIllustration } from '@/components/learning/RoomIllustration'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import { BookOpen, Clock, ArrowRight, Compass, Layers, Lock, KeyRound, Unlock } from 'lucide-react'
import { studentLearningService } from '../services/StudentLearningService'
import type { StudentCourse, CourseDifficulty } from '../types/learning.types'

export const StudentCoursesCatalogPage: React.FC = () => {
  const navigate = useNavigate()
  const [courses, setCourses] = useState<StudentCourse[]>([])
  const [loading, setLoading] = useState(true)

  const [search, setSearch] = useState('')
  const [categoryFilter, setCategoryFilter] = useState('ALL')
  const [difficultyFilter, setDifficultyFilter] = useState('ALL')
  const [accessFilter, setAccessFilter] = useState<'ALL' | 'ACCESSIBLE' | 'LOCKED'>('ALL')

  useEffect(() => {
    const load = async () => {
      setLoading(true)
      const res = await studentLearningService.getCourses()
      setCourses(res.data)
      setLoading(false)
    }
    void load()
  }, [])

  const categories = useMemo(
    () => Array.from(new Set(courses.map((c) => c.categorie))),
    [courses]
  )

  const filteredCourses = useMemo(() => {
    return courses.filter((c) => {
      if (
        search &&
        !c.titre.toLowerCase().includes(search.toLowerCase()) &&
        !c.descriptionCourte.toLowerCase().includes(search.toLowerCase())
      ) {
        return false
      }
      if (categoryFilter !== 'ALL' && c.categorie !== categoryFilter) return false
      if (difficultyFilter !== 'ALL' && c.difficulte !== difficultyFilter) return false
      if (accessFilter === 'ACCESSIBLE' && c.verrouille) return false
      if (accessFilter === 'LOCKED' && !c.verrouille) return false
      return true
    })
  }, [courses, search, categoryFilter, difficultyFilter, accessFilter])

  const getDifficultyBadge = (diff: CourseDifficulty) => {
    switch (diff) {
      case 'DEBUTANT':
        return <Badge variant="success" size="sm">Débutant</Badge>
      case 'INTERMEDIAIRE':
        return <Badge variant="cyan" size="sm">Intermédiaire</Badge>
      case 'AVANCE':
      case 'EXPERT':
        return <Badge variant="warning" size="sm">Avancé</Badge>
    }
  }

  if (loading) {
    return <StudentLoadingScreen guide="female" message="Salma prépare le catalogue des cours..." />
  }

  return (
    <div className="space-y-6 animate-fadeIn">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#06B6D4]/15 border border-[#22D3EE]/35 text-[#22D3EE] text-xs font-bold mb-2">
            <BookOpen className="w-3.5 h-3.5" />
            <span>Catalogue Global des Cours</span>
          </div>
          <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
            Catalogue & Mes cours
          </h1>
          <p className="text-xs sm:text-sm text-slate-400 mt-1">
            Consulte tous les cours publiés sur QuestLearn AI. Les cours autorisés pour tes groupes sont débloqués (ou nécessitent un code d’accès).
          </p>
        </div>

        <button
          type="button"
          onClick={() => navigate('/student/learning-path')}
          className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-white/5 hover:bg-white/10 border border-white/15 transition-colors cursor-pointer shrink-0"
        >
          <Compass className="w-4 h-4 text-[#22D3EE]" />
          <span>Voir Mon Parcours RPG</span>
        </button>
      </div>

      {/* Barre de recherche & filtres */}
      <div className="p-4 rounded-2xl ql-card grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <SearchInput
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          onClear={() => setSearch('')}
          placeholder="Rechercher un cours..."
          className="bg-[var(--ql-panel)] border-white/10 text-white"
        />

        <select
          value={categoryFilter}
          onChange={(e) => setCategoryFilter(e.target.value)}
          className="rounded-xl border border-white/10 bg-[var(--ql-panel)] text-slate-200 px-3 py-2 text-xs font-medium outline-none focus:border-[#22D3EE]"
        >
          <option value="ALL">Toutes les catégories</option>
          {categories.map((cat) => (
            <option key={cat} value={cat}>{cat}</option>
          ))}
        </select>

        <select
          value={difficultyFilter}
          onChange={(e) => setDifficultyFilter(e.target.value)}
          className="rounded-xl border border-white/10 bg-[var(--ql-panel)] text-slate-200 px-3 py-2 text-xs font-medium outline-none focus:border-[#22D3EE]"
        >
          <option value="ALL">Tous les niveaux</option>
          <option value="DEBUTANT">Débutant</option>
          <option value="INTERMEDIAIRE">Intermédiaire</option>
          <option value="AVANCE">Avancé</option>
        </select>

        <select
          value={accessFilter}
          onChange={(e) => {
            const value = e.target.value
            if (value === 'ALL' || value === 'ACCESSIBLE' || value === 'LOCKED') {
              setAccessFilter(value)
            }
          }}
          className="rounded-xl border border-white/10 bg-[var(--ql-panel)] text-slate-200 px-3 py-2 text-xs font-medium outline-none focus:border-[#22D3EE]"
        >
          <option value="ALL">Tous les cours ({courses.length})</option>
          <option value="ACCESSIBLE">Accessibles ({courses.filter((c) => !c.verrouille).length})</option>
          <option value="LOCKED">Verrouillés ({courses.filter((c) => c.verrouille).length})</option>
        </select>
      </div>

      {filteredCourses.length === 0 ? (
        <div className="p-12 text-center text-slate-400 ql-card rounded-3xl space-y-2">
          <BookOpen className="w-10 h-10 mx-auto text-slate-500 opacity-50" />
          <p className="text-sm font-semibold text-slate-200">Aucun cours ne correspond à votre sélection</p>
          <p className="text-xs text-slate-400">Modifiez vos critères de recherche ou réinitialisez les filtres.</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {filteredCourses.map((cours) => {
            const isLocked = Boolean(cours.verrouille)
            const needsCodeOnly = isLocked && cours.estDansGroupe && cours.codeRequis && !cours.codeValide

            return (
              <div
                key={cours.idCours}
                onClick={() => navigate(`/student/courses/${cours.idCours}`)}
                className={`p-5 rounded-3xl ql-card transition-all cursor-pointer flex flex-col justify-between gap-4 group ${
                  isLocked ? 'opacity-85 hover:border-amber-400/40' : 'hover:border-[#22D3EE]/45'
                }`}
              >
                <div className="space-y-3.5">
                  <div className="relative">
                    <RoomIllustration title={cours.titre} className="h-32" />
                    <div className="absolute top-2.5 right-2.5">
                      {isLocked ? (
                        <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-slate-900/90 border border-amber-400/50 text-amber-300">
                          {needsCodeOnly ? <KeyRound className="w-3 h-3" /> : <Lock className="w-3 h-3" />}
                          {needsCodeOnly ? 'Code requis' : 'Verrouillé'}
                        </span>
                      ) : (
                        <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-emerald-950/90 border border-emerald-400/50 text-emerald-300">
                          <Unlock className="w-3 h-3" /> Accessible
                        </span>
                      )}
                    </div>
                  </div>

                  <div className="flex items-center justify-between gap-2">
                    <span className="text-[11px] font-bold text-[#22D3EE] uppercase tracking-wider truncate">
                      {cours.categorie}
                    </span>
                    <div className="flex items-center gap-1.5 shrink-0">
                      {getDifficultyBadge(cours.difficulte)}
                    </div>
                  </div>

                  <h3 className="text-base font-bold text-white leading-snug line-clamp-2 group-hover:text-[#22D3EE] transition-colors">
                    {cours.titre}
                  </h3>

                  <p className="text-xs text-slate-400 line-clamp-3 leading-relaxed">
                    {cours.descriptionCourte || 'Aucune description disponible.'}
                  </p>

                  {cours.objectifsPedagogiques.length > 0 && (
                    <div className="flex flex-wrap gap-1">
                      {cours.objectifsPedagogiques.slice(0, 2).map((obj, idx) => (
                        <span key={idx} className="px-2 py-0.5 rounded-md bg-white/5 text-[10px] text-slate-300 truncate max-w-full">
                          {obj}
                        </span>
                      ))}
                    </div>
                  )}

                  <div className="flex items-center gap-3 text-xs text-slate-400">
                    <span className="flex items-center gap-1">
                      <Clock className="w-3.5 h-3.5" /> ~{cours.dureeEstimeeHeures}h
                    </span>
                    <span>•</span>
                    <span className="flex items-center gap-1">
                      <Layers className="w-3.5 h-3.5 text-[#A78BFA]" /> {cours.nbChapitres} chapitres
                    </span>
                  </div>
                </div>

                <div className="pt-4 border-t border-white/10 space-y-3">
                  {isLocked ? (
                    <p className="text-[11px] text-amber-300/90 leading-snug">
                      {cours.motifVerrouillage || 'Ce cours est actuellement verrouillé pour ton compte.'}
                    </p>
                  ) : (
                    <div className="space-y-1">
                      <div className="flex justify-between text-[11px] font-bold text-slate-400">
                        <span>Progression</span>
                        <span className="text-[#22D3EE]">{cours.progressionPourcentage}%</span>
                      </div>
                      <ProgressBar
                        value={cours.progressionPourcentage}
                        variant={cours.statut === 'TERMINE' ? 'success' : 'accent'}
                        size="sm"
                      />
                    </div>
                  )}

                  <button
                    type="button"
                    onClick={(e) => {
                      e.stopPropagation()
                      navigate(`/student/courses/${cours.idCours}`)
                    }}
                    className={`w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold transition-all cursor-pointer ${
                      needsCodeOnly
                        ? 'text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#F59E0B] hover:brightness-110'
                        : isLocked
                          ? 'text-slate-200 bg-white/10 hover:bg-white/15'
                          : 'text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] hover:brightness-110'
                    }`}
                  >
                    <span>
                      {needsCodeOnly
                        ? 'Saisir le code d’accès'
                        : isLocked
                          ? 'Voir la présentation'
                          : cours.progressionPourcentage > 0
                            ? 'Continuer'
                            : 'Ouvrir le cours'}
                    </span>
                    <ArrowRight className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>
            )
          })}
        </div>
      )}
    </div>
  )
}
