import React, { useEffect, useRef, useState } from 'react'
import { Bot, Loader2, RotateCcw, Send, Sparkles } from 'lucide-react'
import { Alert } from '@/components/ui/Alert'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card'
import { Select } from '@/components/ui/Select'
import { Textarea } from '@/components/ui/Textarea'
import { courseApi } from '../../courses/services/courseApi'
import type { CourseExtended } from '../../courses/types/courses.types'
import { agentApi } from '../services/agentApi'
import type { AgentHistoryMessage, AgentToolTrace } from '../types/agent.types'

/**
 * Page administrateur de l'Agent IA QuestLearn.
 *
 * - Cours sélectionné via le service cours existant (aucun nouvel endpoint).
 * - Historique conservé uniquement dans l'état React de la session :
 *   aucun stockage local, aucune persistance en base.
 * - Aucune réponse n'est simulée : tout passe par POST /admin/ai/agent/run.
 */

interface ChatEntry {
  id: number
  role: 'user' | 'assistant'
  content: string
  at: string
  toolCalls?: AgentToolTrace[]
  status?: string
  model?: string | null
  totalTokens?: number
  runId?: string
}

const SUGGESTIONS = [
  'Présente la structure de ce cours et ses notions principales.',
  'Que disent les ressources indexées sur les notions importantes de ce cours ?',
  'Liste les défis existants de ce cours et leur statut de validation.',
]

const STATUS_LABELS: Record<string, string> = {
  completed: 'Terminé',
  limit_reached: 'Limite atteinte',
  repetitive_loop: 'Boucle détectée',
  error: 'Erreur',
}

function courseStatusVariant(statut?: string): 'success' | 'warning' | 'default' {
  if (statut === 'PUBLIE') return 'success'
  if (statut === 'BROUILLON') return 'warning'
  return 'default'
}

function formatTime(date: Date): string {
  return date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' })
}

export const AgentIAPage: React.FC = () => {
  const [courses, setCourses] = useState<CourseExtended[]>([])
  const [isLoadingCourses, setIsLoadingCourses] = useState(true)
  const [coursesError, setCoursesError] = useState<string | null>(null)
  const [selectedCoursId, setSelectedCoursId] = useState<number | ''>('')
  const [messages, setMessages] = useState<ChatEntry[]>([])
  const [inputText, setInputText] = useState('')
  const [isSending, setIsSending] = useState(false)
  const [pageError, setPageError] = useState<string | null>(null)
  const messagesEndRef = useRef<HTMLDivElement>(null)

  const selectedCourse = courses.find((c) => c.idCours === selectedCoursId)
  const isUnpublished = selectedCourse !== undefined && selectedCourse.statutCours !== 'PUBLIE'

  useEffect(() => {
    messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' })
  }, [messages, isSending])

  const loadCourses = async () => {
    setIsLoadingCourses(true)
    setCoursesError(null)
    try {
      const list = await courseApi.listCourses()
      setCourses(list)
    } catch {
      setCoursesError('Impossible de récupérer la liste des cours. Vérifiez que le backend est démarré.')
    } finally {
      setIsLoadingCourses(false)
    }
  }

  useEffect(() => {
    void loadCourses()
  }, [])

  const handleCourseChange = (value: string | number) => {
    const id = value === '' ? '' : Number(value)
    setSelectedCoursId(id)
    // Nouveau contexte pédagogique : on repart d'une conversation vierge.
    setMessages([])
    setPageError(null)
  }

  const handleNewConversation = () => {
    setMessages([])
    setPageError(null)
  }

  const handleSend = async (textOverride?: string) => {
    const text = (textOverride ?? inputText).trim()
    if (!text || isSending || selectedCoursId === '') return

    const history: AgentHistoryMessage[] = messages
      .slice(-20)
      .map((m) => ({ role: m.role, content: m.content }))

    setPageError(null)
    setIsSending(true)
    if (!textOverride) setInputText('')

    const optimisticId = Date.now()
    setMessages((prev) => [
      ...prev,
      { id: optimisticId, role: 'user', content: text, at: formatTime(new Date()) },
    ])

    try {
      const result = await agentApi.runAgent({
        message: text,
        cours_id: selectedCoursId,
        history,
      })

      const fallback =
        result.status === 'limit_reached'
          ? 'Limite d\'appels atteinte pendant l\'analyse. Affinez votre demande.'
          : result.status === 'repetitive_loop'
            ? 'Boucle d\'appels répétitifs détectée et arrêtée.'
            : 'Aucune réponse textuelle retournée par l\'agent.'

      setMessages((prev) => [
        ...prev,
        {
          id: Date.now() + 1,
          role: 'assistant',
          content: result.answer?.trim() ? result.answer : fallback,
          at: formatTime(new Date()),
          toolCalls: result.tool_calls,
          status: result.status,
          model: result.model,
          totalTokens: result.usage.total_tokens,
          runId: result.run_id,
        },
      ])
    } catch (err) {
      setMessages((prev) => prev.filter((m) => m.id !== optimisticId))
      if (!textOverride) setInputText(text)
      setPageError(err instanceof Error ? err.message : 'Erreur lors de la communication avec l\'agent IA.')
    } finally {
      setIsSending(false)
    }
  }

  return (
    <div className="space-y-6 animate-fadeIn">
      <div className="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
          <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#6366F1]/15 border border-[#6366F1]/30 text-[#6366F1] dark:text-[#A5B4FC] text-xs font-bold mb-2">
            <Sparkles className="w-3.5 h-3.5 text-[#06B6D4]" />
            Administrateur uniquement
          </div>
          <h1 className="text-2xl font-extrabold tracking-tight text-[#0F172A] dark:text-white">Agent IA</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Interrogez un cours : l'agent peut consulter sa structure, ses défis existants
            et rechercher dans ses ressources pédagogiques indexées.
          </p>
        </div>
        <Button
          variant="outline"
          size="sm"
          leftIcon={<RotateCcw className="w-4 h-4" />}
          onClick={handleNewConversation}
          disabled={messages.length === 0 || isSending}
        >
          Nouvelle conversation
        </Button>
      </div>

      <Card glow="primary">
        <CardHeader>
          <CardTitle>Cours ciblé</CardTitle>
          <CardDescription>
            L'agent ne peut consulter que le cours sélectionné ici.
          </CardDescription>
        </CardHeader>
        {isLoadingCourses ? (
          <p className="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
            <Loader2 className="w-4 h-4 animate-spin" /> Chargement des cours…
          </p>
        ) : coursesError ? (
          <Alert variant="error" title="Cours indisponibles">
            {coursesError}{' '}
            <button type="button" className="underline font-semibold" onClick={() => void loadCourses()}>
              Réessayer
            </button>
          </Alert>
        ) : (
          <div className="flex flex-col sm:flex-row sm:items-end gap-3">
            <div className="flex-1">
              <Select
                label="Sélectionner un cours"
                required
                options={[
                  { value: '', label: 'Sélectionner un cours…', disabled: true },
                  ...courses.map((c) => ({ value: c.idCours, label: c.titreCours })),
                ]}
                value={selectedCoursId}
                onChange={(e) => handleCourseChange(e.target.value)}
                disabled={isSending}
              />
            </div>
            {selectedCourse && (
              <Badge variant={courseStatusVariant(selectedCourse.statutCours)}>
                {selectedCourse.statutCours ?? 'Statut inconnu'}
              </Badge>
            )}
          </div>
        )}
        {isUnpublished && (
          <Alert variant="warning" title="Cours non publié" className="mt-4">
            La recherche documentaire peut être indisponible pour ce cours (seuls les cours
            publiés sont indexés). L'analyse de structure et la liste des défis restent possibles.
          </Alert>
        )}
      </Card>

      <Card glow="accent">
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <Bot className="w-5 h-5 text-[#6366F1]" />
            Conversation avec l'agent
          </CardTitle>
          <CardDescription>
            Historique conservé uniquement dans cette page, pendant la session.
          </CardDescription>
        </CardHeader>

        <div className="space-y-3 min-h-[280px] max-h-[520px] overflow-y-auto pr-1">
          {messages.length === 0 ? (
            <div className="space-y-3 py-6 text-center">
              <p className="text-sm text-gray-500 dark:text-gray-400">
                Sélectionnez un cours puis posez votre question à l'agent.
              </p>
              <div className="flex flex-wrap justify-center gap-2">
                {SUGGESTIONS.map((suggestion) => (
                  <button
                    key={suggestion}
                    type="button"
                    disabled={selectedCoursId === '' || isSending}
                    onClick={() => setInputText(suggestion)}
                    className="rounded-full border border-[#6C63FF]/30 bg-[#6C63FF]/10 px-3 py-1.5 text-xs font-medium text-[#6366F1] dark:text-[#A5B4FC] transition hover:bg-[#6C63FF]/20 disabled:opacity-40 disabled:cursor-not-allowed"
                  >
                    {suggestion}
                  </button>
                ))}
              </div>
            </div>
          ) : (
            messages.map((message) => (
              <div key={message.id} className={message.role === 'user' ? 'text-right' : 'text-left'}>
                <div
                  className={
                    message.role === 'user'
                      ? 'inline-block max-w-[85%] whitespace-pre-wrap rounded-2xl rounded-br-sm bg-[#6C63FF] px-4 py-2.5 text-left text-sm text-white'
                      : 'inline-block max-w-[85%] whitespace-pre-wrap rounded-2xl rounded-bl-sm bg-gray-100 dark:bg-[#151A2E] border border-[#E2E6F0] dark:border-[#252D4A] px-4 py-2.5 text-left text-sm text-[#20243A] dark:text-[#F1F3F9]'
                  }
                >
                  {message.content}
                </div>
                {message.role === 'assistant' && (
                  <div className="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] text-gray-400 dark:text-gray-500">
                    {message.status && (
                      <Badge
                        size="sm"
                        variant={
                          message.status === 'completed'
                            ? 'success'
                            : message.status === 'error'
                              ? 'danger'
                              : 'warning'
                        }
                      >
                        {STATUS_LABELS[message.status] ?? message.status}
                      </Badge>
                    )}
                    {message.model && <span>Modèle : {message.model}</span>}
                    {message.totalTokens !== undefined && <span>{message.totalTokens} tokens</span>}
                    {message.runId && <span>Run : {message.runId}</span>}
                    <span>{message.at}</span>
                  </div>
                )}
                {message.role === 'assistant' && message.toolCalls && message.toolCalls.length > 0 && (
                  <ul className="mt-1.5 space-y-1 text-[11px] text-gray-500 dark:text-gray-400">
                    {message.toolCalls.map((call, index) => (
                      <li key={`${call.name}-${index}`} className="flex flex-wrap items-center gap-1.5">
                        <span className="font-mono font-semibold text-[#6366F1] dark:text-[#A5B4FC]">{call.name}</span>
                        <span>· {call.status}</span>
                        {call.category && <span>· {call.category}</span>}
                        <span>· {call.duration_ms} ms</span>
                      </li>
                    ))}
                  </ul>
                )}
                {message.role === 'user' && (
                  <p className="mt-1 text-[11px] text-gray-400 dark:text-gray-500">{message.at}</p>
                )}
              </div>
            ))
          )}

          {isSending && (
            <div className="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
              <Loader2 className="w-4 h-4 animate-spin" />
              <span>
                L'Agent analyse votre demande. Le premier traitement peut prendre une à trois
                minutes selon le chargement du modèle IA.
              </span>
            </div>
          )}
          <div ref={messagesEndRef} />
        </div>

        {pageError && (
          <Alert variant="error" title="L'agent n'a pas pu répondre" className="mt-4">
            {pageError}
          </Alert>
        )}

        <form
          className="mt-4 space-y-2"
          onSubmit={(e) => {
            e.preventDefault()
            void handleSend()
          }}
        >
          <Textarea
            label="Votre instruction à l'agent"
            required
            rows={3}
            maxLength={4000}
            value={inputText}
            onChange={(e) => setInputText(e.target.value)}
            onKeyDown={(e) => {
              if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault()
                void handleSend()
              }
            }}
            placeholder={
              selectedCoursId === ''
                ? 'Sélectionnez d\'abord un cours ci-dessus…'
                : 'Ex. : Présente-moi les notions principales de ce cours…'
            }
            disabled={isSending}
            helperText={`${inputText.length}/4000 caractères — Ctrl+Entrée pour envoyer`}
          />
          <div className="flex justify-end">
            <Button
              type="submit"
              variant="primary"
              isLoading={isSending}
              disabled={selectedCoursId === '' || !inputText.trim() || isSending}
              rightIcon={<Send className="w-4 h-4" />}
            >
              Envoyer à l'agent
            </Button>
          </div>
        </form>
      </Card>
    </div>
  )
}

export default AgentIAPage
