import { useCallback, useEffect, useState } from 'react'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { StatCard } from '@/components/ui/StatCard'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { apiClient } from '@/services/api'
import { BarChart3, TrendingUp, Users, Award, Download, AlertTriangle, Loader2, BookOpen, DoorOpen } from 'lucide-react'

interface GlobalStats {
  etudiants_actifs: number
  taux_reussite_global: number
  score_moyen_global: number
  tentatives_total: number
  defis_reussis: number
  defis_echoues: number
  salles?: number
}

export const AdminStatisticsView = () => {
  const [global, setGlobal] = useState<GlobalStats | null>(null)
  const [challenges, setChallenges] = useState<any>(null)
  const [blocked, setBlocked] = useState<any[]>([])
  const [salles, setSalles] = useState<any[]>([])
  const [chapitres, setChapitres] = useState<any[]>([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState('')
  const [exporting, setExporting] = useState<string | null>(null)

  const load = useCallback(async () => {
    setLoading(true)
    setError('')
    try {
      const [g, ch, b, s, c] = await Promise.all([
        apiClient.get('/admin/statistics/global'),
        apiClient.get('/admin/statistics/challenges'),
        apiClient.get('/admin/statistics/blocked-students'),
        apiClient.get('/admin/statistics/rooms'),
        apiClient.get('/admin/statistics/chapters'),
      ])
      setGlobal(g.data?.data ?? null)
      setChallenges(ch.data?.data ?? null)
      setBlocked(Array.isArray(b.data?.data) ? b.data.data : [])
      setSalles(Array.isArray(s.data?.data) ? s.data.data : [])
      setChapitres(Array.isArray(c.data?.data) ? c.data.data : [])
    } catch {
      setError('Impossible de charger les statistiques depuis le serveur.')
    } finally {
      setLoading(false)
    }
  }, [])

  useEffect(() => {
    void load()
  }, [load])

  const exporter = async (type: string) => {
    if (exporting) return
    setExporting(type)
    setError('')
    try {
      const res = await apiClient.get('/admin/statistics/export', { params: { type }, responseType: 'blob' })
      const url = URL.createObjectURL(res.data as Blob)
      const link = document.createElement('a')
      link.href = url
      link.download = `questlearn_${type}.csv`
      document.body.appendChild(link)
      link.click()
      link.remove()
      URL.revokeObjectURL(url)
    } catch {
      setError("L'export CSV a échoué.")
    } finally {
      setExporting(null)
    }
  }

  if (loading) {
    return (
      <div className="flex items-center justify-center gap-3 p-16 text-sm text-gray-500">
        <Loader2 className="w-5 h-5 animate-spin" /> Chargement des statistiques réelles…
      </div>
    )
  }

  const defisDifficiles: any[] = challenges?.defis_plus_difficiles ?? []

  return (
    <div className="space-y-8">
      <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Statistiques & Métriques Globales</h1>
          <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
            Résultats réels par étudiant, groupe, chapitre et salle, calculés côté Laravel.
          </p>
        </div>
        <div className="flex flex-wrap gap-2">
          {(['etudiants', 'groupes', 'defis', 'salles', 'tentatives'] as const).map((type) => (
            <Button
              key={type}
              size="sm"
              variant="outline"
              onClick={() => void exporter(type)}
              disabled={exporting !== null}
              leftIcon={exporting === type ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <Download className="w-3.5 h-3.5" />}
            >
              CSV {type}
            </Button>
          ))}
        </div>
      </div>

      {error && (
        <div className="flex items-center justify-between gap-3 rounded-xl bg-rose-50 p-3 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">
          <span className="flex items-center gap-2"><AlertTriangle className="w-4 h-4" /> {error}</span>
          <button type="button" className="font-bold underline cursor-pointer" onClick={() => void load()}>Réessayer</button>
        </div>
      )}

      <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <StatCard
          title="Taux de Réussite Global"
          value={`${Number(global?.taux_reussite_global ?? 0).toFixed(1)}%`}
          subtitle="Tentatives terminées"
          icon={<TrendingUp className="w-5 h-5 text-[#10B981]" />}
          glow="primary"
        />
        <StatCard
          title="Score Moyen Défi"
          value={`${Number(global?.score_moyen_global ?? 0).toFixed(1)} / 10`}
          subtitle="Correction serveur"
          icon={<Award className="w-5 h-5 text-[#F59E0B]" />}
          glow="warning"
        />
        <StatCard
          title="Étudiants Actifs"
          value={String(global?.etudiants_actifs ?? 0)}
          subtitle={`${global?.tentatives_total ?? 0} tentative(s)`}
          icon={<Users className="w-5 h-5 text-[#06B6D4]" />}
        />
        <StatCard
          title="Défis Réussis / Échoués"
          value={`${global?.defis_reussis ?? 0} / ${global?.defis_echoues ?? 0}`}
          subtitle="Toutes tentatives terminées"
          icon={<BarChart3 className="w-5 h-5 text-[#8B5CF6]" />}
        />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card className="space-y-4">
          <CardHeader>
            <CardTitle className="flex items-center gap-2"><AlertTriangle className="w-4 h-4 text-[#F59E0B]" /> Défis les plus difficiles</CardTitle>
            <CardDescription>Taux d'échec (minimum 2 tentatives terminées)</CardDescription>
          </CardHeader>
          <CardContent className="space-y-3 p-0">
            {defisDifficiles.length === 0 ? (
              <p className="text-xs text-gray-500">Pas encore assez de tentatives pour classer les défis.</p>
            ) : (
              defisDifficiles.slice(0, 6).map((defi) => (
                <div key={defi.idDefi} className="space-y-1">
                  <div className="flex items-center justify-between gap-2 text-xs">
                    <span className="font-semibold text-gray-800 dark:text-gray-100 truncate">{defi.titreDefi}</span>
                    <span className="text-gray-500 shrink-0">{Number(defi.taux_echec ?? 0).toFixed(1)}% échec</span>
                  </div>
                  <ProgressBar value={Number(defi.taux_echec ?? 0)} variant="warning" size="sm" />
                </div>
              ))
            )}
          </CardContent>
        </Card>

        <Card className="space-y-4">
          <CardHeader>
            <CardTitle className="flex items-center gap-2"><AlertTriangle className="w-4 h-4 text-rose-500" /> Étudiants bloqués</CardTitle>
            <CardDescription>3 échecs ou plus sur un défi, sans réussite ultérieure</CardDescription>
          </CardHeader>
          <CardContent className="space-y-2 p-0">
            {blocked.length === 0 ? (
              <p className="text-xs text-gray-500">Aucun étudiant bloqué détecté.</p>
            ) : (
              blocked.slice(0, 6).map((row, index) => (
                <div key={`${row.idUtilisateur}-${row.idDefi}-${index}`} className="flex items-center justify-between gap-2 rounded-xl border border-gray-100 p-2.5 text-xs dark:border-white/10">
                  <div className="min-w-0">
                    <p className="font-semibold text-gray-800 dark:text-gray-100 truncate">{row.prenomUtilisateur} {row.nomUtilisateur}</p>
                    <p className="text-[11px] text-gray-500 truncate">{row.titreDefi} · {row.nomSalle}</p>
                  </div>
                  <Badge variant="danger" size="sm">{row.nb_echecs} échec(s)</Badge>
                </div>
              ))
            )}
          </CardContent>
        </Card>
      </div>

      <Card className="space-y-4">
        <CardHeader>
          <CardTitle className="flex items-center gap-2"><BookOpen className="w-4 h-4 text-[#06B6D4]" /> Progression par chapitre</CardTitle>
          <CardDescription>Chapitres terminés, en cours et verrouillés par étudiant</CardDescription>
        </CardHeader>
        <CardContent className="overflow-x-auto p-0">
          <table className="w-full text-left text-xs">
            <thead className="text-gray-500">
              <tr>
                <th className="py-2 pr-4">Cours / Chapitre</th>
                <th className="py-2 pr-4">Étudiants</th>
                <th className="py-2 pr-4">Terminés</th>
                <th className="py-2 pr-4">En cours</th>
                <th className="py-2">Verrouillés</th>
              </tr>
            </thead>
            <tbody>
              {chapitres.map((ch) => (
                <tr key={ch.idChapitre} className="border-t border-gray-100 dark:border-white/10">
                  <td className="py-2 pr-4">
                    <span className="font-semibold text-gray-800 dark:text-gray-100">{ch.titreChapitre}</span>
                    <span className="block text-[11px] text-gray-500">{ch.titreCours}</span>
                  </td>
                  <td className="py-2 pr-4">{ch.nb_etudiants}</td>
                  <td className="py-2 pr-4 text-emerald-600">{ch.nb_termines}</td>
                  <td className="py-2 pr-4 text-amber-600">{ch.nb_en_cours}</td>
                  <td className="py-2 text-gray-500">{ch.nb_verrouilles}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </CardContent>
      </Card>

      <Card className="space-y-4">
        <CardHeader>
          <CardTitle className="flex items-center gap-2"><DoorOpen className="w-4 h-4 text-[#8B5CF6]" /> Résultats par salle de jeu</CardTitle>
          <CardDescription>Salles validées, en cours et disponibles</CardDescription>
        </CardHeader>
        <CardContent className="space-y-3 p-0">
          {salles.length === 0 ? (
            <p className="text-xs text-gray-500">Aucune salle enregistrée.</p>
          ) : (
            salles.slice(0, 12).map((salle) => {
              const total = Number(salle.nb_etudiants ?? 0)
              const validees = Number(salle.nb_validees ?? 0)
              const pct = total > 0 ? Math.round((validees / total) * 100) : 0
              return (
                <div key={salle.idSalle} className="space-y-1">
                  <div className="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <span className="font-semibold text-gray-800 dark:text-gray-100">
                      {salle.nomSalle}
                      {salle.titreChapitre ? <span className="text-gray-500 font-normal"> · {salle.titreChapitre}</span> : null}
                    </span>
                    <span className="text-gray-500">
                      {validees}/{total} validée(s) · {salle.nb_en_cours ?? 0} en cours · score moyen {salle.score_moyen != null ? Number(salle.score_moyen).toFixed(1) : '—'}/10
                    </span>
                  </div>
                  <ProgressBar value={pct} variant={pct >= 100 ? 'success' : pct > 0 ? 'accent' : 'primary'} size="sm" showValue />
                </div>
              )
            })
          )}
        </CardContent>
      </Card>
    </div>
  )
}
