/**
 * QCMUniqueQuestion.tsx
 * Phase 12 — QuestLearn AI
 * Question à choix unique (radio-style).
 */

import React from 'react';
import type { StudentChallengeOption } from '../../types/student-challenge.types';

interface QCMUniqueQuestionProps {
  options: StudentChallengeOption[];
  selectedOptionId: number | null;
  onSelect: (optionId: number) => void;
  disabled?: boolean;
}

const QCMUniqueQuestion: React.FC<QCMUniqueQuestionProps> = ({
  options,
  selectedOptionId,
  onSelect,
  disabled = false,
}) => {
  return (
    <div className="space-y-3">
      {options.map((option, idx) => {
        const isSelected = selectedOptionId === option.idOption;
        const letter = String.fromCharCode(65 + idx); // A, B, C…

        return (
          <button
            key={option.idOption}
            onClick={() => !disabled && onSelect(option.idOption)}
            disabled={disabled}
            className={[
              'w-full text-left flex items-center gap-4 px-4 py-4 rounded-xl border transition-all duration-200',
              'focus:outline-none focus:ring-2 focus:ring-cyan-500/50',
              disabled ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer',
              isSelected
                ? 'border-cyan-500 bg-cyan-500/10 shadow-md shadow-cyan-500/20'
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
                  ? 'border-cyan-400 bg-cyan-400/20 text-cyan-300'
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

            {/* Indicateur radio */}
            <span
              className={[
                'flex-shrink-0 w-5 h-5 rounded-full border-2 flex items-center justify-center transition-all duration-200',
                isSelected
                  ? 'border-cyan-400 bg-cyan-400/20'
                  : 'border-slate-600',
              ].join(' ')}
            >
              {isSelected && (
                <span className="w-2.5 h-2.5 rounded-full bg-cyan-400 shadow-sm shadow-cyan-400" />
              )}
            </span>
          </button>
        );
      })}
    </div>
  );
};

export default QCMUniqueQuestion;
