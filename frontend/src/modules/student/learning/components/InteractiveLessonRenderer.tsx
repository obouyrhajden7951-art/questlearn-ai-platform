import React, { useState } from 'react'
import {
  BookOpen,
  CheckCircle2,
  Code2,
  HelpCircle,
  Lightbulb,
  Play,
  Sparkles,
  Terminal,
  XCircle,
  FileText,
  Dumbbell,
} from 'lucide-react'
import type { LessonBlock } from '@/types/lessonBlocks.types'
import type { StudentResource } from '../types/learning.types'
import { PdfResourceViewer } from './PdfResourceViewer'

interface InteractiveLessonRendererProps {
  blocks: LessonBlock[]
  ressources: StudentResource[]
  completedBlockIds?: string[]
  onVerifyBlock?: (blockId: string, answer: string | number) => Promise<{ estCorrecte: boolean; explication?: string | null }>
}

/** Exécute du code JavaScript dans un Web Worker isolé (sans accès DOM ni réseau parent) avec timeout. */
function runIsolatedJavaScript(code: string): Promise<string> {
  return new Promise((resolve) => {
    const workerSource = `
      self.onmessage = function(e) {
        const logs = [];
        const console = {
          log: (...args) => logs.push(args.map(a => typeof a === 'object' ? JSON.stringify(a) : String(a)).join(' ')),
          error: (...args) => logs.push('ERR: ' + args.join(' ')),
          warn: (...args) => logs.push('WARN: ' + args.join(' '))
        };
        try {
          const fn = new Function('console', e.data);
          const result = fn(console);
          if (result !== undefined) logs.push('=> ' + String(result));
          self.postMessage({ ok: true, output: logs.join('\\n') || '(Exécuté sans sortie console)' });
        } catch (err) {
          self.postMessage({ ok: false, output: 'Erreur: ' + (err && err.message ? err.message : String(err)) });
        }
      };
    `
    const blob = new Blob([workerSource], { type: 'application/javascript' })
    const workerUrl = URL.createObjectURL(blob)
    const worker = new Worker(workerUrl)

    const timer = setTimeout(() => {
      worker.terminate()
      URL.revokeObjectURL(workerUrl)
      resolve('Temps d’exécution dépassé (timeout 1.5s — boucle infinie bloquée).')
    }, 1500)

    worker.onmessage = (event) => {
      clearTimeout(timer)
      worker.terminate()
      URL.revokeObjectURL(workerUrl)
      resolve(String(event.data?.output ?? ''))
    }
    worker.onerror = (err) => {
      clearTimeout(timer)
      worker.terminate()
      URL.revokeObjectURL(workerUrl)
      resolve(`Erreur d’exécution : ${err.message}`)
    }

    worker.postMessage(code)
  })
}

export const InteractiveLessonRenderer: React.FC<InteractiveLessonRendererProps> = ({
  blocks,
  ressources,
  completedBlockIds = [],
  onVerifyBlock,
}) => {
  const [quizAnswers, setQuizAnswers] = useState<Record<string, string | number>>({})
  const [quizResults, setQuizResults] = useState<Record<string, { ok: boolean; explication?: string | null }>>({})
  const [codeOutputs, setCodeOutputs] = useState<Record<string, string>>({})
  const [runningBlock, setRunningBlock] = useState<string | null>(null)

  const handleRunCode = async (block: LessonBlock) => {
    if (!block.contenu) return
    setRunningBlock(block.id)
    const out = await runIsolatedJavaScript(block.contenu)
    setCodeOutputs((prev) => ({ ...prev, [block.id]: out }))
    setRunningBlock(null)
  }

  const handleCheckQuiz = async (block: LessonBlock) => {
    const answer = quizAnswers[block.id]
    if (answer === undefined || answer === '') return
    if (onVerifyBlock) {
      const res = await onVerifyBlock(block.id, answer)
      setQuizResults((prev) => ({ ...prev, [block.id]: { ok: res.estCorrecte, explication: res.explication } }))
      return
    }
    const expected = block.correctIndex ?? block.reponseAttendue
    const ok = String(answer).trim().toLowerCase() === String(expected ?? '').trim().toLowerCase()
    setQuizResults((prev) => ({ ...prev, [block.id]: { ok, explication: block.explication } }))
  }

  return (
    <div className="space-y-5">
      {blocks.map((block) => {
        const anchorId = `block-${block.id}`
        const isDone = completedBlockIds.includes(block.id) || quizResults[block.id]?.ok

        switch (block.type) {
          case 'heading':
            return (
              <h2 key={block.id} id={anchorId} className="text-xl sm:text-2xl font-black text-white pt-3 border-b border-white/10 pb-2">
                {block.titre || block.contenu}
              </h2>
            )

          case 'paragraph':
            return (
              <div key={block.id} id={anchorId} className="space-y-1.5">
                {block.titre && <h3 className="text-base font-bold text-[#22D3EE]">{block.titre}</h3>}
                <p className="text-sm leading-relaxed text-slate-200 whitespace-pre-line">{block.contenu}</p>
              </div>
            )

          case 'definition':
            return (
              <div key={block.id} id={anchorId} className="p-4 sm:p-5 rounded-2xl bg-[#6366F1]/15 border border-[#6366F1]/40 space-y-1.5">
                <p className="text-xs font-extrabold uppercase tracking-wider text-[#A5B4FC] flex items-center gap-1.5">
                  <BookOpen className="w-4 h-4" /> Définition {block.titre ? `— ${block.titre}` : ''}
                </p>
                <p className="text-sm text-slate-100 leading-relaxed whitespace-pre-line">{block.contenu}</p>
              </div>
            )

          case 'tip':
            return (
              <div key={block.id} id={anchorId} className="p-4 sm:p-5 rounded-2xl bg-amber-500/10 border border-amber-400/35 space-y-1.5">
                <p className="text-xs font-extrabold uppercase tracking-wider text-amber-300 flex items-center gap-1.5">
                  <Lightbulb className="w-4 h-4" /> Conseil & Remarque {block.titre ? `— ${block.titre}` : ''}
                </p>
                <p className="text-sm text-amber-100/90 leading-relaxed whitespace-pre-line">{block.contenu}</p>
              </div>
            )

          case 'example':
            return (
              <div key={block.id} id={anchorId} className="p-4 sm:p-5 rounded-2xl bg-[#22D3EE]/10 border border-[#22D3EE]/30 space-y-1.5">
                <p className="text-xs font-extrabold uppercase tracking-wider text-[#22D3EE] flex items-center gap-1.5">
                  <Sparkles className="w-4 h-4" /> Exemple pratique {block.titre ? `— ${block.titre}` : ''}
                </p>
                <p className="text-sm text-slate-100 leading-relaxed whitespace-pre-line">{block.contenu}</p>
              </div>
            )

          case 'code':
            return (
              <div key={block.id} id={anchorId} className="rounded-2xl overflow-hidden border border-white/15 bg-[#050814]">
                <div className="flex items-center justify-between px-4 py-2.5 bg-white/5 border-b border-white/10">
                  <span className="text-xs font-bold text-slate-300 flex items-center gap-2">
                    <Code2 className="w-4 h-4 text-[#22D3EE]" />
                    {block.titre || `Code (${block.langage || 'javascript'})`}
                  </span>
                  {block.executable && (block.langage || 'javascript').toLowerCase().includes('js') || (block.executable && !block.langage) ? (
                    <button
                      type="button"
                      disabled={runningBlock === block.id}
                      onClick={() => void handleRunCode(block)}
                      className="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-[11px] font-extrabold bg-[#10B981] text-[#050814] cursor-pointer"
                    >
                      <Play className="w-3 h-3 fill-current" />
                      <span>{runningBlock === block.id ? 'Exécution...' : 'Exécuter (sandbox)'}</span>
                    </button>
                  ) : null}
                </div>
                <pre className="p-4 text-xs sm:text-sm text-cyan-200 overflow-x-auto font-mono">
                  <code>{block.contenu}</code>
                </pre>
                {codeOutputs[block.id] && (
                  <div className="px-4 py-3 bg-black/50 border-t border-white/10 text-xs font-mono text-emerald-300 flex items-start gap-2">
                    <Terminal className="w-4 h-4 shrink-0 mt-0.5" />
                    <pre className="whitespace-pre-wrap">{codeOutputs[block.id]}</pre>
                  </div>
                )}
              </div>
            )

          case 'image':
            return block.url ? (
              <figure key={block.id} id={anchorId} className="rounded-2xl overflow-hidden border border-white/10 bg-black/30 p-3 space-y-2">
                <img src={block.url} alt={block.titre || 'Illustration pédagogique'} className="max-h-96 mx-auto rounded-xl object-contain" />
                {(block.titre || block.contenu) && (
                  <figcaption className="text-xs text-center text-slate-400">
                    {block.titre} {block.contenu}
                  </figcaption>
                )}
              </figure>
            ) : null

          case 'video':
            return block.url ? (
              <div key={block.id} id={anchorId} className="space-y-2">
                {block.titre && <p className="text-xs font-bold text-slate-300">{block.titre}</p>}
                <div className="rounded-2xl overflow-hidden aspect-video bg-black border border-white/10">
                  <iframe src={block.url} title={block.titre || 'Vidéo pédagogique'} className="w-full h-full" allowFullScreen />
                </div>
              </div>
            ) : null

          case 'pdf': {
            const res = ressources.find((r) => r.idRessource === block.ressourceId)
            if (!res) return null
            return (
              <div key={block.id} id={anchorId} className="space-y-2">
                <p className="text-xs font-bold text-slate-300 flex items-center gap-1.5">
                  <FileText className="w-4 h-4 text-[#22D3EE]" /> {block.titre || res.titre}
                </p>
                <PdfResourceViewer ressource={res} />
              </div>
            )
          }

          case 'quiz':
            return (
              <div key={block.id} id={anchorId} className="p-5 rounded-2xl bg-[#0E1736] border border-[#22D3EE]/35 space-y-3">
                <div className="flex items-center justify-between gap-2">
                  <p className="text-xs font-extrabold uppercase tracking-wider text-[#22D3EE] flex items-center gap-1.5">
                    <HelpCircle className="w-4 h-4" /> Vérification de compréhension
                  </p>
                  {isDone && (
                    <span className="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-400">
                      <CheckCircle2 className="w-3.5 h-3.5" /> Validée
                    </span>
                  )}
                </div>
                <p className="text-sm font-bold text-white">{block.titre || block.contenu}</p>

                {Array.isArray(block.options) && block.options.length > 0 ? (
                  <div className="space-y-2">
                    {block.options.map((opt, idx) => (
                      <button
                        type="button"
                        key={idx}
                        onClick={() => setQuizAnswers((p) => ({ ...p, [block.id]: idx }))}
                        className={`w-full text-left px-3.5 py-2.5 rounded-xl border text-xs sm:text-sm transition-all cursor-pointer ${
                          quizAnswers[block.id] === idx
                            ? 'bg-[#22D3EE]/20 border-[#22D3EE] text-white font-bold'
                            : 'bg-white/5 border-white/10 text-slate-300 hover:border-white/25'
                        }`}
                      >
                        {opt}
                      </button>
                    ))}
                  </div>
                ) : (
                  <input
                    type="text"
                    value={String(quizAnswers[block.id] ?? '')}
                    onChange={(e) => setQuizAnswers((p) => ({ ...p, [block.id]: e.target.value }))}
                    placeholder="Saisissez votre réponse..."
                    className="w-full rounded-xl bg-[#070C1F] border border-white/15 px-3 py-2 text-sm text-white"
                  />
                )}

                <button
                  type="button"
                  onClick={() => void handleCheckQuiz(block)}
                  className="px-4 py-2 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] cursor-pointer"
                >
                  Vérifier ma réponse
                </button>

                {quizResults[block.id] && (
                  <div
                    className={`p-3 rounded-xl text-xs flex items-start gap-2 ${
                      quizResults[block.id].ok
                        ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/35'
                        : 'bg-rose-500/15 text-rose-300 border border-rose-500/35'
                    }`}
                  >
                    {quizResults[block.id].ok ? (
                      <CheckCircle2 className="w-4 h-4 shrink-0 mt-0.5" />
                    ) : (
                      <XCircle className="w-4 h-4 shrink-0 mt-0.5" />
                    )}
                    <div>
                      <p className="font-bold">
                        {quizResults[block.id].ok ? 'Bonne réponse !' : 'Réponse incorrecte, réessaie.'}
                      </p>
                      {quizResults[block.id].explication && (
                        <p className="mt-1 opacity-90">{quizResults[block.id].explication}</p>
                      )}
                    </div>
                  </div>
                )}
              </div>
            )

          case 'exercise':
            return (
              <div key={block.id} id={anchorId} className="p-5 rounded-2xl bg-purple-950/30 border border-purple-400/35 space-y-2">
                <p className="text-xs font-extrabold uppercase tracking-wider text-purple-300 flex items-center gap-1.5">
                  <Dumbbell className="w-4 h-4" /> Exercice {block.titre ? `— ${block.titre}` : ''}
                </p>
                <p className="text-sm text-slate-100 whitespace-pre-line">{block.contenu}</p>
              </div>
            )

          case 'summary':
            return (
              <div key={block.id} id={anchorId} className="p-5 rounded-2xl bg-emerald-950/30 border border-emerald-400/35 space-y-2">
                <p className="text-xs font-extrabold uppercase tracking-wider text-emerald-300">
                  À retenir — {block.titre || 'Résumé'}
                </p>
                <p className="text-sm text-emerald-100/90 whitespace-pre-line">{block.contenu}</p>
              </div>
            )
        }
      })}
    </div>
  )
}
