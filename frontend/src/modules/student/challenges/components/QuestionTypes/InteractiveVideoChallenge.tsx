import React, { useMemo, useRef, useState } from 'react'
import { Video, Clock, CheckCircle2 } from 'lucide-react'
import type { StudentChallengeQuestion } from '../../types/student-challenge.types'

interface Props {
  videoUrl?: string
  questions: StudentChallengeQuestion[]
  selectedAnswers: Record<number, number[]>
  textAnswers: Record<number, string>
  onSelectOption: (idQuestion: number, idOption: number) => void
  onChangeText: (idQuestion: number, value: string) => void
}

export const InteractiveVideoChallenge: React.FC<Props> = ({
  videoUrl,
  questions,
  selectedAnswers,
  textAnswers,
  onSelectOption,
  onChangeText,
}) => {
  const videoRef = useRef<HTMLVideoElement | null>(null)
  const [currentTime, setCurrentTime] = useState(0)
  const [activeTimestampQuestion, setActiveTimestampQuestion] = useState<number | null>(null)

  const sortedQuestions = useMemo(
    () => [...questions].sort((a, b) => (a.timestampVideoSecondes ?? 0) - (b.timestampVideoSecondes ?? 0)),
    [questions]
  )

  const handleTimeUpdate = () => {
    const sec = Math.floor(videoRef.current?.currentTime ?? 0)
    setCurrentTime(sec)
    const hit = sortedQuestions.find(
      (q) =>
        typeof q.timestampVideoSecondes === 'number' &&
        Math.abs(q.timestampVideoSecondes - sec) <= 1 &&
        !selectedAnswers[q.idQuestion]?.length &&
        !textAnswers[q.idQuestion]
    )
    if (hit) {
      videoRef.current?.pause()
      setActiveTimestampQuestion(hit.idQuestion)
    }
  }

  const jumpTo = (sec?: number | null, idQuestion?: number) => {
    if (videoRef.current && typeof sec === 'number') {
      videoRef.current.currentTime = sec
    }
    if (idQuestion) {
      setActiveTimestampQuestion(idQuestion)
    }
  }

  return (
    <div className="space-y-4">
      <div className="p-6 rounded-3xl ql-card space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <span className="text-xs font-bold text-[#22D3EE] uppercase flex items-center gap-1.5">
            <Video className="w-4 h-4" /> Vidéo interactive ({sortedQuestions.length} checkpoints)
          </span>
          <span className="text-xs text-slate-400">Position actuelle : {currentTime}s</span>
        </div>

        {videoUrl ? (
          <video
            ref={videoRef}
            src={videoUrl}
            controls
            onTimeUpdate={handleTimeUpdate}
            className="w-full max-h-[360px] rounded-2xl border border-white/10 bg-black"
          />
        ) : (
          <div className="p-4 rounded-2xl bg-amber-500/10 border border-amber-400/30 text-xs text-amber-200">
            Aucun flux vidéo direct attaché — répondez aux checkpoints horodatés ci-dessous.
          </div>
        )}

        {/* Repères temporels */}
        <div className="flex flex-wrap gap-2">
          {sortedQuestions.map((q) => {
            const answered = Boolean(selectedAnswers[q.idQuestion]?.length || textAnswers[q.idQuestion]?.trim())
            const active = activeTimestampQuestion === q.idQuestion
            return (
              <button
                key={q.idQuestion}
                type="button"
                onClick={() => jumpTo(q.timestampVideoSecondes ?? 0, q.idQuestion)}
                className={`inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold border transition-all cursor-pointer ${
                  active
                    ? 'bg-[#22D3EE]/25 border-[#22D3EE] text-white'
                    : answered
                      ? 'bg-emerald-500/15 border-emerald-400/40 text-emerald-200'
                      : 'bg-white/5 border-white/10 text-slate-300 hover:border-white/25'
                }`}
              >
                {answered ? <CheckCircle2 className="w-3.5 h-3.5" /> : <Clock className="w-3.5 h-3.5" />}
                <span>
                  #{q.ordreQuestionDefi} • {q.timestampVideoSecondes ?? 0}s
                </span>
              </button>
            )
          })}
        </div>
      </div>

      {/* Questions liées à la vidéo */}
      {sortedQuestions.map((q) => {
        const chosen = selectedAnswers[q.idQuestion] ?? []
        return (
          <div
            key={q.idQuestion}
            className={`p-6 rounded-3xl ql-card space-y-3 border ${
              activeTimestampQuestion === q.idQuestion ? 'border-[#22D3EE]' : 'border-white/10'
            }`}
          >
            <div className="flex items-center justify-between text-xs">
              <span className="font-bold text-[#22D3EE]">
                Checkpoint {q.timestampVideoSecondes ?? 0}s — Question #{q.ordreQuestionDefi}
              </span>
              <span className="text-slate-400">{q.baremeQuestionDefi} pts</span>
            </div>
            <h4 className="text-sm font-bold text-white">{q.enonceQuestionDefi}</h4>
            {q.options && q.options.length > 0 ? (
              <div className="space-y-2">
                {q.options.map((opt) => {
                  const isSel = chosen.includes(opt.idOption)
                  return (
                    <button
                      key={opt.idOption}
                      type="button"
                      onClick={() => onSelectOption(q.idQuestion, opt.idOption)}
                      className={`w-full text-left p-3 rounded-2xl border text-xs sm:text-sm cursor-pointer ${
                        isSel
                          ? 'bg-[#06B6D4]/20 border-[#22D3EE] text-white'
                          : 'bg-white/5 border-white/10 text-slate-300 hover:border-white/25'
                      }`}
                    >
                      {opt.texteOptionReponse}
                    </button>
                  )
                })}
              </div>
            ) : (
              <textarea
                rows={3}
                value={textAnswers[q.idQuestion] ?? ''}
                onChange={(e) => onChangeText(q.idQuestion, e.target.value)}
                placeholder="Votre réponse pour ce passage vidéo..."
                className="w-full rounded-2xl border border-white/15 bg-black/30 p-3 text-xs sm:text-sm text-white"
              />
            )}
          </div>
        )
      })}
    </div>
  )
}
