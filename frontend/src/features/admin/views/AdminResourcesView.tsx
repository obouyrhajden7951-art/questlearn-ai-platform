import { ResourceCard } from '@/components/learning/ResourceCard'
import { Button } from '@/components/ui/Button'
import { Card, CardHeader, CardTitle, CardDescription } from '@/components/ui/Card'
import { Upload, Filter } from 'lucide-react'

export const AdminResourcesView = () => {
  const resources = [
    { title: 'Guide_Pratique_OWASP_Top10.pdf', type: 'PDF' as const, size: '4.2 Mo', desc: 'Leçon 1 • Fichier de cours principal' },
    { title: 'Schema_Poisoning_DNS_Attaque.png', type: 'SCHEMA' as const, size: '1.8 Mo', desc: 'Leçon 2 • Illustration d’architecture' },
    { title: 'Demonstration_Injection_SQL.mp4', type: 'VIDEO' as const, size: '18.5 Mo', desc: 'Leçon 3 • Vidéo de mise en pratique' },
    { title: 'Transcription_Audio_Cours_Cryptographie.txt', type: 'AUTRE' as const, size: '120 Ko', desc: 'Transcription automatique générée par IA' },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Médiathèque des Ressources</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Fichiers pédagogiques téléchargeables (max 20 Mo, stockage sécurisé Laravel disques).
          </p>
        </div>

        <div className="flex items-center gap-3">
          <Button variant="secondary" size="sm" leftIcon={<Filter className="w-4 h-4" />}>
            Filtrer par type
          </Button>
          <Button variant="primary" size="sm" leftIcon={<Upload className="w-4 h-4" />}>
            Téléverser un fichier
          </Button>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
        {resources.map((res, idx) => (
          <ResourceCard
            key={idx}
            title={res.title}
            type={res.type}
            fileSize={res.size}
            description={res.desc}
          />
        ))}
      </div>
    </div>
  )
}
