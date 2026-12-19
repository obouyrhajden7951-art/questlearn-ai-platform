import React, { useState } from 'react'
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { Textarea } from '@/components/ui/Textarea'
import type { LessonBlock, LessonBlockType } from '@/types/lessonBlocks.types'
import type { ResourceExtended } from '../types/courses.types'

interface InteractiveLessonEditorProps {
  blocks: LessonBlock[]
  resources?: ResourceExtended[]
  onChange: (blocks: LessonBlock[]) => void
}

const BLOCK_TYPES: Array<{ value: LessonBlockType; label: string }> = [
  { value: 'heading', label: 'Titre / Sous-titre' },
  { value: 'paragraph', label: 'Paragraphe formaté' },
  { value: 'definition', label: 'Encadré Définition' },
  { value: 'tip', label: 'Conseil / Remarque' },
  { value: 'example', label: 'Exemple pratique' },
  { value: 'code', label: 'Code / Sandbox JS' },
  { value: 'quiz', label: 'Question interactive' },
  { value: 'exercise', label: 'Exercice' },
  { value: 'image', label: 'Image / Illustration' },
  { value: 'video', label: 'Vidéo intégrée' },
  { value: 'pdf', label: 'PDF intégré' },
  { value: 'summary', label: 'Résumé' },
]

export const InteractiveLessonEditor: React.FC<InteractiveLessonEditorProps> = ({
  blocks,
  resources = [],
  onChange,
}) => {
  const [newType, setNewType] = useState<LessonBlockType>('paragraph')

  const addBlock = () => {
    const id = `blk_${Date.now()}_${Math.random().toString(36).slice(2, 6)}`
    const base: LessonBlock = { id, type: newType, titre: '', contenu: '' }
    if (newType === 'code') {
      base.langage = 'javascript'
      base.executable = true
    } else if (newType === 'quiz') {
      base.options = ['Option A', 'Option B', 'Option C']
      base.correctIndex = 0
      base.explication = ''
    }
    onChange([...blocks, base])
  }

  const updateBlock = (index: number, patch: Partial<LessonBlock>) => {
    const next = [...blocks]
    next[index] = { ...next[index], ...patch }
    onChange(next)
  }

  const moveBlock = (index: number, dir: -1 | 1) => {
    const target = index + dir
    if (target < 0 || target >= blocks.length) return
    const next = [...blocks]
    ;[next[index], next[target]] = [next[target], next[index]]
    onChange(next)
  }

  const removeBlock = (index: number) => {
    onChange(blocks.filter((_, i) => i !== index))
  }

  const pdfResources = resources.filter((r) => r.typeRessource === 'PDF')

  return (
    <div className="space-y-3 rounded-xl border border-[#E2E6F0] dark:border-[#252D4A] p-3">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <p className="text-xs font-bold text-[#0F172A] dark:text-white">
          Blocs interactifs de la leçon ({blocks.length})
        </p>
        <div className="flex items-center gap-2">
          <select
            value={newType}
            onChange={(e) => setNewType(e.target.value as LessonBlockType)}
            className="rounded-lg border px-2.5 py-1.5 text-xs bg-white dark:bg-[#191F35]"
          >
            {BLOCK_TYPES.map((bt) => (
              <option key={bt.value} value={bt.value}>
                {bt.label}
              </option>
            ))}
          </select>
          <Button type="button" size="sm" variant="outline" leftIcon={<Plus className="w-3.5 h-3.5" />} onClick={addBlock}>
            Ajouter un bloc
          </Button>
        </div>
      </div>

      {blocks.length === 0 ? (
        <p className="text-xs text-gray-500">
          Aucun bloc interactif ajouté. Ajoutez des définitions, extraits de code, quiz ou PDF intégrés pour enrichir la leçon.
        </p>
      ) : (
        <div className="space-y-3 max-h-96 overflow-y-auto pr-1">
          {blocks.map((block, index) => (
            <div key={block.id} className="rounded-xl border border-gray-200 dark:border-gray-700 p-3 space-y-2 bg-gray-50/50 dark:bg-black/20">
              <div className="flex items-center justify-between gap-2">
                <span className="text-[11px] font-extrabold uppercase tracking-wider text-[#6366F1]">
                  #{index + 1} · {BLOCK_TYPES.find((t) => t.value === block.type)?.label ?? block.type}
                </span>
                <div className="flex items-center gap-1">
                  <Button type="button" variant="ghost" size="sm" isIconOnly disabled={index === 0} onClick={() => moveBlock(index, -1)}>
                    <ArrowUp className="w-3.5 h-3.5" />
                  </Button>
                  <Button type="button" variant="ghost" size="sm" isIconOnly disabled={index === blocks.length - 1} onClick={() => moveBlock(index, 1)}>
                    <ArrowDown className="w-3.5 h-3.5" />
                  </Button>
                  <Button type="button" variant="ghost" size="sm" isIconOnly onClick={() => removeBlock(index)}>
                    <Trash2 className="w-3.5 h-3.5 text-red-500" />
                  </Button>
                </div>
              </div>

              <Input
                label="Titre / Intitulé"
                value={block.titre ?? ''}
                onChange={(e) => updateBlock(index, { titre: e.target.value })}
              />

              {block.type === 'image' || block.type === 'video' ? (
                <Input
                  label={block.type === 'image' ? "URL de l'image" : 'URL de la vidéo (embed)'}
                  value={block.url ?? ''}
                  onChange={(e) => updateBlock(index, { url: e.target.value })}
                />
              ) : block.type === 'pdf' ? (
                <label className="block text-xs">
                  Ressource PDF jointe
                  <select
                    className="mt-1 block w-full rounded-lg border p-2 text-xs"
                    value={block.ressourceId ?? ''}
                    onChange={(e) => updateBlock(index, { ressourceId: Number(e.target.value) || undefined })}
                  >
                    <option value="">Sélectionner un PDF de la leçon...</option>
                    {pdfResources.map((r) => (
                      <option key={r.idRessource} value={r.idRessource}>
                        {r.titreRessource}
                      </option>
                    ))}
                  </select>
                </label>
              ) : (
                <Textarea
                  label={block.type === 'code' ? 'Code source' : 'Contenu'}
                  rows={3}
                  value={block.contenu ?? ''}
                  onChange={(e) => updateBlock(index, { contenu: e.target.value })}
                />
              )}

              {block.type === 'code' && (
                <div className="flex flex-wrap items-center gap-3 text-xs">
                  <Input
                    label="Langage"
                    value={block.langage ?? 'javascript'}
                    onChange={(e) => updateBlock(index, { langage: e.target.value })}
                  />
                  <label className="flex items-center gap-1.5 mt-4 cursor-pointer">
                    <input
                      type="checkbox"
                      checked={Boolean(block.executable)}
                      onChange={(e) => updateBlock(index, { executable: e.target.checked })}
                    />
                    <span>Exécutable en sandbox JS</span>
                  </label>
                </div>
              )}

              {block.type === 'quiz' && (
                <div className="space-y-2 border-t pt-2">
                  <Textarea
                    label="Options (une par ligne)"
                    rows={3}
                    value={(block.options ?? []).join('\n')}
                    onChange={(e) => updateBlock(index, { options: e.target.value.split('\n') })}
                  />
                  <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <Input
                      label="Index bonne réponse (0 = 1ère)"
                      type="number"
                      min={0}
                      value={String(block.correctIndex ?? 0)}
                      onChange={(e) => updateBlock(index, { correctIndex: Number(e.target.value) })}
                    />
                    <Input
                      label="Explication pédagogique"
                      value={block.explication ?? ''}
                      onChange={(e) => updateBlock(index, { explication: e.target.value })}
                    />
                  </div>
                </div>
              )}
            </div>
          ))}
        </div>
      )}
    </div>
  )
}
