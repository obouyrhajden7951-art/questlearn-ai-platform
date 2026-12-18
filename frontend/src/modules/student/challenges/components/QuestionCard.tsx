/**
 * QuestionCard.tsx
 * Phase 12 — QuestLearn AI
 * Carte d'une question. Dispatch vers QCM unique ou multiple.
 */

import React from 'react';
import QCMUniqueQuestion from './QuestionTypes/QCMUniqueQuestion';
import QCMMultipleQuestion from './QuestionTypes/QCMMultipleQuestion';
import type {
  StudentChallengeQuestion,
  QuestionAnswer,
} from '../types/student-challenge.types';

interface QuestionCardProps {
  question: StudentChallengeQuestion;
  questionNumber: number;
  answer: QuestionAnswer | undefined;
  onAnswer: (answer: QuestionAnswer) => void;
  disabled?: boolean;
}

const QuestionCard: React.FC<QuestionCardProps> = ({
  question,
  questionNumber,
  answer,
  onAnswer,
  disabled = false,
}) => {
  const isMultiple = question.typeQuestionDefi === 'QCM_MULTIPLE';

  const handleUniqueSelect = (optionId: number) => {
    onAnswer({
      idQuestion: question.idQuestion,
      selectedOptionIds: [optionId],
    });
  };

  const handleMultipleToggle = (optionId: number) => {
    const current = answer?.selectedOptionIds ?? [];
    const next = current.includes(optionId)
      ? current.filter((id) => id !== optionId)
      : [...current, optionId];
    onAnswer({
      idQuestion: question.idQuestion,
      selectedOptionIds: next,
    });
  };

  const selectedIds = answer?.selectedOptionIds ?? [];

  return (
    <div className="border border-slate-700/40 rounded-xl bg-[var(--ql-panel)] backdrop-blur-sm overflow-hidden">
      {/* En-tête */}
      <div className="flex items-start gap-4 px-6 pt-6 pb-4 border-b border-slate-700/30">
        <div className="flex-shrink-0 w-10 h-10 rounded-lg bg-gradient-to-br from-cyan-600/30 to-blue-700/30 border border-cyan-500/30 flex items-center justify-center">
          <span className="text-cyan-300 font-bold font-mono text-sm">{questionNumber}</span>
        </div>
        <div className="flex-1">
          <div className="text-xs font-mono text-slate-500 uppercase tracking-widest mb-1">
            {isMultiple ? 'Choix multiple' : 'Choix unique'}
          </div>
          <p className="text-white text-base leading-relaxed font-medium">
            {question.enonceQuestionDefi}
          </p>
        </div>
      </div>

      {/* Options */}
      <div className="px-6 py-5">
        {isMultiple ? (
          <QCMMultipleQuestion
            options={question.options ?? []}
            selectedOptionIds={selectedIds}
            onToggle={handleMultipleToggle}
            disabled={disabled}
          />
        ) : (
          <QCMUniqueQuestion
            options={question.options ?? []}
            selectedOptionId={selectedIds[0] ?? null}
            onSelect={handleUniqueSelect}
            disabled={disabled}
          />
        )}
      </div>

      {/* Indicateur réponse */}
      {selectedIds.length > 0 && (
        <div className="px-6 pb-4 flex items-center gap-2">
          <div className="w-2 h-2 rounded-full bg-emerald-400 animate-pulse" />
          <span className="text-xs text-emerald-400 font-mono">Réponse enregistrée</span>
        </div>
      )}
    </div>
  );
};

export default QuestionCard;
