import { useEffect, useState } from 'react'
import { useParams } from 'react-router-dom'
import { StarRating } from '@/components/gamification/StarRating'
import { BinaryLab } from './BinaryLab'
import { simulationApi, type Simulation } from './simulationApi'

export function StudentSimulationPage() {
  const { id } = useParams()
  const [sim, setSim] = useState<Simulation | null>(null)
  const [attempt, setAttempt] = useState<number | null>(null)
  const [result, setResult] = useState<{ score: number; etoilesObtenues: number } | null>(null)
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    const run = async () => {
      try {
        const s = await simulationApi.load(Number(id))
        setSim(s)
        setAttempt((await simulationApi.start(s.id)).idAttempt)
      } catch {
        setError('Simulation indisponible ou non accessible pour votre cours.')
      }
    }
    void run()
  }, [id])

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

  if (error) return <p className="p-6 text-rose-400">{error}</p>
  if (!sim) return <p className="p-6 text-slate-300">Chargement…</p>
  return (
    <div className="space-y-4 p-4 sm:p-6">
      <h1 className="text-2xl font-black text-white">{sim.titre}</h1>
      {sim.description && <p className="text-sm text-slate-300">{sim.description}</p>}
      {result ? (
        <div className="p-6 rounded-3xl ql-card space-y-3 text-white">
          <StarRating stars={result.etoilesObtenues} size="lg" />
          <p>Score : <strong>{result.score} / 10</strong></p>
        </div>
      ) : (
        <BinaryLab bits={sim.configuration.bits} targets={sim.configuration.targets} onFinish={finish} busy={busy} />
      )}
    </div>
  )
}
