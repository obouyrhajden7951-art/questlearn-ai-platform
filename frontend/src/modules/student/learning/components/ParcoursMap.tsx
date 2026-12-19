import React from 'react'
import { ArrowRight, CheckCircle2, Gamepad2, Lock, Map, Play, Trophy } from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import {
  chapitreState,
  prochaineDestination,
  salleLabel,
  salleState,
  type NodeState,
  type ParcoursMapRow,
} from '../utils/parcoursMap'

export type { ParcoursMapRow }

interface ParcoursMapProps {
  chapitres: ParcoursMapRow[]
  examenFinalDebloque?: boolean
  onOpenChapter: (idChapitre: number) => void
}

const nodeClasses: Record<NodeState, string> = {
  done: 'border-emerald-400/50 bg-emerald-500/15 text-emerald-300',
  active: 'border-[#22D3EE]/60 bg-[#22D3EE]/15 text-[#22D3EE]',
  available: 'border-white/20 bg-white/5 text-slate-200',
  locked: 'border-white/10 bg-white/[0.02] text-slate-500',
}

const badgeVariant = (state: NodeState): 'success' | 'cyan' | 'default' | 'primary' =>
  state === 'done' ? 'success' : state === 'active' ? 'cyan' : state === 'locked' ? 'default' : 'primary'

export const ParcoursMap: React.FC<ParcoursMapProps> = ({ chapitres, examenFinalDebloque, onOpenChapter }) => {
  if (chapitres.length === 0) return null

  const prochaine = prochaineDestination(chapitres)

  return (
    <section className="p-6 rounded-3xl ql-card space-y-5" aria-label="Carte interactive du parcours">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 className="text-base font-black text-white flex items-center gap-2">
          <Map className="w-5 h-5 text-[#22D3EE]" />
          <span>Carte du parcours</span>
        </h2>
        <span className="text-[11px] font-semibold text-slate-400">
          Chaque chapitre mène à sa salle : une salle validée ouvre le chapitre suivant.
        </span>
      </div>

      <ol className="relative space-y-3">
        {chapitres.map((row, index) => {
          const chState = chapitreState(row)
          const rState = salleState(row)
          const estProchaine = prochaine?.idChapitre === row.idChapitre
          const locked = chState === 'locked'
          const roomLabel = row.escapeGame?.statutSalle ? salleLabel[row.escapeGame.statutSalle] ?? 'Salle' : null

          return (
            <li key={row.idChapitre} className="relative pl-12">
              {/* Rail vertical + pastille */}
              {index < chapitres.length - 1 && (
                <span className={`absolute left-[18px] top-10 bottom-[-14px] w-px ${chState === 'done' ? 'bg-emerald-400/40' : 'bg-white/10'}`} aria-hidden />
              )}
              <span className={`absolute left-0 top-1 w-9 h-9 rounded-xl border flex items-center justify-center text-xs font-black ${nodeClasses[chState]}`}>
                {chState === 'done' ? <CheckCircle2 className="w-4 h-4" /> : locked ? <Lock className="w-4 h-4" /> : index + 1}
              </span>

              <div className={`rounded-2xl border p-4 transition-colors ${estProchaine ? 'border-[#22D3EE]/50 bg-[#22D3EE]/5' : 'border-white/10 bg-white/[0.02]'} ${locked ? 'opacity-70' : ''}`}>
                <div className="flex flex-wrap items-start justify-between gap-3">
                  <div className="space-y-1 min-w-0">
                    <div className="flex flex-wrap items-center gap-2">
                      <h3 className="text-sm font-bold text-white truncate">{row.titreChapitre}</h3>
                      <Badge variant={badgeVariant(chState)} size="sm">
                        {chState === 'done' ? 'Chapitre terminé' : chState === 'active' ? 'En cours' : chState === 'locked' ? 'Verrouillé' : 'Disponible'}
                      </Badge>
                      {estProchaine && (
                        <Badge variant="primary" size="sm">
                          Prochaine destination
                        </Badge>
                      )}
                    </div>
                    {row.motifVerrouillage && locked && (
                      <p className="text-[11px] text-amber-300/90 flex items-center gap-1">
                        <Lock className="w-3 h-3 shrink-0" /> {row.motifVerrouillage}
                      </p>
                    )}
                    <div className="flex flex-wrap items-center gap-2 text-[11px] text-slate-400">
                      <span>{Math.round(Number(row.pourcentageProgression ?? 0))}% du chapitre</span>
                      {roomLabel && (
                        <>
                          <span>•</span>
                          <span className={`inline-flex items-center gap-1 ${rState === 'done' ? 'text-emerald-300' : rState === 'locked' ? 'text-slate-500' : 'text-[#22D3EE]'}`}>
                            <Gamepad2 className="w-3 h-3" />
                            {roomLabel}{row.escapeGame?.nomSalle ? ` : ${row.escapeGame.nomSalle}` : ''}
                            {row.escapeGame?.scoreSalle != null ? ` · ${row.escapeGame.scoreSalle}/10` : ''}
                          </span>
                        </>
                      )}
                    </div>
                  </div>

                  <button
                    type="button"
                    disabled={locked}
                    onClick={() => onOpenChapter(row.idChapitre)}
                    className={`inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-extrabold transition-all ${
                      locked
                        ? 'bg-white/5 text-slate-500 cursor-not-allowed'
                        : rState === 'done'
                          ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-400/40 hover:bg-emerald-500/25 cursor-pointer'
                          : 'bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] text-[#060918] hover:brightness-110 cursor-pointer'
                    }`}
                  >
                    {locked ? <Lock className="w-3.5 h-3.5" /> : rState === 'done' ? <Play className="w-3.5 h-3.5" /> : <ArrowRight className="w-3.5 h-3.5" />}
                    <span>{locked ? 'Verrouillé' : row.actionLabel || 'Ouvrir le chapitre'}</span>
                  </button>
                </div>
              </div>
            </li>
          )
        })}

        {/* Étape finale : examen */}
        <li className="relative pl-12">
          <span className={`absolute left-0 top-1 w-9 h-9 rounded-xl border flex items-center justify-center ${examenFinalDebloque ? 'border-amber-400/50 bg-amber-400/15 text-amber-300' : 'border-white/10 bg-white/[0.02] text-slate-500'}`}>
            {examenFinalDebloque ? <Trophy className="w-4 h-4" /> : <Lock className="w-4 h-4" />}
          </span>
          <div className={`rounded-2xl border p-4 ${examenFinalDebloque ? 'border-amber-400/40 bg-amber-400/5' : 'border-white/10 bg-white/[0.02] opacity-70'}`}>
            <div className="flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 className="text-sm font-bold text-white">Examen final</h3>
                <p className="text-[11px] text-slate-400">
                  {examenFinalDebloque
                    ? 'Toutes les salles sont validées : l’examen final est accessible.'
                    : 'Validez la salle du dernier chapitre pour débloquer l’examen final.'}
                </p>
              </div>
              <Badge variant={examenFinalDebloque ? 'success' : 'default'} size="sm">
                {examenFinalDebloque ? 'Débloqué' : 'Verrouillé'}
              </Badge>
            </div>
          </div>
        </li>
      </ol>
    </section>
  )
}
