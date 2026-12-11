import { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useAuthStore } from '@/stores/useAuthStore'
import { apiClient } from '@/services/api'
import { Avatar } from '@/components/ui/Avatar'
import { Badge } from '@/components/ui/Badge'
import { LevelBadge } from '@/components/gamification/LevelBadge'
import { MoroccanGuideCharacter, type GuideCharacterId } from '@/components/characters/MoroccanGuides'
import { studentRewardsService, type StudentRewardsSummary } from '@/modules/student/rewards/services/StudentRewardsService'
import { Mail, GraduationCap, Star, Users, ShieldCheck, ArrowRight, Award } from 'lucide-react'

interface GroupInfo {
  nomGroupe?: string
  cours?: { titreCours?: string }
  parcours?: { nomParcours?: string }
}

export const StudentProfileView = () => {
  const { user } = useAuthStore()
  const navigate = useNavigate()
  const [groupInfo, setGroupInfo] = useState<GroupInfo | null>(null)
  const [rewards, setRewards] = useState<StudentRewardsSummary | null>(null)
  const [selectedGuide, setSelectedGuide] = useState<GuideCharacterId>('male')

  useEffect(() => {
    apiClient
      .get('/etudiant/mon-groupe')
      .then((res) => {
        if (res.data?.groupe) {
          setGroupInfo(res.data.groupe)
        }
      })
      .catch(() => {})

    studentRewardsService
      .getRewardsSummary()
      .then((res) => setRewards(res))
      .catch(() => {})
  }, [])

  return (
    <div className="space-y-8 max-w-5xl animate-fadeIn">
      <div>
        <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
          Mon profil apprenant
        </h1>
        <p className="text-xs sm:text-sm text-slate-400 mt-1">
          Identité académique, groupe d'étude, guides compagnons et récompenses acquises.
        </p>
      </div>

      {/* Carte d'identité */}
      <div className="p-6 sm:p-8 rounded-[2rem] ql-card-cyan flex flex-col md:flex-row items-center md:items-start justify-between gap-6">
        <div className="flex flex-col sm:flex-row items-center sm:items-start gap-5 text-center sm:text-left">
          <Avatar name={`${user?.prenom ?? ''} ${user?.nom ?? ''}`} size="xl" status="online" />
          <div className="space-y-2.5">
            <div className="flex flex-wrap items-center justify-center sm:justify-start gap-2">
              <h2 className="text-xl sm:text-2xl font-black text-white">
                {user?.prenom} {user?.nom}
              </h2>
              <Badge variant="cyan" size="sm">
                <GraduationCap className="w-3.5 h-3.5 mr-1" /> Étudiant {user?.statut || 'ACTIF'}
              </Badge>
            </div>

            <p className="text-xs sm:text-sm text-slate-300 flex items-center justify-center sm:justify-start gap-1.5">
              <Mail className="w-4 h-4 text-[#22D3EE]" /> {user?.email}
            </p>

            <div className="flex flex-wrap items-center justify-center sm:justify-start gap-3 pt-1">
              <LevelBadge
                level={rewards?.level ?? 3}
                title={rewards?.levelTitle ?? 'Initié du Code'}
              />
              <div className="flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F59E0B]/15 border border-[#F59E0B]/35 text-xs font-bold text-[#FBBF24]">
                <Star className="w-3.5 h-3.5 fill-[#FBBF24]" />
                <span>{rewards?.starsBalance ?? user?.soldeEtoiles ?? 5} Étoiles</span>
              </div>
            </div>
          </div>
        </div>

        <button
          type="button"
          onClick={() => navigate('/student/rewards')}
          className="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-white/5 hover:bg-white/10 border border-white/15 transition-colors cursor-pointer shrink-0"
        >
          <Award className="w-4 h-4 text-[#FBBF24]" />
          <span>Voir mes récompenses</span>
          <ArrowRight className="w-3.5 h-3.5" />
        </button>
      </div>

      {/* Inscription académique & Guides */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div className="lg:col-span-7 p-6 rounded-3xl ql-card space-y-4">
          <h3 className="text-sm font-black text-white flex items-center gap-2">
            <Users className="w-4 h-4 text-[#22D3EE]" />
            <span>Inscription académique</span>
          </h3>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
            <div className="p-4 rounded-2xl bg-white/5 border border-white/10">
              <span className="text-slate-400 block mb-1">Groupe d'appartenance</span>
              <span className="font-bold text-sm text-white">
                {groupInfo?.nomGroupe || user?.nomGroupe || 'Promo Cyber & IA'}
              </span>
            </div>

            <div className="p-4 rounded-2xl bg-white/5 border border-white/10">
              <span className="text-slate-400 block mb-1">Statut du compte</span>
              <span className="font-bold text-sm text-[#10B981] inline-flex items-center gap-1">
                <ShieldCheck className="w-4 h-4" />
                {user?.statut || 'ACTIF'}
              </span>
            </div>

            {groupInfo?.cours?.titreCours && (
              <div className="p-4 rounded-2xl bg-white/5 border border-white/10 sm:col-span-2">
                <span className="text-slate-400 block mb-1">Cours associé au groupe</span>
                <span className="font-bold text-sm text-[#22D3EE]">
                  {groupInfo.cours.titreCours}
                </span>
              </div>
            )}
          </div>
        </div>

        {/* Guide Compagnon préféré */}
        <div className="lg:col-span-5 p-6 rounded-3xl ql-card space-y-4">
          <div className="flex items-center justify-between">
            <h3 className="text-sm font-black text-white">Mes guides compagnons</h3>
            <div className="flex items-center gap-1">
              <button
                type="button"
                onClick={() => setSelectedGuide('male')}
                className={`px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer ${
                  selectedGuide === 'male'
                    ? 'bg-[#06B6D4]/25 text-[#22D3EE]'
                    : 'bg-white/5 text-slate-400'
                }`}
              >
                Tarik
              </button>
              <button
                type="button"
                onClick={() => setSelectedGuide('female')}
                className={`px-2.5 py-1 rounded-lg text-[11px] font-bold cursor-pointer ${
                  selectedGuide === 'female'
                    ? 'bg-[#8B5CF6]/25 text-[#C4B5FD]'
                    : 'bg-white/5 text-slate-400'
                }`}
              >
                Salma
              </button>
            </div>
          </div>

          <div className="flex justify-center">
            <div className="w-48">
              <MoroccanGuideCharacter
                character={selectedGuide}
                size="sm"
                active
                speechBubble="Nous t'accompagnons tout au long de ton cursus !"
              />
            </div>
          </div>
        </div>
      </div>
    </div>
  )
}
