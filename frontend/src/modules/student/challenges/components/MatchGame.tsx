import { useState } from 'react'
import { studentAIChatService } from '@/modules/student/ai/services/StudentAIChatService'
import type { StudentChallenge } from '../types/student-challenge.types'

interface Props {
  challenge: StudentChallenge
  answers: Record<number, number[]>
  onMatch: (idQuestion: number, idOption: number) => void
}

export function MatchGame({ challenge, answers, onMatch }: Props) {
  const [active, setActive] = useState<number | null>(null)
  const [clue, setClue] = useState('')
  const [loading, setLoading] = useState(false)
  const questions = challenge.questions
  const definitions = questions[0]?.options.map((o) => o.texteOptionReponse) ?? []
  const matched = (q: (typeof questions)[number]) =>
    q.options.find((o) => o.idOption === answers[q.idQuestion]?.[0])?.texteOptionReponse
  const current = questions.find((q) => q.idQuestion === active)

  const pick = (definition: string) => {
    const option = current?.options.find((o) => o.texteOptionReponse === definition)
    if (!current || !option) return
    onMatch(current.idQuestion, option.idOption)
    setActive(null)
  }

  const askClue = async () => {
    if (!current) return
    setLoading(true)
    try {
      const res = await studentAIChatService.startConversation({
        idChapitre: challenge.salle?.chapitre?.idChapitre,
        message: `Donne un petit indice sur « ${current.enonceQuestionDefi} » sans donner sa définition.`,
      })
      setClue(res.interaction?.aiMessage.contenuMessageIA ?? 'Aucun indice disponible.')
    } catch {
      setClue('L’assistant IA est indisponible pour le moment.')
    } finally {
      setLoading(false)
    }
  }

  const box = 'w-full text-left p-3 rounded-2xl border text-xs sm:text-sm text-white cursor-pointer '

  return (
    <div className="space-y-3">
      <div className="grid grid-cols-2 gap-3">
        <div className="space-y-2">
          {questions.map((q) => (
            <button key={q.idQuestion} type="button" onClick={() => { setActive(q.idQuestion); setClue('') }}
              className={box + (active === q.idQuestion ? 'border-[#FBBF24] bg-[#FBBF24]/15' : 'border-white/10 bg-white/5')}>
              <strong>{q.enonceQuestionDefi}</strong>
              {matched(q) && <span className="block text-[#22D3EE]">↔ {matched(q)}</span>}
            </button>
          ))}
        </div>
        <div className="space-y-2">
          {definitions.map((d) => (
            <button key={d} type="button" disabled={!current} onClick={() => pick(d)}
              className={box + 'border-white/10 bg-white/5 ' + (questions.some((q) => matched(q) === d) ? 'opacity-40' : '')}>
              {d}
            </button>
          ))}
        </div>
      </div>
      <button type="button" disabled={!current || loading} onClick={askClue}
        className="px-4 py-2 rounded-xl text-xs font-bold text-white bg-white/10 disabled:opacity-40 cursor-pointer">
        {loading ? 'L’IA réfléchit…' : 'Demander un indice à l’IA'}
      </button>
      {clue && <p className="p-3 rounded-2xl bg-white/5 text-xs text-slate-200">{clue}</p>}
    </div>
  )
}
