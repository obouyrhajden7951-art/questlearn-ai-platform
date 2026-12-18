/**
 * ChallengeInstructions.tsx
 * Phase 12 — QuestLearn AI
 * Affiche les consignes du défi et le bouton de démarrage.
 */

import React from 'react';
import { Button } from '@/components/ui/Button';
import type { StudentChallenge } from '../types/student-challenge.types';

interface ChallengeInstructionsProps {
  challenge: StudentChallenge;
  onStart: () => void;
  isStarting: boolean;
}

const ChallengeInstructions: React.FC<ChallengeInstructionsProps> = ({
  challenge,
  onStart,
  isStarting,
}) => {
  return (
    <div className="min-h-[60vh] flex flex-col items-center justify-center px-4">
      {/* Card principale */}
      <div className="w-full max-w-2xl">
        {/* Icône décorative */}
        <div className="flex justify-center mb-8">
          <div className="relative">
            <div className="absolute inset-0 rounded-full bg-cyan-500/20 blur-xl animate-pulse" />
            <div className="relative w-20 h-20 rounded-full border-2 border-cyan-500/40 bg-[var(--ql-panel)] flex items-center justify-center">
              <svg className="w-10 h-10 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5}
                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
            </div>
          </div>
        </div>

        {/* Titre de section */}
        <h2 className="text-center text-lg font-mono text-cyan-400 uppercase tracking-widest mb-2">
          Mission Briefing
        </h2>
        <h3 className="text-center text-2xl font-bold text-white mb-8">
          {challenge.titreDefi}
        </h3>

        {/* Consigne */}
        <div className="border border-cyan-500/20 rounded-xl bg-[var(--ql-panel)] backdrop-blur-sm p-6 mb-8">
          <div className="flex items-center gap-2 mb-4">
            <div className="w-1 h-6 bg-cyan-400 rounded-full" />
            <span className="text-cyan-400 font-semibold text-sm uppercase tracking-wider">
              Consignes
            </span>
          </div>
          <div className="text-slate-300 leading-relaxed whitespace-pre-wrap">
            {challenge.consigne}
          </div>
        </div>

        {/* Règles rapides */}
        <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-10">
          <div className="border border-slate-700/50 rounded-lg bg-slate-900/50 p-4 text-center">
            <div className="text-2xl font-bold text-cyan-400 mb-1">
              {challenge.questions?.length ?? 0}
            </div>
            <div className="text-xs text-slate-400 uppercase tracking-wider">Questions</div>
          </div>
          <div className="border border-slate-700/50 rounded-lg bg-slate-900/50 p-4 text-center">
            <div className="text-2xl font-bold text-amber-400 mb-1">
              {challenge.scoreMinimum}/10
            </div>
            <div className="text-xs text-slate-400 uppercase tracking-wider">Score requis</div>
          </div>
          <div className="border border-slate-700/50 rounded-lg bg-slate-900/50 p-4 text-center">
            <div className="text-2xl font-bold text-purple-400 mb-1">
              {challenge.indices?.length ?? 0}
            </div>
            <div className="text-xs text-slate-400 uppercase tracking-wider">Indices</div>
          </div>
        </div>

        {/* CTA */}
        <div className="flex justify-center">
          <Button
            variant="primary"
            size="lg"
            onClick={onStart}
            disabled={isStarting}
            className="min-w-[200px] relative overflow-hidden group"
          >
            <span className="absolute inset-0 bg-gradient-to-r from-cyan-600/0 via-cyan-400/10 to-cyan-600/0 group-hover:translate-x-full transition-transform duration-700" />
            {isStarting ? (
              <span className="flex items-center gap-2">
                <svg className="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24">
                  <circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4" />
                  <path className="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                </svg>
                Démarrage…
              </span>
            ) : (
              <span className="flex items-center gap-2">
                <svg className="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z" />
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                Commencer le défi
              </span>
            )}
          </Button>
        </div>
      </div>
    </div>
  );
};

export default ChallengeInstructions;
