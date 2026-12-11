/**
 * QCMMultipleQuestion.tsx
 * Phase 12 — QuestLearn AI
 * Question à choix multiple (checkbox-style).
 */

import React from 'react';
import type { StudentChallengeOption } from '../../types/student-challenge.types';

interface QCMMultipleQuestionProps {
  options: StudentChallengeOption[];
  selectedOptionIds: number[];
  onToggle: (optionId: number) => void;
  disabled?: boolean;
}

const QCMMultipleQuestion: React.FC<QCMMultipleQuestionProps> = ({
  options,
  selectedOptionIds,
  onToggle,
  disabled = false,
}) => {
  return (
    <div className="space-y-3">
      {/* Info multiple */}
      <div className="flex items-center gap-2 text-xs text-amber-400/80 font-mono mb-1">
        <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        Plusieurs réponses possibles
      </div>

      {options.map((option, idx) => {
        const isSelected = selectedOptionIds.includes(option.idOption);
        const letter = String.fromCharCode(65 + idx);

        return (
          <button
            key={option.idOption}
            onClick={() => !disabled && onToggle(option.idOption)}
            disabled={disabled}
            className={[
              'w-full text-left flex items-center gap-4 px-4 py-4 rounded-xl border transition-all duration-200',
              'focus:outline-none focus:ring-2 focus:ring-purple-500/50',
              disabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer',
              isSelected
                ? 'border-purple-500 bg-purple-500/10 shadow-md shadow-purple-500/20'
                : 'border-slate-700/50 bg-slate-900/40 hover:border-slate-500/60 hover:bg-slate-800/40',
            ].join(' ')}
            aria-pressed={isSelected}
          >
            {/* Lettre */}
            <span
              className={[
                'flex-shrink-0 w-8 h-8 rounded-lg border flex items-center justify-center',
                'text-sm font-bold font-mono transition-all duration-200',
                isSelected
                  ? 'border-purple-400 bg-purple-400/20 text-purple-300'
                  : 'border-slate-600 bg-slate-800 text-slate-400',
              ].join(' ')}
            >
              {letter}
            </span>

            {/* Texte */}
            <span
              className={[
                'flex-1 text-sm leading-relaxed transition-colors duration-200',
                isSelected ? 'text-white font-medium' : 'text-slate-300',
              ].join(' ')}
            >
              {option.texteOptionReponse}
            </span>

            {/* Indicateur checkbox */}
            <span
              className={[
                'flex-shrink-0 w-5 h-5 rounded border-2 flex items-center justify-center transition-all duration-200',
                isSelected
                  ? 'border-purple-400 bg-purple-400/20'
                  : 'border-slate-600 bg-slate-800',
              ].join(' ')}
            >
              {isSelected && (
                <svg className="w-3 h-3 text-purple-300" fill="currentColor" viewBox="0 0 12 12">
                  <path d="M10.28 2.28L4.5 8.06 2.22 5.78a.75.75 0 00-1.06 1.06l3 3a.75.75 0 001.06 0l6.5-6.5a.75.75 0 00-1.06-1.06z" />
                </svg>
              )}
            </span>
          </button>
        );
      })}
    </div>
  );
};

export default QCMMultipleQuestion;
