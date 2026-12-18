import { useState } from 'react'
import { CyberTypingGame } from './CyberTypingGame'
import { btnClass, inputClass, SaveBar, TitleFields, useGameEditor, type EditorProps } from './editorShared'
import type { WordTiers } from './cyberTypingEngine'
import { bodyText, gameStage, mutedText, panel, secondaryBtn, titleText } from './studioTheme'

/** Mots du jeu d'origine (liste de l'API FastAPI), proposés par défaut. */
const ORIGINAL: WordTiers = {
  short: ['int', 'for', 'auto', 'char', 'bool', 'void', 'node', 'byte', 'ping', 'port'],
  medium: ['class', 'float', 'while', 'return', 'string', 'vector', 'cipher', 'kernel', 'packet', 'daemon'],
  long: ['template', 'namespace', 'nullptr', 'virtual', 'iostream', 'unique_ptr', 'encryption', 'firewall', 'protocol'],
}
const TIERS: { key: keyof WordTiers; label: string; help: string }[] = [
  { key: 'short', label: 'Mots courts', help: 'début de partie (score < 500)' },
  { key: 'medium', label: 'Mots moyens', help: 'score entre 500 et 1500' },
  { key: 'long', label: 'Mots longs', help: 'score > 1500 et boss' },
]
const parse = (text: string) => [...new Set(text.split(/[\s,;]+/).map((w) => w.trim().toLowerCase()).filter(Boolean))]

/** Éditeur de CyberTyping Hero : l'admin saisit les mots du cours par niveau ; le moteur du jeu reste le même. */
export function CyberTypingEditor(props: EditorProps) {
  const [text, setText] = useState<Record<keyof WordTiers, string>>({ short: ORIGINAL.short.join(' '), medium: ORIGINAL.medium.join(' '), long: ORIGINAL.long.join(' ') })
  const [waves, setWaves] = useState(3)
  const [testing, setTesting] = useState(false)
  const setWords = (w: WordTiers) => setText({ short: w.short.join(' '), medium: w.medium.join(' '), long: w.long.join(' ') })
  const ed = useGameEditor(props, (cfg) => { if (cfg.words) setWords(cfg.words); if (cfg.waves) setWaves(cfg.waves) })

  const words: WordTiers = { short: parse(text.short), medium: parse(text.medium), long: parse(text.long) }
  const bad = Object.values(words).flat().find((w) => !/^[\p{L}0-9_-]{2,16}$/u.test(w))
  const problem = !ed.titre.trim() ? 'Donne un titre au jeu.'
    : Object.values(words).some((l) => l.length < 5) ? 'Il faut au moins 5 mots par niveau.'
    : bad ? `Mot invalide : « ${bad} » (2 à 16 lettres, chiffres, _ ou -, sans espace).` : ''

  return (
    <div className={`${panel} space-y-4 p-5`}>
      <h2 className={`text-lg font-black ${titleText}`}>{props.editingId ? 'Modifier CyberTyping Hero' : 'Nouveau CyberTyping Hero'}</h2>
      <TitleFields {...ed} />
      <p className={`text-xs ${mutedText}`}>Les ennemis portent ces mots : l’étudiant doit les taper. Sépare les mots par des espaces ou des virgules (sans accent de préférence, pour faciliter la frappe).</p>
      {TIERS.map((t) => (
        <label key={t.key} className={`block text-xs font-bold ${bodyText}`}>
          {t.label} <span className={`font-normal ${mutedText}`}>— {t.help} — {words[t.key].length} mots</span>
          <textarea className={inputClass + ' mt-1 font-mono'} rows={2} value={text[t.key]} onChange={(e) => setText({ ...text, [t.key]: e.target.value })} />
        </label>
      ))}
      <div className="flex flex-wrap items-center gap-3">
        <label className={`text-xs font-bold ${bodyText}`}>Vagues :{' '}
          <select className={inputClass + ' !w-auto inline-block'} value={waves} onChange={(e) => setWaves(Number(e.target.value))}>
            {[2, 3, 4, 5, 6].map((n) => <option key={n} value={n}>{n}</option>)}
          </select>
        </label>
        <button type="button" className={btnClass + secondaryBtn} onClick={() => setWords(ORIGINAL)}>Mots du jeu d’origine</button>
        <button type="button" disabled={ed.busy} className={btnClass + secondaryBtn} onClick={() => ed.suggest((cfg) => { if (cfg.words) setWords(cfg.words) })}>✨ Suggérer avec l’IA (à partir du chapitre)</button>
        <button type="button" disabled={Boolean(problem)} className={btnClass + secondaryBtn} onClick={() => setTesting((t) => !t)}>{testing ? 'Fermer le test' : '▶ Tester le jeu'}</button>
      </div>
      {testing && !problem && <div className={gameStage}><CyberTypingGame key={JSON.stringify(words) + waves} words={words} waves={waves} onFinish={() => undefined} /></div>}
      <SaveBar problem={problem} message={ed.message} busy={ed.busy} status={ed.status} onSave={(p) => ed.save({ words, waves }, p)} onCancel={props.onCancel} />
    </div>
  )
}
