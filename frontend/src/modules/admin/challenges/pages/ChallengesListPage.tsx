import React, { useState, useEffect, useMemo } from 'react'
import { useNavigate } from 'react-router-dom'
import { Button } from '@/components/ui/Button'
import { SearchInput } from '@/components/ui/SearchInput'
import {
  Plus,
  Eye,
  Edit3,
  Archive,
  ClipboardList,
  ShieldCheck,
  Clock,
  Users,
  Trophy,
  Sparkles,
} from 'lucide-react'
import { challengeService } from '../services/ChallengeService'
import { roomService, type GameRoom } from '@/modules/admin/rooms/services/RoomService'
import { computeChallengeStats } from '../utils/challengeRules'
import { ChallengeStatsCards } from '../components/ChallengeStatsCards'
import { DifficultyBadge, StatusBadge, TypeBadge } from '../components/ChallengeStatusBadge'
import { CloudflareGeneratorModal } from '@/features/admin/ai/CloudflareGeneratorModal'
import { apiClient } from '@/services/api'
import type { Challenge, ChallengeDifficulty } from '../types/challenges.types'

const DIFFICULTY_RANK: Record<ChallengeDifficulty, number> = {
  FACILE: 1,
  MOYEN: 2,
  DIFFICILE: 3,
  EXPERT: 4,
}

export const ChallengesListPage: React.FC = () => {
  const navigate = useNavigate()
  const [challenges, setChallenges] = useState<Challenge[]>([])
  const [loading, setLoading] = useState(true)
  const [dataSource, setDataSource] = useState<'api' | 'mock'>('mock')

  // Filtres & tri
  const [search, setSearch] = useState('')
  const [typeFilter, setTypeFilter] = useState('ALL')
  const [courseFilter, setCourseFilter] = useState('ALL')
  const [statusFilter, setStatusFilter] = useState('ALL')
  const [sortBy, setSortBy] = useState<'date_desc' | 'date_asc' | 'difficulty'>('date_desc')

  const [loadError, setLoadError] = useState<string | null>(null)

  // Génération IA d'un brouillon de défi
  const [showGenerator, setShowGenerator] = useState(false)
  const [rooms, setRooms] = useState<GameRoom[]>([])
  const [genRoomId, setGenRoomId] = useState('')
  const [genCount, setGenCount] = useState(3)
  const [genDifficulty, setGenDifficulty] = useState<'FACILE' | 'MOYENNE' | 'DIFFICILE'>('MOYENNE')
  const [genLoading, setGenLoading] = useState(false)
  const [genError, setGenError] = useState<string | null>(null)
  const [genSuccess, setGenSuccess] = useState<string | null>(null)
  const [cfModalOpen, setCfModalOpen] = useState(false)
  const [cfChapters, setCfChapters] = useState<Array<{ idChapitre: number; titreChapitre: string }>>([])

  const openCloudflareStudio = async () => {
    setCfModalOpen(true)
    if (cfChapters.length === 0) {
      try {
        const res = await apiClient.get('/admin/cours', { params: { per_page: 50 } })
        const list = res.data?.data?.data ?? res.data?.data ?? []
        const flat: Array<{ idChapitre: number; titreChapitre: string }> = []
        for (const c of list) {
          for (const ch of c.chapitres ?? []) {
            flat.push({ idChapitre: ch.idChapitre, titreChapitre: `${c.titreCours} — ${ch.titreChapitre}` })
          }
        }
        setCfChapters(flat)
      } catch {
        setCfChapters([])
      }
    }
  }

  const loadChallenges = async () => {
    setLoading(true)
    setLoadError(null)
    try {
      const result = await challengeService.getAll()
      setChallenges(result.data)
      setDataSource(result.source)
    } catch (error) {
      setChallenges([])
      setLoadError(error instanceof Error ? error.message : 'Impossible de charger les défis.')
    } finally {
      setLoading(false)
    }
  }

  const openGenerator = async () => {
    setShowGenerator((v) => !v)
    setGenError(null)
    setGenSuccess(null)
    if (rooms.length === 0) {
      try {
        const all = await roomService.getAll()
        // Une salle accepte plusieurs défis (un par type) : le générateur produit un QCM,
        // seules les salles ayant déjà un QCM sont donc indisponibles.
        const taken = new Set(challenges.filter((c) => c.typeDefi === 'QCM').map((c) => c.idSalle))
        setRooms(all.filter((r) => r.typeSalle === 'NIVEAU' && r.idChapitre && !taken.has(r.idSalle)))
      } catch (error) {
        setGenError(error instanceof Error ? error.message : 'Impossible de charger les salles.')
      }
    }
  }

  const handleGenerate = async () => {
    if (!genRoomId) {
      setGenError('Choisis une salle.')
      return
    }
    setGenLoading(true)
    setGenError(null)
    setGenSuccess(null)
    try {
      const created = await challengeService.generate({
        idSalle: Number(genRoomId),
        nombreQuestions: genCount,
        difficulte: genDifficulty,
      })
      setGenSuccess(
        `Brouillon généré${created ? ` : « ${created.titreDefi} »` : ''}. Il est en attente de validation.`
      )
      setRooms((prev) => prev.filter((r) => String(r.idSalle) !== genRoomId))
      setGenRoomId('')
      await loadChallenges()
    } catch (error) {
      setGenError(error instanceof Error ? error.message : 'La génération a échoué.')
    } finally {
      setGenLoading(false)
    }
  }

  useEffect(() => {
    loadChallenges()
  }, [])

  const stats = useMemo(() => computeChallengeStats(challenges), [challenges])

  const coursesList = useMemo(() => {
    const map = new Map<number, string>()
    challenges.forEach((c) => map.set(c.idCours, c.coursTitre))
    return Array.from(map.entries())
  }, [challenges])

  const filtered = useMemo(() => {
    return challenges
      .filter((c) => {
        if (search && !c.titreDefi.toLowerCase().includes(search.toLowerCase())) return false
        if (typeFilter !== 'ALL' && c.typeDefi !== typeFilter) return false
        if (courseFilter !== 'ALL' && String(c.idCours) !== courseFilter) return false
        if (statusFilter !== 'ALL' && c.statut !== statusFilter) return false
        return true
      })
      .sort((a, b) => {
        if (sortBy === 'date_asc') {
          return new Date(a.dateCreation).getTime() - new Date(b.dateCreation).getTime()
        }
        if (sortBy === 'difficulty') {
          return DIFFICULTY_RANK[b.difficulte] - DIFFICULTY_RANK[a.difficulte]
        }
        return new Date(b.dateCreation).getTime() - new Date(a.dateCreation).getTime()
      })
  }, [challenges, search, typeFilter, courseFilter, statusFilter, sortBy])

  const handleArchive = async (id: number) => {
    await challengeService.updateStatus(id, 'ARCHIVE')
    await loadChallenges()
  }

  return (
    <div className="space-y-6">
      {/* Header */}
      <div className="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
          <div className="flex items-center gap-2 mb-1">
            <h1 className="text-2xl sm:text-3xl font-black text-[#0F172A] dark:text-white tracking-tight">
              Gestion des Défis Pédagogiques
            </h1>
            <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-500 border border-indigo-500/20">
              {dataSource === 'api' ? 'API LIVE' : 'MODE MOCK'}
            </span>
          </div>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Créez, organisez et publiez les défis QCM, exercices pratiques, indices et validations de groupe.
          </p>
        </div>

        <div className="flex flex-wrap items-center gap-2.5">
          <Button
            variant="outline"
            size="sm"
            onClick={() => navigate('/admin/challenges/attempts')}
            leftIcon={<ClipboardList className="w-4 h-4" />}
          >
            Tentatives
          </Button>
          <Button
            variant="outline"
            size="sm"
            onClick={() => navigate('/admin/challenges/validation')}
            leftIcon={<ShieldCheck className="w-4 h-4" />}
          >
            Validations Groupe
          </Button>
          <Button
            variant="outline"
            size="sm"
            onClick={openGenerator}
            leftIcon={<Sparkles className="w-4 h-4" />}
          >
            Générer avec l'IA
          </Button>
          <Button
            variant="secondary"
            size="sm"
            onClick={() => void openCloudflareStudio()}
            leftIcon={<Sparkles className="w-4 h-4" />}
          >
            Studio Cloudflare + RAG
          </Button>
          <Button
            variant="primary"
            size="sm"
            onClick={() => navigate('/admin/challenges/new')}
            leftIcon={<Plus className="w-4 h-4" />}
          >
            Nouveau Défi
          </Button>
        </div>
      </div>

      {loadError && (
        <div role="alert" className="p-3 rounded-xl border border-red-500/30 bg-red-500/10 text-sm text-red-600 dark:text-red-400">
          {loadError}
        </div>
      )}

      {showGenerator && (
        <div className="p-4 rounded-2xl border border-indigo-500/20 bg-indigo-500/5 space-y-3">
          <p className="text-sm font-bold text-[#0F172A] dark:text-white">Générer un défi QCM avec l'IA</p>
          <p className="text-xs text-gray-500 dark:text-gray-400">
            Seules les salles de type NIVEAU rattachées à un chapitre contenant du texte et sans défi sont proposées.
            Le défi généré est un brouillon à valider.
          </p>
          <div className="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <select
              value={genRoomId}
              onChange={(e) => setGenRoomId(e.target.value)}
              className="sm:col-span-2 rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs font-medium"
              aria-label="Salle"
            >
              <option value="">— Choisir une salle —</option>
              {rooms.map((r) => (
                <option key={r.idSalle} value={r.idSalle}>{r.nomSalle}</option>
              ))}
            </select>
            <select
              value={genCount}
              onChange={(e) => setGenCount(Number(e.target.value))}
              className="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs font-medium"
              aria-label="Nombre de questions"
            >
              {[1, 2, 3, 4, 5, 6, 8, 10].map((n) => (
                <option key={n} value={n}>{n} question{n > 1 ? 's' : ''}</option>
              ))}
            </select>
            <select
              value={genDifficulty}
              onChange={(e) => setGenDifficulty(e.target.value as 'FACILE' | 'MOYENNE' | 'DIFFICILE')}
              className="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs font-medium"
              aria-label="Difficulté"
            >
              <option value="FACILE">Facile</option>
              <option value="MOYENNE">Moyenne</option>
              <option value="DIFFICILE">Difficile</option>
            </select>
          </div>
          <div className="flex items-center gap-3">
            <Button variant="primary" size="sm" onClick={handleGenerate} disabled={genLoading}>
              {genLoading ? 'Génération en cours…' : 'Générer'}
            </Button>
            {genError && <span role="alert" className="text-xs text-red-600 dark:text-red-400">{genError}</span>}
            {genSuccess && <span role="status" className="text-xs text-emerald-600 dark:text-emerald-400">{genSuccess}</span>}
          </div>
        </div>
      )}

      {/* KPIs */}
      <ChallengeStatsCards stats={stats} />

      {/* Barre de filtres */}
      <div className="p-4 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div className="lg:col-span-2">
          <SearchInput
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onClear={() => setSearch('')}
            placeholder="Rechercher un défi par titre..."
          />
        </div>

        <select
          value={typeFilter}
          onChange={(e) => setTypeFilter(e.target.value)}
          className="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs font-medium"
        >
          <option value="ALL">Tous les types</option>
          <option value="QCM">QCM</option>
          <option value="TEXTE_COURT">Réponse courte</option>
          <option value="VIDEO_INTERACTIVE">Vidéo interactive</option>
          <option value="EXERCICE_PRATIQUE">Exercice pratique</option>
          <option value="DEFI_GROUPE">Défi de groupe</option>
        </select>

        <select
          value={courseFilter}
          onChange={(e) => setCourseFilter(e.target.value)}
          className="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs font-medium"
        >
          <option value="ALL">Tous les cours</option>
          {coursesList.map(([id, title]) => (
            <option key={id} value={String(id)}>
              {title}
            </option>
          ))}
        </select>

        <div className="flex gap-2">
          <select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            className="flex-1 rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-2.5 py-2 text-xs font-medium"
          >
            <option value="ALL">Tous statuts</option>
            <option value="PUBLIE">Publié</option>
            <option value="A_VALIDER">À valider</option>
            <option value="BROUILLON">Brouillon</option>
            <option value="ARCHIVE">Archivé</option>
          </select>

          <select
            value={sortBy}
            onChange={(e) => setSortBy(e.target.value as any)}
            className="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-2.5 py-2 text-xs font-medium"
          >
            <option value="date_desc">Plus récents</option>
            <option value="date_asc">Plus anciens</option>
            <option value="difficulty">Difficulté</option>
          </select>
        </div>
      </div>

      {/* Tableau des défis */}
      <div className="rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 shadow-sm overflow-hidden">
        {loading ? (
          <div className="p-8 space-y-3">
            {[1, 2, 3].map((i) => (
              <div key={i} className="h-14 rounded-xl bg-gray-100 dark:bg-white/5 animate-pulse" />
            ))}
          </div>
        ) : filtered.length === 0 ? (
          <div className="p-12 text-center text-gray-400">
            <Trophy className="w-10 h-10 mx-auto mb-2 opacity-40" />
            <p className="text-sm font-semibold text-gray-600 dark:text-gray-300">
              Aucun défi ne correspond à vos critères
            </p>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse">
              <thead>
                <tr className="border-b border-gray-100 dark:border-white/10 text-[11px] font-bold uppercase tracking-wider text-gray-400 bg-gray-50/50 dark:bg-white/5">
                  <th className="py-3.5 px-4">Défi & Cours</th>
                  <th className="py-3.5 px-3">Type</th>
                  <th className="py-3.5 px-3">Difficulté</th>
                  <th className="py-3.5 px-3">Durée</th>
                  <th className="py-3.5 px-3">Tentatives / Réussite</th>
                  <th className="py-3.5 px-3">Statut</th>
                  <th className="py-3.5 px-4 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100 dark:divide-white/5 text-xs">
                {filtered.map((c) => (
                  <tr
                    key={c.idDefi}
                    className="hover:bg-gray-50/80 dark:hover:bg-white/5 transition-colors"
                  >
                    <td className="py-3.5 px-4 max-w-xs">
                      <div className="font-bold text-gray-900 dark:text-white text-sm">
                        {c.titreDefi}
                      </div>
                      <p className="text-xs text-gray-500 line-clamp-1 mt-0.5">
                        {c.descriptionCourte}
                      </p>
                      <div className="text-[11px] text-indigo-500 font-medium mt-1">
                        {c.coursTitre} • {c.chapitreTitre}
                      </div>
                    </td>
                    <td className="py-3.5 px-3 whitespace-nowrap">
                      <TypeBadge type={c.typeDefi} />
                    </td>
                    <td className="py-3.5 px-3 whitespace-nowrap">
                      <DifficultyBadge difficulty={c.difficulte} />
                    </td>
                    <td className="py-3.5 px-3 whitespace-nowrap text-gray-600 dark:text-gray-300">
                      <span className="inline-flex items-center gap-1">
                        <Clock className="w-3.5 h-3.5 text-gray-400" />
                        {c.dureeEstimeeMinutes} min
                      </span>
                    </td>
                    <td className="py-3.5 px-3 whitespace-nowrap">
                      <div className="flex items-center gap-1.5 font-semibold text-gray-700 dark:text-gray-200">
                        <Users className="w-3.5 h-3.5 text-gray-400" />
                        <span>{c.nbTentatives}</span>
                        {c.nbTentatives > 0 && (
                          <span className="text-emerald-500">({c.tauxReussite}%)</span>
                        )}
                      </div>
                    </td>
                    <td className="py-3.5 px-3 whitespace-nowrap">
                      <StatusBadge status={c.statut} />
                    </td>
                    <td className="py-3.5 px-4 whitespace-nowrap text-right">
                      <div className="inline-flex items-center gap-1">
                        <Button
                          variant="ghost"
                          size="sm"
                          onClick={() => navigate(`/admin/challenges/${c.idDefi}`)}
                          title="Détails, QCM & Indices"
                        >
                          <Eye className="w-4 h-4" />
                        </Button>
                        <Button
                          variant="ghost"
                          size="sm"
                          onClick={() => navigate(`/admin/challenges/${c.idDefi}/edit`)}
                          title="Modifier"
                        >
                          <Edit3 className="w-4 h-4" />
                        </Button>
                        {c.statut !== 'ARCHIVE' && (
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => handleArchive(c.idDefi)}
                            title="Archiver"
                          >
                            <Archive className="w-4 h-4 text-amber-500" />
                          </Button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
      <CloudflareGeneratorModal
        isOpen={cfModalOpen}
        onClose={() => setCfModalOpen(false)}
        chapters={cfChapters}
        onGenerated={() => void loadChallenges()}
      />
    </div>
  )
}
