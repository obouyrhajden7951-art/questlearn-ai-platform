import React from 'react'
import { Button } from '@/components/ui/Button'
import { Lightbulb, Plus, Trash2, AlertTriangle, Star } from 'lucide-react'
import type { ChallengeHint } from '../types/challenges.types'
import {
  MAX_FAILED_ATTEMPTS_BEFORE_LOCK,
  MAX_HINTS_PER_CHALLENGE,
  getNextAvailableHintOrder,
  validateHintsRule,
} from '../utils/challengeRules'

interface HintsManagerProps {
  defiId: number
  hints: ChallengeHint[]
  onChange: (hints: ChallengeHint[]) => void
}

export const HintsManager: React.FC<HintsManagerProps> = ({ defiId, hints, onChange }) => {
  const nextOrder = getNextAvailableHintOrder(hints)
  const validation = validateHintsRule(hints)

  const handleAddHint = () => {
    if (!nextOrder) return
    const newHint: ChallengeHint = {
      idIndice: -Date.now(),
      idDefi: defiId,
      contenuIndice: '',
      ordreIndice: nextOrder,
      coutEtoiles: nextOrder === 1 ? 0 : nextOrder - 1,
      conditionDisponibilite:
        nextOrder === 1
          ? 'Disponible dès le début'
          : `Après ${nextOrder - 1} erreur(s) ou demande manuelle`,
    }
    onChange([...hints, newHint].sort((a, b) => a.ordreIndice - b.ordreIndice))
  }

  const handleUpdateHint = (index: number, patch: Partial<ChallengeHint>) => {
    const updated = hints.map((h, idx) => (idx === index ? { ...h, ...patch } : h))
    onChange(updated)
  }

  const handleDeleteHint = (index: number) => {
    onChange(hints.filter((_, idx) => idx !== index))
  }

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-gray-200 dark:border-white/10">
        <div>
          <h3 className="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
            <Lightbulb className="w-4 h-4 text-amber-500" />
            Gestion des Indices ({hints.length} / {MAX_HINTS_PER_CHALLENGE})
          </h3>
          <p className="text-xs text-gray-500 mt-0.5">
            Règle QuestLearn AI : maximum {MAX_HINTS_PER_CHALLENGE} indices gradués (ordres 1, 2, 3). Bloqués automatiquement après {MAX_FAILED_ATTEMPTS_BEFORE_LOCK} échecs consécutifs.
          </p>
        </div>

        <Button
          type="button"
          variant="primary"
          size="sm"
          onClick={handleAddHint}
          disabled={nextOrder === null}
          leftIcon={<Plus className="w-3.5 h-3.5" />}
        >
          {nextOrder ? `Ajouter l'indice #${nextOrder}` : 'Limite de 3 atteinte'}
        </Button>
      </div>

      {!validation.valid && (
        <div className="p-3 rounded-xl bg-rose-500/10 border border-rose-500/20 text-xs text-rose-500 space-y-1">
          {validation.errors.map((err, idx) => (
            <div key={idx} className="flex items-center gap-2">
              <AlertTriangle className="w-4 h-4 shrink-0" />
              <span>{err}</span>
            </div>
          ))}
        </div>
      )}

      {hints.length === 0 ? (
        <div className="p-6 text-center rounded-2xl border border-dashed border-gray-300 dark:border-white/15 text-xs text-gray-400">
          Aucun indice configuré. Vous pouvez ajouter jusqu’à {MAX_HINTS_PER_CHALLENGE} indices progressifs.
        </div>
      ) : (
        <div className="space-y-3">
          {hints.map((hint, idx) => (
            <div
              key={hint.idIndice}
              className="p-4 rounded-2xl bg-gray-50/80 dark:bg-white/5 border border-gray-200 dark:border-white/10 space-y-3"
            >
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2">
                  <span className="px-2.5 py-1 rounded-lg bg-amber-500/15 text-amber-500 text-xs font-bold">
                    Indice #{hint.ordreIndice}
                  </span>
                  <label className="text-xs text-gray-500 flex items-center gap-1.5">
                    <Star className="w-3.5 h-3.5 text-amber-400" /> Coût (étoiles) :
                    <input
                      type="number"
                      min={0}
                      max={10}
                      value={hint.coutEtoiles}
                      onChange={(e) =>
                        handleUpdateHint(idx, { coutEtoiles: Math.max(0, Number(e.target.value)) })
                      }
                      className="w-16 rounded-lg border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] px-2 py-1 text-xs font-bold text-center"
                    />
                  </label>
                </div>

                <Button
                  type="button"
                  variant="ghost"
                  size="sm"
                  onClick={() => handleDeleteHint(idx)}
                  leftIcon={<Trash2 className="w-3.5 h-3.5 text-rose-500" />}
                >
                  Retirer
                </Button>
              </div>

              <div>
                <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                  Texte de l’indice
                </label>
                <textarea
                  value={hint.contenuIndice}
                  onChange={(e) => handleUpdateHint(idx, { contenuIndice: e.target.value })}
                  rows={2}
                  placeholder="Rédigez une piste pédagogique sans donner la réponse directe..."
                  className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] p-2.5 text-xs"
                />
              </div>

              <div>
                <label className="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">
                  Condition de disponibilité
                </label>
                <input
                  type="text"
                  value={hint.conditionDisponibilite}
                  onChange={(e) =>
                    handleUpdateHint(idx, { conditionDisponibilite: e.target.value })
                  }
                  className="w-full rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-[var(--ql-surface-2)] px-3 py-1.5 text-xs"
                />
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
