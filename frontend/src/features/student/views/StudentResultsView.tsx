import { useEffect, useState } from 'react'
import { apiClient, isMockEnabled } from '@/services/api'
import { DataTable } from '@/components/ui/DataTable'
import { Badge } from '@/components/ui/Badge'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import { Award, TrendingUp, CheckCircle2, Star } from 'lucide-react'
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid,
} from 'recharts'

interface ResultRow {
  id: string
  defi: string
  score: string
  scoreNumeric: number
  date: string
  gainEtoiles: string
  statut: 'VALIDE' | 'ECHEC' | string
}

const MOCK_RESULTS: ResultRow[] = [
  {
    id: '1',
    defi: 'QCM Entrée : Principes Cryptographiques',
    score: '10 / 10',
    scoreNumeric: 10,
    date: '28/11/2026',
    gainEtoiles: '+2 ⭐',
    statut: 'VALIDE',
  },
  {
    id: '2',
    defi: 'Association : Protocoles & Ports',
    score: '8 / 10',
    scoreNumeric: 8,
    date: '27/11/2026',
    gainEtoiles: '+1 ⭐',
    statut: 'VALIDE',
  },
  {
    id: '3',
    defi: 'Debug : Script Python Injection',
    score: '5 / 10',
    scoreNumeric: 5,
    date: '26/11/2026',
    gainEtoiles: '-1 ⭐ (Indice)',
    statut: 'ECHEC',
  },
]

export const StudentResultsView = () => {
  const [results, setResults] = useState<ResultRow[]>([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const loadResults = async () => {
      setLoading(true)
      try {
        const res = await apiClient.get('/etudiant/score-evolution')
        const raw = res.data?.data ?? []
        if (Array.isArray(raw) && raw.length > 0) {
          const mapped: ResultRow[] = raw.map((r: any) => ({
            id: String(r.idTentative),
            defi: r.titreDefi || r.nomDefi || `Défi #${r.idDefi}`,
            score: `${r.score ?? 0} / 10`,
            scoreNumeric: Number(r.score ?? 0),
            date: r.date ? new Date(r.date).toLocaleDateString('fr-FR') : '-',
            // L'endpoint score-evolution ne fournit pas le gain d'étoiles : ne rien inventer.
            gainEtoiles: '—',
            statut: r.statut === 'REUSSIE' ? 'VALIDE' : 'ECHEC',
          }))
          setResults(mapped)
          setLoading(false)
          return
        }
      } catch {
        // Fallback mock uniquement si mode mock actif
      }

      if (isMockEnabled()) {
        setResults(MOCK_RESULTS)
      }
      setLoading(false)
    }

    loadResults()
  }, [])

  if (loading) {
    return (
      <StudentLoadingScreen
        guide="male"
        message="Analyse de tes résultats et courbes de progression..."
      />
    )
  }

  const validCount = results.filter((r) => r.statut === 'VALIDE').length
  const avgScore =
    results.length > 0
      ? (results.reduce((acc, r) => acc + r.scoreNumeric, 0) / results.length).toFixed(1)
      : '0.0'

  return (
    <div className="space-y-6 animate-fadeIn">
      <div>
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#10B981]/15 border border-[#10B981]/30 text-[#10B981] text-xs font-bold uppercase tracking-wider mb-2">
          <Award className="w-3.5 h-3.5" /> Relevé des Tentatives
        </div>
        <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
          Mes résultats & historique
        </h1>
        <p className="text-xs sm:text-sm text-slate-400 mt-1">
          Historique des soumissions évaluées et évolution de tes scores.
        </p>
      </div>

      {/* Cartes de synthèse */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div className="p-4 rounded-2xl ql-card flex items-center gap-3">
          <div className="p-2.5 rounded-xl bg-[#06B6D4]/15 text-[#22D3EE]">
            <TrendingUp className="w-5 h-5" />
          </div>
          <div>
            <span className="text-[11px] text-slate-400 font-bold uppercase block">
              Score moyen
            </span>
            <span className="text-xl font-black text-white">{avgScore} / 10</span>
          </div>
        </div>

        <div className="p-4 rounded-2xl ql-card flex items-center gap-3">
          <div className="p-2.5 rounded-xl bg-[#10B981]/15 text-[#10B981]">
            <CheckCircle2 className="w-5 h-5" />
          </div>
          <div>
            <span className="text-[11px] text-slate-400 font-bold uppercase block">
              Épreuves validées
            </span>
            <span className="text-xl font-black text-white">
              {validCount} / {results.length}
            </span>
          </div>
        </div>

        <div className="p-4 rounded-2xl ql-card flex items-center gap-3">
          <div className="p-2.5 rounded-xl bg-[#F59E0B]/15 text-[#FBBF24]">
            <Star className="w-5 h-5 fill-[#FBBF24]" />
          </div>
          <div>
            <span className="text-[11px] text-slate-400 font-bold uppercase block">
              Tentatives enregistrées
            </span>
            <span className="text-xl font-black text-white">{results.length}</span>
          </div>
        </div>
      </div>

      {/* Graphique d'évolution */}
      {results.length > 0 && (
        <div className="p-6 rounded-3xl ql-card space-y-4">
          <h3 className="text-sm font-black text-white">Évolution des scores</h3>
          <div className="h-56 w-full">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={[...results].reverse()}>
                <defs>
                  <linearGradient id="qlScoreGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="5%" stopColor="#22D3EE" stopOpacity={0.45} />
                    <stop offset="95%" stopColor="#22D3EE" stopOpacity={0} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke="rgba(255,255,255,0.08)" />
                <XAxis dataKey="date" stroke="#94A3B8" fontSize={11} />
                <YAxis domain={[0, 10]} stroke="#94A3B8" fontSize={11} />
                <Tooltip
                  contentStyle={{
                    backgroundColor: '#0B1228',
                    border: '1px solid rgba(34,211,238,0.35)',
                    borderRadius: '12px',
                    color: '#F8FAFC',
                    fontSize: '12px',
                  }}
                />
                <Area
                  type="monotone"
                  dataKey="scoreNumeric"
                  name="Score (/10)"
                  stroke="#22D3EE"
                  strokeWidth={2.5}
                  fillOpacity={1}
                  fill="url(#qlScoreGrad)"
                />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </div>
      )}

      {/* Tableau */}
      <div className="rounded-3xl ql-card overflow-hidden">
        {results.length === 0 ? (
          <div className="p-10 text-center text-xs text-slate-400">
            Aucun résultat enregistré pour le moment. Lance un défi pour voir tes scores ici !
          </div>
        ) : (
          <DataTable
            keyExtractor={(r) => r.id}
            data={results}
            columns={[
              {
                header: 'Défi pédagogique',
                accessor: (r) => <span className="font-bold text-sm text-white">{r.defi}</span>,
              },
              {
                header: 'Score obtenu',
                accessor: (r) => (
                  <span className="font-black text-sm text-[#22D3EE]">{r.score}</span>
                ),
              },
              { header: 'Date', accessor: 'date' },
              {
                header: 'Impact étoiles',
                accessor: (r) => (
                  <span
                    className={`text-xs font-bold ${
                      r.gainEtoiles.startsWith('+') ? 'text-[#10B981]' : 'text-rose-400'
                    }`}
                  >
                    {r.gainEtoiles}
                  </span>
                ),
              },
              {
                header: 'Statut',
                accessor: (r) => (
                  <Badge variant={r.statut === 'VALIDE' ? 'success' : 'danger'} size="sm">
                    {r.statut}
                  </Badge>
                ),
              },
            ]}
          />
        )}
      </div>
    </div>
  )
}
