import { useEffect, useState } from 'react'
import { simulationApi, type ChapterOption, type Simulation } from './simulationApi'

const btn = 'px-4 py-2 rounded-xl text-xs font-extrabold text-[#060918] bg-[#22D3EE] disabled:opacity-50 cursor-pointer'

export function SimulationStudioPage() {
  const [chapters, setChapters] = useState<ChapterOption[]>([])
  const [chapterId, setChapterId] = useState('')
  const [sim, setSim] = useState<Simulation | null>(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  useEffect(() => { simulationApi.chapters().then(setChapters).catch(() => setError('Chargement des chapitres impossible.')) }, [])

  const run = async (action: () => Promise<Simulation>) => {
    setBusy(true); setError('')
    try {
      setSim(await action())
    } catch (e) {
      const message = (e as { response?: { data?: { message?: string } } }).response?.data?.message
      setError(message ?? 'Action impossible (serveur injoignable ou quota dépassé).')
    } finally {
      setBusy(false)
    }
  }

  return (
    <div className="space-y-4 p-4 sm:p-6 text-white">
      <h1 className="text-2xl font-black">Simulation Studio</h1>
      <div className="flex flex-wrap gap-3 items-center">
        <select value={chapterId} onChange={(e) => setChapterId(e.target.value)} className="p-2 rounded-xl bg-white/10 text-sm">
          <option value="">Choisir un chapitre…</option>
          {chapters.map((c) => <option key={c.idChapitre} value={c.idChapitre}>{c.cours?.titreCours} — {c.titreChapitre}</option>)}
        </select>
        <button className={btn} disabled={!chapterId || busy} onClick={() => run(() => simulationApi.generate(Number(chapterId)))}>
          {busy ? 'Génération…' : 'Analyser et générer'}
        </button>
      </div>
      {error && <p className="text-rose-400 text-sm">{error}</p>}
      {sim && (
        <div className="p-6 rounded-3xl ql-card space-y-3">
          <p className="text-xs font-bold text-[#FBBF24] uppercase">{sim.status}</p>
          <h2 className="text-lg font-black">{sim.titre}</h2>
          <p className="text-sm text-slate-300">{sim.description}</p>
          <ul className="list-disc ml-5 text-sm">{sim.configuration.objectifs?.map((o) => <li key={o}>{o}</li>)}</ul>
          <p className="text-sm">Cibles : {sim.configuration.targets?.join(', ')} ({sim.configuration.bits} bits)</p>
          {sim.validation_report?.errors.map((e) => <p key={e} className="text-rose-400 text-sm">✗ {e}</p>)}
          {sim.validation_report?.warnings.map((w) => <p key={w} className="text-amber-300 text-sm">⚠ {w}</p>)}
          {sim.status === 'NEEDS_REVIEW' && <button className={btn} disabled={busy} onClick={() => run(() => simulationApi.approve(sim.id))}>Approuver</button>}
          {sim.status === 'APPROVED' && <button className={btn} disabled={busy} onClick={() => run(() => simulationApi.publish(sim.id))}>Publier</button>}
          {sim.status === 'PUBLISHED' && <p className="text-sm">Publiée. Lien étudiant : <code>/student/simulations/{sim.id}</code></p>}
        </div>
      )}
    </div>
  )
}
