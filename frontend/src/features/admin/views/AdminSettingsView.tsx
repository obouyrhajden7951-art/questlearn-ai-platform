import { useState } from 'react'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Switch } from '@/components/ui/Switch'
import { Input } from '@/components/ui/Input'
import { Select } from '@/components/ui/Select'
import { Alert } from '@/components/ui/Alert'
import { Settings, ShieldCheck, Database, Save, RotateCcw } from 'lucide-react'

export const AdminSettingsView = () => {
  const [useMock, setUseMock] = useState(true)
  const [autoRemediation, setAutoRemediation] = useState(true)
  const [starsGrant, setStarsGrant] = useState('5')
  const [maxFailedAttempts, setMaxFailedAttempts] = useState('3')
  const [isSaved, setIsSaved] = useState(false)

  const handleSave = () => {
    setIsSaved(true)
    setTimeout(() => setIsSaved(false), 3000)
  }

  return (
    <div className="space-y-6 max-w-4xl">
      <div>
        <h1 className="text-2xl font-black text-[#0F172A] dark:text-white">Paramètres Généraux de la Plateforme</h1>
        <p className="text-sm text-gray-500 dark:text-gray-400 mt-1">
          Configuration des règles de gestion, politiques de gamification et connectivité backend.
        </p>
      </div>

      {isSaved && (
        <Alert variant="success" title="Modifications enregistrées">
          Les paramètres ont été mis à jour avec succès dans la configuration locale.
        </Alert>
      )}

      <Card className="space-y-6">
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <Database className="w-5 h-5 text-[#2F6BFF]" />
            <span>Connectivité & Moteur de Données</span>
          </CardTitle>
          <CardDescription>Gestion du basculement entre Mock Data et API REST Laravel</CardDescription>
        </CardHeader>
        <CardContent className="space-y-4 p-0">
          <Switch
            label="Moteur Mock Data Actif"
            description="Simule les réponses de l'API Laravel Sanctum sans nécessiter la base de données locale"
            checked={useMock}
            onChange={setUseMock}
          />
          <Input
            label="URL de Base de l'API Backend"
            defaultValue="http://localhost/projet_document/public/api"
            helperText="Point d'entrée des routes REST Laravel"
          />
        </CardContent>
      </Card>

      <Card className="space-y-6">
        <CardHeader>
          <CardTitle className="flex items-center gap-2">
            <ShieldCheck className="w-5 h-5 text-[#F59E0B]" />
            <span>Règles de Gamification & Pédagogie (RG-59 & RG-67)</span>
          </CardTitle>
          <CardDescription>Paramètres de dotation et seuils d'alerte automatique</CardDescription>
        </CardHeader>
        <CardContent className="grid grid-cols-1 sm:grid-cols-2 gap-4 p-0">
          <Input
            label="Dotation Initiale d'Étoiles"
            type="number"
            value={starsGrant}
            onChange={(e) => setStarsGrant(e.target.value)}
            helperText="Capital d'étoiles offert à chaque nouvel étudiant"
          />
          <Input
            label="Seuil d'Échecs Déclenchant l'Alerte"
            type="number"
            value={maxFailedAttempts}
            onChange={(e) => setMaxFailedAttempts(e.target.value)}
            helperText="Nombre d'échecs avant notification admin automatique"
          />
          <div className="sm:col-span-2 pt-2">
            <Switch
              label="Remédiation IA Automatique"
              description="Permet à Ada d'adapter dynamiquement les indices selon le niveau de charge cognitive"
              checked={autoRemediation}
              onChange={setAutoRemediation}
            />
          </div>
        </CardContent>
      </Card>

      <div className="flex items-center justify-end gap-3 pt-4">
        <Button variant="ghost" leftIcon={<RotateCcw className="w-4 h-4" />}>
          Réinitialiser
        </Button>
        <Button variant="primary" onClick={handleSave} leftIcon={<Save className="w-4 h-4" />}>
          Enregistrer les paramètres
        </Button>
      </div>
    </div>
  )
}
