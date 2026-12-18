import type { CSSProperties } from 'react'
import campusUrl from '@/assets/theme/campus-bg.jpg'
import { cn } from '@/lib/utils'

/**
 * Image de campus en fond d'en-tête de page.
 * Clair : bâtiments en filigrane. Sombre : campus nocturne bleu nuit bien visible.
 */
export const CampusBackground = ({ soft = false }: { soft?: boolean }) => (
  <div
    aria-hidden="true"
    className={cn('ql-campus', soft && 'ql-campus--soft')}
    style={{ '--ql-campus-url': `url(${campusUrl})` } as CSSProperties}
  />
)
