/**
 * RecentActivities — QuestLearn AI Admin Dashboard
 * Phase 4 — Liste chronologique des activités récentes
 */

import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import type { RecentActivity, ActivityType } from '../types/dashboard.types'
import {
  UserPlus,
  BookCheck,
  Swords,
  BrainCircuit,
  Users,
  UserMinus,
} from 'lucide-react'

function getRelativeTime(date: Date): string {
  const now = Date.now()
  const diff = now - date.getTime()
  const minutes = Math.floor(diff / 60000)
  if (minutes < 1) return 'À l\'instant'
  if (minutes < 60) return `Il y a ${minutes} min`
  const hours = Math.floor(minutes / 60)
  if (hours < 24) return `Il y a ${hours}h`
  const days = Math.floor(hours / 24)
  return `Il y a ${days} jour${days > 1 ? 's' : ''}`
}

const ACTIVITY_CONFIG: Record<
  ActivityType,
  { Icon: React.ElementType; iconBg: string; iconColor: string }
> = {
  student_registered: {
    Icon: UserPlus,
    iconBg: 'bg-[#2F6BFF]/12 dark:bg-[#2F6BFF]/20',
    iconColor: 'text-[#2F6BFF]',
  },
  course_completed: {
    Icon: BookCheck,
    iconBg: 'bg-[#22C55E]/12 dark:bg-[#22C55E]/20',
    iconColor: 'text-[#16A34A] dark:text-[#22C55E]',
  },
  challenge_completed: {
    Icon: Swords,
    iconBg: 'bg-[#F59E0B]/12 dark:bg-[#F59E0B]/20',
    iconColor: 'text-[#D97706] dark:text-[#F59E0B]',
  },
  ai_analysis: {
    Icon: BrainCircuit,
    iconBg: 'bg-[#22D3EE]/12 dark:bg-[#22D3EE]/20',
    iconColor: 'text-[#06B6D4] dark:text-[#22D3EE]',
  },
  group_created: {
    Icon: Users,
    iconBg: 'bg-[#8B5CF6]/12 dark:bg-[#8B5CF6]/20',
    iconColor: 'text-[#8B5CF6]',
  },
  student_inactive: {
    Icon: UserMinus,
    iconBg: 'bg-[#EF4444]/12 dark:bg-[#EF4444]/20',
    iconColor: 'text-[#DC2626] dark:text-[#EF4444]',
  },
}

export const RecentActivities = ({ activities }: { activities: RecentActivity[] }) => {
  return (
    <Card className="p-0 overflow-hidden">
      <CardHeader className="px-6 pt-5 pb-4">
        <CardTitle>Activité Récente</CardTitle>
        <CardDescription>Derniers événements de la plateforme</CardDescription>
      </CardHeader>
      <CardContent className="px-0 pb-2">
        <div className="divide-y divide-[#E2E6F0] dark:divide-[#1F3068]">
          {activities.map((activity) => {
            const cfg = ACTIVITY_CONFIG[activity.type]
            return (
              <div
                key={activity.id}
                className="flex items-start gap-3.5 px-6 py-3.5 hover:bg-gray-50 dark:hover:bg-[#0F1B42]/60 transition-colors duration-150"
              >
                {/* Icon */}
                <div
                  className={`w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5 ${cfg.iconBg}`}
                >
                  <cfg.Icon className={`w-4 h-4 ${cfg.iconColor}`} />
                </div>

                {/* Content */}
                <div className="flex-1 min-w-0">
                  <p className="text-sm font-semibold text-[#20243A] dark:text-white leading-snug">
                    {activity.title}
                  </p>
                  <p className="text-xs text-gray-500 dark:text-gray-400 mt-0.5 leading-snug">
                    {activity.description}
                  </p>
                  {activity.meta && (
                    <p className="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5 italic">
                      {activity.meta}
                    </p>
                  )}
                </div>

                {/* Time */}
                <span className="text-[11px] text-gray-400 dark:text-gray-500 shrink-0 mt-0.5">
                  {getRelativeTime(activity.timestamp)}
                </span>
              </div>
            )
          })}
        </div>
      </CardContent>
    </Card>
  )
}
