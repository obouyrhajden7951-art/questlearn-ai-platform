import React, { useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { apiClient } from '@/services/api'
import { Badge } from '@/components/ui/Badge'
import { StudentLoadingScreen } from '@/components/characters/StudentLoadingScreen'
import { BookOpen, Layers, Users, ArrowRight } from 'lucide-react'

interface StudentGroupItem {
  idGroupe: number
  nomGroupe: string
  descriptionGroupe?: string | null
  statutGroupe: string
  cours?: { idCours: number; titreCours: string; descriptionCours?: string | null } | null
  coursAssocies?: Array<{ idCours: number; titreCours: string; statutCours: string }>
  parcours?: { idParcours: number; nomParcours: string; descriptionParcours?: string | null } | null
  membres?: Array<{ idUtilisateur: number; nomUtilisateur: string; prenomUtilisateur: string }>
}

export const StudentGroupsView: React.FC = () => {
  const navigate = useNavigate()
  const [groupes, setGroupes] = useState<StudentGroupItem[]>([])
  const [loading, setLoading] = useState(true)

  useEffect(() => {
    const load = async () => {
      setLoading(true)
      try {
        const res = await apiClient.get<{ groupes?: StudentGroupItem[] }>('/etudiant/mes-groupes')
        setGroupes(Array.isArray(res.data.groupes) ? res.data.groupes : [])
      } catch {
        setGroupes([])
      } finally {
        setLoading(false)
      }
    }
    void load()
  }, [])

  if (loading) {
    return <StudentLoadingScreen guide="male" message="Chargement de tes groupes pédagogiques..." />
  }

  return (
    <div className="space-y-6 animate-fadeIn">
      <div>
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#6366F1]/15 border border-[#6366F1]/35 text-[#A5B4FC] text-xs font-bold mb-2">
          <Users className="w-3.5 h-3.5" />
          <span>Cohortes & Équipes</span>
        </div>
        <h1 className="text-2xl sm:text-3xl font-black text-white tracking-tight">Mes groupes</h1>
        <p className="text-xs sm:text-sm text-slate-400 mt-1">
          Retrouve tous les groupes auxquels tu es affecté, leurs cours associés et tes coéquipiers.
        </p>
      </div>

      {groupes.length === 0 ? (
        <div className="p-10 rounded-3xl ql-card text-center space-y-2 text-slate-300">
          <Users className="w-10 h-10 mx-auto text-slate-500" />
          <p className="text-sm font-bold text-white">Aucun groupe actif pour le moment</p>
          <p className="text-xs text-slate-400">
            Un administrateur t’affectera prochainement à un groupe pour accéder aux cours et quêtes.
          </p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
          {groupes.map((g) => (
            <div key={g.idGroupe} className="p-6 rounded-3xl ql-card space-y-4">
              <div className="flex items-start justify-between gap-2">
                <div>
                  <h2 className="text-lg font-black text-white">{g.nomGroupe}</h2>
                  {g.descriptionGroupe && <p className="text-xs text-slate-400 mt-1">{g.descriptionGroupe}</p>}
                </div>
                <Badge variant="success" size="sm">
                  {g.statutGroupe}
                </Badge>
              </div>

              {g.parcours && (
                <div className="p-3 rounded-2xl bg-white/5 border border-white/10 text-xs text-slate-200 flex items-center gap-2">
                  <Layers className="w-4 h-4 text-[#A78BFA] shrink-0" />
                  <span>Parcours : <strong>{g.parcours.nomParcours}</strong></span>
                </div>
              )}

              <div className="space-y-2">
                <p className="text-[11px] font-bold uppercase tracking-wider text-[#22D3EE] flex items-center gap-1.5">
                  <BookOpen className="w-3.5 h-3.5" /> Cours autorisés
                </p>
                <div className="flex flex-wrap gap-2">
                  {(g.coursAssocies && g.coursAssocies.length > 0 ? g.coursAssocies : g.cours ? [g.cours] : []).map((c) => (
                    <button
                      type="button"
                      key={c.idCours}
                      onClick={() => navigate(`/student/courses/${c.idCours}`)}
                      className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#06B6D4]/15 border border-[#22D3EE]/35 text-xs font-bold text-white hover:bg-[#06B6D4]/25 cursor-pointer"
                    >
                      <span>{c.titreCours}</span>
                      <ArrowRight className="w-3 h-3 text-[#22D3EE]" />
                    </button>
                  ))}
                </div>
              </div>

              {g.membres && g.membres.length > 0 && (
                <div className="pt-3 border-t border-white/10">
                  <p className="text-[11px] font-bold text-slate-400 mb-2">
                    Camarades ({g.membres.length})
                  </p>
                  <div className="flex flex-wrap gap-1.5">
                    {g.membres.map((m) => (
                      <span key={m.idUtilisateur} className="px-2.5 py-1 rounded-lg bg-white/5 text-[11px] text-slate-300">
                        {m.prenomUtilisateur} {m.nomUtilisateur}
                      </span>
                    ))}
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
