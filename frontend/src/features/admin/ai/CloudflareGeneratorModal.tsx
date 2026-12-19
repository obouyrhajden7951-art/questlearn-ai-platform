import React, { useEffect, useState } from 'react'
import { Sparkles, RefreshCw, CheckCircle2, AlertTriangle, Loader2 } from 'lucide-react'
import { Modal } from '@/components/ui/Modal'
import { Button } from '@/components/ui/Button'
import { Badge } from '@/components/ui/Badge'
import {
  pedagogicalAiApi,
  type AiCapabilitiesResponse,
  type GenerateActivityPayload,
} from './pedagogicalAiApi'

interface Props {
  isOpen: boolean
  onClose: () => void
  initialChapterId?: number
  chapters?: Array<{ idChapitre: number; titreChapitre: string }>
  onGenerated?: () => void
}

const ACTIVITY_TYPES: Array<{ value: GenerateActivityPayload['typeActivite']; label: string }> = [
  { value: 'QCM', label: 'QCM (Escape Game)' },
  { value: 'VRAI_FAUX', label: 'Vrai / Faux' },
  { value: 'OUVERT', label: 'Questions ouvertes structurées' },
  { value: 'ASSOCIATION', label: 'Jeu d’association' },
  { value: 'VIDEO_INTERACTIVE', label: 'Vidéo interactive horodatée' },
  { value: 'DEBUG', label: 'Défi de programmation / Debug' },
  { value: 'EVALUATION_CHAPITRE', label: 'Évaluation complète du chapitre' },
]

export const CloudflareGeneratorModal: React.FC<Props> = ({
  isOpen,
  onClose,
  initialChapterId,
  chapters = [],
  onGenerated,
}) => {
  const [capabilities, setCapabilities] = useState<AiCapabilitiesResponse | null>(null)
  const [chapterId, setChapterId] = useState<number>(initialChapterId ?? chapters[0]?.idChapitre ?? 0)
  const [typeActivite, setTypeActivite] = useState<GenerateActivityPayload['typeActivite']>('QCM')
  const [difficulte, setDifficulte] = useState<GenerateActivityPayload['niveauDifficulte']>('INTERMEDIAIRE')
  const [nombreQuestions, setNombreQuestions] = useState(4)
  const [dureeEstimeeMinutes, setDureeEstimeeMinutes] = useState(10)
  const [langue, setLangue] = useState('fr')
  const [urlVideo, setUrlVideo] = useState('')
  const [modele, setModele] = useState('')

  const [loading, setLoading] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [previewResult, setPreviewResult] = useState<any | null>(null)

  useEffect(() => {
    if (initialChapterId) {
      setChapterId(initialChapterId)
    } else if (chapters[0]?.idChapitre && !chapterId) {
      setChapterId(chapters[0].idChapitre)
    }
  }, [initialChapterId, chapters, chapterId])

  useEffect(() => {
    if (!isOpen) return
    pedagogicalAiApi
      .getCapabilities()
      .then((cap) => {
        setCapabilities(cap)
        if (!modele && cap.activeModel) {
          setModele(cap.activeModel)
        }
      })
      .catch(() => setCapabilities(null))
  }, [isOpen])

  const handleGenerate = async () => {
    if (!chapterId || loading) return
    setLoading(true)
    setError(null)
    setPreviewResult(null)
    try {
      const res = await pedagogicalAiApi.generateActivity({
        idChapitre: chapterId,
        typeActivite,
        niveauDifficulte: difficulte,
        nombreQuestions,
        dureeEstimeeMinutes,
        langue,
        urlVideo: typeActivite === 'VIDEO_INTERACTIVE' && urlVideo ? urlVideo : undefined,
        modele: modele || undefined,
        autoPublier: false, // Validation admin obligatoire avant publication
      })
      setPreviewResult(res)
      onGenerated?.()
    } catch (err: any) {
      setError(err?.response?.data?.message || err?.message || 'Erreur lors de la génération IA Cloudflare.')
    } finally {
      setLoading(false)
    }
  }

  return (
    <Modal isOpen={isOpen} onClose={onClose} title="Générateur Pédagogique Cloudflare + RAG" size="xl">
      <div className="space-y-5">
        {capabilities && (
          <div className="p-3 rounded-xl bg-slate-900/60 border border-slate-700/60 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-300">
            <div>
              Cloudflare Workers AI :{' '}
              <Badge variant={capabilities.configured ? 'success' : 'warning'} size="sm">
                {capabilities.configured ? 'Configuré' : 'Clés manquantes (.env)'}
              </Badge>
            </div>
            <div>
              Quota jour : {capabilities.quota.requestsUsedToday} / {capabilities.quota.requestsLimit} req
            </div>
          </div>
        )}

        <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
          {chapters.length > 0 && (
            <div>
              <label className="block text-xs font-bold text-slate-300 mb-1">Chapitre cible</label>
              <select
                value={chapterId}
                onChange={(e) => setChapterId(Number(e.target.value))}
                className="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
              >
                {chapters.map((ch) => (
                  <option key={ch.idChapitre} value={ch.idChapitre}>
                    {ch.titreChapitre}
                  </option>
                ))}
              </select>
            </div>
          )}

          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1">Type d&apos;activité</label>
            <select
              value={typeActivite}
              onChange={(e) => setTypeActivite(e.target.value as any)}
              className="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
            >
              {ACTIVITY_TYPES.map((t) => (
                <option key={t.value} value={t.value}>
                  {t.label}
                </option>
              ))}
            </select>
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1">Difficulté</label>
            <select
              value={difficulte}
              onChange={(e) => setDifficulte(e.target.value as any)}
              className="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
            >
              <option value="DEBUTANT">Débutant</option>
              <option value="INTERMEDIAIRE">Intermédiaire</option>
              <option value="AVANCE">Avancé</option>
              <option value="EXPERT">Expert</option>
            </select>
          </div>

          <div>
            <label className="block text-xs font-bold text-slate-300 mb-1">Modèle Cloudflare</label>
            <select
              value={modele}
              onChange={(e) => setModele(e.target.value)}
              className="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
            >
              {(capabilities?.models ?? []).map((m) => (
                <option key={m.name} value={m.name}>
                  {m.name} {m.jsonMode ? '(JSON Mode)' : ''}
                </option>
              ))}
            </select>
          </div>

          <div className="grid grid-cols-3 gap-2">
            <div>
              <label className="block text-xs font-bold text-slate-300 mb-1">Questions</label>
              <input
                type="number"
                min={1}
                max={10}
                value={nombreQuestions}
                onChange={(e) => setNombreQuestions(Number(e.target.value))}
                className="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
              />
            </div>
            <div>
              <label className="block text-xs font-bold text-slate-300 mb-1">Durée (min)</label>
              <input
                type="number"
                min={3}
                max={90}
                value={dureeEstimeeMinutes}
                onChange={(e) => setDureeEstimeeMinutes(Number(e.target.value))}
                className="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
              />
            </div>
            <div>
              <label className="block text-xs font-bold text-slate-300 mb-1">Langue</label>
              <select
                value={langue}
                onChange={(e) => setLangue(e.target.value)}
                className="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
              >
                <option value="fr">Français</option>
                <option value="en">Anglais</option>
              </select>
            </div>
          </div>

          {typeActivite === 'VIDEO_INTERACTIVE' && (
            <div>
              <label className="block text-xs font-bold text-slate-300 mb-1">URL vidéo source</label>
              <input
                type="url"
                value={urlVideo}
                onChange={(e) => setUrlVideo(e.target.value)}
                placeholder="https://..."
                className="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white"
              />
            </div>
          )}
        </div>

        {error && (
          <div className="p-3 rounded-xl bg-rose-950/50 border border-rose-500/40 text-xs text-rose-200 flex items-center gap-2">
            <AlertTriangle className="w-4 h-4 shrink-0" />
            <span>{error}</span>
          </div>
        )}

        {previewResult && (
          <div className="p-4 rounded-2xl bg-emerald-950/30 border border-emerald-500/40 space-y-2 text-xs text-slate-200">
            <div className="flex items-center justify-between">
              <span className="font-bold text-emerald-300 flex items-center gap-1.5">
                <CheckCircle2 className="w-4 h-4" /> Brouillon généré ({previewResult.sourcesRag ?? 0} sources RAG utilisées)
              </span>
              <Badge variant="warning" size="sm">
                En attente de validation admin
              </Badge>
            </div>
            {previewResult.defi && (
              <div className="space-y-1">
                <div className="font-bold text-white">{previewResult.defi.titreDefi}</div>
                <p className="text-slate-300">{previewResult.defi.consigne}</p>
                <p className="text-slate-400">
                  {previewResult.defi.questions?.length ?? 0} question(s) • Version v{previewResult.defi.versionDefi ?? 1}
                </p>
              </div>
            )}
          </div>
        )}

        <div className="flex items-center justify-end gap-3 pt-2">
          <Button variant="secondary" size="sm" onClick={onClose}>
            Fermer
          </Button>
          {previewResult?.defi?.idDefi && (
            <Button
              variant="secondary"
              size="sm"
              leftIcon={<RefreshCw className="w-4 h-4" />}
              disabled={loading}
              onClick={() => void handleGenerate()}
            >
              Régénérer
            </Button>
          )}
          <Button
            variant="primary"
            size="sm"
            leftIcon={loading ? <Loader2 className="w-4 h-4 animate-spin" /> : <Sparkles className="w-4 h-4" />}
            disabled={loading || !chapterId}
            onClick={() => void handleGenerate()}
          >
            {loading ? 'Génération via RAG + Cloudflare...' : 'Générer le brouillon'}
          </Button>
        </div>
      </div>
    </Modal>
  )
}
