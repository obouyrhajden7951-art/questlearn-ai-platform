import React, { useEffect, useRef, useState } from 'react'
import { useLocation } from 'react-router-dom'
import { Bot, Headset, Loader2, Plus, Send, Sparkles, X } from 'lucide-react'
import {
  studentAIChatService,
  type AIChatConversation,
  type AIChatMessage,
} from '../services/StudentAIChatService'

/**
 * Bouton flottant du chatbot de cours (RAG), visible sur toutes les pages
 * étudiant via StudentLayout. Réutilise le pipeline réel
 * Laravel + FastAPI + ChromaDB + Ollama (StudentAIChatService) :
 * aucune réponse n'est jamais générée côté client.
 *
 * Portée : conversation de cours (chapitre null = cours entier de
 * l'étudiant, autorisé par RagCourseChatService côté serveur).
 * La page /student/ai-assistant reste la vue complète (sélection de
 * chapitre, historique) ; le widget s'y masque pour éviter le doublon.
 */

const QUICK_PROMPTS = [
  'Explique-moi simplement la notion principale de ce cours avec un exemple.',
  'Quels sont les points essentiels à retenir ?',
  'Donne-moi un indice pour m’aider sans donner la solution.',
]

function isUserMessage(message: AIChatMessage): boolean {
  return message.roleMessage === 'ETUDIANT' || message.roleMessage === 'USER'
}

export const ChatbotWidget: React.FC = () => {
  const location = useLocation()
  const [isOpen, setIsOpen] = useState(false)
  const [messages, setMessages] = useState<AIChatMessage[]>([])
  const [conversation, setConversation] = useState<AIChatConversation | null>(null)
  const [inputText, setInputText] = useState('')
  const [isSending, setIsSending] = useState(false)
  const [isLoadingHistory, setIsLoadingHistory] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [historyLoaded, setHistoryLoaded] = useState(false)
  const messagesEndRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages, isSending, isOpen])

  // Ne pas afficher le doublon sur la page assistant complète.
  if (location.pathname === '/student/ai-assistant') {
    return null
  }

  const loadHistory = async () => {
    if (historyLoaded) return
    setIsLoadingHistory(true)
    try {
      const conversations = await studentAIChatService.listConversations(15)
      const openConversation = conversations.find((c) => !c.dateFinConversationIA)
      if (openConversation) {
        const details = await studentAIChatService.getConversation(
          openConversation.idConversation
        )
        // Le widget ne force pas de chapitre : on garde la conversation,
        // sa portée chapitre est conservée côté serveur.
        setConversation(details)
        setMessages(details.messages || [])
      }
      setHistoryLoaded(true)
    } catch (err) {
      setError(
        err instanceof Error
          ? err.message
          : 'Impossible de charger l’historique du chatbot.'
      )
      setHistoryLoaded(true)
    } finally {
      setIsLoadingHistory(false)
    }
  }

  const handleToggle = () => {
    const next = !isOpen
    setIsOpen(next)
    if (next) {
      void loadHistory()
    }
  }

  const handleNewConversation = () => {
    setConversation(null)
    setMessages([])
    setError(null)
    setHistoryLoaded(true)
  }

  const handleSend = async (textOverride?: string) => {
    const text = (textOverride ?? inputText).trim()
    if (!text || isSending) return

    setError(null)
    setIsSending(true)
    if (!textOverride) setInputText('')

    const optimisticUserMsg: AIChatMessage = {
      idMessage: Date.now(),
      idConversation: conversation?.idConversation ?? 0,
      roleMessage: 'USER',
      contenuMessageIA: text,
      dateEnvoi: new Date().toISOString(),
    }
    setMessages((prev) => [...prev, optimisticUserMsg])

    try {
      if (!conversation) {
        const res = await studentAIChatService.startConversation({ message: text })
        setConversation(res.conversation)
        if (res.interaction) {
          setMessages([
            res.interaction.userMessage,
            { ...res.interaction.aiMessage, sources: res.interaction.sources },
          ])
        } else if (res.conversation.messages) {
          setMessages(res.conversation.messages)
        } else {
          setMessages((prev) => [
            ...prev.filter((m) => m.idMessage !== optimisticUserMsg.idMessage),
            optimisticUserMsg,
          ])
        }
      } else {
        const res = await studentAIChatService.sendMessage(
          conversation.idConversation,
          text
        )
        setMessages((prev) => [
          ...prev.filter((m) => m.idMessage !== optimisticUserMsg.idMessage),
          res.userMessage,
          { ...res.aiMessage, sources: res.sources },
        ])
      }
    } catch (err) {
      setMessages((prev) => prev.filter((m) => m.idMessage !== optimisticUserMsg.idMessage))
      if (!textOverride) setInputText(text)
      setError(
        err instanceof Error
          ? err.message
          : 'Erreur lors de la communication avec le tuteur RAG.'
      )
    } finally {
      setIsSending(false)
    }
  }

  const isClosed = Boolean(conversation?.dateFinConversationIA)

  return (
    <>
      {/* Panneau de conversation */}
      {isOpen && (
        <div className="fixed bottom-24 right-4 sm:right-6 z-50 flex h-[min(560px,calc(100vh-8rem))] w-[380px] max-w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-2xl border border-cyan-400/25 bg-[var(--ql-panel)] shadow-2xl shadow-black/60 backdrop-blur">
          <div className="flex items-center justify-between border-b border-white/10 px-4 py-3">
            <div className="flex items-center gap-2">
              <span className="flex h-8 w-8 items-center justify-center rounded-full bg-[#6366F1]/25 text-[#A5B4FC]">
                <Bot className="h-5 w-5" />
              </span>
              <div>
                <p className="text-sm font-bold text-slate-100">Tuteur IA du cours</p>
                <p className="text-[11px] text-slate-400">
                  Réponses basées sur tes cours et ressources
                </p>
              </div>
            </div>
            <div className="flex items-center gap-1">
              <button
                type="button"
                onClick={handleNewConversation}
                title="Nouvelle conversation"
                className="rounded-full p-1.5 text-slate-300 transition hover:bg-white/10 hover:text-white"
              >
                <Plus className="h-4 w-4" />
              </button>
              <button
                type="button"
                onClick={handleToggle}
                title="Fermer"
                className="rounded-full p-1.5 text-slate-300 transition hover:bg-white/10 hover:text-white"
              >
                <X className="h-4 w-4" />
              </button>
            </div>
          </div>

          <div className="flex-1 space-y-3 overflow-y-auto px-4 py-3">
            {isLoadingHistory ? (
              <p className="flex items-center gap-2 text-sm text-slate-400">
                <Loader2 className="h-4 w-4 animate-spin" /> Chargement de la conversation…
              </p>
            ) : messages.length === 0 ? (
              <div className="space-y-3">
                <p className="flex items-start gap-2 text-sm text-slate-300">
                  <Sparkles className="mt-0.5 h-4 w-4 shrink-0 text-[#FBBF24]" />
                  Bonjour ! Pose-moi une question sur ton cours : je réponds à partir
                  de tes leçons et ressources, avec les sources utilisées.
                </p>
                <div className="flex flex-wrap gap-1.5">
                  {QUICK_PROMPTS.map((prompt) => (
                    <button
                      key={prompt}
                      type="button"
                      disabled={isSending}
                      onClick={() => void handleSend(prompt)}
                      className="rounded-full border border-white/15 px-2.5 py-1 text-left text-[11px] text-slate-200 transition hover:border-cyan-400/40 hover:text-white disabled:opacity-50"
                    >
                      {prompt}
                    </button>
                  ))}
                </div>
              </div>
            ) : (
              messages.map((message) => {
                const fromUser = isUserMessage(message)
                const sources = message.sources?.filter((s) => s.title)
                return (
                  <div key={message.idMessage} className={fromUser ? 'text-right' : 'text-left'}>
                    <div
                      className={
                        fromUser
                          ? 'inline-block max-w-[85%] whitespace-pre-wrap rounded-2xl rounded-br-sm bg-[#6366F1] px-3 py-2 text-left text-sm text-white'
                          : 'inline-block max-w-[85%] whitespace-pre-wrap rounded-2xl rounded-bl-sm bg-white/10 px-3 py-2 text-left text-sm text-slate-100'
                      }
                    >
                      {message.contenuMessageIA}
                    </div>
                    {!fromUser && sources && sources.length > 0 && (
                      <p className="mt-1 text-[11px] text-slate-400">
                        Sources :{' '}
                        {sources.map((s) => s.title).join(' · ')}
                      </p>
                    )}
                  </div>
                )
              })
            )}

            {isSending && (
              <p className="flex items-center gap-2 text-sm text-slate-400">
                <Loader2 className="h-4 w-4 animate-spin" /> Le tuteur cherche dans tes
                cours… (Ollama peut prendre quelques dizaines de secondes)
              </p>
            )}

            {error && (
              <div className="rounded-xl border border-red-400/30 bg-red-500/10 px-3 py-2 text-xs text-red-200">
                {error}
              </div>
            )}

            {isClosed && !isSending && (
              <p className="text-xs text-slate-400">
                Cette conversation est clôturée. Clique sur + pour en démarrer une
                nouvelle.
              </p>
            )}

            <div ref={messagesEndRef} />
          </div>

          <form
            onSubmit={(e) => {
              e.preventDefault()
              void handleSend()
            }}
            className="flex items-center gap-2 border-t border-white/10 px-3 py-3"
          >
            <input
              value={inputText}
              onChange={(e) => setInputText(e.target.value)}
              disabled={isSending || isClosed}
              placeholder={
                isClosed
                  ? 'Conversation clôturée'
                  : 'Pose ta question sur le cours…'
              }
              className="min-w-0 flex-1 rounded-full border border-white/15 bg-white/5 px-3.5 py-2 text-sm text-slate-100 placeholder:text-slate-500 focus:border-cyan-400/50 focus:outline-none disabled:opacity-50"
            />
            <button
              type="submit"
              disabled={isSending || isClosed || !inputText.trim()}
              title="Envoyer"
              className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#6366F1] text-white transition hover:bg-[#4F46E5] disabled:opacity-40"
            >
              {isSending ? (
                <Loader2 className="h-4 w-4 animate-spin" />
              ) : (
                <Send className="h-4 w-4" />
              )}
            </button>
          </form>
        </div>
      )}

      {/* Bouton flottant */}
      <button
        type="button"
        onClick={handleToggle}
        aria-label={isOpen ? 'Fermer le chatbot' : 'Ouvrir le chatbot du cours'}
        title="Tuteur IA du cours"
        className="fixed bottom-5 right-4 sm:right-6 z-50 flex h-14 w-14 items-center justify-center rounded-full bg-gradient-to-br from-[#2F6BFF] to-[#2F6BFF] text-white shadow-[0_12px_30px_-8px_rgba(47,107,255,0.7)] transition hover:scale-105 active:scale-95"
      >
        {isOpen ? <X className="h-6 w-6" /> : <Headset className="h-6 w-6" />}
      </button>
    </>
  )
}

export default ChatbotWidget