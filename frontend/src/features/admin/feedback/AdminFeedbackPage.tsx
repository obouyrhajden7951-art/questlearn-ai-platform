import { useEffect, useState } from 'react'
import { MessageSquare, Star } from 'lucide-react'
import { apiClient } from '@/services/api'

interface UserFeedback {
  idAvis: number
  note: number
  commentaire: string | null
  createdAt: string | null
  auteur: string
}

export const AdminFeedbackPage = () => {
  const [feedback, setFeedback] = useState<UserFeedback[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)

  useEffect(() => {
    let cancelled = false
    apiClient.get('/admin/feedback')
      .then((response) => {
        if (!cancelled) setFeedback(Array.isArray(response.data?.data) ? response.data.data : [])
      })
      .catch((requestError: unknown) => {
        if (cancelled) return
        const apiError = requestError as { response?: { data?: { message?: string } } }
        setError(apiError.response?.data?.message || 'Impossible de charger les avis.')
      })
      .finally(() => {
        if (!cancelled) setLoading(false)
      })

    return () => { cancelled = true }
  }, [])

  return (
    <section className="space-y-6">
      <header>
        <p className="text-xs font-bold uppercase tracking-widest text-indigo-500">Retour des utilisateurs</p>
        <h1 className="mt-1 text-2xl font-black">Avis privés des étudiants</h1>
        <p className="mt-2 text-sm text-gray-500 dark:text-gray-400">
          Les avis sont visibles uniquement par l’équipe d’administration.
        </p>
      </header>

      {error && <p role="alert" className="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-700">{error}</p>}
      {loading ? (
        <p className="text-sm text-gray-500">Chargement des avis…</p>
      ) : feedback.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-gray-300 p-8 text-center text-sm text-gray-500">
          Aucun avis reçu pour le moment.
        </div>
      ) : (
        <ul className="space-y-3">
          {feedback.map((item) => (
            <li key={item.idAvis} className="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2 font-semibold">
                  <MessageSquare className="h-4 w-4 text-indigo-500" />
                  <span>{item.auteur}</span>
                </div>
                {item.createdAt && (
                  <time className="text-xs text-gray-500" dateTime={item.createdAt}>
                    {new Date(item.createdAt).toLocaleString('fr-FR')}
                  </time>
                )}
              </div>
              <div className="mt-3 flex items-center gap-1 text-amber-500" aria-label={`Note ${item.note} sur 5`}>
                {Array.from({ length: 5 }, (_, index) => (
                  <Star key={index} className={`h-4 w-4 ${index < item.note ? 'fill-amber-400' : ''}`} />
                ))}
                <span className="ml-1 text-xs font-semibold">{item.note}/5</span>
              </div>
              {item.commentaire && <p className="mt-3 whitespace-pre-wrap break-words text-sm text-gray-700 dark:text-gray-300">{item.commentaire}</p>}
            </li>
          ))}
        </ul>
      )}
    </section>
  )
}
