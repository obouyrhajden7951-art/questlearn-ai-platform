/**
 * QuestionProgress.tsx
 * Phase 12 — QuestLearn AI
 * Barre de progression des questions.
 */

import React from 'react';

interface QuestionProgressProps {
  current: number;   // 1-based
  total: number;
  answeredCount: number;
}

const QuestionProgress: React.FC<QuestionProgressProps> = ({
  current,
  total,
  answeredCount,
}) => {
  const percent = total > 0 ? Math.round((answeredCount / total) * 100) : 0;

  return (
    <div className="border border-slate-700/40 rounded-xl bg-[var(--ql-panel)] px-5 py-4">
      <div className="flex items-center justify-between mb-3">
        <div className="flex items-center gap-2">
          <span className="text-sm font-mono text-slate-400">Question</span>
          <span className="text-lg font-bold text-cyan-400 font-mono">{current}</span>
          <span className="text-sm text-slate-600 font-mono">/</span>
          <span className="text-sm font-mono text-slate-400">{total}</span>
        </div>
        <div className="flex items-center gap-2">
          <span className="text-xs text-slate-500">Répondues</span>
          <span className="text-sm font-bold text-emerald-400">{answeredCount}</span>
          <span className="text-xs text-slate-600">/</span>
          <span className="text-xs text-slate-500">{total}</span>
        </div>
      </div>

      {/* Barre */}
      <div className="relative h-2 bg-slate-800 rounded-full overflow-hidden">
        <div
          className="absolute inset-y-0 left-0 rounded-full transition-all duration-500 ease-out"
          style={{
            width: `${percent}%`,
            background: 'linear-gradient(90deg, #06b6d4, #22d3ee)',
            boxShadow: '0 0 8px rgba(6,182,212,0.6)',
          }}
        />
      </div>

      {/* Indicateurs par question */}
      <div className="flex gap-1.5 mt-3 flex-wrap">
        {Array.from({ length: total }).map((_, i) => {
          const isAnswered = i < answeredCount;
          const isCurrent = i + 1 === current;
          return (
            <div
              key={i}
              className={[
                'h-1.5 flex-1 min-w-[20px] rounded-full transition-all duration-300',
                isCurrent
                  ? 'bg-cyan-400 shadow-sm shadow-cyan-400/50'
                  : isAnswered
                  ? 'bg-emerald-500/70'
                  : 'bg-slate-700',
              ].join(' ')}
            />
          );
        })}
      </div>
    </div>
  );
};

export default QuestionProgress;
