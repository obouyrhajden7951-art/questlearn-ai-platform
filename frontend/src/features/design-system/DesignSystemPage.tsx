import { useState } from 'react'
import { Button } from '@/components/ui/Button'
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/Card'
import { Badge } from '@/components/ui/Badge'
import { Input } from '@/components/ui/Input'
import { PasswordInput } from '@/components/ui/PasswordInput'
import { Textarea } from '@/components/ui/Textarea'
import { Select } from '@/components/ui/Select'
import { SearchInput } from '@/components/ui/SearchInput'
import { Checkbox } from '@/components/ui/Checkbox'
import { Radio } from '@/components/ui/Radio'
import { Switch } from '@/components/ui/Switch'
import { Tabs } from '@/components/ui/Tabs'
import { Breadcrumb } from '@/components/ui/Breadcrumb'
import { Dropdown } from '@/components/ui/Dropdown'
import { Pagination } from '@/components/ui/Pagination'
import { Avatar } from '@/components/ui/Avatar'
import { Tooltip } from '@/components/ui/Tooltip'
import { ProgressBar } from '@/components/ui/ProgressBar'
import { CircularProgress } from '@/components/ui/CircularProgress'
import { Divider } from '@/components/ui/Divider'
import { Skeleton } from '@/components/ui/Skeleton'
import { EmptyState } from '@/components/ui/EmptyState'
import { Alert } from '@/components/ui/Alert'
import { Toast } from '@/components/ui/Toast'
import { Modal } from '@/components/ui/Modal'
import { ConfirmationDialog } from '@/components/ui/ConfirmationDialog'
import { Drawer } from '@/components/ui/Drawer'
import { DataTable, TableActions } from '@/components/ui/DataTable'
import { StatCard } from '@/components/ui/StatCard'

// Gamification components
import { XPBadge } from '@/components/gamification/XPBadge'
import { StarRating } from '@/components/gamification/StarRating'
import { LevelBadge } from '@/components/gamification/LevelBadge'
import { AchievementBadge } from '@/components/gamification/AchievementBadge'
import { MissionCard } from '@/components/gamification/MissionCard'
import { ChallengeCard } from '@/components/gamification/ChallengeCard'
import { LockedCard } from '@/components/gamification/LockedCard'
import { UnlockedCard } from '@/components/gamification/UnlockedCard'
import { RewardCard } from '@/components/gamification/RewardCard'

// Learning components
import { CourseCard } from '@/components/learning/CourseCard'
import { ChapterCard } from '@/components/learning/ChapterCard'
import { LessonCard } from '@/components/learning/LessonCard'
import { LearningProgress } from '@/components/learning/LearningProgress'
import { SkillProgress } from '@/components/learning/SkillProgress'
import { ResourceCard } from '@/components/learning/ResourceCard'

// AI components
import { AIAvatar } from '@/components/ai/AIAvatar'
import { AIMessage } from '@/components/ai/AIMessage'
import { AISuggestionCard } from '@/components/ai/AISuggestionCard'
import { AIAnalysisIndicator } from '@/components/ai/AIAnalysisIndicator'
import { AILoadingAnimation } from '@/components/ai/AILoadingAnimation'

import { useThemeStore } from '@/stores/useThemeStore'
import {
  Sun,
  Moon,
  Sparkles,
  Gamepad2,
  MoreVertical,
  Edit,
  Trash2,
  Check,
  Star,
  Swords,
  BookOpen,
  Bot,
  Layers,
} from 'lucide-react'

export const DesignSystemPage = () => {
  const { theme, toggleTheme } = useThemeStore()

  // Interactive UI states
  const [activeTab, setActiveTab] = useState('all')
  const [searchVal, setSearchVal] = useState('')
  const [switchVal, setSwitchVal] = useState(true)
  const [checkVal, setCheckVal] = useState(true)
  const [radioVal, setRadioVal] = useState('opt1')
  const [currentPage, setCurrentPage] = useState(1)
  const [interactiveStars, setInteractiveStars] = useState(4)
  const [rewardClaimed, setRewardClaimed] = useState(false)
  const [buttonLoading, setButtonLoading] = useState(false)

  // Overlay states
  const [isModalOpen, setIsModalOpen] = useState(false)
  const [isConfirmOpen, setIsConfirmOpen] = useState(false)
  const [isDrawerOpen, setIsDrawerOpen] = useState(false)
  const [toastList, setToastList] = useState<{ id: string; title: string; message: string; variant: 'info' | 'success' | 'warning' | 'error' }[]>([])

  const triggerToast = (variant: 'info' | 'success' | 'warning' | 'error') => {
    const id = String(Date.now())
    const title = `Notification ${variant.toUpperCase()}`
    const message = `Ceci est un composant Toast de test pour QuestLearn AI (${theme} mode).`
    setToastList((prev) => [...prev, { id, title, message, variant }])
    setTimeout(() => {
      setToastList((prev) => prev.filter((t) => t.id !== id))
    }, 4000)
  }

  // Sample Table data
  const sampleTableData = [
    { id: 1, nom: 'Alex Dupont', role: 'ETUDIANT', groupe: 'Promo Cyber 2026', etoiles: 5, progression: 65 },
    { id: 2, nom: 'Sara Benali', role: 'ETUDIANT', groupe: 'Promo Cyber 2026', etoiles: 8, progression: 92 },
    { id: 3, nom: 'Admin Système', role: 'ADMIN', groupe: 'Superviseurs', etoiles: 0, progression: 100 },
  ]

  return (
    <div className="space-y-12 pb-16">
      {/* Toast container */}
      <div className="fixed top-20 right-4 z-50 space-y-2 pointer-events-auto">
        {toastList.map((t) => (
          <Toast
            key={t.id}
            id={t.id}
            title={t.title}
            message={t.message}
            variant={t.variant}
            onClose={(id) => setToastList((prev) => prev.filter((item) => item.id !== id))}
          />
        ))}
      </div>

      {/* Hero Header */}
      <div className="flex flex-col md:flex-row md:items-center justify-between gap-6 border-b border-[#E2E6F0] dark:border-[#252D4A] pb-8">
        <div>
          <div className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#6C63FF]/15 border border-[#6C63FF]/30 text-[#6C63FF] dark:text-[#8B5CF6] text-xs font-bold uppercase tracking-wider mb-3">
            <Sparkles className="w-3.5 h-3.5 text-[#22D3EE]" /> Phase 1 — Vitrine Design System
          </div>
          <h1 className="text-3xl sm:text-4xl font-black text-[#20243A] dark:text-white tracking-tight">
            QUESTLEARN AI — FUTURE OF LEARNING
          </h1>
          <p className="text-sm sm:text-base text-gray-600 dark:text-gray-400 mt-1 max-w-3xl">
            Bibliothèque de composants UI réutilisables, accessibles et harmonisés entre l'espace Administrateur,
            l'espace Étudiant, les Cours et l'Escape Game pédagogique.
          </p>
        </div>

        {/* Global Theme Switcher */}
        <div className="flex items-center gap-3">
          <Button
            variant="secondary"
            size="md"
            onClick={toggleTheme}
            leftIcon={theme === 'dark' ? <Sun className="w-4 h-4 text-[#F59E0B]" /> : <Moon className="w-4 h-4 text-[#6C63FF]" />}
          >
            Mode : {theme === 'dark' ? 'Sombre (Dark)' : 'Clair (Light)'}
          </Button>
        </div>
      </div>

      {/* Navigation Tabs for Categories */}
      <Tabs
        activeTab={activeTab}
        onChange={setActiveTab}
        variant="pills"
        tabs={[
          { id: 'all', label: 'Vue Globale' },
          { id: 'brand', label: '1. Couleurs & Typo' },
          { id: 'ui', label: '2. UI Kit & Formulaires' },
          { id: 'gamification', label: '3. Gamification' },
          { id: 'learning', label: '4. Apprentissage' },
          { id: 'ai', label: '5. Intelligence Artificielle' },
        ]}
      />

      {/* SECTION 1: IDENTITÉ, COULEURS & TYPOGRAPHIE */}
      {(activeTab === 'all' || activeTab === 'brand') && (
        <section className="space-y-6">
          <div className="flex items-center gap-3">
            <div className="p-2 rounded-xl bg-[#6C63FF]/15 text-[#6C63FF]">
              <Layers className="w-5 h-5" />
            </div>
            <div>
              <h2 className="text-xl font-bold text-[#20243A] dark:text-[#F1F3F9]">
                1. Palette de Couleurs & Typographie
              </h2>
              <p className="text-xs text-gray-500 dark:text-gray-400">
                Variables CSS centralisées avec contraste testé en Light & Dark Mode
              </p>
            </div>
          </div>

          {/* Color Swatches Grid */}
          <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            {[
              { label: 'Primary', hex: '#6C63FF', bg: 'bg-[#6C63FF]', text: 'text-white' },
              { label: 'Secondary', hex: '#8B5CF6', bg: 'bg-[#8B5CF6]', text: 'text-white' },
              { label: 'Accent', hex: '#22D3EE', bg: 'bg-[#22D3EE]', text: 'text-[#101426]' },
              { label: 'Success', hex: '#22C55E', bg: 'bg-[#22C55E]', text: 'text-white' },
              { label: 'Warning', hex: '#F59E0B', bg: 'bg-[#F59E0B]', text: 'text-[#101426]' },
              { label: 'Danger', hex: '#EF4444', bg: 'bg-[#EF4444]', text: 'text-white' },
              { label: 'Surface Light', hex: '#FFFFFF', bg: 'bg-white border border-gray-300', text: 'text-[#20243A]' },
              { label: 'Background Light', hex: '#F6F7FB', bg: 'bg-[#F6F7FB] border border-gray-300', text: 'text-[#20243A]' },
              { label: 'Text Primary Light', hex: '#20243A', bg: 'bg-[#20243A]', text: 'text-white' },
              { label: 'Surface Dark', hex: '#191F35', bg: 'bg-[#191F35]', text: 'text-white' },
              { label: 'Background Dark', hex: '#101426', bg: 'bg-[#101426]', text: 'text-white' },
              { label: 'Border Dark', hex: '#252D4A', bg: 'bg-[#252D4A]', text: 'text-white' },
            ].map((c, idx) => (
              <div key={idx} className="p-3 rounded-2xl border border-[#E2E6F0] dark:border-[#252D4A] bg-white dark:bg-[#191F35] space-y-2">
                <div className={`h-12 w-full rounded-xl ${c.bg} flex items-center justify-center font-bold text-xs ${c.text}`}>
                  {c.hex}
                </div>
                <div className="text-center">
                  <p className="text-xs font-bold text-[#20243A] dark:text-[#F1F3F9]">{c.label}</p>
                </div>
              </div>
            ))}
          </div>

          {/* Typography Scale */}
          <Card className="space-y-4">
            <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Hiérarchie Typographique (Inter)</h4>
            <div className="space-y-3 divide-y divide-[#E2E6F0] dark:divide-[#252D4A]">
              <div className="flex flex-col sm:flex-row sm:items-baseline justify-between pt-2">
                <span className="text-3xl sm:text-4xl font-black text-[#20243A] dark:text-white">Titre Principal H1 — Escape Game 3D</span>
                <span className="text-xs text-gray-400">text-4xl • font-black</span>
              </div>
              <div className="flex flex-col sm:flex-row sm:items-baseline justify-between pt-3">
                <span className="text-2xl font-bold text-[#20243A] dark:text-white">Titre de Section H2 — Chapitre & Missions</span>
                <span className="text-xs text-gray-400">text-2xl • font-bold</span>
              </div>
              <div className="flex flex-col sm:flex-row sm:items-baseline justify-between pt-3">
                <span className="text-lg font-bold text-[#20243A] dark:text-[#F1F3F9]">Sous-titre H3 / Carte</span>
                <span className="text-xs text-gray-400">text-lg • font-bold</span>
              </div>
              <div className="flex flex-col sm:flex-row sm:items-baseline justify-between pt-3">
                <span className="text-sm text-gray-600 dark:text-gray-300">Paragraphe courant — Explication des règles de validation et d'auto-correction de la tentative.</span>
                <span className="text-xs text-gray-400">text-sm • regular</span>
              </div>
              <div className="flex flex-col sm:flex-row sm:items-baseline justify-between pt-3">
                <span className="text-xs font-bold uppercase tracking-wider text-gray-500">Label de formulaire / Badge statistique</span>
                <span className="text-xs text-gray-400">text-xs • uppercase tracking-wider</span>
              </div>
            </div>
          </Card>
        </section>
      )}

      {/* SECTION 2: UI KIT, BOUTONS, FORMULAIRES, OVERLAYS & TABLES */}
      {(activeTab === 'all' || activeTab === 'ui') && (
        <section className="space-y-8">
          <div className="flex items-center gap-3">
            <div className="p-2 rounded-xl bg-[#22D3EE]/15 text-[#06B6D4] dark:text-[#22D3EE]">
              <Layers className="w-5 h-5" />
            </div>
            <div>
              <h2 className="text-xl font-bold text-[#20243A] dark:text-[#F1F3F9]">
                2. Composants UI & Formulaires
              </h2>
              <p className="text-xs text-gray-500 dark:text-gray-400">
                Boutons, Champs de saisie, Navigation, Tableaux et Overlays interactifs
              </p>
            </div>
          </div>

          {/* Boutons Showcase */}
          <Card className="space-y-4">
            <div className="flex items-center justify-between">
              <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Variantes de Boutons</h4>
              <Button
                variant="ghost"
                size="sm"
                onClick={() => setButtonLoading((prev) => !prev)}
              >
                Basculer État Loading ({buttonLoading ? 'ON' : 'OFF'})
              </Button>
            </div>

            <div className="flex flex-wrap items-center gap-3">
              <Button variant="primary" size="md" isLoading={buttonLoading}>Primary Button</Button>
              <Button variant="secondary" size="md" isLoading={buttonLoading}>Secondary</Button>
              <Button variant="outline" size="md">Outline</Button>
              <Button variant="ghost" size="md">Ghost</Button>
              <Button variant="accent" size="md">Accent Game</Button>
              <Button variant="warning" size="md">Warning Gold</Button>
              <Button variant="danger" size="md">Danger</Button>
              <Button variant="primary" size="md" isIconOnly aria-label="Icon Button">
                <Check className="w-4 h-4" />
              </Button>
            </div>

            <div className="flex items-center gap-3 pt-2">
              <span className="text-xs text-gray-400">Tailles :</span>
              <Button variant="primary" size="sm">Small (sm)</Button>
              <Button variant="primary" size="md">Medium (md)</Button>
              <Button variant="primary" size="lg">Large (lg)</Button>
            </div>
          </Card>

          {/* Formulaires Showcase */}
          <Card className="space-y-6">
            <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Formulaires & Contrôles</h4>
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              <Input
                label="Champ Texte (Input)"
                placeholder="Entrez votre nom"
                helperText="Texte d'aide indicatif"
              />
              <PasswordInput
                label="Mot de Passe Sécurisé"
                placeholder="••••••••"
                helperText="Cliquez sur l'œil pour afficher/masquer"
              />
              <SearchInput
                label="Barre de Recherche"
                value={searchVal}
                onChange={(e) => setSearchVal(e.target.value)}
                onClear={() => setSearchVal('')}
                placeholder="Rechercher cours, défi, étape..."
              />
              <Select
                label="Sélecteur (Select)"
                options={[
                  { value: '1', label: 'Parcours 1 : Sécurité Applicative' },
                  { value: '2', label: 'Parcours 2 : Algorithmes & IA' },
                  { value: '3', label: 'Parcours 3 : Réseaux & Systèmes' },
                ]}
              />
              <Input
                label="Champ avec Erreur"
                defaultValue="adresse-invalide"
                error="Le format de l'e-mail est incorrect"
              />
              <Textarea
                label="Zone de Texte (Textarea)"
                placeholder="Rédigez la consigne pédagogique..."
                rows={2}
              />
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-6 pt-2 border-t border-[#E2E6F0] dark:border-[#252D4A]">
              <Checkbox
                label="Autoriser indices gradués"
                description="Déduit 1 étoile par indice"
                checked={checkVal}
                onChange={(e) => setCheckVal(e.target.checked)}
              />

              <div className="space-y-2">
                <Radio
                  name="demoRadio"
                  label="Option A (QCM Standard)"
                  checked={radioVal === 'opt1'}
                  onChange={() => setRadioVal('opt1')}
                />
                <Radio
                  name="demoRadio"
                  label="Option B (Défi Chronométré)"
                  checked={radioVal === 'opt2'}
                  onChange={() => setRadioVal('opt2')}
                />
              </div>

              <Switch
                label="Mode Sonore & Effets 3D"
                description="Active l'ambiance sonore"
                checked={switchVal}
                onChange={setSwitchVal}
              />
            </div>
          </Card>

          {/* Navigation & Badges Showcase */}
          <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <Card className="space-y-4">
              <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Navigation & Badges</h4>
              <Breadcrumb
                items={[
                  { label: 'Espace Étudiant', to: '/etudiant' },
                  { label: 'Escape Game', to: '/etudiant/escape-game' },
                  { label: 'Salle 1 : Cryptographie' },
                ]}
              />

              <div className="flex flex-wrap gap-2 pt-2">
                <Badge variant="default">Default</Badge>
                <Badge variant="primary">Primary</Badge>
                <Badge variant="secondary">Secondary</Badge>
                <Badge variant="accent">Accent</Badge>
                <Badge variant="success">Succès</Badge>
                <Badge variant="warning">Attention</Badge>
                <Badge variant="danger">Alerte</Badge>
              </div>

              <div className="flex items-center gap-4 pt-2">
                <Avatar name="Alex Dupont" size="md" status="online" />
                <Avatar name="Admin Superviseur" size="md" status="busy" />
                <Avatar name="Ada Bot" size="md" status="online" />
                <Tooltip content="Tooltip d'aide explicative" position="top">
                  <Badge variant="accent" className="cursor-help">Survolez-moi</Badge>
                </Tooltip>
              </div>
            </Card>

            <Card className="space-y-4">
              <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Barres de Progression & Pagination</h4>
              <ProgressBar value={75} label="Progression de la salle 3D" showValue variant="primary" />
              <ProgressBar value={40} label="Score Défi QCM" showValue variant="accent" />

              <div className="flex items-center justify-between pt-2">
                <div className="flex items-center gap-3">
                  <CircularProgress value={85} size={56} variant="primary" />
                  <CircularProgress value={60} size={56} variant="accent" />
                </div>
                <Pagination
                  currentPage={currentPage}
                  totalPages={5}
                  onPageChange={setCurrentPage}
                />
              </div>
            </Card>
          </div>

          {/* Overlays / Modales / Dialogues */}
          <Card className="space-y-4">
            <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Fenêtres Modales, Drawers & Toasts</h4>
            <div className="flex flex-wrap items-center gap-3">
              <Button variant="primary" size="sm" onClick={() => setIsModalOpen(true)}>
                Ouvrir Modale
              </Button>
              <Button variant="danger" size="sm" onClick={() => setIsConfirmOpen(true)}>
                Ouvrir Dialogue Confirmation
              </Button>
              <Button variant="secondary" size="sm" onClick={() => setIsDrawerOpen(true)}>
                Ouvrir Tiroir (Drawer)
              </Button>

              <div className="flex items-center gap-2 pl-4 border-l border-[#E2E6F0] dark:border-[#252D4A]">
                <Button variant="ghost" size="sm" onClick={() => triggerToast('success')}>Toast Succès</Button>
                <Button variant="ghost" size="sm" onClick={() => triggerToast('error')}>Toast Erreur</Button>
                <Button variant="ghost" size="sm" onClick={() => triggerToast('warning')}>Toast Warning</Button>
              </div>
            </div>
          </Card>

          {/* DataTable Showcase */}
          <div className="space-y-2">
            <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Tableau de Données (DataTable)</h4>
            <DataTable
              keyExtractor={(r) => r.id}
              data={sampleTableData}
              columns={[
                { header: 'Apprenant', accessor: (r) => <span className="font-bold">{r.nom}</span> },
                {
                  header: 'Rôle',
                  accessor: (r) => (
                    <Badge variant={r.role === 'ADMIN' ? 'danger' : 'primary'} size="sm">
                      {r.role}
                    </Badge>
                  ),
                },
                { header: 'Groupe Actif', accessor: 'groupe' },
                {
                  header: 'Étoiles',
                  accessor: (r) => (
                    <span className="font-bold text-[#F59E0B] inline-flex items-center gap-1">
                      <Star className="w-3.5 h-3.5 fill-[#F59E0B]" /> {r.etoiles}
                    </span>
                  ),
                },
                {
                  header: 'Progression',
                  accessor: (r) => <ProgressBar value={r.progression} size="sm" className="w-28" />,
                },
                {
                  header: 'Actions',
                  align: 'right',
                  accessor: () => (
                    <TableActions>
                      <Button variant="ghost" size="sm" isIconOnly aria-label="Modifier">
                        <Edit className="w-3.5 h-3.5" />
                      </Button>
                      <Button variant="ghost" size="sm" isIconOnly className="text-[#EF4444]" aria-label="Supprimer">
                        <Trash2 className="w-3.5 h-3.5" />
                      </Button>
                    </TableActions>
                  ),
                },
              ]}
            />
          </div>
        </section>
      )}

      {/* SECTION 3: GAMIFICATION */}
      {(activeTab === 'all' || activeTab === 'gamification') && (
        <section className="space-y-6">
          <div className="flex items-center gap-3">
            <div className="p-2 rounded-xl bg-[#F59E0B]/15 text-[#F59E0B]">
              <Star className="w-5 h-5 fill-[#F59E0B]" />
            </div>
            <div>
              <h2 className="text-xl font-bold text-[#20243A] dark:text-[#F1F3F9]">
                3. Composants Spécifiques — Gamification
              </h2>
              <p className="text-xs text-gray-500 dark:text-gray-400">
                Étoiles, XP, Badges de niveau, Cartes de missions et Salles d'Escape Game
              </p>
            </div>
          </div>

          {/* Gamification Badges Bar */}
          <div className="flex flex-wrap items-center gap-4 p-4 rounded-2xl bg-white dark:bg-[#191F35] border border-[#E2E6F0] dark:border-[#252D4A]">
            <XPBadge xp={250} size="md" />
            <LevelBadge level={3} title="Hacker Éthique Apprenti" />
            <div className="flex items-center gap-2">
              <span className="text-xs text-gray-400">Note Étoiles :</span>
              <StarRating
                stars={interactiveStars}
                interactive
                onChange={setInteractiveStars}
                size="md"
              />
              <span className="text-xs font-bold text-[#F59E0B]">({interactiveStars}/5)</span>
            </div>
          </div>

          {/* Cards Showcase */}
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <MissionCard
              title="Mission 1 : Décryptage AES"
              description="Analyser le protocole chiffré dans la salle 2"
              progress={60}
              rewardStars={2}
              rewardXP={150}
              onStart={() => triggerToast('info')}
            />

            <ChallengeCard
              title="Défi QCM : Vulnérabilités Web"
              type="QCM"
              points={10}
              minScore={7}
              onStart={() => triggerToast('info')}
            />

            <RewardCard
              title="Coffre de Salle Déverrouillé"
              rewardStars={3}
              rewardXP={200}
              claimed={rewardClaimed}
              onClaim={() => {
                setRewardClaimed(true)
                triggerToast('success')
              }}
            />
          </div>

          {/* Locked vs Unlocked Room Cards */}
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            <UnlockedCard
              roomNumber={1}
              title="Le Laboratoire Cryogénique"
              description="Première étape du parcours. Examinez les indices et interagissez avec le personnage IA."
              onEnter={() => triggerToast('success')}
            />
            <LockedCard
              title="Salle 2 : La Chambre Forte Chiffrée"
              reason="Validez le défi de la Salle 1 avec au moins 7/10 pour déverrouiller l'accès."
              requiredLevel={2}
            />
          </div>

          {/* Achievement Badges */}
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <AchievementBadge
              title="Premier Défi Réussi"
              description="Obtenir 10/10 sur un défi pédagogique"
              unlocked
              dateUnlocked="28/11/2026"
            />
            <AchievementBadge
              title="Maître de l'Évasion"
              description="Terminer toutes les salles de l'Escape Game"
              unlocked={false}
            />
            <AchievementBadge
              title="Étoile d'Or"
              description="Conserver ses 5 étoiles sans utiliser d'indice"
              unlocked={false}
            />
          </div>
        </section>
      )}

      {/* SECTION 4: APPRENTISSAGE & COURS */}
      {(activeTab === 'all' || activeTab === 'learning') && (
        <section className="space-y-6">
          <div className="flex items-center gap-3">
            <div className="p-2 rounded-xl bg-[#6C63FF]/15 text-[#6C63FF]">
              <BookOpen className="w-5 h-5" />
            </div>
            <div>
              <h2 className="text-xl font-bold text-[#20243A] dark:text-[#F1F3F9]">
                4. Composants Spécifiques — Apprentissage
              </h2>
              <p className="text-xs text-gray-500 dark:text-gray-400">
                Cartes de cours, Chapitres, Leçons ordonnées et Ressources pédagogiques
              </p>
            </div>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div className="lg:col-span-2 space-y-6">
              <CourseCard
                title="Introduction à la Cybersécurité & Protocoles Réseaux"
                description="Maîtrisez les concepts de chiffrement asymétrique, les attaques par injection et la sécurisation des architectures web."
                status="PUBLIE"
                chaptersCount={4}
                lessonsCount={14}
                progress={50}
                onView={() => triggerToast('info')}
              />

              <ChapterCard
                order={1}
                title="Chapitre 1 : Les Fondations du Chiffrement"
                description="Comprendre les principes cryptographiques élémentaires"
                lessonsCount={3}
                objectivesCount={2}
              >
                <div className="space-y-2">
                  <LessonCard order={1} title="Histoire de la cryptographie & César" isCompleted resourcesCount={2} />
                  <LessonCard order={2} title="Chiffrement symétrique vs asymétrique" isActive resourcesCount={1} />
                  <LessonCard order={3} title="Mise en œuvre des certificats SSL/TLS" resourcesCount={3} />
                </div>
              </ChapterCard>
            </div>

            <div className="space-y-6">
              <LearningProgress
                completedLessons={8}
                totalLessons={14}
                completedChapters={2}
                totalChapters={4}
              />

              <Card className="space-y-3">
                <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Maîtrise des Compétences</h4>
                <SkillProgress skill="Sécurité Web (OWASP)" mastery={80} levelLabel="Avancé" />
                <SkillProgress skill="Cryptographie Asymétrique" mastery={65} levelLabel="Intermédiaire" />
                <SkillProgress skill="Analyse Réseau (Wireshark)" mastery={40} levelLabel="Initié" />
              </Card>

              <ResourceCard
                title="Guide Cryptographie.pdf"
                type="PDF"
                fileSize="4.2 Mo"
                onDownload={() => triggerToast('success')}
              />
            </div>
          </div>
        </section>
      )}

      {/* SECTION 5: INTELLIGENCE ARTIFICIELLE */}
      {(activeTab === 'all' || activeTab === 'ai') && (
        <section className="space-y-6">
          <div className="flex items-center gap-3">
            <div className="p-2 rounded-xl bg-[#22D3EE]/15 text-[#06B6D4] dark:text-[#22D3EE]">
              <Bot className="w-5 h-5" />
            </div>
            <div>
              <h2 className="text-xl font-bold text-[#20243A] dark:text-[#F1F3F9]">
                5. Composants Spécifiques — Intelligence Artificielle
              </h2>
              <p className="text-xs text-gray-500 dark:text-gray-400">
                Avatar d'assistance, Bulles de dialogue, Suggestions et Indicateurs de charge cognitive
              </p>
            </div>
          </div>

          <div className="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div className="lg:col-span-2 space-y-4">
              <Card className="space-y-4">
                <div className="flex items-center justify-between border-b border-[#E2E6F0] dark:border-[#252D4A] pb-3">
                  <div className="flex items-center gap-2.5">
                    <AIAvatar size="sm" isThinking />
                    <div>
                      <h4 className="text-xs font-bold text-[#20243A] dark:text-[#F1F3F9]">Ada — Compagnon Pédagogique IA</h4>
                      <p className="text-[10px] text-[#22C55E] font-semibold">Connectée & active</p>
                    </div>
                  </div>
                  <AIAnalysisIndicator difficulty="MOYENNE" scoreMastery={72} />
                </div>

                <div className="space-y-4 py-2">
                  <AIMessage
                    sender="ai"
                    content="Bonjour Alex ! J'ai remarqué que vous hésitiez sur la question 2 du défi QCM. Souhaitez-vous un premier indice sans pénalité d'étoile ?"
                  />
                  <AIMessage
                    sender="user"
                    content="Oui avec plaisir Ada, je bloque sur la différence entre clé publique et clé privée."
                  />
                  <AIMessage
                    sender="ai"
                    content="Retenez cette métaphore : la clé publique est une boîte aux lettres ouverte où tout le monde peut déposer un message ; la clé privée est la seule clé qui permet d'ouvrir le cadenas pour lire le contenu !"
                  />
                </div>
              </Card>

              <AILoadingAnimation label="Ada analyse votre temps de réponse pour adapter le prochain défi..." />
            </div>

            <div className="space-y-4">
              <AISuggestionCard
                title="Révision Recommandée"
                recommendation="Relire la leçon 'Certificats TLS' avant d'entamer l'Escape Game Salle 2."
                reason="2 erreurs consécutives sur les clés asymétriques"
                actionLabel="Ouvrir la leçon ciblée"
                onAction={() => triggerToast('info')}
              />

              <Card className="space-y-3">
                <h4 className="text-xs font-bold text-gray-500 uppercase tracking-wider">Indicateurs de Diagnostic IA</h4>
                <div className="space-y-2">
                  <AIAnalysisIndicator difficulty="FACILE" />
                  <AIAnalysisIndicator difficulty="MOYENNE" scoreMastery={68} />
                  <AIAnalysisIndicator difficulty="ELEVEE" />
                  <AIAnalysisIndicator difficulty="CRITIQUE" />
                </div>
              </Card>
            </div>
          </div>
        </section>
      )}

      {/* OVERLAY COMPONENTS (MODALS, DIALOGS, DRAWER) */}
      <Modal
        isOpen={isModalOpen}
        onClose={() => setIsModalOpen(false)}
        title="Modale de Démonstration Design System"
        description="Composant accessible basé sur React Portal et raccourci Échap."
        footer={
          <>
            <Button variant="ghost" onClick={() => setIsModalOpen(false)}>Fermer</Button>
            <Button variant="primary" onClick={() => setIsModalOpen(false)}>Valider</Button>
          </>
        }
      >
        <div className="space-y-3 text-sm">
          <p>
            Cette modale s'adapte automatiquement au thème clair ou sombre et prend en charge plusieurs tailles
            (sm, md, lg, xl).
          </p>
          <Alert variant="info" title="Composant Standardisé">
            Tous les formulaires ou messages complexes de QuestLearn AI peuvent être encapsulés dans ce conteneur.
          </Alert>
        </div>
      </Modal>

      <ConfirmationDialog
        isOpen={isConfirmOpen}
        onClose={() => setIsConfirmOpen(false)}
        onConfirm={() => {
          setIsConfirmOpen(false)
          triggerToast('error')
        }}
        title="Confirmer la suppression ?"
        message="Cette action supprimera définitivement le défi pédagogique et toutes les questions associées."
        confirmText="Supprimer définitivement"
      />

      <Drawer
        isOpen={isDrawerOpen}
        onClose={() => setIsDrawerOpen(false)}
        title="Tiroir Latéral (Drawer)"
        footer={
          <Button variant="primary" className="w-full" onClick={() => setIsDrawerOpen(false)}>
            Fermer le tiroir
          </Button>
        }
      >
        <div className="space-y-4 text-sm">
          <p className="text-gray-500 dark:text-gray-400">
            Le tiroir latéral permet d'afficher des détails contextuels (historique de tentative, panneau de discussion IA, configuration rapide).
          </p>
          <Divider label="Paramètres" />
          <Switch
            label="Notifications de progression"
            checked={true}
            onChange={() => {}}
          />
        </div>
      </Drawer>
    </div>
  )
}
