import { FileText, Video, Image, FileCode, Download } from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'

export interface ResourceCardProps {
  title: string
  type: 'PDF' | 'VIDEO' | 'IMAGE' | 'SCHEMA' | 'AUTRE'
  description?: string
  fileSize?: string
  onDownload?: () => void
}

export const ResourceCard = ({
  title,
  type,
  description,
  fileSize,
  onDownload,
}: ResourceCardProps) => {
  const typeIcons = {
    PDF: <FileText className="w-5 h-5 text-red-500" />,
    VIDEO: <Video className="w-5 h-5 text-indigo-500" />,
    IMAGE: <Image className="w-5 h-5 text-emerald-500" />,
    SCHEMA: <FileCode className="w-5 h-5 text-cyan-500" />,
    AUTRE: <FileText className="w-5 h-5 text-gray-500" />,
  }

  return (
    <Card hoverEffect className="flex items-center justify-between p-4">
      <div className="flex items-center gap-3.5">
        <div className="p-2.5 rounded-xl bg-gray-100 dark:bg-[#0F1B42] border border-[#E2E6F0] dark:border-[#1F3068]">
          {typeIcons[type]}
        </div>
        <div>
          <div className="flex items-center gap-2">
            <h5 className="text-xs font-bold text-[#20243A] dark:text-[#F1F3F9]">
              {title}
            </h5>
            <Badge variant="default" size="sm">
              {type}
            </Badge>
          </div>
          <p className="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
            {description || 'Document pédagogique de cours'} {fileSize && `• ${fileSize}`}
          </p>
        </div>
      </div>

      <Button
        variant="ghost"
        size="sm"
        isIconOnly
        onClick={onDownload}
        aria-label="Télécharger la ressource"
      >
        <Download className="w-4 h-4 text-gray-600 dark:text-gray-300" />
      </Button>
    </Card>
  )
}
