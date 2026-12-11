import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Award, PlusCircle, Calendar, Clock, CheckCircle2 } from 'lucide-react'

export const AdminExamsView = () => {
  const exams = [
    {
      title: 'Évaluation Finale : Sécurité Applicative 2026',
      duree: '90 minutes',
      date: '15 Décembre 2026',
      groupe: 'Master Cyber Promo 2026',
      statut: 'PROGRAMME',
    },
    {
      title: 'Partiel Mi-Semestre : Cryptographie & Réseaux',
      duree: '60 minutes',
      date: '20 Novembre 2026',
      groupe: 'Licence Informatique Grp B',
      statut: 'CLOTURE',
    },
  ]

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Examens & Évaluations Certifiantes</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400">
            Planification des sessions d'examens surveillées, barèmes stricts et relevés de notes.
          </p>
        </div>

        <Button variant="primary" size="sm" leftIcon={<PlusCircle className="w-4 h-4" />}>
          Planifier un Examen
        </Button>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {exams.map((exam, idx) => (
          <Card key={idx} hoverEffect className="space-y-4">
            <div className="flex items-start justify-between">
              <div className="p-2.5 rounded-xl bg-[#8B5CF6]/15 text-[#8B5CF6]">
                <Award className="w-5 h-5" />
              </div>
              <Badge variant={exam.statut === 'PROGRAMME' ? 'primary' : 'default'} size="sm">
                {exam.statut}
              </Badge>
            </div>

            <div>
              <h3 className="font-bold text-base text-[#0F172A] dark:text-white">{exam.title}</h3>
              <p className="text-xs text-gray-500 mt-1">{exam.groupe}</p>
            </div>

            <div className="flex items-center gap-4 text-xs text-gray-500 pt-2 border-t border-[#E2E8F0] dark:border-[#1F2937]">
              <span className="flex items-center gap-1">
                <Calendar className="w-3.5 h-3.5" /> {exam.date}
              </span>
              <span>•</span>
              <span className="flex items-center gap-1">
                <Clock className="w-3.5 h-3.5" /> {exam.duree}
              </span>
            </div>

            <Button variant="outline" size="sm" className="w-full">
              Consulter les copies
            </Button>
          </Card>
        ))}
      </div>
    </div>
  )
}
