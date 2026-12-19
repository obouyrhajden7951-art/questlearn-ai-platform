import { useEffect, useState } from 'react'
import { Sparkles, CheckCircle2, XCircle, RefreshCw, Search, Loader2 } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import { pedagogicalAiApi } from '../ai/pedagogicalAiApi'
import { CloudflareGeneratorModal } from '../ai/CloudflareGeneratorModal'
import { apiClient } from '@/services/api'

export const AdminChallengesView = () => {
  const [defis, setDefis] = useState<any[]>([])
  const [chapters, setChapters] = useState<Array<{ idChapitre: number; titreChapitre: string }>>([])
  const [loading, setLoading] = useState(true)
  const [typeFilter, setTypeFilter] = useState('')
  const [statusFilter, setStatusFilter] = useState('')
  const [search, setSearch] = useState('')
  const [actionBusyId, setActionBusyId] = useState<number | null>(null)
  const [feedback, setFeedback] = useState<string | null>(null)
  const [isGeneratorOpen, setIsGeneratorOpen] = useState(false)

  const loadDefis = async () => {
    setLoading(true)
    try {
      const data = await pedagogicalAiApi.listDefis({
        typeDefi: typeFilter || undefined,
        statutValidation: statusFilter || undefined,
        recherche: search.trim() || undefined,
        per_page: 40,
      })
      setDefis(Array.isArray(data?.data) ? data.data : Array.isArray(data) ? data : [])
    } catch {
      setDefis([])
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    void loadDefis()
  }, [typeFilter, statusFilter])

  useEffect(() => {
    apiClient
      .get('/admin/cours', { params: { per_page: 50 } })
      .then((res) => {
        const list = res.data?.data?.data ?? res.data?.data ?? []
        const flat: Array<{ idChapitre: number; titreChapitre: string }> = []
        for (const c of list) {
          for (const ch of c.chapitres ?? []) {
            flat.push({ idChapitre: ch.idChapitre, titreChapitre: `${c.titreCours} — ${ch.titreChapitre}` })
          }
        }
        setChapters(flat)
      })
      .catch(() => setChapters([]))
  }, [])

  const handleValidate = async (id: number) => {
    setActionBusyId(id)
    try {
      await pedagogicalAiApi.validateDefi(id)
      setFeedback(`Défi #${id} validé et publié pour les étudiants.`)
      await loadDefis()
    } finally {
      setActionBusyId(null)
    }
  }

  const handleRefuse = async (id: number) => {
    setActionBusyId(id)
    try {
      await pedagogicalAiApi.refuseDefi(id, 'Refusé depuis la console d’administration.')
      setFeedback(`Défi #${id} refusé.`)
      await loadDefis()
    } finally {
      setActionBusyId(null)
    }
  }

  const handleRegenerate = async (id: number) => {
    setActionBusyId(id)
    setFeedback(null)
    try {
      await pedagogicalAiApi.regenerateDefi(id)
      setFeedback(`Nouvelle version du défi #${id} générée en brouillon (A_VALIDER).`)
      await loadDefis()
    } catch (err: any) {
      setFeedback(err?.response?.data?.message || 'Impossible de régénérer ce défi.')
    } finally {
      setActionBusyId(null)
    }
  }

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">
            Banque de Défis Escape Game &amp; Génération IA
          </h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Validation administrative obligatoire, régénération versionnée (Cloudflare + RAG) et suivi des types.
          </p>
        </div>

        <Button
          variant="primary"
          size="sm"
          leftIcon={<Sparkles className="w-4 h-4" />}
          onClick={() => setIsGeneratorOpen(true)}
        >
          Générer via Cloudflare + RAG
        </Button>
      </div>

      {/* Filtres */}
      <div className="flex flex-wrap items-center gap-3 p-4 rounded-2xl bg-slate-900/40 border border-slate-800">
        <div className="relative flex-1 min-w-[200px]">
          <Search className="w-4 h-4 text-slate-400 absolute left-3 top-2.5" />
          <input
            type="text"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onKeyDown={(e) => e.key === 'Enter' && void loadDefis()}
            placeholder="Rechercher un défi..."
            className="w-full pl-9 pr-3 py-2 rounded-xl bg-slate-900 border border-slate-700 text-xs text-white"
          />
        </div>
        <select
          value={typeFilter}
          onChange={(e) => setTypeFilter(e.target.value)}
          className="rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
        >
          <option value="">Tous les types</option>
          <option value="QCM">QCM</option>
          <option value="VRAI_FAUX">Vrai / Faux</option>
          <option value="OUVERT">Question ouverte</option>
          <option value="ASSOCIATION">Association</option>
          <option value="VIDEO_INTERACTIVE">Vidéo interactive</option>
          <option value="DEBUG">Programmation / Debug</option>
        </select>
        <select
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
        >
          <option value="">Tous les statuts</option>
          <option value="A_VALIDER">À valider (brouillon IA)</option>
          <option value="VALIDE">Validé</option>
          <option value="REFUSE">Refusé</option>
        </select>
        <Button variant="secondary" size="sm" onClick={() => void loadDefis()}>
          Rechercher
        </Button>
      </div>

      {feedback && (
        <div className="p-3 rounded-xl bg-cyan-950/50 border border-cyan-500/40 text-xs text-cyan-200">
          {feedback}
        </div>
      )}

      {loading ? (
        <div className="p-10 text-center text-xs text-slate-400 flex items-center justify-center gap-2">
          <Loader2 className="w-4 h-4 animate-spin" /> Chargement des défis...
        </div>
      ) : defis.length === 0 ? (
        <div className="p-10 text-center rounded-2xl border border-slate-800 text-sm text-slate-400">
          Aucun défi trouvé pour ces critères.
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {defis.map((d) => (
            <div
              key={d.idDefi}
              className="p-5 rounded-2xl border border-slate-800 bg-slate-900/50 space-y-3"
            >
              <div className="flex flex-wrap items-center justify-between gap-2">
                <div className="flex items-center gap-2">
                  <Badge variant="cyan" size="sm">
                    {d.typeDefi}
                  </Badge>
                  <Badge
                    variant={
                      d.statutValidation === 'VALIDE'
                        ? 'success'
                        : d.statutValidation === 'REFUSE'
                          ? 'danger'
                          : 'warning'
                    }
                    size="sm"
                  >
                    {d.statutValidation}
                  </Badge>
                  {d.versionDefi > 1 && (
                    <span className="text-[11px] text-slate-400">v{d.versionDefi}</span>
                  )}
                </div>
                <span className="text-xs text-slate-400">Seuil {d.scoreMinimum}/10</span>
              </div>

              <h3 className="text-sm font-bold text-white">{d.titreDefi}</h3>
              <p className="text-xs text-slate-400 line-clamp-2">{d.consigne}</p>

              <div className="flex flex-wrap items-center gap-2 pt-2">
                {d.statutValidation !== 'VALIDE' && (
                  <button
                    type="button"
                    disabled={actionBusyId === d.idDefi}
                    onClick={() => void handleValidate(d.idDefi)}
                    className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-emerald-500/20 text-emerald-300 border border-emerald-500/40 text-xs font-bold cursor-pointer"
                  >
                    <CheckCircle2 className="w-3.5 h-3.5" /> Valider
                  </button>
                )}
                {d.statutValidation !== 'REFUSE' && (
                  <button
                    type="button"
                    disabled={actionBusyId === d.idDefi}
                    onClick={() => void handleRefuse(d.idDefi)}
                    className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-500/20 text-rose-300 border border-rose-500/40 text-xs font-bold cursor-pointer"
                  >
                    <XCircle className="w-3.5 h-3.5" /> Refuser
                  </button>
                )}
                <button
                  type="button"
                  disabled={actionBusyId === d.idDefi}
                  onClick={() => void handleRegenerate(d.idDefi)}
                  className="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white/5 text-slate-200 border border-white/10 text-xs font-bold cursor-pointer"
                >
                  <RefreshCw className="w-3.5 h-3.5" /> Régénérer (IA)
                </button>
              </div>
            </div>
          ))}
        </div>
      )}

      <CloudflareGeneratorModal
        isOpen={isGeneratorOpen}
        onClose={() => setIsGeneratorOpen(false)}
        chapters={chapters}
        onGenerated={() => void loadDefis()}
      />
    </div>
  )
}
