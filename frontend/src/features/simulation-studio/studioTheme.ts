/**
 * Classes Tailwind du Game Studio, avec une version claire ET une version sombre (`dark:`).
 * Le thème est piloté par la classe `.dark` sur <html> (voir index.css).
 * Règle : jamais de `text-white` ou `bg-white/10` seuls, sinon le texte devient invisible en mode clair.
 */
export const panel = 'rounded-3xl border border-gray-200 bg-white shadow-sm dark:border-white/10 dark:bg-[#0F1B42] dark:shadow-none'
export const titleText = 'text-gray-900 dark:text-white'
export const bodyText = 'text-gray-700 dark:text-slate-200'
export const mutedText = 'text-gray-600 dark:text-slate-300'
export const sectionTitle = 'text-sm font-bold text-cyan-700 dark:text-[#22D3EE]'
export const accentTitle = 'text-xs font-extrabold uppercase tracking-wider text-amber-700 dark:text-[#FBBF24]'
export const errorText = 'text-rose-600 dark:text-rose-400'
export const warnText = 'text-amber-700 dark:text-amber-300'

/** Champs de saisie : fond opaque (sinon la liste déroulante d'un <select> devient blanc sur blanc en mode sombre). */
export const fieldClass =
  'rounded-xl border border-gray-300 bg-white text-sm text-gray-900 placeholder:text-gray-400 ' +
  'dark:border-white/15 dark:bg-[#0B1535] dark:text-white dark:placeholder:text-slate-400 ' +
  'focus:outline-none focus:ring-2 focus:ring-cyan-500/50 disabled:cursor-not-allowed disabled:opacity-50'

export const primaryBtn = 'text-[#060918] bg-[#22D3EE] hover:bg-[#67E8F9]'
export const secondaryBtn = 'bg-gray-100 text-gray-800 hover:bg-gray-200 dark:bg-white/10 dark:text-white dark:hover:bg-white/20'

/** Les jeux eux-mêmes (aperçu, test) gardent un décor sombre, lisible quel que soit le thème de la page. */
export const gameStage = 'rounded-2xl bg-[#0B1230] p-4 text-white'
