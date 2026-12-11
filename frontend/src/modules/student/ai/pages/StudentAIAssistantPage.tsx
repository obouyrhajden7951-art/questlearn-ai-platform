import React, { useEffect, useRef, useState } from 'react'
import { useLocation } from 'react-router-dom'
import {
  Bot,
  Send,
  Plus,
  MessageSquare,
  Sparkles,
  BookOpen,
  Lightbulb,
  HelpCircle,
  Loader2,
  XCircle,
  FileText,
} from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { Alert } from '@/components/ui/Alert'
import { MoroccanGuideCharacter } from '@/components/characters/MoroccanGuides'
import { studentLearningService } from '@/modules/student/learning/services/StudentLearningService'
import type { StudentCourse } from '@/modules/student/learning/types/learning.types'
import {
  studentAIChatService,
  type AIChatConversation,
  type AIChatMessage,
} from '../services/StudentAIChatService'

const QUICK_PROMPTS = [
  {
    label: 'Expliquer une notion difficile',
    prompt: 'Peux-tu m’expliquer simplement la notion principale de ce chapitre avec un exemple concret ?',
    icon: BookOpen,
  },
  {
    label: 'Demander un indice pédagogique',
    prompt: 'Peux-tu me donner un indice progressif pour résoudre l’exercice sans me donner directement la solution ?',
    icon: Lightbulb,
  },
  {
    label: 'Résumé des points clés',
    prompt: 'Quels sont les points essentiels à retenir pour réussir l’évaluation de ce cours ?',
    icon: HelpCircle,
  },
]

export const StudentAIAssistantPage: React.FC = () => {
  const location = useLocation()
  const navState = (location.state as { idChapitre?: number; chapterTitle?: string } | null) || null

  const [courses, setCourses] = useState<StudentCourse[]>([])
  const [selectedChapterId, setSelectedChapterId] = useState<number | ''>(
    navState?.idChapitre ?? ''
  )
  const [conversations, setConversations] = useState<AIChatConversation[]>([])
  const [activeConversation, setActiveConversation] = useState<AIChatConversation | null>(null)
  const [messages, setMessages] = useState<AIChatMessage[]>([])
  const [inputText, setInputText] = useState('')
  const [isLoadingHistory, setIsLoadingHistory] = useState(true)
  const [isSending, setIsSending] = useState(false)
  const abortRef = useRef<AbortController | null>(null)
  const [ragError, setRagError] = useState<string | null>(null)

  const messagesEndRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages, isSending])

  useEffect(() => {
    const loadInitial = async () => {
      setIsLoadingHistory(true)
      try {
        const [coursesRes, convs] = await Promise.all([
          studentLearningService.getCourses().catch(() => ({ data: [] as StudentCourse[] })),
          studentAIChatService.listConversations().catch((err) => {
            setRagError(err instanceof Error ? err.message : null)
            return [] as AIChatConversation[]
          }),
        ])
        setCourses(coursesRes.data)
        setConversations(convs)
        // Le tuteur exige un chapitre : pré-sélectionner le premier disponible
        // (sauf indication explicite par la navigation).
        if (!navState?.idChapitre) {
          const firstChapter = coursesRes.data[0]?.chapitres?.[0]
          if (firstChapter) setSelectedChapterId(firstChapter.idChapitre)
        }
      } finally {
        setIsLoadingHistory(false)
      }
    }
    loadInitial()
  }, [])

  const chapterOptions = courses.flatMap((course) =>
    (course.chapitres || []).map((ch) => ({
      idChapitre: ch.idChapitre,
      label: `${course.titre} — ${ch.titre}`,
    }))
  )

  const handleSelectConversation = async (idConversation: number) => {
    setRagError(null)
    try {
      const conv = await studentAIChatService.getConversation(idConversation)
      setActiveConversation(conv)
      setMessages(conv.messages || [])
      if (conv.idChapitre) {
        setSelectedChapterId(conv.idChapitre)
      }
    } catch (err) {
      setRagError(
        err instanceof Error
          ? err.message
          : 'Impossible de charger cette conversation.'
      )
    }
  }

  const handleNewConversation = () => {
    setActiveConversation(null)
    setMessages([])
    setRagError(null)
  }

  const handleCloseConversation = async () => {
    if (!activeConversation) return
    setRagError(null)
    try {
      const updated = await studentAIChatService.closeConversation(
        activeConversation.idConversation
      )
      setActiveConversation(updated)
      setConversations((prev) =>
        prev.map((c) => (c.idConversation === updated.idConversation ? updated : c))
      )
    } catch (err) {
      setRagError(
        err instanceof Error ? err.message : 'Impossible de clôturer la conversation.'
      )
    }
  }

  const handleSendMessage = async (textOverride?: string) => {
    const text = (textOverride ?? inputText).trim()
    if (!text || isSending) return

    // Le tuteur de cours est toujours rattaché à un chapitre (règle BD) :
    // sans conversation active, exiger une sélection avant le premier message.
    if (!activeConversation && !selectedChapterId) {
      setRagError(
        courses.length === 0
          ? 'Aucun cours n’est attribué à ton compte pour le moment. Demande à ton administrateur de t’affecter à un groupe (et à son cours), puis reviens ici.'
          : 'Sélectionne d’abord un chapitre ci-dessus pour démarrer le tuteur de cours.'
      )
      return
    }

    setRagError(null)
    setIsSending(true)
    if (!textOverride) setInputText('')

    // Affichage optimiste du message utilisateur pendant l'appel réel RAG
    const optimisticUserMsg: AIChatMessage = {
      idMessage: Date.now(),
      idConversation: activeConversation?.idConversation ?? 0,
      roleMessage: 'USER',
      contenuMessageIA: text,
      dateEnvoi: new Date().toISOString(),
    }
    setMessages((prev) => [...prev, optimisticUserMsg])

    try {
      if (!activeConversation) {
        const res = await studentAIChatService.startConversation({
          idChapitre: selectedChapterId ? Number(selectedChapterId) : null,
          message: text,
        })
        const createdConv = res.conversation
        setActiveConversation(createdConv)
        setConversations((prev) => [createdConv, ...prev])

        if (res.interaction) {
          const aiMsg: AIChatMessage = {
            ...res.interaction.aiMessage,
            sources: res.interaction.sources,
          }
          setMessages([res.interaction.userMessage, aiMsg])
        } else if (createdConv.messages) {
          setMessages(createdConv.messages)
        }
      } else {
        const storyId = activeConversation.idConversation
        const streamBubbleId = Date.now() + 1
        let streamText = ''
        const controller = new AbortController()
        abortRef.current = controller
        try {
          const res = await studentAIChatService.sendMessageStream(storyId, text, {
            signal: controller.signal,
            onToken: (tok) => {
              streamText += tok
              setMessages((prev) => {
                const exists = prev.some((m) => m.idMessage === streamBubbleId)
                const bubble: AIChatMessage = {
                  idMessage: streamBubbleId,
                  idConversation: storyId,
                  roleMessage: 'ASSISTANT',
                  contenuMessageIA: streamText,
                  dateEnvoi: new Date().toISOString(),
                }
                return exists
                  ? prev.map((m) => (m.idMessage === streamBubbleId ? bubble : m))
                  : [...prev, bubble]
              })
            },
          })
          const aiMsg: AIChatMessage = { ...res.aiMessage, sources: res.sources }
          setMessages((prev) => [
            ...prev.filter((m) => m.idMessage !== optimisticUserMsg.idMessage && m.idMessage !== streamBubbleId),
            res.userMessage,
            aiMsg,
          ])
        } catch (streamErr) {
          const received = (streamErr as { receivedToken?: boolean })?.receivedToken === true || streamText.length > 0
          const aborted = streamErr instanceof DOMException && streamErr.name === 'AbortError'
          if (!received && !aborted) {
            // Secours non-streaming si le flux n'a rien produit (endpoint historique inchangé)
            const res = await studentAIChatService.sendMessage(storyId, text)
            const aiMsg: AIChatMessage = { ...res.aiMessage, sources: res.sources }
            setMessages((prev) => [
              ...prev.filter((m) => m.idMessage !== optimisticUserMsg.idMessage),
              res.userMessage,
              aiMsg,
            ])
          } else if (aborted) {
            setRagError('Réponse interrompue : la génération a été arrêtée et n’a pas été enregistrée dans la conversation.')
          } else {
            throw streamErr
          }
        } finally {
          abortRef.current = null
        }
      }
    } catch (err) {
      // Retirer le message optimiste si le backend RAG n'a pas accepté/traité
      setMessages((prev) => prev.filter((m) => m.idMessage !== optimisticUserMsg.idMessage))
      if (!textOverride) setInputText(text)
      setRagError(
        err instanceof Error
          ? err.message
          : 'Erreur lors de la communication avec le tuteur RAG.'
      )
    } finally {
      setIsSending(false)
    }
  }

  const isClosed = Boolean(activeConversation?.dateFinConversationIA)

  return (
    <div className="space-y-6 animate-fadeIn">
      {/* Header */}
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#8B5CF6]/20 border border-[#A78BFA]/40 text-[#EDE9FE] text-xs font-bold mb-2">
            <Sparkles className="w-3.5 h-3.5 text-[#FBBF24]" />
            <span>Assistant Pédagogique RAG (Laravel + FastAPI + ChromaDB + Ollama)</span>
          </div>
          <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
            Assistant IA de cours
          </h1>
          <p className="text-xs sm:text-sm text-slate-400 mt-1">
            Pose tes questions sur tes cours, demande des indices et clarifie les notions complexes.
          </p>
        </div>

        <button
          type="button"
          onClick={handleNewConversation}
          className="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] hover:brightness-110 transition-all cursor-pointer shrink-0"
        >
          <Plus className="w-4 h-4" />
          <span>Nouvelle conversation</span>
        </button>
      </div>

      {ragError && (
        <Alert
          variant="error"
          title={
            ragError.startsWith('Sélectionne') || ragError.startsWith('Aucun cours')
              ? 'Action requise'
              : 'Service RAG IA indisponible'
          }
          className="bg-red-950/50 border-red-500/40 text-red-200"
        >
          <div className="text-xs space-y-1">
            <p>{ragError}</p>
            {!ragError.startsWith('Sélectionne') && !ragError.startsWith('Aucun cours') && (
              <p className="text-red-300/80">
                Endpoint conservé : <code>/api/etudiant/ai/course-chat</code> (aucune réponse fictive n’est générée).
              </p>
            )}
          </div>
        </Alert>
      )}

      {/* Interface Chat 2 colonnes */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {/* Colonne gauche : Historique & Sélecteur de chapitre */}
        <div className="lg:col-span-4 space-y-4">
          {/* Contexte pédagogique */}
          <div className="p-4 rounded-3xl ql-card space-y-3">
            <label
              htmlFor="rag-chapter-select"
              className="text-xs font-bold uppercase tracking-wider text-[#22D3EE] flex items-center gap-1.5"
            >
              <BookOpen className="w-3.5 h-3.5" />
              <span>Contexte du cours / chapitre</span>
            </label>
            <select
              id="rag-chapter-select"
              value={selectedChapterId}
              disabled={Boolean(activeConversation)}
              onChange={(e) =>
                setSelectedChapterId(e.target.value ? Number(e.target.value) : '')
              }
              className="w-full rounded-xl border border-white/15 bg-[#070C1F] text-slate-200 px-3 py-2.5 text-xs outline-none focus:border-[#22D3EE] disabled:opacity-60"
            >
              <option value="">Sélectionner un chapitre…</option>
              {chapterOptions.map((opt) => (
                <option key={opt.idChapitre} value={opt.idChapitre}>
                  {opt.label}
                </option>
              ))}
            </select>
            <p className="text-[11px] text-slate-400">
              Le tuteur RAG recherche les extraits pertinents dans tes supports officiels.
            </p>
          </div>

          {/* Historique des conversations */}
          <div className="p-4 rounded-3xl ql-card space-y-3">
            <div className="flex items-center justify-between">
              <h3 className="text-xs font-bold uppercase tracking-wider text-slate-300 flex items-center gap-1.5">
                <MessageSquare className="w-3.5 h-3.5 text-[#A78BFA]" />
                <span>Conversations ({conversations.length})</span>
              </h3>
            </div>

            {isLoadingHistory ? (
              <div className="py-6 flex justify-center">
                <Loader2 className="w-5 h-5 text-[#22D3EE] animate-spin" />
              </div>
            ) : conversations.length === 0 ? (
              <p className="text-xs text-slate-400 py-3">
                Aucune conversation enregistrée. Démarre un nouvel échange à droite.
              </p>
            ) : (
              <div className="space-y-2 max-h-72 overflow-y-auto pr-1">
                {conversations.map((conv) => {
                  const isActive =
                    activeConversation?.idConversation === conv.idConversation
                  return (
                    <button
                      key={conv.idConversation}
                      type="button"
                      onClick={() => handleSelectConversation(conv.idConversation)}
                      className={`w-full text-left p-3 rounded-2xl border transition-all cursor-pointer ${
                        isActive
                          ? 'bg-[#06B6D4]/15 border-[#22D3EE]/50 text-white'
                          : 'bg-white/5 border-white/10 text-slate-300 hover:border-white/25'
                      }`}
                    >
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-xs font-bold truncate">
                          {conv.chapitre?.titreChapitre || `Session #${conv.idConversation}`}
                        </span>
                        {conv.dateFinConversationIA && (
                          <Badge variant="default" size="sm">
                            Clôturée
                          </Badge>
                        )}
                      </div>
                      <span className="text-[10px] text-slate-400 block mt-1">
                        {new Date(conv.dateDebutConversationIA).toLocaleDateString('fr-FR', {
                          day: 'numeric',
                          month: 'short',
                          hour: '2-digit',
                          minute: '2-digit',
                        })}
                      </span>
                    </button>
                  )
                })}
              </div>
            )}
          </div>
        </div>

        {/* Colonne droite : Zone de chat */}
        <div className="lg:col-span-8 rounded-3xl ql-card-cyan flex flex-col min-h-[540px] max-h-[75vh] overflow-hidden">
          {/* Top bar du chat */}
          <div className="px-5 py-3.5 border-b border-white/10 bg-[#080E24]/80 flex items-center justify-between gap-3">
            <div className="flex items-center gap-2.5 min-w-0">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-tr from-[#6366F1] to-[#06B6D4] flex items-center justify-center text-white shrink-0">
                <Bot className="w-5 h-5" />
              </div>
              <div className="min-w-0">
                <h2 className="text-sm font-extrabold text-white truncate">
                  {activeConversation?.chapitre?.titreChapitre ||
                    navState?.chapterTitle ||
                    'Tuteur Pédagogique QuestLearn AI'}
                </h2>
                <span className="text-[11px] text-[#22D3EE]">
                  {activeConversation
                    ? `Conversation #${activeConversation.idConversation}`
                    : 'Prêt pour une nouvelle question'}
                </span>
              </div>
            </div>

            {activeConversation && !isClosed && (
              <button
                type="button"
                onClick={handleCloseConversation}
                className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-300 hover:text-rose-300 bg-white/5 hover:bg-rose-500/10 border border-white/10 cursor-pointer shrink-0"
              >
                <XCircle className="w-3.5 h-3.5" />
                <span>Clôturer</span>
              </button>
            )}
          </div>

          {/* Messages */}
          <div className="flex-1 overflow-y-auto p-5 space-y-4">
            {messages.length === 0 ? (
              <div className="h-full flex flex-col items-center justify-center text-center py-6 space-y-5">
                <div className="w-48">
                  <MoroccanGuideCharacter
                    character="female"
                    size="sm"
                    showNameplate={false}
                    speechBubble="Pose-moi une question sur ton cours ! Je m'appuie uniquement sur tes leçons officielles."
                  />
                </div>

                <div className="grid grid-cols-1 sm:grid-cols-3 gap-2.5 w-full max-w-2xl">
                  {QUICK_PROMPTS.map((q) => {
                    const Icon = q.icon
                    return (
                      <button
                        key={q.label}
                        type="button"
                        onClick={() => handleSendMessage(q.prompt)}
                        className="p-3 rounded-2xl bg-white/5 hover:bg-[#06B6D4]/15 border border-white/10 hover:border-[#22D3EE]/45 text-left transition-all cursor-pointer space-y-1.5"
                      >
                        <Icon className="w-4 h-4 text-[#22D3EE]" />
                        <p className="text-xs font-bold text-white">{q.label}</p>
                      </button>
                    )
                  })}
                </div>
              </div>
            ) : (
              <>
                {messages.map((msg) => {
                  const isUser = msg.roleMessage === 'USER' || msg.roleMessage === 'ETUDIANT'
                  return (
                    <div
                      key={msg.idMessage}
                      className={`flex ${isUser ? 'justify-end' : 'justify-start'}`}
                    >
                      <div
                        className={`max-w-[85%] rounded-2xl px-4 py-3 text-xs sm:text-sm leading-relaxed space-y-2 ${
                          isUser
                            ? 'bg-gradient-to-r from-[#6366F1] to-[#06B6D4] text-white font-medium'
                            : 'bg-[#080E24]/90 border border-white/15 text-slate-100'
                        }`}
                      >
                        <div className="whitespace-pre-line">{msg.contenuMessageIA}</div>

                        {msg.sources && msg.sources.length > 0 && (
                          <div className="pt-2 border-t border-white/10 space-y-1">
                            <span className="text-[10px] font-bold uppercase tracking-wider text-[#22D3EE] flex items-center gap-1">
                              <FileText className="w-3 h-3" /> Sources du cours
                            </span>
                            {msg.sources.map((src, idx) => (
                              <div
                                key={idx}
                                className="text-[11px] text-slate-300 bg-white/5 rounded-lg px-2.5 py-1.5"
                              >
                                {src.title || src.excerpt || JSON.stringify(src)}
                              </div>
                            ))}
                          </div>
                        )}
                      </div>
                    </div>
                  )
                })}

                {isSending && (
                  <div className="flex justify-start">
                    <div className="rounded-2xl px-4 py-3 bg-[#080E24]/90 border border-[#22D3EE]/30 text-xs text-[#22D3EE] flex items-center gap-2">
                      <Loader2 className="w-4 h-4 animate-spin" />
                      <span>Recherche RAG dans le cours et génération de l'explication...</span>
                    </div>
                  </div>
                )}
                <div ref={messagesEndRef} />
              </>
            )}
          </div>

          {/* Barre de saisie */}
          <form
            onSubmit={(e) => {
              e.preventDefault()
              handleSendMessage()
            }}
            className="p-4 border-t border-white/10 bg-[#080E24]/90 flex items-center gap-3"
          >
            <input
              type="text"
              value={inputText}
              disabled={isSending || isClosed}
              onChange={(e) => setInputText(e.target.value)}
              placeholder={
                isClosed
                  ? 'Cette conversation est clôturée. Démarre une nouvelle conversation.'
                  : 'Pose ta question sur une notion, un chapitre ou un indice...'
              }
              className="flex-1 rounded-xl bg-[#070C1F] border border-white/15 px-4 py-3 text-xs sm:text-sm text-white placeholder-slate-500 outline-none focus:border-[#22D3EE] disabled:opacity-50"
            />
            {isSending && (
              <button
                type="button"
                onClick={() => abortRef.current?.abort()}
                className="inline-flex items-center justify-center px-4 py-3 rounded-xl text-xs sm:text-sm font-bold text-rose-300 border border-rose-400/40 hover:bg-rose-400/10 transition-all cursor-pointer shrink-0"
              >
                Arrêter
              </button>
            )}
            <button
              type="submit"
              disabled={!inputText.trim() || isSending || isClosed}
              className="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl text-xs sm:text-sm font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] to-[#22D3EE] hover:brightness-110 transition-all disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer shrink-0"
            >
              {isSending ? (
                <Loader2 className="w-4 h-4 animate-spin" />
              ) : (
                <Send className="w-4 h-4" />
              )}
              <span className="hidden sm:inline">Envoyer</span>
            </button>
          </form>
        </div>
      </div>
    </div>
  )
}
