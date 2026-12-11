import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { StatCard } from '@/components/ui/StatCard'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { AIAnalysisIndicator } from '@/components/ai/AIAnalysisIndicator'
import { AISuggestionCard } from '@/components/ai/AISuggestionCard'
import { Sparkles, AlertTriangle, Activity, Brain, CheckCircle2 } from 'lucide-react'

export const AdminAiAnalysisView = () => {
  return (
    <div className="space-y-8">
      <div>
        <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#06B6D4]/15 border border-[#06B6D4]/30 text-[#06B6D4] text-xs font-bold uppercase tracking-wider mb-2">
          <Sparkles className="w-3.5 h-3.5" /> Moteur d'Adaptabilité Pédagogique
        </div>
        <h1 className="text-2xl sm:text-3xl font-black text-[#0F172A] dark:text-white">
          Analyses Cognitives & Remédiation IA
        </h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Détection anticipée du décrochage, charge mentale estimée et alertes automatiques après 3 échecs.
        </p>
      </div>

      <div className="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <StatCard
          title="Charge Cognitive Moyenne"
          value="Modérée"
          subtitle="Indicateur global 64%"
          icon={<Brain className="w-5 h-5 text-[#06B6D4]" />}
          glow="accent"
        />
        <StatCard
          title="Taux de Rétention"
          value="91.4%"
          subtitle="Après remédiation par indices"
          icon={<Activity className="w-5 h-5 text-[#10B981]" />}
          trend={{ value: '+4.2% ce mois', isPositive: true }}
        />
        <StatCard
          title="Alertes Décrochage (3 Échecs)"
          value="1 Cas"
          subtitle="Lucas Martin (Défi AES)"
          icon={<AlertTriangle className="w-5 h-5 text-[#EF4444]" />}
          glow="warning"
        />
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <Card className="space-y-4">
          <CardHeader>
            <CardTitle className="flex items-center justify-between">
              <span>Alertes Administratives Actives</span>
              <Badge variant="danger">1 en attente</Badge>
            </CardTitle>
            <CardDescription>
              Étudiants ayant échoué 3 fois consécutives sur une même étape (Règle RG-67)
            </CardDescription>
          </CardHeader>
          <CardContent className="space-y-3 p-0">
            <div className="p-4 rounded-xl border border-[#EF4444]/30 bg-[#EF4444]/5 flex items-start justify-between gap-3">
              <div>
                <p className="text-xs font-bold text-[#0F172A] dark:text-white">Lucas Martin — Promo 2026</p>
                <p className="text-xs text-gray-500 mt-0.5">Échec sur le défi QCM : 'Cryptographie Asymétrique'</p>
                <div className="mt-2 flex items-center gap-2">
                  <AIAnalysisIndicator difficulty="CRITIQUE" />
                </div>
              </div>
              <Button variant="danger" size="sm">
                Débloquer manuellement
              </Button>
            </div>
          </CardContent>
        </Card>

        <Card className="space-y-4">
          <CardHeader>
            <CardTitle>Recommandations Pédagogiques Générées</CardTitle>
            <CardDescription>Actions correctives formulées par Ada IA</CardDescription>
          </CardHeader>
          <CardContent className="p-0">
            <AISuggestionCard
              title="Ajustement de difficulté recommandé"
              recommendation="Proposer un premier indice gratuit sur le Chapitre 2 pour la cohorte Licence Informatique."
              reason="Temps moyen de réponse supérieur à 180s sur la question 4"
              actionLabel="Appliquer le paramètre"
            />
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
