import React, { useEffect, useState } from 'react'
import {
  Trophy,
  Star,
  Zap,
  Award,
  Lock,
  CheckCircle2,
  Clock,
  Sparkles,
  KeyRound,
} from 'lucide-react'
import { Badge } from '@/components/ui/Badge'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { Alert } from '@/components/ui/Alert'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import { MoroccanGuideCharacter } from '@/components/characters/MoroccanGuides'
import {
  studentRewardsService,
  type StudentRewardsSummary,
} from '../services/StudentRewardsService'

export const StudentRewardsPage: React.FC = () => {
  const [summary, setSummary] = useState<StudentRewardsSummary | null>(null)
  const [loading, setLoading] = useState(true)
  const [errorMsg, setErrorMsg] = useState<string | null>(null)

  useEffect(() => {
    const load = async () => {
      setLoading(true)
      setErrorMsg(null)
      try {
        const res = await studentRewardsService.getRewardsSummary()
        setSummary(res)
      } catch (err) {
        setErrorMsg(
          err instanceof Error
            ? err.message
            : 'Impossible de récupérer tes récompenses depuis le serveur.'
        )
      } finally {
        setLoading(false)
      }
    }
    load()
  }, [])

  if (loading) {
    return (
      <StudentLoadingScreen
        guide="female"
        message="Salma rassemble tes badges, étoiles et points XP..."
      />
    )
  }

  if (errorMsg || !summary) {
    return (
      <div className="p-6 ql-card rounded-3xl">
        <Alert variant="error" title="Chargement impossible">
          {errorMsg || 'Aucune donnée de récompense disponible.'}
        </Alert>
      </div>
    )
  }

  const formatDate = (iso?: string | null) => {
    if (!iso) return ''
    const d = new Date(iso)
    return Number.isNaN(d.getTime())
      ? ''
      : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' })
  }

  return (
    <div className="space-y-8 animate-fadeIn">
      {/* 1. Bannière Collection & Niveau */}
      <div className="relative overflow-hidden rounded-[2rem] border border-[#F59E0B]/35 bg-gradient-to-br from-[#1C142B]/95 via-[#0B1128]/95 to-[#0D1A34]/95 p-6 sm:p-8 shadow-xl">
        <div className="absolute inset-0 ql-moroccan-lattice opacity-40 pointer-events-none" />
        <div className="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
          <div className="lg:col-span-8 space-y-4">
            <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#F59E0B]/15 border border-[#F59E0B]/40 text-[#FBBF24] text-xs font-extrabold">
              <Trophy className="w-3.5 h-3.5" />
              <span>Salle des Récompenses</span>
            </div>

            <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">
              Mes récompenses & progression
            </h1>

            <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-1">
              <div className="p-3.5 rounded-2xl bg-white/5 border border-white/10">
                <span className="text-[10px] font-bold uppercase text-slate-400 block">
                  Niveau actuel
                </span>
                <span className="text-lg font-black text-white">Niv. {summary.level}</span>
                <span className="text-[11px] text-[#A78BFA] block truncate">
                  {summary.levelTitle}
                </span>
              </div>

              <div className="p-3.5 rounded-2xl bg-white/5 border border-white/10">
                <span className="text-[10px] font-bold uppercase text-slate-400 block">
                  Expérience XP
                </span>
                <span className="text-lg font-black text-[#22D3EE]">{summary.totalXP} XP</span>
                <span className="text-[11px] text-slate-400 block">
                  Palier {summary.nextLevelXP} XP
                </span>
              </div>

              <div className="p-3.5 rounded-2xl bg-white/5 border border-white/10">
                <span className="text-[10px] font-bold uppercase text-slate-400 block">
                  Étoiles
                </span>
                <span className="text-lg font-black text-[#FBBF24] flex items-center gap-1">
                  <Star className="w-4 h-4 fill-[#FBBF24]" />
                  {summary.starsBalance}
                </span>
                <span className="text-[11px] text-slate-400 block">Solde actuel</span>
              </div>

              <div className="p-3.5 rounded-2xl bg-white/5 border border-white/10">
                <span className="text-[10px] font-bold uppercase text-slate-400 block">
                  Badges obtenus
                </span>
                <span className="text-lg font-black text-[#10B981]">
                  {summary.badgesObtainedCount}
                </span>
                <span className="text-[11px] text-slate-400 block">
                  {summary.badgesAvailableCount} à débloquer
                </span>
              </div>
            </div>

            <div className="max-w-lg space-y-1.5 pt-1">
              <div className="flex justify-between text-xs font-bold text-slate-300">
                <span>Progression vers le niveau {summary.level + 1}</span>
                <span className="text-[#FBBF24]">{summary.levelProgressPercent}%</span>
              </div>
              <ProgressBar value={summary.levelProgressPercent} variant="warning" size="md" />
            </div>
          </div>

          <div className="lg:col-span-4 hidden sm:flex justify-center">
            <div className="w-52">
              <MoroccanGuideCharacter
                character="female"
                size="sm"
                showNameplate={false}
                speechBubble="Chaque badge reflète tes réussites authentiques sur la plateforme !"
              />
            </div>
          </div>
        </div>
      </div>

      {/* 2. Collection de Badges */}
      <div className="space-y-4">
        <h2 className="text-lg font-black text-white flex items-center gap-2">
          <Award className="w-5 h-5 text-[#FBBF24]" />
          <span>Collection de badges ({summary.badgesCatalogue.length})</span>
        </h2>

        {summary.badgesCatalogue.length === 0 ? (
          <div className="p-8 rounded-3xl ql-card text-center text-xs text-slate-400">
            Aucun badge configuré pour le moment.
          </div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {summary.badgesCatalogue.map((badge) => (
              <div
                key={badge.idBadge}
                className={`p-5 rounded-3xl border transition-all flex items-start gap-4 ${
                  badge.obtenu
                    ? 'ql-card border-[#F59E0B]/40'
                    : 'bg-[var(--ql-panel)] border-white/10 opacity-70'
                }`}
              >
                <div
                  className={`w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 border ${
                    badge.obtenu
                      ? 'bg-[#F59E0B]/15 border-[#FBBF24]/45 text-[#FBBF24]'
                      : 'bg-white/5 border-white/10 text-slate-500'
                  }`}
                >
                  {badge.obtenu ? <Award className="w-6 h-6" /> : <Lock className="w-5 h-5" />}
                </div>

                <div className="min-w-0 flex-1 space-y-1.5">
                  <div className="flex flex-wrap items-center justify-between gap-1">
                    <h3 className="text-sm font-bold text-white truncate">{badge.nom}</h3>
                    <Badge variant={badge.obtenu ? 'warning' : 'default'} size="sm">
                      {badge.obtenu ? 'Débloqué' : 'Verrouillé'}
                    </Badge>
                  </div>
                  <p className="text-xs text-slate-300 leading-relaxed">{badge.description}</p>
                  {badge.obtenu && badge.dateObtention && (
                    <span className="inline-flex items-center gap-1 text-[10px] text-[#10B981] font-semibold">
                      <CheckCircle2 className="w-3 h-3" /> Obtenu le {formatDate(badge.dateObtention)}
                    </span>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* 2b. Collection de clés de jeu */}
      <div className="space-y-4">
        <h2 className="text-lg font-black text-white flex items-center gap-2">
          <KeyRound className="w-5 h-5 text-[#22D3EE]" />
          <span>Collection de clés ({summary.clesBalance})</span>
        </h2>

        {summary.clesCatalogue.length === 0 ? (
          <div className="p-8 rounded-3xl ql-card text-center text-xs text-slate-400">
            Aucune clé obtenue pour le moment : valide des salles et des défis pour en gagner.
          </div>
        ) : (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            {summary.clesCatalogue.map((cle) => (
              <div
                key={cle.idCle}
                className={`p-4 rounded-2xl border flex items-center gap-3 ${
                  cle.solde > 0 ? 'ql-card border-[#22D3EE]/40' : 'bg-[var(--ql-panel)] border-white/10 opacity-70'
                }`}
              >
                <div className={`w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border ${
                  cle.solde > 0 ? 'bg-[#06B6D4]/15 border-[#22D3EE]/40 text-[#22D3EE]' : 'bg-white/5 border-white/10 text-slate-500'
                }`}>
                  <KeyRound className="w-5 h-5" />
                </div>
                <div className="min-w-0 flex-1">
                  <p className="text-sm font-bold text-white truncate">{cle.nomCle}</p>
                  <p className="text-[11px] text-slate-400 truncate">{cle.descriptionCle || cle.codeCle}</p>
                  <p className="text-[10px] text-slate-500">
                    {cle.obtenues} obtenue(s) · {cle.consommees} utilisée(s)
                  </p>
                </div>
                <span className="text-lg font-black text-[#22D3EE]">{cle.solde}</span>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* 3. Historique XP & Étoiles */}
      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div className="p-6 rounded-3xl ql-card space-y-4">
          <h3 className="text-sm font-black text-white flex items-center gap-2">
            <Zap className="w-4 h-4 text-[#22D3EE]" />
            <span>Historique d'expérience XP</span>
          </h3>
          {summary.xpHistory.length === 0 ? (
            <p className="text-xs text-slate-400">Aucune transaction XP enregistrée.</p>
          ) : (
            <div className="space-y-2.5">
              {summary.xpHistory.map((item) => (
                <div
                  key={item.idTransactionXP}
                  className="p-3 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-3 text-xs"
                >
                  <div className="min-w-0">
                    <p className="font-bold text-white truncate">{item.motif}</p>
                    <span className="text-[10px] text-slate-400 flex items-center gap-1 mt-0.5">
                      <Clock className="w-3 h-3" /> {formatDate(item.date)}
                    </span>
                  </div>
                  <span className="font-extrabold text-[#10B981] shrink-0">
                    +{item.montantXP} XP
                  </span>
                </div>
              ))}
            </div>
          )}
        </div>

        <div className="p-6 rounded-3xl ql-card space-y-4">
          <h3 className="text-sm font-black text-white flex items-center gap-2">
            <Sparkles className="w-4 h-4 text-[#FBBF24]" />
            <span>Mouvements d'étoiles</span>
          </h3>
          {summary.starsHistory.length === 0 ? (
            <p className="text-xs text-slate-400">Aucun mouvement d'étoiles enregistré.</p>
          ) : (
            <div className="space-y-2.5">
              {summary.starsHistory.map((item) => {
                const isGain = item.typeTransaction === 'GAIN'
                return (
                  <div
                    key={item.idTransaction}
                    className="p-3 rounded-2xl bg-white/5 border border-white/10 flex items-center justify-between gap-3 text-xs"
                  >
                    <div className="min-w-0">
                      <p className="font-bold text-white truncate">{item.motif}</p>
                      <span className="text-[10px] text-slate-400 flex items-center gap-1 mt-0.5">
                        <Clock className="w-3 h-3" /> {formatDate(item.dateTransaction)}
                      </span>
                    </div>
                    <span
                      className={`font-extrabold shrink-0 ${
                        isGain ? 'text-[#FBBF24]' : 'text-rose-400'
                      }`}
                    >
                      {isGain ? `+${item.nombre}` : `-${item.nombre}`} ⭐
                    </span>
                  </div>
                )
              })}
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
