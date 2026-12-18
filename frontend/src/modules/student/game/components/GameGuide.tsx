import React, { useEffect, useState } from 'react'
import { AIAvatar } from '@/components/ai/AIAvatar'
import { Badge } from '@/components/ui/Badge'
import { Sparkles, MessageSquare, X, Send, Lightbulb, Loader2 } from 'lucide-react'
import { studentCompanionService } from '../services/StudentCompanionService'
import type { AICompanionGuide } from '../types/game.types'

interface ChatMessage {
  role: 'user' | 'ia'
  texte: string
}

interface GameGuideProps {
  companion: AICompanionGuide
  currentRoomId?: number
}

export const GameGuide: React.FC<GameGuideProps> = ({ companion, currentRoomId }) => {
  const [isExpanded, setIsExpanded] = useState(true)
  const [chatMessages, setChatMessages] = useState<ChatMessage[]>([])
  const [saisie, setSaisie] = useState('')
  const [envoi, setEnvoi] = useState(false)
  const [erreur, setErreur] = useState<string | null>(null)

  const activeMessage = currentRoomId && companion.messagesContextuels[currentRoomId]
    ? companion.messagesContextuels[currentRoomId]
    : companion.conseilSalleCourante

  // Une conversation de compagnon est liée à la salle courante.
  useEffect(() => {
    studentCompanionService.reset()
    setChatMessages([])
    setErreur(null)
  }, [currentRoomId])

  const envoyer = async (texte: string, niveauIndice?: number) => {
    const contenu = texte.trim()
    if (((!contenu && !niveauIndice) || envoi)) return
    setEnvoi(true)
    setErreur(null)
    try {
      const data = await studentCompanionService.envoyer(
        contenu || `Donne-moi un indice de niveau ${niveauIndice} pour cette salle.`,
        { idSalle: currentRoomId, niveauIndice },
      )
      const reponse = data?.aiMessage?.contenuMessageIA
      setChatMessages((prev) => [
        ...prev,
        { role: 'user', texte: contenu || `Indice ${niveauIndice}` },
        ...(reponse ? [{ role: 'ia' as const, texte: reponse }] : []),
      ])
      setSaisie('')
    } catch (err: any) {
      setErreur(err?.response?.data?.message || "Le compagnon n'est pas disponible pour le moment.")
    } finally {
      setEnvoi(false)
    }
  }

  if (!isExpanded) {
    return (
      <button
        onClick={() => setIsExpanded(true)}
        className="fixed bottom-6 right-6 z-40 flex items-center gap-2.5 px-4 py-2.5 rounded-full bg-[#0d1624] border border-cyan-500/40 text-cyan-300 shadow-2xl hover:bg-cyan-950/40 transition-all cursor-pointer backdrop-blur-md"
      >
        <AIAvatar size="sm" isThinking={false} />
        <span className="text-xs font-bold">Conseil {companion.nom}</span>
        <Sparkles className="w-3.5 h-3.5 text-cyan-400" />
      </button>
    )
  }

  return (
    <div className="gl-card p-5 space-y-3 relative overflow-hidden">
      <div className="absolute top-0 right-0 w-32 h-32 bg-cyan-500/10 rounded-full blur-2xl pointer-events-none" />

      {/* En-tête du guide */}
      <div className="flex items-center justify-between">
        <div className="flex items-center gap-3">
          <AIAvatar size="md" isThinking={false} />
          <div>
            <div className="flex items-center gap-2">
              <span className="text-sm font-bold !text-[#FFFFFF]">Conseil {companion.nom}</span>
              <Badge variant="accent" size="sm" className="bg-amber-400/10 text-amber-300 border-amber-400/30 text-[10px]">
                Guide Tuteur IA
              </Badge>
            </div>
            <div className="text-[11px] text-gray-400">{companion.role}</div>
          </div>
        </div>

        <button
          onClick={() => setIsExpanded(false)}
          className="p-1.5 rounded-lg text-gray-500 hover:text-gray-300 hover:bg-white/5 transition-colors cursor-pointer"
          title="Réduire"
        >
          <X className="w-4 h-4" />
        </button>
      </div>

      {/* Message contextuel narratif */}
      <div className="bg-black/40 rounded-xl p-3.5 border border-cyan-500/15 relative">
        <div className="flex items-start gap-2.5">
          <MessageSquare className="w-4 h-4 text-cyan-400 shrink-0 mt-0.5" />
          <p className="text-sm !text-gray-200 leading-relaxed italic">
            « {activeMessage} »
          </p>
        </div>
      </div>

      {/* Chat réel avec le compagnon IA (RAG + indices progressifs) */}
      <div className="space-y-2 pt-1">
        {chatMessages.length > 0 && (
          <div className="max-h-56 space-y-2 overflow-y-auto rounded-xl border border-white/10 bg-black/30 p-3">
            {chatMessages.map((message, index) => (
              <p key={index} className={`text-xs leading-relaxed ${message.role === 'user' ? 'text-cyan-200' : 'text-gray-200'}`}>
                <strong>{message.role === 'user' ? 'Toi' : companion.nom} :</strong> {message.texte}
              </p>
            ))}
          </div>
        )}
        {erreur && <p role="alert" className="text-[11px] text-amber-300">{erreur}</p>}
        <div className="flex gap-2">
          <input
            value={saisie}
            onChange={(event) => setSaisie(event.target.value)}
            onKeyDown={(event) => {
              if (event.key === 'Enter') {
                event.preventDefault()
                void envoyer(saisie)
              }
            }}
            placeholder={`Demander à ${companion.nom}…`}
            className="flex-1 rounded-xl border border-white/15 bg-black/30 px-3 py-2 text-xs text-white placeholder:text-gray-500"
          />
          <button
            type="button"
            aria-label="Envoyer"
            disabled={envoi || !saisie.trim()}
            onClick={() => void envoyer(saisie)}
            className="cursor-pointer rounded-xl border border-cyan-400/40 bg-cyan-500/20 px-3 text-cyan-300 disabled:opacity-40"
          >
            {envoi ? <Loader2 className="h-4 w-4 animate-spin" /> : <Send className="h-4 w-4" />}
          </button>
        </div>
        <div className="flex flex-wrap gap-1.5">
          {[1, 2, 3].map((niveau) => (
            <button
              key={niveau}
              type="button"
              disabled={envoi}
              onClick={() => void envoyer('', niveau)}
              className="inline-flex cursor-pointer items-center gap-1 rounded-full border border-amber-400/30 bg-amber-400/10 px-2.5 py-1 text-[10px] font-bold text-amber-200 disabled:opacity-40"
            >
              <Lightbulb className="h-3 w-3" /> Indice {niveau}
            </button>
          ))}
        </div>
      </div>
    </div>
  )
}
