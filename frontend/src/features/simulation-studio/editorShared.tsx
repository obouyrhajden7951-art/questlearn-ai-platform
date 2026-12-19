import { useEffect, useState } from 'react'
import { apiErrorMessage, simulationApi, type GameConfig, type GameContext, type GamePayload } from './simulationApi'
import { bodyText, fieldClass, mutedText, primaryBtn, secondaryBtn, warnText } from './studioTheme'

export const inputClass = `w-full p-2 ${fieldClass}`
export const btnClass = 'px-4 py-2 rounded-xl text-xs font-extrabold disabled:opacity-40 cursor-pointer '

export interface EditorProps {
  context: GameContext
  /** Identifiant du jeu à modifier ; absent pour un nouveau jeu. */
  editingId: number | null
  onSaved: () => void
  onCancel: () => void
}

/** Chargement d'un jeu existant et enregistrement (brouillon ou publication) communs à tous les éditeurs. */
export function useGameEditor(props: EditorProps, apply: (cfg: GameConfig) => void) {
  const { context, editingId, onSaved } = props
  const [titre, setTitre] = useState('')
  const [description, setDescription] = useState('')
  const [status, setStatus] = useState<string | null>(null)
  const [busy, setBusy] = useState(false)
  const [message, setMessage] = useState('')

  useEffect(() => {
    if (!editingId) return
    simulationApi.show(editingId).then((g) => {
      setTitre(g.titre)
      setDescription(g.description ?? '')
      setStatus(g.status)
      apply(g.configuration)
    }).catch(() => setMessage('Chargement du jeu impossible.'))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [editingId])

  const suggest = async (fill: (cfg: GameConfig) => void) => {
    setBusy(true)
    setMessage('')
    try {
      const d = await simulationApi.suggest(context)
      fill(d.config)
      if (!titre.trim()) setTitre(d.titre)
      if (!description.trim()) setDescription(d.description)
      setMessage(d.errors.length ? `L’IA a proposé un contenu incomplet : ${d.errors.join(' ')}` : 'Suggestion de l’IA ajoutée : relis et corrige avant d’enregistrer.')
    } catch (e) {
      setMessage(apiErrorMessage(e, 'Suggestion impossible.'))
    } finally {
      setBusy(false)
    }
  }

  const save = async (configuration: GamePayload['configuration'], publish: boolean) => {
    setBusy(true)
    setMessage('')
    const payload = { titre: titre.trim(), description: description.trim(), configuration }
    try {
      if (editingId) {
        await simulationApi.update(editingId, payload)
        if (publish && status === 'APPROVED') await simulationApi.publish(editingId)
      } else {
        await simulationApi.create(context, { ...payload, publish })
      }
      onSaved()
    } catch (e) {
      setMessage(apiErrorMessage(e, 'Enregistrement impossible.'))
    } finally {
      setBusy(false)
    }
  }

  return { titre, setTitre, description, setDescription, status, busy, message, suggest, save }
}

export function TitleFields({ titre, setTitre, description, setDescription }: { titre: string; setTitre: (v: string) => void; description: string; setDescription: (v: string) => void }) {
  return (
    <div className="grid gap-3 sm:grid-cols-2">
      <input className={inputClass} placeholder="Titre du jeu" value={titre} maxLength={200} onChange={(e) => setTitre(e.target.value)} />
      <input className={inputClass} placeholder="Consigne (facultatif)" value={description} maxLength={500} onChange={(e) => setDescription(e.target.value)} />
    </div>
  )
}

export function SaveBar({ problem, message, busy, status, onSave, onCancel }: { problem: string; message: string; busy: boolean; status: string | null; onSave: (publish: boolean) => void; onCancel: () => void }) {
  return (
    <>
      {(problem || message) && <p className={`text-sm ${problem ? warnText : bodyText}`}>{problem || message}</p>}
      <div className="flex flex-wrap gap-2">
        <button type="button" disabled={busy || Boolean(problem)} onClick={() => onSave(false)} className={btnClass + secondaryBtn}>Enregistrer en brouillon</button>
        <button type="button" disabled={busy || Boolean(problem)} onClick={() => onSave(true)} className={btnClass + primaryBtn}>
          {status === 'PUBLISHED' ? 'Enregistrer (déjà publié)' : 'Publier : défi 3 de la salle'}
        </button>
        <button type="button" onClick={onCancel} className={`text-xs underline cursor-pointer ${mutedText}`}>Annuler</button>
      </div>
    </>
  )
}
