/**
 * HintPanel.tsx
 * Phase 12 — QuestLearn AI
 * Panneau de gestion des indices.
 * Règles backend :
 *  - 3 indices max par défi
 *  - Utilisables uniquement dans l'ordre (1 → 2 → 3)
 *  - Désactivés si bloqueApresTroisEchecs (mockFailCount >= 3)
 */

import React, { useState } from 'react';
import { Button } from '@/components/ui/Button';
import type {
  StudentHintsState,
  StudentChallengeHint,
} from '../types/student-challenge.types';

interface HintPanelProps {
  hintsState: StudentHintsState;
  onUseHint: (hintId: number) => Promise<StudentChallengeHint>;
  isBlocked: boolean;
  disabled?: boolean;
}

const HintPanel: React.FC<HintPanelProps> = ({
  hintsState,
  onUseHint,
  isBlocked,
  disabled = false,
}) => {
  const [loadingHintId, setLoadingHintId] = useState<number | null>(null);
  const [openHintId, setOpenHintId] = useState<number | null>(null);
  const [error, setError] = useState<string | null>(null);

  const { indices, indicesUtilises, bloqueApresTroisEchecs } = hintsState;
  const usedCount = indicesUtilises;
  const totalCount = indices.length;
  const remaining = totalCount - usedCount;
  const peutUtiliserIndice = !bloqueApresTroisEchecs;

  const handleUse = async (hintId: number) => {
    setError(null);
    setLoadingHintId(hintId);
    try {
      await onUseHint(hintId);
      setOpenHintId(hintId);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Erreur lors de l\'utilisation de l\'indice.');
    } finally {
      setLoadingHintId(null);
    }
  };

  const getHintStatus = (hint: StudentChallengeHint): 'used' | 'available' | 'locked' => {
    if (hint.estConsulte) return 'used';
    const nextOrder = usedCount + 1;
    if (hint.ordreIndice === nextOrder && peutUtiliserIndice && !isBlocked) return 'available';
    return 'locked';
  };

  if (totalCount === 0) return null;

  return (
    <div className="border border-amber-500/20 rounded-xl bg-[var(--ql-panel)] backdrop-blur-sm overflow-hidden">
      {/* En-tête */}
      <div className="flex items-center justify-between px-5 py-3 border-b border-amber-500/15">
        <div className="flex items-center gap-2">
          <svg className="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
              d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z" />
          </svg>
          <span className="text-sm font-semibold text-amber-400">Indices</span>
        </div>
        <div className="flex items-center gap-1.5">
          <span className="text-xs text-slate-500 font-mono">Restants :</span>
          <span className={`text-sm font-bold font-mono ${remaining > 0 ? 'text-amber-400' : 'text-slate-600'}`}>
            {remaining}/{totalCount}
          </span>
        </div>
      </div>

      {/* Alerte bloquage */}
      {isBlocked && (
        <div className="px-5 py-3 bg-rose-900/20 border-b border-rose-500/20">
          <p className="text-xs text-rose-400">
            Les indices sont désactivés après 3 échecs.
          </p>
        </div>
      )}

      {/* Erreur */}
      {error && (
        <div className="px-5 py-2 bg-rose-900/20 border-b border-rose-500/20">
          <p className="text-xs text-rose-300">{error}</p>
        </div>
      )}

      {/* Liste des indices */}
      <div className="p-4 space-y-3">
        {indices.map((hint) => {
          const status = getHintStatus(hint);
          const usedHint = hint.estConsulte ? hint : undefined;
          const isLoading = loadingHintId === hint.idIndice;
          const isOpen = openHintId === hint.idIndice;

          return (
            <div
              key={hint.idIndice}
              className={[
                'rounded-lg border p-4 transition-all duration-200',
                status === 'used'
                  ? 'border-amber-500/30 bg-amber-500/5'
                  : status === 'available'
                  ? 'border-amber-500/40 bg-amber-500/8'
                  : 'border-slate-700/30 bg-slate-900/30',
              ].join(' ')}
            >
              <div className="flex items-center justify-between mb-2">
                <div className="flex items-center gap-2">
                  <span
                    className={[
                      'w-5 h-5 rounded-full border flex items-center justify-center text-xs font-mono font-bold',
                      status === 'used'
                        ? 'border-amber-400 text-amber-300 bg-amber-400/10'
                        : status === 'available'
                        ? 'border-amber-400/60 text-amber-400'
                        : 'border-slate-600 text-slate-600',
                    ].join(' ')}
                  >
                    {hint.ordreIndice}
                  </span>
                  <span
                    className={[
                      'text-sm font-medium',
                      status === 'used'
                        ? 'text-amber-300'
                        : status === 'available'
                        ? 'text-slate-300'
                        : 'text-slate-600',
                    ].join(' ')}
                  >
                    Indice {hint.ordreIndice}
                  </span>
                </div>

                {status === 'used' && (
                  <span className="text-xs text-amber-500/70 font-mono">Utilisé</span>
                )}
                {status === 'locked' && (
                  <svg className="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
                      d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                  </svg>
                )}
              </div>

              {/* Contenu si utilisé et ouvert */}
              {status === 'used' && (
                <div>
                  <button
                    onClick={() => setOpenHintId(isOpen ? null : hint.idIndice)}
                    className="text-xs text-amber-400/70 hover:text-amber-400 underline-offset-2 hover:underline mb-2"
                  >
                    {isOpen ? 'Masquer' : 'Afficher l\'indice'}
                  </button>
                  {isOpen && (
                    <div className="mt-2 p-3 rounded-lg bg-amber-900/15 border border-amber-500/20 text-sm text-amber-200/90 leading-relaxed">
                      {usedHint?.contenuIndice ?? hint.contenuIndice ?? '—'}
                    </div>
                  )}
                </div>
              )}

              {/* Bouton utiliser */}
              {status === 'available' && (
                <Button
                  variant="secondary"
                  size="sm"
                  onClick={() => handleUse(hint.idIndice)}
                  disabled={isLoading || disabled || isBlocked}
                  className="mt-1 border-amber-500/40 text-amber-400 hover:bg-amber-500/10"
                >
                  {isLoading ? 'Chargement…' : 'Révéler cet indice'}
                </Button>
              )}
            </div>
          );
        })}
      </div>
    </div>
  );
};

export default HintPanel;
