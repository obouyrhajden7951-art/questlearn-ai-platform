import { useState } from 'react'
import { evaluateFormula } from './formula'
import type { GameConfig } from './simulationApi'

interface Props { config: GameConfig; onFinish: (answers: string[]) => void; busy?: boolean }

/** Gabarit « formula_lab » : l'étudiant règle un curseur et lit le résultat de la formule du cours. */
export function FormulaLab({ config, onFinish, busy }: Props) {
  const variables = config.variables ?? []
  const challenges = config.challenges ?? []
  const output = config.output
  const [step, setStep] = useState(0)
  const [answers, setAnswers] = useState<string[]>([])
  const challenge = challenges[step]
  const [value, setValue] = useState<number>(() => variables.find((v) => v.name === challenge?.adjust)?.default ?? 0)

  if (!challenge || !output) return null
  const adjusted = variables.find((v) => v.name === challenge.adjust)
  if (!adjusted) return null

  const values = { ...challenge.fixed, [challenge.adjust]: value }
  const result = evaluateFormula(output.formula, values)
  const scaleMax = Math.max(Math.abs(challenge.target) * 2, 1e-9)
  const fill = result === null ? 0 : Math.min(100, (Math.abs(result) / scaleMax) * 100)

  const next = () => {
    const all = [...answers, String(value)]
    setAnswers(all)
    if (step + 1 < challenges.length) {
      const nextVar = variables.find((v) => v.name === challenges[step + 1].adjust)
      setValue(nextVar?.default ?? 0)
      setStep(step + 1)
    } else {
      onFinish(all)
    }
  }

  return (
    <div className="p-6 rounded-3xl ql-card space-y-4 text-white">
      <p className="text-xs font-bold text-[#22D3EE] uppercase">Défi {step + 1} / {challenges.length}</p>
      <h3 className="text-lg font-black">{challenge.prompt}</h3>
      <p className="text-xs text-slate-300">Formule : {output.label} = {output.formula}</p>

      <div className="space-y-3">
        {variables.map((v) => {
          const isAdjusted = v.name === challenge.adjust
          const current = isAdjusted ? value : challenge.fixed[v.name]
          return (
            <label key={v.name} className={`block text-sm ${isAdjusted ? '' : 'opacity-60'}`}>
              {v.label} ({v.name}) : <strong className="text-[#FBBF24]">{current} {v.unit}</strong>
              <input type="range" className="w-full" min={v.min} max={v.max} step={v.step} value={current}
                disabled={!isAdjusted} onChange={(e) => setValue(Number(e.target.value))} />
            </label>
          )
        })}
      </div>

      <div>
        <p className="text-sm">
          {output.label} : <strong className="text-[#22D3EE]">{result === null ? '—' : Number(result.toFixed(4))} {output.unit}</strong>
          <span className="text-slate-300"> — cible : {challenge.target} {output.unit}</span>
        </p>
        <div className="h-3 rounded-full bg-white/10 overflow-hidden mt-2">
          <div className="h-full bg-gradient-to-r from-[#FBBF24] to-[#22D3EE]" style={{ width: `${fill}%` }} />
        </div>
      </div>

      <button type="button" disabled={busy} onClick={next}
        className="px-5 py-2.5 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] disabled:opacity-50 cursor-pointer">
        {step + 1 < challenges.length ? 'Valider et continuer' : 'Terminer'}
      </button>
    </div>
  )
}
