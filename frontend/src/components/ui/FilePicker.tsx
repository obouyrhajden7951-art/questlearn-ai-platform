import React, { useRef, useState } from 'react'
import { Upload } from 'lucide-react'

export interface FilePickerProps {
  accept?: string
  file: File | null
  onFile: (file: File | null) => void
  title?: string
  subtitle?: string
}

const formatSize = (bytes: number) =>
  bytes < 1024 ? `${bytes} o` : bytes < 1024 * 1024 ? `${Math.round(bytes / 1024)} Ko` : `${(bytes / 1024 / 1024).toFixed(1)} Mo`

/**
 * Zone explicite d'ouverture de l'explorateur de fichiers de l'ordinateur :
 * clic (ou glisser-déposer d'un fichier) → sélection → nom/taille affichés.
 * L'input natif est masqué mais déclenché programmatiquement par le bouton,
 * ce qui fiabilise l'ouverture du sélecteur sur tous les navigateurs.
 */
export const FilePicker: React.FC<FilePickerProps> = ({
  accept,
  file,
  onFile,
  title = 'Cliquer pour choisir un fichier sur votre ordinateur',
  subtitle,
}) => {
  const inputRef = useRef<HTMLInputElement>(null)
  const [dragOver, setDragOver] = useState(false)

  const pick = (next: File | null) => {
    if (next) onFile(next)
  }

  return (
    <div
      role="button"
      tabIndex={0}
      aria-label={title}
      onClick={() => inputRef.current?.click()}
      onKeyDown={(e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault()
          inputRef.current?.click()
        }
      }}
      onDragOver={(e) => {
        e.preventDefault()
        setDragOver(true)
      }}
      onDragLeave={() => setDragOver(false)}
      onDrop={(e) => {
        e.preventDefault()
        setDragOver(false)
        pick(e.dataTransfer.files?.[0] ?? null)
      }}
      className={`flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed p-4 text-center transition-colors ${
        dragOver
          ? 'border-[#2F6BFF] bg-[#2F6BFF]/10'
          : 'border-[#2F6BFF]/40 bg-white/5 hover:border-[#2F6BFF] hover:bg-[#2F6BFF]/5'
      }`}
    >
      <input
        ref={inputRef}
        type="file"
        accept={accept}
        className="hidden"
        onChange={(e) => pick(e.target.files?.[0] ?? null)}
      />
      <Upload className="h-5 w-5 text-[#2F6BFF]" />
      <span className="text-xs font-bold text-[#2F6BFF]">{title}</span>
      {subtitle && <span className="text-[11px] text-gray-500">{subtitle}</span>}
      {file && (
        <span className="mt-1 text-xs font-semibold text-gray-700 dark:text-gray-200">
          {file.name} · {formatSize(file.size)}
        </span>
      )}
    </div>
  )
}
