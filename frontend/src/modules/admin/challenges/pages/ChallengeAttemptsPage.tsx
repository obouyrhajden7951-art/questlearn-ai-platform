import React, { useEffect, useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { Modal } from '@/components/ui/Modal'
import { SearchInput } from '@/components/ui/SearchInput'
import { ArrowLeft, Eye, CheckCircle2, XCircle, Clock, AlertCircle } from 'lucide-react'
import { challengeAttemptService } from '../services/ChallengeAttemptService'
import type { ChallengeAttempt } from '../types/challenges.types'

export const ChallengeAttemptsPage: React.FC = () => {
  const navigate = useNavigate()
  const [attempts, setAttempts] = useState<ChallengeAttempt[]>([])
  const [loading, setLoading] = useState(true)
  const [source, setSource] = useState<'api' | 'mock'>('mock')

  // Filtres
  const [search, setSearch] = useState('')
  const [groupFilter, setGroupFilter] = useState('ALL')
  const [challengeFilter, setChallengeFilter] = useState('ALL')
  const [statusFilter, setStatusFilter] = useState('ALL')

  // Détail sélectionné
  const [selectedAttempt, setSelectedAttempt] = useState<ChallengeAttempt | null>(null)

  useEffect(() => {
    const load = async () => {
      setLoading(true)
      const res = await challengeAttemptService.getAttempts()
      setAttempts(res.data)
      setSource(res.source)
      setLoading(false)
    }
    load()
  }, [])

  const groups = useMemo(
    () => Array.from(new Set(attempts.map((a) => a.groupeNom))),
    [attempts]
  )
  const challenges = useMemo(
    () => Array.from(new Set(attempts.map((a) => a.defiTitre))),
    [attempts]
  )

  const filtered = useMemo(() => {
    return attempts.filter((a) => {
      if (
        search &&
        !a.etudiantNom.toLowerCase().includes(search.toLowerCase()) &&
        !a.defiTitre.toLowerCase().includes(search.toLowerCase())
      ) {
        return false
      }
      if (groupFilter !== 'ALL' && a.groupeNom !== groupFilter) return false
      if (challengeFilter !== 'ALL' && a.defiTitre !== challengeFilter) return false
      if (statusFilter !== 'ALL' && a.statutTentative !== statusFilter) return false
      return true
    })
  }, [attempts, search, groupFilter, challengeFilter, statusFilter])

  const formatDuration = (sec: number) => {
    const m = Math.floor(sec / 60)
    const s = sec % 60
    return `${m}m ${s}s`
  }

  const getStatusBadge = (statut: ChallengeAttempt['statutTentative']) => {
    switch (statut) {
      case 'REUSSIE':
        return <Badge variant="success" size="sm">Réussie</Badge>
      case 'ECHOUEE':
        return <Badge variant="danger" size="sm">Échouée</Badge>
      case 'EN_COURS':
        return <Badge variant="warning" size="sm">En cours</Badge>
    }
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div className="flex items-center gap-3">
          <Button
            variant="ghost"
            size="sm"
            onClick={() => navigate('/admin/challenges')}
            leftIcon={<ArrowLeft className="w-4 h-4" />}
          >
            Défis
          </Button>
          <div>
            <div className="flex items-center gap-2">
              <h1 className="text-2xl font-black text-gray-900 dark:text-white">
                Suivi des Tentatives
              </h1>
              <span className="text-[10px] font-bold px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-500 border border-indigo-500/20">
                {source === 'api' ? 'API LIVE' : 'MODE MOCK'}
              </span>
            </div>
            <p className="text-xs text-gray-500">
              Consultation en lecture seule des essais étudiants, scores et erreurs pédagogiques.
            </p>
          </div>
        </div>
      </div>

      {/* Filtres */}
      <div className="p-4 rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <SearchInput
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          onClear={() => setSearch('')}
          placeholder="Étudiant ou défi..."
        />

        <select
          value={groupFilter}
          onChange={(e) => setGroupFilter(e.target.value)}
          className="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs"
        >
          <option value="ALL">Tous les groupes</option>
          {groups.map((g) => (
            <option key={g} value={g}>
              {g}
            </option>
          ))}
        </select>

        <select
          value={challengeFilter}
          onChange={(e) => setChallengeFilter(e.target.value)}
          className="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs"
        >
          <option value="ALL">Tous les défis</option>
          {challenges.map((ch) => (
            <option key={ch} value={ch}>
              {ch}
            </option>
          ))}
        </select>

        <select
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="rounded-xl border border-gray-200 dark:border-white/10 bg-gray-50 dark:bg-[var(--ql-surface-2)] px-3 py-2 text-xs"
        >
          <option value="ALL">Tous les résultats</option>
          <option value="REUSSIE">Réussie</option>
          <option value="ECHOUEE">Échouée</option>
          <option value="EN_COURS">En cours</option>
        </select>
      </div>

      {/* Tableau */}
      <div className="rounded-2xl bg-white dark:bg-[var(--ql-surface-2)] border border-gray-100 dark:border-white/10 overflow-hidden shadow-sm">
        {loading ? (
          <div className="p-8 space-y-3">
            {[1, 2, 3].map((i) => (
              <div key={i} className="h-12 rounded-xl bg-gray-100 dark:bg-white/5 animate-pulse" />
            ))}
          </div>
        ) : filtered.length === 0 ? (
          <div className="p-10 text-center text-xs text-gray-400">
            Aucune tentative trouvée pour ces filtres.
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left border-collapse text-xs">
              <thead>
                <tr className="border-b border-gray-100 dark:border-white/10 text-[11px] font-bold uppercase text-gray-400 bg-gray-50/50 dark:bg-white/5">
                  <th className="py-3 px-4">Étudiant</th>
                  <th className="py-3 px-3">Groupe</th>
                  <th className="py-3 px-3">Défi</th>
                  <th className="py-3 px-3">Date</th>
                  <th className="py-3 px-3">Essais</th>
                  <th className="py-3 px-3">Score</th>
                  <th className="py-3 px-3">Durée</th>
                  <th className="py-3 px-3">Résultat</th>
                  <th className="py-3 px-4 text-right">Détail</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100 dark:divide-white/5">
                {filtered.map((a) => (
                  <tr key={a.idTentative} className="hover:bg-gray-50/80 dark:hover:bg-white/5">
                    <td className="py-3 px-4">
                      <div className="font-bold text-gray-900 dark:text-white">{a.etudiantNom}</div>
                      <div className="text-[11px] text-gray-400">{a.etudiantEmail}</div>
                    </td>
                    <td className="py-3 px-3 text-gray-600 dark:text-gray-300">{a.groupeNom}</td>
                    <td className="py-3 px-3 font-medium text-gray-800 dark:text-gray-200">
                      {a.defiTitre}
                    </td>
                    <td className="py-3 px-3 text-gray-500">
                      {new Date(a.dateDebutTentative).toLocaleDateString('fr-FR')}
                    </td>
                    <td className="py-3 px-3 font-semibold">{a.nbEssais}</td>
                    <td className="py-3 px-3 font-bold">
                      {a.scoreTentative} / 10
                    </td>
                    <td className="py-3 px-3 text-gray-500">
                      <span className="inline-flex items-center gap-1">
                        <Clock className="w-3 h-3" /> {formatDuration(a.dureeSecondes)}
                      </span>
                    </td>
                    <td className="py-3 px-3">{getStatusBadge(a.statutTentative)}</td>
                    <td className="py-3 px-4 text-right">
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => setSelectedAttempt(a)}
                        leftIcon={<Eye className="w-3.5 h-3.5" />}
                      >
                        Détails
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* Modal détail tentative */}
      <Modal
        isOpen={Boolean(selectedAttempt)}
        onClose={() => setSelectedAttempt(null)}
        title={`Détail Tentative #${selectedAttempt?.idTentative ?? ''}`}
        size="lg"
      >
        {selectedAttempt && (
          <div className="space-y-4">
            <div className="p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
              <div>
                <h4 className="font-bold text-sm text-gray-900 dark:text-white">
                  {selectedAttempt.etudiantNom} — {selectedAttempt.defiTitre}
                </h4>
                <p className="text-xs text-gray-500">
                  {selectedAttempt.groupeNom} • {selectedAttempt.nbEssais} essai(s) • Score :{' '}
                  <strong>{selectedAttempt.scoreTentative}/10</strong> (min {selectedAttempt.scoreMinimum}/10)
                </p>
              </div>
              {getStatusBadge(selectedAttempt.statutTentative)}
            </div>

            {selectedAttempt.reponses.length === 0 ? (
              <p className="text-xs text-gray-400 italic py-4 text-center">
                Aucune réponse enregistrée pour cette tentative.
              </p>
            ) : (
              <div className="space-y-3">
                {selectedAttempt.reponses.map((r) => (
                  <div
                    key={r.idReponse}
                    className={`p-4 rounded-xl border text-xs space-y-2 ${
                      r.estCorrecte
                        ? 'bg-emerald-500/5 border-emerald-500/20'
                        : 'bg-rose-500/5 border-rose-500/20'
                    }`}
                  >
                    <div className="flex items-start justify-between gap-2">
                      <span className="font-bold text-gray-900 dark:text-white">
                        {r.questionEnonce}
                      </span>
                      <span className="inline-flex items-center gap-1 font-bold shrink-0">
                        {r.estCorrecte ? (
                          <CheckCircle2 className="w-4 h-4 text-emerald-500" />
                        ) : (
                          <XCircle className="w-4 h-4 text-rose-500" />
                        )}
                        {r.pointsObtenus} pts
                      </span>
                    </div>
                    <p className="text-gray-600 dark:text-gray-300">
                      <strong>Réponse fournie :</strong> {r.reponseFournie}
                    </p>
                    {r.erreurPedagogique && (
                      <div className="p-2.5 rounded-lg bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 flex items-start gap-2">
                        <AlertCircle className="w-4 h-4 shrink-0 mt-0.5" />
                        <span>
                          <strong>Erreur pédagogique détectée :</strong> {r.erreurPedagogique}
                        </span>
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>
        )}
      </Modal>
    </div>
  )
}
