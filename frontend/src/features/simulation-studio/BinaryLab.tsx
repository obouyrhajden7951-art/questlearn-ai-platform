import { useState } from 'react'

interface Props { bits: number; targets: number[]; onFinish: (answers: string[]) => void; busy?: boolean }

/** Gabarit « binary_lab » : aucune donnée de chapitre en dur, tout vient de la configuration. */
export function BinaryLab({ bits, targets, onFinish, busy }: Props) {
  const [step, setStep] = useState(0)
  const [state, setState] = useState<boolean[]>(Array(bits).fill(false))
  const [answers, setAnswers] = useState<string[]>([])
  const value = state.reduce((sum, on, i) => sum + (on ? 2 ** (bits - 1 - i) : 0), 0)
  const target = targets[step]

  const next = () => {
    const all = [...answers, state.map((b) => (b ? '1' : '0')).join('')]
    setAnswers(all)
    setState(Array(bits).fill(false))
    if (step + 1 < targets.length) setStep(step + 1)
    else onFinish(all)
  }

  return (
    <div className="p-6 rounded-3xl ql-card space-y-4 text-white">
      <p className="text-xs font-bold text-[#22D3EE] uppercase">Défi {step + 1} / {targets.length}</p>
      <h3 className="text-lg font-black">Représente {target} en binaire</h3>
      <div className="flex flex-wrap gap-2">
        {state.map((on, i) => (
          <button key={i} type="button" onClick={() => setState(state.map((b, j) => (j === i ? !b : b)))}
            className={`w-12 h-16 rounded-xl border font-mono font-black cursor-pointer ${on ? 'bg-[#22D3EE] text-[#060918] border-[#22D3EE]' : 'bg-white/5 border-white/20'}`}>
            <span className="block text-lg">{on ? 1 : 0}</span>
            <span className="block text-[10px] opacity-70">{2 ** (bits - 1 - i)}</span>
          </button>
        ))}
      </div>
      <p className="text-sm">Valeur actuelle : <strong className="text-[#FBBF24]">{value}</strong></p>
      <button type="button" disabled={busy} onClick={next}
        className="px-5 py-2.5 rounded-2xl text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] disabled:opacity-50 cursor-pointer">
        {step + 1 < targets.length ? 'Valider et continuer' : 'Terminer'}
      </button>
    </div>
  )
}
