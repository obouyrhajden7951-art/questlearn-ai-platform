import { useState } from 'react'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Modal } from '@/components/ui/Modal'
import { Alert } from '@/components/ui/Alert'
import { Radio } from '@/components/ui/Radio'
import { AIAvatar } from '@/components/ai/AIAvatar'
import { AIMessage } from '@/components/ai/AIMessage'
import {
  Gamepad2,
  Sparkles,
  Key,
  ShieldCheck,
  HelpCircle,
  Star,
  CheckCircle2,
  AlertCircle,
  Eye,
} from 'lucide-react'

export const StudentGameView = () => {
  const [selectedClue, setSelectedClue] = useState<string | null>(null)
  const [isChallengeOpen, setIsChallengeOpen] = useState(false)
  const [selectedAnswer, setSelectedAnswer] = useState<string | null>(null)
  const [submissionFeedback, setSubmissionFeedback] = useState<string | null>(null)

  const clues = [
    {
      id: 'clue1',
      title: 'Indice 1 : Le Parchemin Chiffré',
      desc: 'Un message trouvé près de la console principale : "ROT13 : frpher-xrl".',
      type: 'Textuel',
    },
    {
      id: 'clue2',
      title: 'Indice 2 : La Carte d’Accès Magnétique',
      desc: 'Porte l’inscription : "Protocole SSL v3 obsolète — privilégier TLS 1.3".',
      type: 'Objet',
    },
    {
      id: 'clue3',
      title: 'Indice 3 : Dialogue avec Ada IA',
      desc: 'Ada vous informe qu’une clé publique ne peut jamais être utilisée pour déchiffrer un message qu’elle a elle-même chiffré.',
      type: 'Tuteur IA',
    },
  ]

  const handleValidateChallenge = () => {
    if (!selectedAnswer) return
    if (selectedAnswer === 'ans2') {
      setSubmissionFeedback('success')
    } else {
      setSubmissionFeedback('error')
    }
  }

  return (
    <div className="flex-1 flex flex-col p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl mx-auto w-full">
      {/* Room Presentation Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-gray-800 pb-4">
        <div>
          <div className="flex items-center gap-2">
            <Badge variant="accent" size="sm">
              <Sparkles className="w-3 h-3 mr-1" /> Univers 3D — Étape 1
            </Badge>
            <Badge variant="warning" size="sm">
              <Star className="w-3 h-3 fill-[#F59E0B] mr-1" /> Gain : +2 ⭐
            </Badge>
          </div>
          <h1 className="text-2xl sm:text-3xl font-black text-white mt-1">
            Salle 01 : La Crypte Numérique
          </h1>
          <p className="text-xs sm:text-sm text-gray-400">
            Objectif : Inspectez l’environnement, rassemblez les 3 indices et répondez au défi d’authentification pour ouvrir la porte de sortie.
          </p>
        </div>

        <Button
          variant="accent"
          size="md"
          onClick={() => setIsChallengeOpen(true)}
          leftIcon={<Key className="w-4 h-4 text-gray-950" />}
          className="font-bold shrink-0"
        >
          Débloquer la porte (Défi QCM)
        </Button>
      </div>

      {/* 3D Visual Sandbox / Room Simulation Canvas Placeholder */}
      <div className="relative rounded-3xl overflow-hidden border border-[#06B6D4]/30 bg-gradient-to-b from-[#0B132B] via-[#070A12] to-black min-h-[340px] flex flex-col items-center justify-center p-8 text-center shadow-2xl">
        <div className="absolute top-4 left-4 flex items-center gap-2">
          <div className="w-2.5 h-2.5 rounded-full bg-[#10B981] animate-ping" />
          <span className="text-[11px] font-mono text-[#06B6D4] uppercase tracking-wider">Environnement 3D Connecté</span>
        </div>

        <div className="max-w-md space-y-4">
          <div className="w-16 h-16 rounded-3xl bg-[#06B6D4]/15 border border-[#06B6D4]/40 flex items-center justify-center text-[#06B6D4] mx-auto shadow-lg shadow-[#06B6D4]/20 animate-pulse">
            <Gamepad2 className="w-8 h-8" />
          </div>
          <h3 className="text-lg font-black text-white">Console Cryptographique Verrouillée</h3>
          <p className="text-xs text-gray-400">
            Vous vous tenez devant le terminal central de la Crypte. Trois fragments de données sont visibles dans la salle.
          </p>
          <div className="flex flex-wrap items-center justify-center gap-2 pt-2">
            {clues.map((clue, idx) => (
              <Button
                key={clue.id}
                variant="outline"
                size="sm"
                onClick={() => setSelectedClue(clue.desc)}
                leftIcon={<Eye className="w-3.5 h-3.5 text-[#06B6D4]" />}
                className="text-xs"
              >
                Inspecter fragment {idx + 1}
              </Button>
            ))}
          </div>
        </div>
      </div>

      {/* Selected Clue Inspector Box */}
      {selectedClue && (
        <Alert variant="info" title="Fragment de Donnée Analysé" className="bg-[#0B132B]/80 border-[#06B6D4]/40">
          <p className="text-xs font-mono text-cyan-200">{selectedClue}</p>
        </Alert>
      )}

      {/* Bottom Clues & AI Assistance Grid */}
      <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div className="md:col-span-2 space-y-3">
          <h4 className="text-xs font-bold text-gray-400 uppercase tracking-wider">Indices Récupérés dans la Salle</h4>
          <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
            {clues.map((clue) => (
              <Card key={clue.id} className="p-4 bg-[#0B0F19] border-gray-800 space-y-2">
                <div className="flex items-center justify-between">
                  <Badge variant="accent" size="sm">{clue.type}</Badge>
                </div>
                <h5 className="font-bold text-xs text-white">{clue.title}</h5>
                <p className="text-[11px] text-gray-400 line-clamp-2">{clue.desc}</p>
              </Card>
            ))}
          </div>
        </div>

        <div className="space-y-3">
          <h4 className="text-xs font-bold text-gray-400 uppercase tracking-wider">Tuteur IA en Direct</h4>
          <Card className="p-4 bg-[#0B0F19] border-gray-800 space-y-3">
            <div className="flex items-center gap-2">
              <AIAvatar size="sm" isThinking={false} />
              <span className="text-xs font-bold text-white">Ada IA</span>
            </div>
            <p className="text-xs text-gray-300 leading-relaxed">
              « Le chiffrement par décalage ROT13 est réversible en appliquant à nouveau le décalage de 13 caractères. Gardez cela en tête ! »
            </p>
          </Card>
        </div>
      </div>

      {/* Challenge QCM Modal */}
      <Modal
        isOpen={isChallengeOpen}
        onClose={() => {
          setIsChallengeOpen(false)
          setSubmissionFeedback(null)
        }}
        title="Défi d'Évasion : Déverrouillage de la Porte 01"
        description="Répondez correctement pour actionner le mécanisme de sortie. Score requis : 10/10."
        footer={
          <>
            <Button variant="ghost" onClick={() => setIsChallengeOpen(false)}>
              Fermer
            </Button>
            <Button
              variant="accent"
              onClick={handleValidateChallenge}
              disabled={!selectedAnswer}
            >
              Soumettre ma réponse
            </Button>
          </>
        }
      >
        <div className="space-y-4">
          <div className="p-3.5 rounded-xl bg-gray-100 dark:bg-[#111827] border border-[#E2E8F0] dark:border-[#1F2937]">
            <p className="text-xs font-bold text-gray-500 uppercase tracking-wider mb-1">Question 1 / 1</p>
            <p className="text-sm font-bold text-[#0F172A] dark:text-white">
              Dans un schéma de chiffrement asymétrique (RSA), quelle clé est utilisée par l'émetteur pour chiffrer un message confidentiel destiné à Alice ?
            </p>
          </div>

          <div className="space-y-2">
            <div
              onClick={() => setSelectedAnswer('ans1')}
              className="p-3 rounded-xl border border-[#E2E8F0] dark:border-[#1F2937] hover:border-[#6366F1] cursor-pointer transition-all flex items-center gap-3"
            >
              <Radio name="q1" checked={selectedAnswer === 'ans1'} onChange={() => {}} />
              <span className="text-xs font-medium text-gray-800 dark:text-gray-200">
                La clé privée de l'émetteur
              </span>
            </div>
            <div
              onClick={() => setSelectedAnswer('ans2')}
              className="p-3 rounded-xl border border-[#E2E8F0] dark:border-[#1F2937] hover:border-[#6366F1] cursor-pointer transition-all flex items-center gap-3"
            >
              <Radio name="q1" checked={selectedAnswer === 'ans2'} onChange={() => {}} />
              <span className="text-xs font-medium text-gray-800 dark:text-gray-200">
                La clé publique d'Alice (seule sa clé privée pourra déchiffrer)
              </span>
            </div>
            <div
              onClick={() => setSelectedAnswer('ans3')}
              className="p-3 rounded-xl border border-[#E2E8F0] dark:border-[#1F2937] hover:border-[#6366F1] cursor-pointer transition-all flex items-center gap-3"
            >
              <Radio name="q1" checked={selectedAnswer === 'ans3'} onChange={() => {}} />
              <span className="text-xs font-medium text-gray-800 dark:text-gray-200">
                Une clé secrète partagée via le protocole DES
              </span>
            </div>
          </div>

          {submissionFeedback === 'success' && (
            <Alert variant="success" title="Bravo ! Défi validé avec succès (10/10)">
              La porte de la Salle 01 s’ouvre ! Vous remportez <strong>+2 étoiles</strong> et accédez à la Salle 02.
            </Alert>
          )}

          {submissionFeedback === 'error' && (
            <Alert variant="error" title="Réponse incorrecte">
              Attention, reconsultez l'indice 3 d'Ada. Après 3 échecs consécutifs, une notification de remédiation sera envoyée à votre enseignant.
            </Alert>
          )}
        </div>
      </Modal>
    </div>
  )
}
