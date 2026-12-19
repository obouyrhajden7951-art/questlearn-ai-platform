import React, { useEffect, useRef, useState } from 'react'
import { Document, Page, pdfjs } from 'react-pdf'
import pdfWorkerSrc from 'pdfjs-dist/build/pdf.worker.min.mjs?url'
import 'react-pdf/dist/Page/AnnotationLayer.css'
import 'react-pdf/dist/Page/TextLayer.css'
import {
  AlertCircle,
  ChevronLeft,
  ChevronRight,
  Download,
  FileText,
  Loader2,
  Maximize2,
  Minimize2,
  RefreshCw,
  Search,
  X,
  ZoomIn,
  ZoomOut,
} from 'lucide-react'
import { apiClient, isMockEnabled } from '@/services/api'
import { studentLearningService } from '../services/StudentLearningService'
import type { StudentResource } from '../types/learning.types'

pdfjs.GlobalWorkerOptions.workerSrc = pdfWorkerSrc

interface PdfResourceViewerProps {
  ressource: StudentResource
  onClose?: () => void
  onProgressChange?: (percentage: number) => void
}

/**
 * Lecteur PDF professionnel basé sur React-PDF / PDF.js :
 * - Pagination & navigation directe entre pages
 * - Zoom & adaptation responsive à la largeur du conteneur
 * - Plein écran
 * - Recherche textuelle dans tout le document
 * - Téléchargement conditionnel selon les permissions (estTelechargeable)
 * - Mémorisation de la dernière page consultée & barre de progression côté serveur
 */
export const PdfResourceViewer: React.FC<PdfResourceViewerProps> = ({
  ressource,
  onClose,
  onProgressChange,
}) => {
  const containerRef = useRef<HTMLDivElement>(null)
  const stageRef = useRef<HTMLDivElement>(null)
  const pdfDocRef = useRef<any>(null)

  const [pdfData, setPdfData] = useState<Blob | null>(null)
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState<string | null>(null)
  const [numPages, setNumPages] = useState(1)
  const [pageNumber, setPageNumber] = useState(1)
  const [pageInput, setPageInput] = useState('1')
  const [scale, setScale] = useState(1.0)
  const [containerWidth, setContainerWidth] = useState<number>(760)
  const [isFullscreen, setIsFullscreen] = useState(false)
  const [retry, setRetry] = useState(0)

  const [searchQuery, setSearchQuery] = useState('')
  const [searchMatches, setSearchMatches] = useState<number[]>([])
  const [searchIndex, setSearchIndex] = useState(0)
  const [searching, setSearching] = useState(false)

  // Mesure responsive de la zone d'affichage
  useEffect(() => {
    const el = stageRef.current
    if (!el || typeof ResizeObserver === 'undefined') return
    const obs = new ResizeObserver((entries) => {
      const w = entries[0]?.contentRect.width
      if (w && w > 120) {
        setContainerWidth(Math.floor(w - 32))
      }
    })
    obs.observe(el)
    return () => obs.disconnect()
  }, [])

  // Chargement du Blob PDF authentifié + restauration de la dernière page consultée
  useEffect(() => {
    let cancelled = false
    setLoading(true)
    setError(null)
    setPdfData(null)

    const loadAll = async () => {
      try {
        const [blob, savedProg] = await Promise.all([
          studentLearningService.fetchRessourceBlob(ressource.idRessource, true),
          isMockEnabled()
            ? Promise.resolve(null)
            : apiClient
                .get<{ progressionPdf?: { dernierePage?: number } }>(
                  `/etudiant/ressources/${ressource.idRessource}/progression-pdf`
                )
                .then((r) => r.data?.progressionPdf ?? null)
                .catch(() => null),
        ])
        if (cancelled) return
        setPdfData(blob)
        const restored = Math.max(1, Number(savedProg?.dernierePage ?? 1))
        setPageNumber(restored)
        setPageInput(String(restored))
        setLoading(false)
      } catch {
        if (cancelled) return
        setError('Impossible de charger ce document PDF. Vérifiez vos droits d’accès et réessayez.')
        setLoading(false)
      }
    }

    void loadAll()
    return () => {
      cancelled = true
    }
  }, [ressource.idRessource, retry])

  // Sauvegarde automatique de la progression PDF côté serveur
  useEffect(() => {
    if (!pdfData || numPages < 1 || isMockEnabled()) return
    const pct = Math.round((pageNumber / numPages) * 100)
    onProgressChange?.(pct)
    const timer = setTimeout(() => {
      void apiClient
        .put(`/etudiant/ressources/${ressource.idRessource}/progression-pdf`, {
          dernierePage: pageNumber,
          totalPages: numPages,
        })
        .catch(() => {
          /* sauvegarde best-effort */
        })
    }, 350)
    return () => clearTimeout(timer)
  }, [pageNumber, numPages, pdfData, ressource.idRessource, onProgressChange])

  useEffect(() => {
    const onChange = () => setIsFullscreen(Boolean(document.fullscreenElement))
    document.addEventListener('fullscreenchange', onChange)
    return () => document.removeEventListener('fullscreenchange', onChange)
  }, [])

  const goToPage = (target: number) => {
    const clamped = Math.min(Math.max(1, target), Math.max(1, numPages))
    setPageNumber(clamped)
    setPageInput(String(clamped))
  }

  const toggleFullscreen = async () => {
    try {
      if (document.fullscreenElement) {
        await document.exitFullscreen()
      } else {
        await containerRef.current?.requestFullscreen()
      }
    } catch {
      /* ignoré si bloqué par navigateur */
    }
  }

  const handleSearch = async (e: React.FormEvent) => {
    e.preventDefault()
    const term = searchQuery.trim().toLowerCase()
    if (!term || !pdfDocRef.current) {
      setSearchMatches([])
      return
    }
    setSearching(true)
    try {
      const hits: number[] = []
      for (let p = 1; p <= numPages; p += 1) {
        const page = await pdfDocRef.current.getPage(p)
        const textContent = await page.getTextContent()
        const fullText = textContent.items.map((it: any) => it.str || '').join(' ').toLowerCase()
        if (fullText.includes(term)) {
          hits.push(p)
        }
      }
      setSearchMatches(hits)
      setSearchIndex(0)
      if (hits.length > 0) {
        goToPage(hits[0])
      }
    } finally {
      setSearching(false)
    }
  }

  const nextMatch = () => {
    if (searchMatches.length === 0) return
    const next = (searchIndex + 1) % searchMatches.length
    setSearchIndex(next)
    goToPage(searchMatches[next])
  }

  const progressPercent = numPages > 0 ? Math.min(100, Math.round((pageNumber / numPages) * 100)) : 0
  const iconButtonClass =
    'p-2 rounded-xl bg-white/10 text-slate-200 hover:bg-white/20 hover:text-white transition-colors cursor-pointer shrink-0 disabled:opacity-40'

  return (
    <div
      ref={containerRef}
      className={`flex flex-col rounded-3xl overflow-hidden border border-white/10 bg-[#0B1228] shadow-xl ${
        isFullscreen ? 'h-full' : ''
      }`}
    >
      {/* Barre d'outils principale */}
      <div className="flex flex-wrap items-center gap-2 sm:gap-3 px-4 py-3 bg-white/5 border-b border-white/10">
        <span className="flex items-center justify-center h-9 w-9 rounded-xl bg-red-500/15 text-red-400 shrink-0">
          <FileText className="w-5 h-5" />
        </span>
        <div className="min-w-0 flex-1">
          <p className="text-sm font-bold text-white truncate" title={ressource.titre}>
            {ressource.titre}
          </p>
          <p className="text-[11px] text-slate-400 truncate">
            Page {pageNumber} / {numPages} • Progression {progressPercent}%
          </p>
        </div>

        {/* Navigation pages */}
        <div className="flex items-center gap-1">
          <button
            type="button"
            onClick={() => goToPage(pageNumber - 1)}
            disabled={pageNumber <= 1}
            className={iconButtonClass}
            title="Page précédente"
          >
            <ChevronLeft className="w-4 h-4" />
          </button>
          <form
            onSubmit={(e) => {
              e.preventDefault()
              const parsed = parseInt(pageInput, 10)
              if (!Number.isNaN(parsed)) goToPage(parsed)
            }}
            className="flex items-center gap-1"
          >
            <input
              type="text"
              inputMode="numeric"
              aria-label="Numéro de page"
              value={pageInput}
              onChange={(e) => setPageInput(e.target.value)}
              onBlur={() => {
                const parsed = parseInt(pageInput, 10)
                if (!Number.isNaN(parsed)) goToPage(parsed)
                else setPageInput(String(pageNumber))
              }}
              className="w-11 text-center text-xs font-bold bg-[#070C1F] border border-white/15 rounded-lg py-1.5 text-white"
            />
            <span className="text-xs text-slate-400">/ {numPages}</span>
          </form>
          <button
            type="button"
            onClick={() => goToPage(pageNumber + 1)}
            disabled={pageNumber >= numPages}
            className={iconButtonClass}
            title="Page suivante"
          >
            <ChevronRight className="w-4 h-4" />
          </button>
        </div>

        {/* Zoom */}
        <div className="flex items-center gap-1">
          <button
            type="button"
            onClick={() => setScale((s) => Math.max(0.6, Number((s - 0.15).toFixed(2))))}
            className={iconButtonClass}
            title="Zoom arrière"
          >
            <ZoomOut className="w-4 h-4" />
          </button>
          <span className="text-xs font-bold text-slate-300 w-11 text-center">
            {Math.round(scale * 100)}%
          </span>
          <button
            type="button"
            onClick={() => setScale((s) => Math.min(2.2, Number((s + 0.15).toFixed(2))))}
            className={iconButtonClass}
            title="Zoom avant"
          >
            <ZoomIn className="w-4 h-4" />
          </button>
        </div>

        <button
          type="button"
          onClick={() => void toggleFullscreen()}
          className={iconButtonClass}
          title={isFullscreen ? 'Quitter le plein écran' : 'Plein écran'}
        >
          {isFullscreen ? <Minimize2 className="w-4 h-4" /> : <Maximize2 className="w-4 h-4" />}
        </button>

        {ressource.telechargeable && (
          <button
            type="button"
            onClick={() => void studentLearningService.downloadRessource(ressource)}
            className={iconButtonClass}
            title="Télécharger le PDF"
          >
            <Download className="w-4 h-4" />
          </button>
        )}

        {onClose && (
          <button type="button" onClick={onClose} className={iconButtonClass} title="Fermer le lecteur">
            <X className="w-4 h-4" />
          </button>
        )}
      </div>

      {/* Barre de recherche & progression */}
      <div className="flex flex-wrap items-center justify-between gap-2 px-4 py-2 bg-white/[0.03] border-b border-white/10">
        <form onSubmit={(e) => void handleSearch(e)} className="flex items-center gap-2 flex-1 min-w-[200px] max-w-md">
          <div className="relative flex-1">
            <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2" />
            <input
              type="text"
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              placeholder="Rechercher dans le PDF..."
              className="w-full pl-8 pr-3 py-1.5 rounded-xl bg-[#070C1F] border border-white/10 text-xs text-white placeholder:text-slate-500 outline-none focus:border-[#22D3EE]"
            />
          </div>
          <button
            type="submit"
            disabled={searching || !pdfData}
            className="px-3 py-1.5 rounded-xl text-[11px] font-bold bg-[#22D3EE]/20 text-[#22D3EE] border border-[#22D3EE]/40 cursor-pointer disabled:opacity-40"
          >
            {searching ? '...' : 'Chercher'}
          </button>
          {searchMatches.length > 0 && (
            <button
              type="button"
              onClick={nextMatch}
              className="px-2.5 py-1.5 rounded-xl text-[11px] font-bold bg-white/10 text-slate-200 cursor-pointer"
            >
              {searchIndex + 1}/{searchMatches.length} (p.{searchMatches[searchIndex]})
            </button>
          )}
        </form>

        <div className="flex items-center gap-2 w-40">
          <div className="h-1.5 flex-1 rounded-full bg-white/10 overflow-hidden">
            <div
              className="h-full bg-gradient-to-r from-[#22D3EE] to-[#10B981] transition-all"
              style={{ width: `${progressPercent}%` }}
            />
          </div>
          <span className="text-[11px] font-bold text-[#22D3EE]">{progressPercent}%</span>
        </div>
      </div>

      {/* Zone de lecture PDF.js */}
      <div
        ref={stageRef}
        className={`overflow-auto flex justify-center p-4 bg-[#070C1F] ${
          isFullscreen ? 'flex-1 min-h-0' : 'h-[65vh] sm:h-[74vh]'
        }`}
      >
        {loading ? (
          <div className="flex flex-col items-center justify-center gap-3 text-slate-400">
            <Loader2 className="w-8 h-8 animate-spin text-[#22D3EE]" />
            <p className="text-xs font-semibold">Chargement du document PDF…</p>
          </div>
        ) : error ? (
          <div className="flex flex-col items-center justify-center gap-3 px-6 text-center">
            <AlertCircle className="w-10 h-10 text-red-400" />
            <p className="text-sm font-bold text-white">Document indisponible</p>
            <p className="text-xs text-slate-400 max-w-md">{error}</p>
            <button
              type="button"
              onClick={() => setRetry((v) => v + 1)}
              className="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-extrabold text-[#060918] bg-[#22D3EE] cursor-pointer"
            >
              <RefreshCw className="w-3.5 h-3.5" />
              <span>Réessayer</span>
            </button>
          </div>
        ) : pdfData ? (
          <Document
            file={pdfData}
            onLoadSuccess={(pdf) => {
              pdfDocRef.current = pdf
              setNumPages(pdf.numPages)
              setPageNumber((prev) => Math.min(prev, pdf.numPages))
            }}
            onLoadError={() => setError('Le rendu PDF.js a échoué pour ce document.')}
            loading={
              <div className="flex items-center gap-2 text-xs text-slate-400 py-12">
                <Loader2 className="w-5 h-5 animate-spin text-[#22D3EE]" />
                <span>Rendu de la page…</span>
              </div>
            }
          >
            <Page
              pageNumber={pageNumber}
              width={Math.min(Math.max(260, containerWidth), 960) * scale}
              renderTextLayer
              renderAnnotationLayer
              className="shadow-2xl rounded-lg overflow-hidden"
            />
          </Document>
        ) : null}
      </div>
    </div>
  )
}
