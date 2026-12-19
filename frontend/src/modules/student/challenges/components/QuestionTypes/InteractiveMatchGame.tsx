import React, { useMemo, useState } from 'react'
import { Link2, CheckCircle2, RotateCcw } from 'lucide-react'
import type { StudentChallengeQuestion } from '../../types/student-challenge.types'

interface PairValue {
  gauche: string
  droite: string
}

interface Props {
  question: StudentChallengeQuestion
  elementsGauche?: string[]
  elementsDroite?: string[]
  value: PairValue[]
  onChange: (pairs: PairValue[]) => void
}

export const InteractiveMatchGame: React.FC<Props> = ({
  question,
  elementsGauche,
  elementsDroite,
  value,
  onChange,
}) => {
  const [selectedLeft, setSelectedLeft] = useState<string | null>(null)

  const leftItems = useMemo(() => {
    if (elementsGauche && elementsGauche.length > 0) return elementsGauche
    return question.criteresPublics?.elementsGauche ?? []
  }, [elementsGauche, question.criteresPublics])

  const rightItems = useMemo(() => {
    if (elementsDroite && elementsDroite.length > 0) return elementsDroite
    return question.criteresPublics?.elementsDroite ?? []
  }, [elementsDroite, question.criteresPublics])

  const pairForLeft = (left: string) => value.find((p) => p.gauche === left)?.droite

  const assignRight = (right: string) => {
    if (!selectedLeft) return
    const filtered = value.filter((p) => p.gauche !== selectedLeft && p.droite !== right)
    onChange([...filtered, { gauche: selectedLeft, droite: right }])
    setSelectedLeft(null)
  }

  return (
    <div className="p-6 rounded-3xl ql-card space-y-4">
      <div className="flex items-center justify-between gap-2">
        <span className="text-xs font-bold text-[#FBBF24] uppercase flex items-center gap-1.5">
          <Link2 className="w-3.5 h-3.5" /> Question #{question.ordreQuestionDefi} • Jeu d&apos;association
        </span>
        <button
          type="button"
          onClick={() => onChange([])}
          className="inline-flex items-center gap-1 text-xs text-slate-400 hover:text-white cursor-pointer"
        >
          <RotateCcw className="w-3.5 h-3.5" /> Réinitialiser
        </button>
      </div>

      <h3 className="text-sm sm:text-base font-bold text-white">{question.enonceQuestionDefi}</h3>
      <p className="text-xs text-slate-400">
        Sélectionnez un concept à gauche puis cliquez sur sa correspondance à droite.
      </p>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div className="space-y-2">
          <div className="text-[11px] font-bold uppercase tracking-wider text-slate-400">Éléments</div>
          {leftItems.map((left) => {
            const matched = pairForLeft(left)
            const isActive = selectedLeft === left
            return (
              <button
                key={left}
                type="button"
                onClick={() => setSelectedLeft(isActive ? null : left)}
                className={`w-full text-left p-3.5 rounded-2xl border text-xs sm:text-sm transition-all cursor-pointer space-y-1 ${
                  isActive
                    ? 'bg-[#FBBF24]/20 border-[#FBBF24] text-white'
                    : matched
                      ? 'bg-[#10B981]/15 border-[#10B981]/50 text-white'
                      : 'bg-white/5 border-white/10 text-slate-200 hover:border-white/25'
                }`}
              >
                <div className="font-semibold">{left}</div>
                {matched && (
                  <div className="text-[11px] text-[#34D399] flex items-center gap-1">
                    <CheckCircle2 className="w-3 h-3" /> Associé à : {matched}
                  </div>
                )}
              </button>
            )
          })}
        </div>

        <div className="space-y-2">
          <div className="text-[11px] font-bold uppercase tracking-wider text-slate-400">Correspondances</div>
          {rightItems.map((right) => {
            const alreadyUsed = value.some((p) => p.droite === right)
            return (
              <button
                key={right}
                type="button"
                disabled={!selectedLeft}
                onClick={() => assignRight(right)}
                className={`w-full text-left p-3.5 rounded-2xl border text-xs sm:text-sm transition-all ${
                  !selectedLeft
                    ? alreadyUsed
                      ? 'bg-white/10 border-white/20 text-slate-400 cursor-default'
                      : 'bg-white/5 border-white/10 text-slate-300 opacity-75 cursor-default'
                    : 'bg-[#06B6D4]/15 border-[#22D3EE]/50 text-white hover:bg-[#06B6D4]/25 cursor-pointer'
                }`}
              >
                {right}
              </button>
            )
          })}
        </div>
      </div>
    </div>
  )
}
