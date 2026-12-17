import React from 'react'
import { Check, X } from 'lucide-react'
import type { StudentChallengeQuestion } from '../../types/student-challenge.types'

interface Props {
  question: StudentChallengeQuestion
  selectedOptionId?: number
  textValue?: string
  onSelectOption: (idOption: number) => void
  onSelectText: (val: 'vrai' | 'faux') => void
}

export const TrueFalseQuestion: React.FC<Props> = ({
  question,
  selectedOptionId,
  textValue,
  onSelectOption,
  onSelectText,
}) => {
  const hasOptions = question.options && question.options.length >= 2

  return (
    <div className="p-6 rounded-3xl ql-card space-y-4">
      <div className="flex items-center justify-between gap-2">
        <span className="text-xs font-bold text-[#22D3EE] uppercase">
          Question #{question.ordreQuestionDefi} • Vrai ou Faux
        </span>
        <span className="text-xs font-bold text-slate-400">{question.baremeQuestionDefi} pts</span>
      </div>

      <h3 className="text-sm sm:text-base font-bold text-white">{question.enonceQuestionDefi}</h3>

      {hasOptions ? (
        <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
          {question.options.map((opt) => {
            const active = selectedOptionId === opt.idOption
            const isTrue = /vrai|true/i.test(opt.texteOptionReponse)
            return (
              <button
                key={opt.idOption}
                type="button"
                onClick={() => onSelectOption(opt.idOption)}
                className={`p-4 rounded-2xl border text-sm font-bold flex items-center justify-center gap-2 transition-all cursor-pointer ${
                  active
                    ? 'bg-[#06B6D4]/20 border-[#22D3EE] text-white'
                    : 'bg-white/5 border-white/10 text-slate-300 hover:border-white/25'
                }`}
              >
                {isTrue ? <Check className="w-4 h-4 text-emerald-400" /> : <X className="w-4 h-4 text-rose-400" />}
                <span>{opt.texteOptionReponse}</span>
              </button>
            )
          })}
        </div>
      ) : (
        <div className="grid grid-cols-2 gap-3">
          {(['vrai', 'faux'] as const).map((val) => {
            const active = textValue === val
            return (
              <button
                key={val}
                type="button"
                onClick={() => onSelectText(val)}
                className={`p-4 rounded-2xl border text-sm font-bold flex items-center justify-center gap-2 transition-all cursor-pointer ${
                  active
                    ? 'bg-[#06B6D4]/20 border-[#22D3EE] text-white'
                    : 'bg-white/5 border-white/10 text-slate-300 hover:border-white/25'
                }`}
              >
                {val === 'vrai' ? <Check className="w-4 h-4 text-emerald-400" /> : <X className="w-4 h-4 text-rose-400" />}
                <span>{val === 'vrai' ? 'Vrai' : 'Faux'}</span>
              </button>
            )
          })}
        </div>
      )}
    </div>
  )
}
