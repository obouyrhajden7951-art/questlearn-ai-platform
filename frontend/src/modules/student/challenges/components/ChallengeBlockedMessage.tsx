/**
 * ChallengeBlockedMessage.tsx
 * Phase 12 — QuestLearn AI
 * Affiché lorsque l'étudiant a atteint 3 échecs et est bloqué.
 * L'admin doit intervenir pour débloquer.
 */

import React from 'react';
import { Button } from '@/components/ui/Button';
import { useNavigate } from 'react-router-dom';

interface ChallengeBlockedMessageProps {
  challengeTitle?: string;
  roomId?: number;
}

const ChallengeBlockedMessage: React.FC<ChallengeBlockedMessageProps> = ({
  challengeTitle,
  roomId,
}) => {
  const navigate = useNavigate();

  return (
    <div className="min-h-[60vh] flex flex-col items-center justify-center px-4">
      <div className="w-full max-w-lg text-center">
        {/* Icône */}
        <div className="flex justify-center mb-8">
          <div className="relative">
            <div className="absolute inset-0 rounded-full bg-rose-500/20 blur-xl" />
            <div className="relative w-24 h-24 rounded-full border-2 border-rose-500/40 bg-[#1A0510] flex items-center justify-center">
              <svg className="w-12 h-12 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={1.5}
                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
              </svg>
            </div>
          </div>
        </div>

        {/* Titre */}
        <div className="text-xs font-mono text-rose-500/70 uppercase tracking-widest mb-2">
          Accès refusé
        </div>
        <h2 className="text-2xl font-bold text-white mb-4">
          Défi verrouillé
        </h2>

        {challengeTitle && (
          <p className="text-slate-400 mb-2 font-medium">{challengeTitle}</p>
        )}

        {/* Message */}
        <div className="border border-rose-500/20 rounded-xl bg-rose-900/10 p-6 mb-8 text-left">
          <div className="flex items-start gap-3">
            <svg className="w-5 h-5 text-rose-400 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
                d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
              <p className="text-rose-300 font-semibold mb-2">Nombre maximum d'échecs atteint</p>
              <p className="text-slate-400 text-sm leading-relaxed">
                Vous avez atteint la limite de 3 tentatives échouées pour ce défi.
                Votre accès est temporairement suspendu.
              </p>
              <p className="text-slate-400 text-sm leading-relaxed mt-2">
                Votre instructeur peut vous accorder des tentatives supplémentaires.
                Contactez-le pour débloquer l'accès.
              </p>
            </div>
          </div>
        </div>

        {/* Actions */}
        <div className="flex flex-col sm:flex-row gap-3 justify-center">
          <Button
            variant="ghost"
            size="md"
            onClick={() =>
              navigate(roomId ? `/student/game/rooms/${roomId}` : '/student/game')
            }
            className="text-slate-300"
          >
            <svg className="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M15 19l-7-7 7-7" />
            </svg>
            Retourner à la salle
          </Button>
          <Button
            variant="secondary"
            size="md"
            onClick={() => navigate('/student/game')}
          >
            <svg className="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2}
                d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064" />
            </svg>
            Carte du monde
          </Button>
        </div>
      </div>
    </div>
  );
};

export default ChallengeBlockedMessage;
