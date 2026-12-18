import { useMemo, useState } from 'react'
import { CategorySort } from './CategorySort'
import { btnClass, inputClass, SaveBar, TitleFields, useGameEditor, type EditorProps } from './editorShared'
import { accentTitle, gameStage, panel, secondaryBtn, sectionTitle, titleText } from './studioTheme'

type Card = { text: string; category: number }
const MAX_BOXES = 4
const MAX_CARDS = 16

/** Éditeur du jeu d'association : l'admin saisit les concepts (boîtes) puis les mots-clés (cartes) de chaque concept. */
export function CategorySortEditor(props: EditorProps) {
  const [categories, setCategories] = useState<string[]>(['', ''])
  const [cards, setCards] = useState<Card[]>([{ text: '', category: 0 }, { text: '', category: 0 }, { text: '', category: 1 }, { text: '', category: 1 }])
  const ed = useGameEditor(props, (cfg) => {
    setCategories(cfg.categories ?? ['', ''])
    setCards((cfg.cards ?? []).map((c) => ({ text: c.text, category: c.category ?? 0 })))
  })

  const names = categories.map((c) => c.trim())
  const filled = cards.filter((c) => c.text.trim())
  const lower = (list: string[]) => list.map((x) => x.toLowerCase())
  const perBox = names.map((_, i) => filled.filter((c) => c.category === i).length)
  const problem = !ed.titre.trim() ? 'Donne un titre au jeu.'
    : names.some((n) => !n) ? 'Chaque boîte doit avoir un nom de concept.'
    : new Set(lower(names)).size !== names.length ? 'Les concepts doivent avoir des noms différents.'
    : filled.length < 4 ? 'Il faut au moins 4 mots-clés.'
    : new Set(lower(filled.map((c) => c.text.trim()))).size !== filled.length ? 'Chaque mot-clé doit être unique.'
    : perBox.some((n) => n < 2) ? 'Chaque concept doit avoir au moins 2 mots-clés.' : ''

  const configuration = { categories: names, cards: filled.map((c) => ({ text: c.text.trim(), category: c.category })) }
  const previewKey = JSON.stringify(configuration)
  // Aperçu : les vraies cartes du jeu, dans le même format que celui reçu par l'étudiant.
  const previewCards = useMemo(() => filled.map((c, id) => ({ id, text: c.text.trim() })).sort(() => 0.5 - Math.random()), [previewKey]) // eslint-disable-line react-hooks/exhaustive-deps

  const removeBox = (i: number) => {
    setCategories(categories.filter((_, j) => j !== i))
    setCards(cards.map((c) => ({ ...c, category: c.category === i ? 0 : c.category > i ? c.category - 1 : c.category })))
  }

  return (
    <div className={`${panel} space-y-4 p-5`}>
      <h2 className={`text-lg font-black ${titleText}`}>{props.editingId ? 'Modifier le jeu d’association' : 'Nouveau jeu d’association'}</h2>
      <TitleFields {...ed} />

      <div className="space-y-2">
        <p className={`text-xs font-extrabold uppercase tracking-wider text-cyan-700 dark:text-[#22D3EE]`}>1. Les concepts (les boîtes)</p>
        <div className="grid gap-2 sm:grid-cols-2">
          {categories.map((c, i) => (
            <div key={i} className="flex gap-2">
              <input className={inputClass} placeholder={`Concept ${i + 1}`} value={c} maxLength={60} onChange={(e) => setCategories(categories.map((x, j) => (j === i ? e.target.value : x)))} />
              <button type="button" aria-label="Supprimer le concept" disabled={categories.length <= 2} onClick={() => removeBox(i)} className={btnClass + secondaryBtn}>✕</button>
            </div>
          ))}
        </div>
        <button type="button" disabled={categories.length >= MAX_BOXES} onClick={() => setCategories([...categories, ''])} className={btnClass + secondaryBtn}>+ Ajouter un concept</button>
      </div>

      <div className="space-y-2">
        <p className={accentTitle}>2. Les mots-clés (les cartes) et leur concept</p>
        {cards.map((c, i) => (
          <div key={i} className="grid grid-cols-[1fr_auto_auto] gap-2">
            <input className={inputClass} placeholder={`Mot-clé ${i + 1}`} value={c.text} maxLength={80} onChange={(e) => setCards(cards.map((x, j) => (j === i ? { ...x, text: e.target.value } : x)))} />
            <select className={inputClass} value={c.category} onChange={(e) => setCards(cards.map((x, j) => (j === i ? { ...x, category: Number(e.target.value) } : x)))}>
              {names.map((n, k) => <option key={k} value={k}>{n || `Concept ${k + 1}`}</option>)}
            </select>
            <button type="button" aria-label="Supprimer la carte" disabled={cards.length <= 4} onClick={() => setCards(cards.filter((_, j) => j !== i))} className={btnClass + secondaryBtn}>✕</button>
          </div>
        ))}
        <div className="flex flex-wrap gap-2">
          <button type="button" disabled={cards.length >= MAX_CARDS} onClick={() => setCards([...cards, { text: '', category: 0 }])} className={btnClass + secondaryBtn}>+ Ajouter un mot-clé</button>
          <button type="button" disabled={ed.busy} className={btnClass + secondaryBtn}
            onClick={() => ed.suggest((cfg) => { if (cfg.categories?.length) setCategories(cfg.categories); if (cfg.cards?.length) setCards(cfg.cards.map((c) => ({ text: c.text, category: c.category ?? 0 }))) })}>
            ✨ Suggérer avec l’IA (à partir du chapitre)
          </button>
        </div>
      </div>

      {!problem && (
        <div className="space-y-2">
          <p className={`${sectionTitle} uppercase`}>Aperçu : exactement ce que verra l’étudiant</p>
          <div className={gameStage}><CategorySort key={previewKey} categories={names} cards={previewCards} onFinish={() => undefined} /></div>
        </div>
      )}

      <SaveBar problem={problem} message={ed.message} busy={ed.busy} status={ed.status} onSave={(p) => ed.save(configuration, p)} onCancel={props.onCancel} />
    </div>
  )
}
