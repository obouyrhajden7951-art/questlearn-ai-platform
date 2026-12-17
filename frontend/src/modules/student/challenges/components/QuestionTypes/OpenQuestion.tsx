import React from 'react'
import { FileEdit } from 'lucide-react'
import type { StudentChallengeQuestion } from '../../types/student-challenge.types'

interface Props {
  question: StudentChallengeQuestion
  value: string
  onChange: (text: string) => void
}

export const OpenQuestion: React.FC<Props> = ({ question, value, onChange }) => {
  const minLength = question.criteresPublics?.longueurMinimale ?? 10

  return (
    <div className="p-6 rounded-3xl ql-card space-y-4">
      <div className="flex items-center justify-between gap-2">
        <span className="text-xs font-bold text-[#A78BFA] uppercase flex items-center gap-1.5">
          <FileEdit className="w-3.5 h-3.5" /> Question #{question.ordreQuestionDefi} • Question ouverte
        </span>
        <span className="text-xs font-bold text-slate-400">{question.baremeQuestionDefi} pts</span>
      </div>

      <h3 className="text-sm sm:text-base font-bold text-white">{question.enonceQuestionDefi}</h3>

      <textarea
        rows={5}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        placeholder="Rédigez une réponse claire et argumentée en incluant les notions clés du chapitre..."
        className="w-full rounded-2xl border border-white/15 bg-black/30 p-4 text-sm text-white placeholder:text-slate-500 focus:border-[#22D3EE] focus:outline-none"
      />

      <div className="flex items-center justify-between text-[11px] text-slate-400">
        <span>Correction structurée selon les critères pédagogiques attendus.</span>
        <span className={value.trim().length >= minLength ? 'text-emerald-400 font-semibold' : ''}>
          {value.trim().length} / {minLength} caractères min.
        </span>
      </div>
    </div>
  )
}
