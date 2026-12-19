import React, { useState } from 'react'
import { Terminal, Play, RotateCcw } from 'lucide-react'
import type { StudentChallengeQuestion } from '../../types/student-challenge.types'

interface Props {
  question: StudentChallengeQuestion
  value: string
  onChange: (code: string) => void
}

export const CodeChallenge: React.FC<Props> = ({ question, value, onChange }) => {
  const [sandboxOutput, setSandboxOutput] = useState<string | null>(null)
  const [running, setRunning] = useState(false)
  const lang = (question.langageCode || 'javascript').toLowerCase()
  const initialCode = question.codeInitial || '// Écrivez votre solution ici\n'

  const runPreviewInWorker = () => {
    if (!['javascript', 'js'].includes(lang)) {
      setSandboxOutput(
        `Exécution locale en navigateur non disponible pour "${question.langageCode}". Soumettez votre code pour vérification serveur.`
      )
      return
    }
    setRunning(true)
    setSandboxOutput(null)
    const workerCode = `
      self.onmessage = function(e) {
        const logs = [];
        const console = { log: (...args) => logs.push(args.map(a => typeof a === 'object' ? JSON.stringify(a) : String(a)).join(' ')) };
        try {
          const fn = new Function('console', e.data);
          const ret = fn(console);
          if (ret !== undefined) logs.push('=> ' + String(ret));
          self.postMessage({ ok: true, output: logs.join('\\n') || '(Aucune sortie)' });
        } catch (err) {
          self.postMessage({ ok: false, output: err && err.message ? err.message : String(err) });
        }
      };
    `
    const blob = new Blob([workerCode], { type: 'application/javascript' })
    const url = URL.createObjectURL(blob)
    const worker = new Worker(url)
    const timer = window.setTimeout(() => {
      worker.terminate()
      URL.revokeObjectURL(url)
      setSandboxOutput('Temps d’exécution dépassé (limite 2s).')
      setRunning(false)
    }, 2000)

    worker.onmessage = (ev) => {
      window.clearTimeout(timer)
      worker.terminate()
      URL.revokeObjectURL(url)
      setSandboxOutput(ev.data.output)
      setRunning(false)
    }
    worker.postMessage(value)
  }

  return (
    <div className="p-6 rounded-3xl ql-card space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <span className="text-xs font-bold text-[#34D399] uppercase flex items-center gap-1.5">
          <Terminal className="w-4 h-4" /> Question #{question.ordreQuestionDefi} • Défi de programmation ({question.langageCode || 'Code'})
        </span>
        <div className="flex items-center gap-2">
          <button
            type="button"
            onClick={() => onChange(initialCode)}
            className="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-white/5 text-xs text-slate-300 hover:text-white cursor-pointer"
          >
            <RotateCcw className="w-3.5 h-3.5" /> Réinitialiser
          </button>
          <button
            type="button"
            onClick={runPreviewInWorker}
            disabled={running}
            className="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-[#10B981]/20 border border-[#10B981]/40 text-xs font-bold text-[#34D399] hover:bg-[#10B981]/30 cursor-pointer"
          >
            <Play className="w-3.5 h-3.5" /> {running ? 'Exécution...' : 'Tester localement'}
          </button>
        </div>
      </div>

      <h3 className="text-sm sm:text-base font-bold text-white">{question.enonceQuestionDefi}</h3>

      <textarea
        rows={9}
        spellCheck={false}
        value={value}
        onChange={(e) => onChange(e.target.value)}
        className="w-full rounded-2xl border border-white/15 bg-[#050814] p-4 font-mono text-xs sm:text-sm text-[#A7F3D0] focus:border-[#22D3EE] focus:outline-none"
      />

      {sandboxOutput !== null && (
        <pre className="p-3 rounded-xl bg-black/50 border border-white/10 text-xs font-mono text-slate-200 whitespace-pre-wrap">
          {sandboxOutput}
        </pre>
      )}
    </div>
  )
}
