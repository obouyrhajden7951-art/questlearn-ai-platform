/**
 * ChallengeResultCard.tsx
 * Phase 12 — QuestLearn AI
 * Affiche le résultat d'une tentative soumise.
 * Données disponibles après submit : statut, score, estCorrecteReponseEtudiant, points.
 */

import React from 'react';
import { Badge } from '@/components/ui/Badge';
import { Button } from '@/components/ui/Button';
import { CircularProgress } from '@/components/ui/CircularProgress';
import type {
  StudentAttempt,
  StudentChallenge,
} from '../types/student-challenge.types';

import { StarRating } from '@/components/gamification/StarRating';

interface ChallengeResultCardProps {
  attempt: StudentAttempt;
  challenge: StudentChallenge;
  onRetry?: () => void;
  onBackToRoom?: () => void;
  canRetry: boolean;
}

const ChallengeResultCard: React.FC<ChallengeResultCardProps> = ({
  attempt,
  challenge,
  onRetry,
  onBackToRoom,
  canRetry,
}) => {
  const isSuccess = attempt.statutTentative === 'REUSSIE';
  const score = attempt.scoreTentative ?? 0;
  const scorePercent = Math.round((score / 10) * 100);
  const hintsUsed: number = 0;

  return (
    <div className="w-full max-w-2xl mx-auto space-y-6">
      {/* Résultat principal */}
      <div
        className={[
          'border rounded-2xl p-8 text-center relative overflow-hidden',
          isSuccess
            ? 'border-emerald-500/30 bg-emerald-900/10'
            : 'border-rose-500/30 bg-rose-900/10',
        ].join(' ')}
      >
        {/* Effet de fond */}
        <div
          className={[
            'absolute inset-0 opacity-5',
            isSuccess
              ? 'bg-gradient-to-br from-emerald-400 to-cyan-400'
              : 'bg-gradient-to-br from-rose-400 to-orange-400',
          ].join(' ')}
        />

        <div className="relative">
          {/* Étoiles gagnées selon la performance */}
          <div className="flex justify-center mb-4">
            <StarRating stars={attempt.etoilesObtenues ?? Math.floor(score / 2)} size="lg" />
          </div>

          {/* Icône résultat */}
          <div className="flex justify-center mb-6">
            {isSuccess ? (
              <div className="w-20 h-20 rounded-full border-2 border-emerald-400/50 bg-emerald-500/10 flex items-center justify-center">
                <svg className="w-10 h-10 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
            ) : (
              <div className="w-20 h-20 rounded-full border-2 border-rose-400/50 bg-rose-500/10 flex items-center justify-center">
                <svg className="w-10 h-10 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
            )}
          </div>

          {/* Statut */}
          <Badge
            variant={isSuccess ? 'success' : 'danger'}
            className="mb-4 text-sm px-4 py-1"
          >
            {isSuccess ? '✓ Défi réussi !' : '✗ Défi échoué'}
          </Badge>

          <h2 className="text-2xl font-bold text-white mb-2">{challenge.titreDefi}</h2>

          {/* Score */}
          <div className="flex justify-center my-6">
            <CircularProgress
              value={scorePercent}
              size={120}
              strokeWidth={8}
              variant={isSuccess ? 'success' : 'warning'}
              showText={false}
            />
          </div>

          <div className="text-4xl font-bold mb-1" style={{ color: isSuccess ? '#10b981' : '#f43f5e' }}>
            {score}/10
          </div>
          <div className="text-slate-400 text-sm mb-2">
            Score minimum requis : {challenge.scoreMinimum}/10
          </div>

          {/* Essais */}
          <div className="text-xs text-slate-500 font-mono">
            Tentative #{attempt.nbEssais ?? 1}
          </div>
        </div>
      </div>

      {/* Détail par question */}
      {attempt.reponses && attempt.reponses.length > 0 && (
        <div className="border border-slate-700/40 rounded-xl bg-[var(--ql-panel)] overflow-hidden">
          <div className="px-5 py-3 border-b border-slate-700/30 flex items-center gap-2">
            <svg className="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
            </svg>
            <span className="text-sm font-semibold text-slate-300">Détail des réponses</span>
          </div>

          <div className="divide-y divide-slate-700/20">
            {attempt.reponses.map((rep, idx) => {
              const correct = rep.estCorrecteReponseEtudiant;
              return (
                <div key={rep.idReponse ?? idx} className="px-5 py-4 flex items-start gap-4">
                  <div
                    className={[
                      'flex-shrink-0 w-7 h-7 rounded-full flex items-center justify-center',
                      correct === true
                        ? 'bg-emerald-500/15 border border-emerald-500/30'
                        : correct === false
                        ? 'bg-rose-500/15 border border-rose-500/30'
                        : 'bg-slate-700/40 border border-slate-600/30',
                    ].join(' ')}
                  >
                    {correct === true ? (
                      <svg className="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M5 13l4 4L19 7" />
                      </svg>
                    ) : correct === false ? (
                      <svg className="w-4 h-4 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2.5} d="M6 18L18 6M6 6l12 12" />
                      </svg>
                    ) : (
                      <span className="text-xs text-slate-500 font-mono">{idx + 1}</span>
                    )}
                  </div>

                  <div className="flex-1">
                    <div className="text-sm text-slate-300 mb-1">
                      Question {idx + 1}
                    </div>
                    {rep.pointsObtenus !== undefined && rep.pointsObtenus !== null && (
                      <div className="text-xs text-slate-500 font-mono">
                        {rep.pointsObtenus} pt{rep.pointsObtenus !== 1 ? 's' : ''}
                      </div>
                    )}
                  </div>

                  <Badge
                    variant={correct === true ? 'success' : correct === false ? 'danger' : 'default'}
                    className="text-xs"
                  >
                    {correct === true ? 'Correct' : correct === false ? 'Incorrect' : 'N/A'}
                  </Badge>
                </div>
              );
            })}
          </div>
        </div>
      )}

      {/* Stats complémentaires */}
      <div className="grid grid-cols-2 gap-4">
        <div className="border border-slate-700/40 rounded-xl bg-[var(--ql-panel)] p-4 text-center">
          <div className="text-2xl font-bold text-amber-400 mb-1">{hintsUsed}</div>
          <div className="text-xs text-slate-500 uppercase tracking-wider">
            Indice{hintsUsed !== 1 ? 's' : ''} utilisé{hintsUsed !== 1 ? 's' : ''}
          </div>
        </div>
        <div className="border border-slate-700/40 rounded-xl bg-[var(--ql-panel)] p-4 text-center">
          <div className="text-2xl font-bold text-cyan-400 mb-1">
            {attempt.pointsTotal ?? '—'}
          </div>
          <div className="text-xs text-slate-500 uppercase tracking-wider">Points totaux</div>
        </div>
      </div>

      {/* Actions */}
      <div className="flex flex-col sm:flex-row gap-3 pt-2">
        <Button
          variant="ghost"
          size="md"
          onClick={onBackToRoom}
          className="flex-1 text-slate-300"
        >
          <svg className="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
          </svg>
          Retourner à la salle
        </Button>

        {canRetry && !isSuccess && (
          <Button
            variant="primary"
            size="md"
            onClick={onRetry}
            className="flex-1"
          >
            <svg className="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Recommencer
          </Button>
        )}
      </div>
    </div>
  );
};

export default ChallengeResultCard;
