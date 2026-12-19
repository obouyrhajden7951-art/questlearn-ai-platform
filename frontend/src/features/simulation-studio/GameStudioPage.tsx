import { useCallback, useEffect, useMemo, useState } from 'react'
import { AiGamePanel } from './AiGamePanel'
import { CategorySortEditor } from './CategorySortEditor'
import { CyberTypingEditor } from './CyberTypingEditor'
import { apiErrorMessage, simulationApi, type ChapterOption, type GameListItem, type GameTemplateInfo } from './simulationApi'
import { bodyText, errorText, fieldClass, mutedText, panel, primaryBtn, sectionTitle, titleText, warnText } from './studioTheme'

const STATUS_LABEL: Record<string, string> = { PUBLISHED: 'Publié', APPROVED: 'Prêt à publier', NEEDS_REVIEW: 'À relire', FAILED: 'Échec', GENERATING: 'En cours' }

/**
 * Types de jeux affichés dès l'ouverture de la page (même si le serveur ne répond pas encore).
 * La liste du serveur (GameTemplateRegistry) les remplace dès qu'elle est chargée.
 */
const DEFAULT_TEMPLATES: GameTemplateInfo[] = [
  { id: 'match_concepts', label: 'Jeu d’association', description: 'L’étudiant glisse chaque mot-clé dans la boîte du concept auquel il se rapporte.', manual: true },
  { id: 'cyber_typing', label: 'CyberTyping Hero', description: 'Jeu de frappe : taper les mots du cours pour détruire les ennemis avant qu’ils touchent le bas.', manual: true },
  { id: 'formula_lab', label: 'Simulation (maths, physique)', description: 'L’étudiant règle un paramètre et observe le résultat d’une formule du cours.', manual: false },
  { id: 'binary_lab', label: 'Laboratoire binaire', description: 'L’étudiant active des bits pour atteindre un nombre décimal.', manual: false },
]
const TEMPLATE_ICON: Record<string, string> = { match_concepts: '🧩', cyber_typing: '⌨️', formula_lab: '🧪', binary_lab: '🔢' }

/**
 * Game Studio : l'admin choisit le cours, le chapitre et la salle, puis un type de jeu.
 * Pour ajouter un type de jeu : l'inscrire côté serveur (GameTemplateRegistry) et dans DEFAULT_TEMPLATES ci-dessus.
 * S'il se saisit à la main (manual = true), ajouter son éditeur dans EDITORS ; sinon le panneau IA générique est utilisé.
 */
const EDITORS = { match_concepts: CategorySortEditor, cyber_typing: CyberTypingEditor } as const

export function GameStudioPage() {
  const [chapters, setChapters] = useState<ChapterOption[]>([])
  const [templates, setTemplates] = useState<GameTemplateInfo[]>(DEFAULT_TEMPLATES)
  const [courseId, setCourseId] = useState('')
  const [chapterId, setChapterId] = useState('')
  const [salleId, setSalleId] = useState('')
  const [templateId, setTemplateId] = useState('')
  const [games, setGames] = useState<GameListItem[]>([])
  const [editing, setEditing] = useState<number | null | 'new'>(null)
  const [error, setError] = useState('')

  useEffect(() => {
    const load = async () => {
      // Deux appels indépendants : si l'un échoue, l'autre reste utilisable.
      const [c, t] = await Promise.allSettled([simulationApi.chapters(), simulationApi.templates()])
      if (c.status === 'fulfilled') setChapters(c.value)
      if (t.status === 'fulfilled' && t.value.length > 0) setTemplates(t.value)
      if (c.status === 'rejected') setError(`Chargement impossible : ${apiErrorMessage(c.reason, 'serveur injoignable')}`)
    }
    void load()
  }, [])

  const courses = useMemo(() => [...new Map(chapters.map((c) => [c.idCours, c.cours?.titreCours ?? `Cours ${c.idCours}`])).entries()], [chapters])
  const chapter = chapters.find((c) => String(c.idChapitre) === chapterId)
  const template = templates.find((t) => t.id === templateId)
  /** Les types de jeux ne sont cliquables qu'une fois le cours, le chapitre ET la salle choisis. */
  const ready = Boolean(chapter && salleId)
  const context = ready && chapter && template ? { idChapitre: chapter.idChapitre, idSalle: Number(salleId), template: template.id } : null
  const Editor = template?.manual ? EDITORS[template.id as keyof typeof EDITORS] : undefined

  const refresh = useCallback(async () => {
    if (!chapterId) return setGames([])
    try {
      setGames(await simulationApi.list(Number(chapterId), salleId ? Number(salleId) : null))
    } catch {
      setGames([])
    }
  }, [chapterId, salleId])
  useEffect(() => { void refresh() }, [refresh])

  const chooseChapter = (id: string) => {
    setChapterId(id)
    setEditing(null)
    // Un chapitre n'a qu'une salle : elle est choisie automatiquement.
    const salle = String(chapters.find((c) => String(c.idChapitre) === id)?.salles[0]?.idSalle ?? '')
    setSalleId(salle)
    if (!id || !salle) setTemplateId('')
  }
  const chooseSalle = (id: string) => {
    setSalleId(id)
    setEditing(null)
    if (!id) setTemplateId('')
  }
  const publishGame = async (id: number) => {
    try {
      await simulationApi.publish(id)
      await refresh()
    } catch (e) {
      setError(apiErrorMessage(e, 'Publication impossible.'))
    }
  }

  return (
    <div className="space-y-6 p-4 sm:p-6">
      <div>
        <h1 className={`text-2xl font-black ${titleText}`}>Game Studio</h1>
        <p className={`text-sm ${mutedText}`}>Crée les jeux de tes salles. Le jeu publié devient le défi 3 de la salle, après le QCM et la vidéo interactive.</p>
      </div>
      {error && <p role="alert" className={`rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm dark:border-rose-400/30 dark:bg-rose-500/10 ${errorText}`}>{error}</p>}

      <section className={`${panel} space-y-3 p-5`}>
        <h2 className={sectionTitle}>1. Cours, chapitre et salle</h2>
        <div className="flex flex-wrap gap-3">
          <select aria-label="Cours" className={`${fieldClass} p-2.5`} value={courseId} onChange={(e) => { setCourseId(e.target.value); chooseChapter('') }}>
            <option value="">Cours…</option>
            {courses.map(([id, titre]) => <option key={id} value={id}>{titre}</option>)}
          </select>
          <select aria-label="Chapitre" className={`${fieldClass} p-2.5`} value={chapterId} disabled={!courseId} onChange={(e) => chooseChapter(e.target.value)}>
            <option value="">Chapitre…</option>
            {chapters.filter((c) => String(c.idCours) === courseId).map((c) => <option key={c.idChapitre} value={c.idChapitre}>{c.titreChapitre}</option>)}
          </select>
          <select aria-label="Salle" className={`${fieldClass} p-2.5`} value={salleId} disabled={!chapter || chapter.salles.length === 0} onChange={(e) => chooseSalle(e.target.value)}>
            <option value="">Salle…</option>
            {chapter?.salles.map((s) => <option key={s.idSalle} value={s.idSalle}>{s.nomSalle}</option>)}
          </select>
        </div>
        {chapter && chapter.salles.length === 0 && <p className={`text-sm ${warnText}`}>⚠ Ce chapitre n’a pas de salle : crée-en une dans le menu « Salles » pour que les étudiants voient le jeu.</p>}
      </section>

      <section className={`${panel} space-y-3 p-5`}>
        <h2 className={sectionTitle}>2. Type de jeu</h2>
        {!ready && <p className={`text-sm ${mutedText}`}>🔒 Choisis d’abord le cours, le chapitre et la salle pour activer les types de jeu.</p>}
        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {templates.map((t) => {
            const selected = ready && templateId === t.id
            return (
              <button key={t.id} type="button" disabled={!ready} aria-pressed={selected} onClick={() => { setTemplateId(t.id); setEditing(null) }}
                className={`rounded-2xl border p-4 text-left transition ${
                  selected
                    ? 'border-amber-500 bg-amber-50 ring-2 ring-amber-400/60 dark:border-[#FBBF24] dark:bg-[#FBBF24]/10'
                    : 'border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5'
                } ${ready ? 'cursor-pointer hover:border-cyan-500 hover:shadow-md' : 'cursor-not-allowed opacity-50'}`}>
                <span className="text-2xl" aria-hidden="true">{TEMPLATE_ICON[t.id] ?? '🎮'}</span>
                <strong className={`mt-1 block ${titleText}`}>{t.label}</strong>
                <span className={`block text-xs ${mutedText}`}>{t.description}</span>
                <span className="mt-2 block text-[10px] font-bold uppercase text-cyan-700 dark:text-[#22D3EE]">{t.manual ? 'Saisie manuelle + IA' : 'Généré par l’IA'}</span>
              </button>
            )
          })}
        </div>
      </section>

      {context && (
        <section className="space-y-3">
          <h2 className={sectionTitle}>3. {template?.label}</h2>
          {Editor ? (
            editing === null ? (
              <button type="button" onClick={() => setEditing('new')} className={`cursor-pointer rounded-xl px-4 py-2 text-xs font-extrabold ${primaryBtn}`}>+ Créer un jeu</button>
            ) : (
              <Editor context={context} editingId={editing === 'new' ? null : editing} onSaved={() => { setEditing(null); void refresh() }} onCancel={() => setEditing(null)} />
            )
          ) : (
            <AiGamePanel context={context} onChange={() => void refresh()} />
          )}
        </section>
      )}

      {games.length > 0 && (
        <section className="space-y-2">
          <h2 className={sectionTitle}>Jeux de cette salle</h2>
          {games.map((g) => {
            const manual = templates.find((t) => t.id === g.template_id)?.manual
            return (
              <div key={g.id} className={`flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200 bg-white p-3 text-sm dark:border-white/10 dark:bg-white/5 ${bodyText}`}>
                <strong className={`flex-1 ${titleText}`}>{g.titre}</strong>
                <span className={`text-xs ${mutedText}`}>{templates.find((t) => t.id === g.template_id)?.label ?? g.template_id}</span>
                <span className="text-xs font-bold text-amber-700 dark:text-[#FBBF24]">{STATUS_LABEL[g.status] ?? g.status}</span>
                {manual && <button type="button" onClick={() => { setTemplateId(g.template_id); setEditing(g.id) }} className="cursor-pointer text-xs underline">Modifier</button>}
                {g.status === 'APPROVED' && <button type="button" onClick={() => publishGame(g.id)} className="cursor-pointer text-xs text-cyan-700 underline dark:text-[#22D3EE]">Publier</button>}
              </div>
            )
          })}
        </section>
      )}
    </div>
  )
}
