import React, { useEffect, useState } from 'react'
import { MessageSquare, Send, Star } from 'lucide-react'
import { apiClient } from '@/services/api'

interface StudentComment {
  idCommentaire: number
  contenu: string
  created_at: string | null
  auteur: { idUtilisateur: number; nom: string; prenom: string } | null
}

/**
 * Barre de commentaires des utilisateurs en fin de page étudiant.
 * Données réelles via l'API (/api/etudiant/commentaires) ; en cas d'échec,
 * message explicite (aucun commentaire fictif).
 */
export const StudentCommentsBar: React.FC = () => {
  const [comments, setComments] = useState<StudentComment[]>([])
  const [draft, setDraft] = useState('')
  const [loading, setLoading] = useState(true)
  const [sending, setSending] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [rating, setRating] = useState<number | null>(null)
  const [feedback, setFeedback] = useState('')
  const [feedbackSending, setFeedbackSending] = useState(false)
  const [feedbackMessage, setFeedbackMessage] = useState<string | null>(null)
  const [feedbackError, setFeedbackError] = useState<string | null>(null)

  useEffect(() => {
    let cancelled = false
    apiClient
      .get('/etudiant/commentaires')
      .then((res) => {
        if (cancelled) return
        setComments(Array.isArray(res.data?.data) ? res.data.data : [])
      })
      .catch((err) => {
        if (cancelled) return
        setError(err?.response?.data?.message || 'Impossible de charger les commentaires pour le moment.')
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })
    return () => { cancelled = true }
  }, [])

  const submit = async () => {
    const contenu = draft.trim()
    if (!contenu || sending) return
    setSending(true)
    setError(null)
    try {
      const res = await apiClient.post('/etudiant/commentaires', { contenu })
      const created = res.data?.data
      if (created) setComments((prev) => [created, ...prev])
      setDraft('')
    } catch (err: any) {
      setError(err?.response?.data?.message || 'Impossible de publier le commentaire.')
    } finally {
      setSending(false)
    }
  }

  const submitFeedback = async () => {
    if (rating === null || feedbackSending) return
    setFeedbackSending(true)
    setFeedbackError(null)
    setFeedbackMessage(null)
    try {
      const response = await apiClient.post('/etudiant/feedback', {
        note: rating,
        commentaire: feedback.trim() || undefined,
      })
      setFeedbackMessage(response.data?.message || 'Merci pour votre avis.')
      setFeedback('')
      setRating(null)
    } catch (err) {
      const apiError = err as { response?: { data?: { message?: string } } }
      setFeedbackError(apiError.response?.data?.message || 'Impossible d’envoyer votre avis.')
    } finally {
      setFeedbackSending(false)
    }
  }

  const initials = (comment: StudentComment) =>
    comment.auteur
      ? `${comment.auteur.prenom?.charAt(0) ?? ''}${comment.auteur.nom?.charAt(0) ?? ''}`.toUpperCase() || '?'
      : '?'

  return (
    <section className="ql-card rounded-3xl p-5 sm:p-6 space-y-4" aria-label="Avis et commentaires des utilisateurs">
      <div className="rounded-2xl border border-[#22D3EE]/20 bg-[#22D3EE]/5 p-4 space-y-3">
        <div>
          <h3 className="text-sm font-black text-white">Votre avis compte</h3>
          <p className="mt-1 text-xs text-slate-400">Votre note et votre commentaire sont privés et visibles uniquement par l’équipe.</p>
        </div>
        <div role="group" aria-label="Notez votre expérience" className="flex items-center gap-1">
          {[1, 2, 3, 4, 5].map((value) => (
            <button
              key={value}
              type="button"
              onClick={() => setRating(value)}
              aria-label={`${value} sur 5 étoiles`}
              aria-pressed={rating === value}
              className="rounded-lg p-1.5 text-amber-300 hover:bg-amber-300/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-amber-300"
            >
              <Star className={`h-5 w-5 ${rating !== null && value <= rating ? 'fill-amber-300' : ''}`} />
            </button>
          ))}
          <span className="ml-2 text-xs text-slate-400">{rating === null ? 'Choisissez une note' : `${rating}/5`}</span>
        </div>
        <label className="sr-only" htmlFor="student-feedback-input">Commentaire privé facultatif</label>
        <textarea
          id="student-feedback-input"
          value={feedback}
          onChange={(event) => setFeedback(event.target.value)}
          rows={2}
          maxLength={1000}
          placeholder="Un commentaire privé (facultatif)…"
          className="w-full rounded-xl bg-white/5 border border-white/10 p-3 text-sm text-slate-200 placeholder:text-slate-500 focus:border-[#22D3EE]/60 focus:outline-none resize-y"
        />
        {feedbackError && <p role="alert" className="text-xs font-semibold text-red-300">{feedbackError}</p>}
        {feedbackMessage && <p role="status" className="text-xs font-semibold text-emerald-300">{feedbackMessage}</p>}
        <button
          type="button"
          onClick={() => void submitFeedback()}
          disabled={rating === null || feedbackSending}
          className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] hover:brightness-110 transition-all disabled:opacity-50 cursor-pointer"
        >
          <Star className="w-3.5 h-3.5" />
          <span>{feedbackSending ? 'Envoi…' : 'Envoyer mon avis privé'}</span>
        </button>
      </div>

      <h3 className="flex items-center gap-2 text-sm font-black text-white">
        <MessageSquare className="w-4 h-4 text-[#22D3EE]" />
        Commentaires des utilisateurs
      </h3>

      {error && (
        <p role="alert" className="rounded-xl bg-red-500/10 border border-red-400/30 px-3 py-2 text-xs font-semibold text-red-300">
          {error}
        </p>
      )}

      {loading ? (
        <p className="text-xs text-slate-400">Chargement des commentaires…</p>
      ) : comments.length === 0 ? (
        <p className="text-xs text-slate-400">Aucun commentaire pour le moment — sois le premier à partager ton avis !</p>
      ) : (
        <ul className="space-y-3 max-h-64 overflow-y-auto pr-1">
          {comments.map((comment) => (
            <li key={comment.idCommentaire} className="flex gap-3 rounded-2xl bg-white/5 border border-white/10 px-3.5 py-3">
              <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gradient-to-tr from-[#6366F1] to-[#06B6D4] text-[11px] font-black text-white">
                {initials(comment)}
              </span>
              <div className="min-w-0">
                <p className="text-xs font-bold text-white">
                  {comment.auteur ? `${comment.auteur.prenom} ${comment.auteur.nom}` : 'Utilisateur'}
                  {comment.created_at && (
                    <span className="ml-2 font-medium text-slate-400">
                      {new Date(comment.created_at).toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' })}
                    </span>
                  )}
                </p>
                <p className="text-xs text-slate-300 whitespace-pre-line break-words">{comment.contenu}</p>
              </div>
            </li>
          ))}
        </ul>
      )}

      <div className="flex flex-wrap items-end gap-2">
        <label className="sr-only" htmlFor="student-comment-input">Ton commentaire</label>
        <textarea
          id="student-comment-input"
          value={draft}
          onChange={(e) => setDraft(e.target.value)}
          rows={2}
          maxLength={500}
          placeholder="Partage ton avis sur la plateforme…"
          className="flex-1 min-w-[220px] rounded-2xl bg-white/5 border border-white/10 p-3 text-sm text-slate-200 placeholder:text-slate-500 focus:border-[#22D3EE]/60 focus:outline-none resize-none"
        />
        <button
          type="button"
          onClick={() => void submit()}
          disabled={!draft.trim() || sending}
          className="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl text-xs font-extrabold text-[#060918] bg-gradient-to-r from-[#22D3EE] to-[#06B6D4] hover:brightness-110 transition-all disabled:opacity-50 cursor-pointer"
        >
          <Send className="w-3.5 h-3.5" />
          <span>{sending ? 'Envoi…' : 'Publier'}</span>
        </button>
      </div>
      <p className="text-[10px] text-slate-500">{draft.length}/500 caractères</p>
    </section>
  )
}
