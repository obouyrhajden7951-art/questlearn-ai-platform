/**
 * ChallengeHeader.tsx
 * Phase 12 — QuestLearn AI
 * En-tête d'un défi : titre, difficulté, salle, score minimum, mission.
 */

import React from 'react';
import { Badge } from '@/components/ui/Badge';
import type { StudentChallenge } from '../types/student-challenge.types';

interface ChallengeHeaderProps {
  challenge: StudentChallenge;
  questionsCount: number;
}

const DIFFICULTY_CONFIG: Record<
  string,
  { label: string; variant: 'success' | 'warning' | 'danger' | 'cyan'; glow: string }
> = {
  FACILE:    { label: 'Facile',   variant: 'success', glow: 'shadow-emerald-500/30' },
  MOYEN:     { label: 'Moyen',    variant: 'warning', glow: 'shadow-amber-500/30'   },
  DIFFICILE: { label: 'Difficile',variant: 'danger',  glow: 'shadow-rose-500/30'    },
  EXPERT:    { label: 'Expert',   variant: 'cyan',    glow: 'shadow-cyan-500/30'    },
};

const TYPE_LABEL: Record<string, string> = {
  QCM:          'QCM',
  TEXTE_COURT:  'Réponse libre',
  DEFI_GROUPE:  'Défi de groupe',
  ENIGME:       'Énigme',
};

const ChallengeHeader: React.FC<ChallengeHeaderProps> = ({
  challenge,
  questionsCount,
}) => {
  const diff = DIFFICULTY_CONFIG['MOYEN'];

  return (
    <div className="border border-cyan-500/20 rounded-xl bg-[var(--ql-panel)] backdrop-blur-sm p-6">
      {/* Breadcrumb salle */}
      <div className="flex items-center gap-2 mb-3">
        <span className="text-cyan-500/60 text-xs font-mono uppercase tracking-widest">
          {challenge.salle?.nomSalle ?? `Salle #${challenge.idSalle}`}
        </span>
        <span className="text-cyan-500/30">›</span>
        <span className="text-cyan-400/60 text-xs font-mono">
          {TYPE_LABEL[challenge.typeDefi] ?? challenge.typeDefi}
        </span>
      </div>

      {/* Titre */}
      <h1 className="text-2xl md:text-3xl font-bold text-white mb-4 leading-tight">
        {challenge.titreDefi}
      </h1>

      {/* Badges méta */}
      <div className="flex flex-wrap items-center gap-3">
        <Badge variant={diff.variant} className={`shadow-md ${diff.glow}`}>
          {diff.label}
        </Badge>

        <div className="flex items-center gap-1.5 text-sm text-slate-400">
          <svg className="w-4 h-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
              d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
          </svg>
          <span>{questionsCount} question{questionsCount > 1 ? 's' : ''}</span>
        </div>

        <div className="flex items-center gap-1.5 text-sm text-slate-400">
          <svg className="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
              d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
          </svg>
          <span>Score minimum : {challenge.scoreMinimum}/10</span>
        </div>

        <div className="flex items-center gap-1.5 text-sm text-slate-400">
          <svg className="w-4 h-4 text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
              d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
          </svg>
          <span>{challenge.indices?.length ?? 0} indice{(challenge.indices?.length ?? 0) > 1 ? 's' : ''} disponible{(challenge.indices?.length ?? 0) > 1 ? 's' : ''}</span>
        </div>
      </div>
    </div>
  );
};

export default ChallengeHeader;
