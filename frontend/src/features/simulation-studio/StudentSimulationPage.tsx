import { useCallback, useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { StarRating } from '@/components/gamification/StarRating'
import { BinaryLab } from './BinaryLab'
import { FormulaLab } from './FormulaLab'
import { CategorySort } from './CategorySort'
import { CyberTypingGame } from './CyberTypingGame'
import { simulationApi, type AttemptResult, type Simulation } from './simulationApi'

export function StudentSimulationPage() {
  const { id } = useParams()
  const navigate = useNavigate()
  const [sim, setSim] = useState<Simulation | null>(null)
  const [attempt, setAttempt] = useState<number | null>(null)
  const [round, setRound] = useState(0)
  const [result, setResult] = useState<AttemptResult | null>(null)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  const begin = useCallback(async (simulationId: number) => {
    setResult(null)
    setAttempt((await simulationApi.start(simulationId)).idAttempt)
    setRound((r) => r + 1)
  }, [])

  useEffect(() => {
    const run = async () => {
      try {
        const s = await simulationApi.load(Number(id))
        setSim(s)
        await begin(s.id)
      } catch {
        setError('Jeu indisponible ou non accessible pour votre cours.')
      }
    }
    void run()
  }, [id, begin])

  const finish = async (answers: string[]) => {
    if (!attempt) return
    setBusy(true)
    try {
      setResult(await simulationApi.complete(attempt, answers))
    } catch {
      setError('Erreur lors de l’envoi des réponses.')
    } finally {
      setBusy(false)
    }
  }

  const retry = async () => {
    if (!sim) return
    try {
      await begin(sim.id)
    } catch {
      setError('Impossible de relancer le jeu.')
    }
  }

  if (error) return <p className="p-6 text-rose-400">{error}</p>
  if (!sim) return <p className="p-6 text-slate-300">Chargement…</p>
  const cfg = sim.configuration
  const passed = (result?.score ?? 0) >= 5

  return (
    <div className="space-y-4 p-4 sm:p-6 max-w-4xl mx-auto">
      <button type="button" onClick={() => navigate(-1)} className="text-xs text-slate-300 underline cursor-pointer">← Retour à la salle</button>
      <div>
        <h1 className="text-2xl font-black text-white">{sim.titre}</h1>
        {sim.description && <p className="text-sm text-slate-300">{sim.description}</p>}
      </div>

      {sim.template_id === 'match_concepts' ? (
        <CategorySort key={round} categories={cfg.categories ?? []} cards={(cfg.cards ?? []).map((c) => ({ id: c.id ?? 0, text: c.text }))} onFinish={finish} busy={busy} results={result?.details} />
      ) : sim.template_id === 'cyber_typing' ? (
        <CyberTypingGame key={round} words={cfg.words ?? { short: [], medium: [], long: [] }} waves={cfg.waves ?? 3} onFinish={finish} />
      ) : result ? null : sim.template_id === 'formula_lab' ? (
        <FormulaLab key={round} config={cfg} onFinish={finish} busy={busy} />
      ) : (
        <BinaryLab key={round} bits={cfg.bits ?? 8} targets={cfg.targets ?? []} onFinish={finish} busy={busy} />
      )}

      {result && (
        <div className="p-6 rounded-3xl ql-card space-y-3 text-white text-center">
          <StarRating stars={result.etoilesObtenues} size="lg" />
          <p className="text-lg font-black">{result.score} / 10</p>
          <p className="text-sm text-slate-300">
            {result.details.filter(Boolean).length} / {result.details.length} correct{result.details.filter(Boolean).length > 1 ? 's' : ''}
            {passed ? ' — bravo, tu as gagné des étoiles !' : ' — il faut au moins 5/10 pour gagner des étoiles.'}
          </p>
          <div className="flex flex-wrap justify-center gap-3">
            <button type="button" onClick={retry} className="px-5 py-2.5 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] cursor-pointer">Rejouer</button>
            <button type="button" onClick={() => navigate(-1)} className="px-5 py-2.5 rounded-2xl text-sm font-bold bg-white/10 cursor-pointer">Retour à la salle</button>
          </div>
        </div>
      )}
    </div>
  )
}
