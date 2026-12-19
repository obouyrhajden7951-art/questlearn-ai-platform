import { useState } from 'react'
import { apiErrorMessage, simulationApi, type GameContext, type Simulation } from './simulationApi'

import { bodyText, errorText, mutedText, panel, primaryBtn, titleText, warnText } from './studioTheme'

const btn = `px-4 py-2 rounded-xl text-xs font-extrabold ${primaryBtn} disabled:opacity-50 cursor-pointer`

/** Types de jeux générés par l'IA (formules, laboratoire binaire...) : générer, relire, approuver, publier. */
export function AiGamePanel({ context, onChange }: { context: GameContext; onChange: () => void }) {
  const [sim, setSim] = useState<Simulation | null>(null)
  const [busy, setBusy] = useState(false)
  const [error, setError] = useState('')

  const run = async (action: () => Promise<Simulation>) => {
    setBusy(true)
    setError('')
    try {
      setSim(await action())
      onChange()
    } catch (e) {
      setError(apiErrorMessage(e, 'Action impossible (serveur injoignable ou quota dépassé).'))
    } finally {
      setBusy(false)
    }
  }

  const cfg = sim?.configuration
  return (
    <div className="space-y-4">
      <button className={btn} disabled={busy} onClick={() => run(() => simulationApi.generate(context))}>{busy ? 'Génération…' : 'Générer avec l’IA'}</button>
      {error && <p className={`text-sm ${errorText}`}>{error}</p>}
      {sim && cfg && (
        <div className={`${panel} space-y-3 p-6 ${bodyText}`}>
          <p className="text-xs font-bold uppercase text-amber-700 dark:text-[#FBBF24]">{sim.status}</p>
          <h2 className={`text-lg font-black ${titleText}`}>{sim.titre}</h2>
          <p className={`text-sm ${mutedText}`}>{sim.description}</p>
          <ul className="list-disc ml-5 text-sm">{cfg.objectifs?.map((o) => <li key={o}>{o}</li>)}</ul>
          {cfg.targets && <p className="text-sm">Cibles : {cfg.targets.join(', ')} ({cfg.bits} bits)</p>}
          {cfg.output && <p className="text-sm"><strong>{cfg.output.label}</strong> = {cfg.output.formula} ({cfg.variables?.map((v) => `${v.name} : ${v.min}–${v.max} ${v.unit}`).join(' ; ')})</p>}
          {cfg.challenges && <ul className="text-sm space-y-1">{cfg.challenges.map((c) => <li key={c.prompt}>{c.prompt} → cible {c.target}, solution ≈ {c.solution} {c.adjust}</li>)}</ul>}
          {sim.validation_report?.errors.map((e) => <p key={e} className={`text-sm ${errorText}`}>✗ {e}</p>)}
          {sim.validation_report?.warnings.map((w) => <p key={w} className={`text-sm ${warnText}`}>⚠ {w}</p>)}
          {sim.status === 'NEEDS_REVIEW' && <button className={btn} disabled={busy} onClick={() => run(() => simulationApi.approve(sim.id))}>Approuver</button>}
          {sim.status === 'APPROVED' && <button className={btn} disabled={busy} onClick={() => run(() => simulationApi.publish(sim.id))}>Publier : défi 3 de la salle</button>}
          {sim.status === 'PUBLISHED' && <p className="text-sm text-cyan-700 dark:text-[#22D3EE]">Publié : les étudiants le trouvent dans la salle, activité 3.</p>}
        </div>
      )}
    </div>
  )
}
