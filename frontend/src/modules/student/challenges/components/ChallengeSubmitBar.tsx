/**
 * ChallengeSubmitBar.tsx
 * Phase 12 — QuestLearn AI
 * Barre de navigation entre questions + bouton de soumission final.
 */

import React, { useState } from 'react';
import { Button } from '@/components/ui/Button';

interface ChallengeSubmitBarProps {
  currentIndex: number;
  totalQuestions: number;
  answeredCount: number;
  onPrevious: () => void;
  onNext: () => void;
  onSubmit: () => void;
  isSubmitting: boolean;
}

const ChallengeSubmitBar: React.FC<ChallengeSubmitBarProps> = ({
  currentIndex,
  totalQuestions,
  answeredCount,
  onPrevious,
  onNext,
  onSubmit,
  isSubmitting,
}) => {
  const [showConfirm, setShowConfirm] = useState(false);
  const isFirst = currentIndex === 0;
  const isLast = currentIndex === totalQuestions - 1;
  const unansweredCount = totalQuestions - answeredCount;

  const handleSubmitClick = () => {
    setShowConfirm(true);
  };

  const handleConfirm = () => {
    setShowConfirm(false);
    onSubmit();
  };

  return (
    <>
      <div className="border border-slate-700/40 rounded-xl bg-[var(--ql-panel)] backdrop-blur-sm px-5 py-4">
        <div className="flex items-center justify-between gap-4">
          {/* Navigation */}
          <div className="flex items-center gap-2">
            <Button
              variant="ghost"
              size="sm"
              onClick={onPrevious}
              disabled={isFirst || isSubmitting}
              className="text-slate-400 hover:text-white"
            >
              <svg className="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
              </svg>
              Précédent
            </Button>

            {!isLast && (
              <Button
                variant="ghost"
                size="sm"
                onClick={onNext}
                disabled={isSubmitting}
                className="text-slate-400 hover:text-white"
              >
                Suivant
                <svg className="w-4 h-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 5l7 7-7 7" />
                </svg>
              </Button>
            )}
          </div>

          {/* Soumettre */}
          <Button
            variant="primary"
            size="md"
            onClick={handleSubmitClick}
            disabled={isSubmitting || answeredCount === 0}
            className="ml-auto"
          >
            {isSubmitting ? (
              <span className="flex items-center gap-2">
                <svg className="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                  <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                  <path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                Envoi…
              </span>
            ) : (
              <span className="flex items-center gap-2">
                <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
                    d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                </svg>
                Valider le défi
              </span>
            )}
          </Button>
        </div>
      </div>

      {/* Dialogue de confirmation */}
      {showConfirm && (
        <div className="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70 backdrop-blur-sm">
          <div className="w-full max-w-sm border border-cyan-500/30 rounded-2xl bg-[var(--ql-panel)] shadow-2xl shadow-black/60 p-6">
            <div className="flex items-center gap-3 mb-4">
              <div className="w-10 h-10 rounded-lg bg-cyan-500/15 border border-cyan-500/30 flex items-center justify-center">
                <svg className="w-5 h-5 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
              </div>
              <h3 className="text-white font-bold text-lg">Soumettre le défi ?</h3>
            </div>

            <p className="text-slate-400 text-sm leading-relaxed mb-2">
              Vous êtes sur le point de soumettre vos réponses.
            </p>

            {unansweredCount > 0 && (
              <div className="bg-amber-900/20 border border-amber-500/20 rounded-lg px-3 py-2 mb-4">
                <p className="text-amber-300 text-sm">
                  ⚠️ {unansweredCount} question{unansweredCount > 1 ? 's' : ''} sans réponse.
                </p>
              </div>
            )}

            <p className="text-slate-500 text-xs mb-6">
              Cette action est irréversible pour cette tentative.
            </p>

            <div className="flex gap-3">
              <Button
                variant="ghost"
                size="md"
                onClick={() => setShowConfirm(false)}
                className="flex-1"
              >
                Annuler
              </Button>
              <Button
                variant="primary"
                size="md"
                onClick={handleConfirm}
                className="flex-1"
              >
                Confirmer
              </Button>
            </div>
          </div>
        </div>
      )}
    </>
  );
};

export default ChallengeSubmitBar;
