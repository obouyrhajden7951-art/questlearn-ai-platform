/**
 * QuickActions — QuestLearn AI Admin Dashboard
 * Phase 4 — Zone d'accès rapide aux fonctionnalités administrateur
 */

import { Link } from 'react-router-dom'
import { UserPlus, Users, BookOpen, Swords, BrainCircuit, BarChart2 } from 'lucide-react'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'

interface QuickAction {
  label: string
  description: string
  Icon: React.ElementType
  to: string
  iconBg: string
  iconColor: string
  available: boolean
}

const ACTIONS: QuickAction[] = [
  {
    label: 'Ajouter un étudiant',
    description: 'Inscrire un nouvel apprenant',
    Icon: UserPlus,
    to: '/admin/students',
    iconBg: 'bg-[#6C63FF]/12 dark:bg-[#6C63FF]/20',
    iconColor: 'text-[#6C63FF]',
    available: true,
  },
  {
    label: 'Créer un groupe',
    description: 'Organiser les apprenants',
    Icon: Users,
    to: '/admin/groups',
    iconBg: 'bg-[#8B5CF6]/12 dark:bg-[#8B5CF6]/20',
    iconColor: 'text-[#8B5CF6]',
    available: true,
  },
  {
    label: 'Ajouter un cours',
    description: 'Publier un nouveau contenu',
    Icon: BookOpen,
    to: '/admin/courses',
    iconBg: 'bg-[#22D3EE]/12 dark:bg-[#22D3EE]/20',
    iconColor: 'text-[#06B6D4] dark:text-[#22D3EE]',
    available: true,
  },
  {
    label: 'Créer un défi',
    description: 'Concevoir un exercice',
    Icon: Swords,
    to: '/admin/challenges',
    iconBg: 'bg-[#F59E0B]/12 dark:bg-[#F59E0B]/20',
    iconColor: 'text-[#D97706] dark:text-[#F59E0B]',
    available: true,
  },
  {
    label: 'Analyses IA',
    description: 'Rapports de remédiation',
    Icon: BrainCircuit,
    to: '/admin/ai-analysis',
    iconBg: 'bg-[#22C55E]/12 dark:bg-[#22C55E]/20',
    iconColor: 'text-[#16A34A] dark:text-[#22C55E]',
    available: true,
  },
  {
    label: 'Statistiques',
    description: 'Tableau de bord analytique',
    Icon: BarChart2,
    to: '/admin/statistics',
    iconBg: 'bg-[#EF4444]/12 dark:bg-[#EF4444]/20',
    iconColor: 'text-[#DC2626] dark:text-[#EF4444]',
    available: true,
  },
]

export const QuickActions = () => {
  return (
    <Card className="p-0 overflow-hidden">
      <CardHeader className="px-6 pt-5 pb-4">
        <CardTitle>Actions Rapides</CardTitle>
        <CardDescription>Accès direct aux fonctionnalités d'administration</CardDescription>
      </CardHeader>
      <CardContent className="px-6 pb-6">
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
          {ACTIONS.map((action) => (
            <Link
              key={action.label}
              to={action.to}
              className="group flex flex-col items-center text-center gap-2.5 p-4 rounded-xl border border-[#E2E6F0] dark:border-[#252D4A] hover:border-[#6C63FF]/50 hover:bg-[#6C63FF]/5 dark:hover:bg-[#6C63FF]/10 hover:shadow-sm transition-all duration-200 hover:-translate-y-0.5 cursor-pointer"
            >
              <div
                className={`w-10 h-10 rounded-xl flex items-center justify-center ${action.iconBg} group-hover:scale-105 transition-transform duration-200`}
              >
                <action.Icon className={`w-5 h-5 ${action.iconColor}`} />
              </div>
              <div>
                <p className="text-xs font-bold text-[#20243A] dark:text-white leading-tight">
                  {action.label}
                </p>
                <p className="text-[10px] text-gray-400 mt-0.5 leading-tight">
                  {action.description}
                </p>
              </div>
            </Link>
          ))}
        </div>
      </CardContent>
    </Card>
  )
}
