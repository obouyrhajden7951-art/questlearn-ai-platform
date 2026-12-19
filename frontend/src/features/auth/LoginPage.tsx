import { useState } from 'react'
import { Link } from 'react-router-dom'
import {
  Gamepad2,
  Sparkles,
  ArrowLeft,
  ShieldCheck,
  Star,
  BookOpen,
  MessageCircle,
} from 'lucide-react'
import academyBg from '@/assets/home/academy-bg.jpg'
import academyDay from '@/assets/home/academy-day.jpg'
import { ThemeToggle } from '@/components/layout/ThemeToggle'
import {
  MoroccanGuideCharacter,
  GUIDE_CHARACTERS,
  type GuideCharacterId,
} from '@/components/characters/MoroccanGuides'
import { LoginForm } from './components/LoginForm'
import { GoogleAuthButton } from './components/GoogleAuthButton'

const LOGIN_QUOTES: Record<GuideCharacterId, string> = {
  male: 'Connecte-toi pour reprendre tes explorations, débloquer de nouvelles salles et cumuler des étoiles.',
  female: 'Bienvenue ! Ton tuteur IA et tes quêtes pédagogiques t’attendent dès ton entrée dans l’académie.',
}

export const LoginPage = () => {
  const [activeGuide, setActiveGuide] = useState<GuideCharacterId>('female')

  return (
    <div className="min-h-screen relative flex flex-col bg-[#EAF1FF] dark:bg-[#060918] text-[#081445] dark:text-slate-100 overflow-x-hidden selection:bg-[#2F6BFF] selection:text-white dark:selection:bg-[#22D3EE] dark:selection:text-[#060918]">
      {/* Arrière-plan immersif : Académie futuriste marocaine */}
      <div className="fixed inset-0 pointer-events-none z-0">
        {/* Mode clair : campus de jour */}
        <img
          src={academyDay}
          alt=""
          aria-hidden="true"
          className="dark:hidden w-full h-full object-cover object-center blur-[3px] scale-105"
        />
        <div className="dark:hidden absolute inset-0 bg-gradient-to-r from-white/40 via-white/20 to-white/5" />
        <div className="dark:hidden absolute inset-0 bg-gradient-to-t from-[#EAF1FF]/50 via-transparent to-white/15" />
        <div className="dark:hidden absolute inset-0 bg-[#2A3A9A]/10" />

        {/* Mode sombre : campus de nuit */}
        <img
          src={academyBg}
          alt=""
          aria-hidden="true"
          className="hidden dark:block w-full h-full object-cover object-center opacity-40 scale-105"
        />
        <div className="hidden dark:block absolute inset-0 bg-gradient-to-r from-[#060918]/95 via-[#060918]/85 to-[#090F29]/75" />
        <div className="hidden dark:block absolute inset-0 bg-gradient-to-t from-[#060918] via-transparent to-[#060918]/85" />
        <div className="hidden dark:block absolute inset-0 ql-moroccan-lattice opacity-60" />

        {/* Halos lumineux discrets (bleu nuit, turquoise, violet, or) */}
        <div className="absolute -top-24 -left-24 w-[380px] h-[380px] rounded-full bg-[#6366F1]/10 dark:bg-[#6366F1]/25 blur-[120px]" />
        <div className="absolute top-1/3 right-1/4 w-[360px] h-[360px] rounded-full bg-[#06B6D4]/10 dark:bg-[#06B6D4]/20 blur-[120px]" />
        <div className="absolute bottom-0 right-10 w-[300px] h-[300px] rounded-full bg-[#F59E0B]/10 dark:bg-[#F59E0B]/15 blur-[110px]" />

        {/* Particules douces */}
        <span className="ql-particle absolute top-[20%] left-[10%] w-1.5 h-1.5 rounded-full bg-[#22D3EE]" />
        <span
          className="ql-particle absolute top-[32%] right-[14%] w-2 h-2 rounded-full bg-[#FBBF24]"
          style={{ animationDelay: '1.4s' }}
        />
        <span
          className="ql-particle absolute bottom-[24%] left-[42%] w-1.5 h-1.5 rounded-full bg-[#A78BFA]"
          style={{ animationDelay: '2.3s' }}
        />
      </div>

      {/* En-tête minimaliste cohérent avec la HomePage */}
      <header className="relative z-20 w-full border-b border-[#C7D6F5] dark:border-white/10 bg-white/75 dark:bg-[#060918]/75 backdrop-blur-xl">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
          <Link to="/" className="flex items-center gap-3 group shrink-0">
            <div className="relative w-9 h-9 rounded-xl bg-gradient-to-tr from-[#6366F1] via-[#8B5CF6] to-[#06B6D4] p-[1px] shadow-lg shadow-[#06B6D4]/20 group-hover:scale-105 transition-transform">
              <div className="w-full h-full rounded-[11px] bg-[#080D21] flex items-center justify-center">
                <Gamepad2 className="w-5 h-5 text-[#22D3EE]" />
              </div>
            </div>
            <div className="flex items-center gap-2">
              <span className="font-black text-lg text-[#081445] dark:text-white tracking-tight">
                Quest<span className="text-[#2F6BFF] dark:text-[#22D3EE]">Learn</span>
              </span>
              <span className="text-[10px] font-extrabold tracking-widest uppercase px-1.5 py-0.5 rounded-md bg-gradient-to-r from-[#F59E0B]/20 to-[#8B5CF6]/20 border border-[#F59E0B]/50 text-[#B45309] dark:text-[#FBBF24]">
                AI
              </span>
            </div>
          </Link>

          <div className="flex items-center gap-2 sm:gap-3">
            <ThemeToggle variant="segmented" />
            <Link
              to="/"
              className="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold text-[#081445] dark:text-slate-200 hover:text-[#2F6BFF] dark:hover:text-white border border-[#B9C9EE] dark:border-white/15 hover:border-[#2F6BFF]/60 dark:hover:border-[#22D3EE]/50 bg-white/70 dark:bg-white/5 dark:hover:bg-white/10 transition-all"
            >
              <ArrowLeft className="w-4 h-4 text-[#2F6BFF] dark:text-[#22D3EE]" />
              <span className="hidden sm:inline">Retour à l'accueil</span>
              <span className="sm:hidden">Accueil</span>
            </Link>
          </div>
        </div>
      </header>

      {/* Contenu principal centré */}
      <main className="relative z-10 flex-1 flex items-center py-8 sm:py-12 px-4 sm:px-6 lg:px-8">
        <div className="max-w-7xl mx-auto w-full grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
          {/* COLONNE GAUCHE : Scène des deux guides marocains + message d'accueil */}
          <div className="lg:col-span-6 order-2 lg:order-1 min-w-0">
            <div className="relative rounded-[2rem] border border-[#4F8BFF]/35 dark:border-[#22D3EE]/25 bg-white/70 dark:bg-gradient-to-b dark:from-[#11193B]/65 dark:via-[#0B1028]/75 dark:to-[#070B1C]/90 backdrop-blur-xl p-5 sm:p-7 shadow-[0_24px_70px_-12px_rgba(47,107,255,0.28)] dark:shadow-[0_24px_70px_-12px_rgba(6,182,212,0.25)]">
              {/* Arche géométrique marocaine lumineuse */}
              <div
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-8 top-3 h-20 rounded-t-full border-t border-x border-[#F59E0B]/40 dark:border-[#F59E0B]/25"
              />

              {/* Badges flottants discrets */}
              <div className="ql-float-slow hidden sm:flex items-center gap-2 absolute -top-3.5 -left-3 z-20 px-3 py-1.5 rounded-2xl bg-white dark:bg-[#0D1633]/95 border border-[#F59E0B]/55 dark:border-[#F59E0B]/45 shadow-lg">
                <Star className="w-3.5 h-3.5 text-[#F59E0B] dark:text-[#FBBF24] fill-[#F59E0B] dark:fill-[#FBBF24]" />
                <span className="text-[11px] font-extrabold text-[#081445] dark:text-white">Étoiles & Quêtes</span>
              </div>

              <div className="ql-float-reverse hidden sm:flex items-center gap-2 absolute -top-3.5 -right-3 z-20 px-3 py-1.5 rounded-2xl bg-white dark:bg-[#140E2C]/95 border border-[#8B5CF6]/50 dark:border-[#A78BFA]/45 shadow-lg">
                <BookOpen className="w-3.5 h-3.5 text-[#2F6BFF] dark:text-[#22D3EE]" />
                <span className="text-[11px] font-extrabold text-[#081445] dark:text-white">Tuteur RAG IA</span>
              </div>

              {/* Bulle de dialogue active */}
              <div className="relative z-20 mb-4 rounded-2xl px-4 py-3 border border-[#C7D6F5] dark:border-white/15 bg-white/90 dark:bg-[#080E24]/90 backdrop-blur-md">
                <div className="flex items-center justify-between gap-2 mb-1">
                  <span className="inline-flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-wider text-[#081445] dark:text-white">
                    <span
                      className={`w-2 h-2 rounded-full animate-pulse ${
                        activeGuide === 'male' ? 'bg-[#22D3EE]' : 'bg-[#FBBF24]'
                      }`}
                    />
                    {GUIDE_CHARACTERS[activeGuide].name} — {GUIDE_CHARACTERS[activeGuide].role}
                  </span>
                </div>
                <p className="text-xs sm:text-sm text-[#1B2C62] dark:text-slate-200 leading-relaxed">
                  « {LOGIN_QUOTES[activeGuide]} »
                </p>
              </div>

              {/* Composition côte à côte des deux guides marocains */}
              <div className="relative z-10 grid grid-cols-2 gap-3 sm:gap-5 items-end pt-1">
                <MoroccanGuideCharacter
                  character="male"
                  size="md"
                  active={activeGuide === 'male'}
                  onClick={() => setActiveGuide('male')}
                />
                <MoroccanGuideCharacter
                  character="female"
                  size="md"
                  active={activeGuide === 'female'}
                  onClick={() => setActiveGuide('female')}
                />
              </div>

              {/* Sélecteur de guide */}
              <div className="relative z-20 mt-4 pt-3 border-t border-[#C7D6F5] dark:border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span className="inline-flex items-center gap-1.5 text-[#1B2C62] dark:text-slate-300 font-medium">
                  <MessageCircle className="w-3.5 h-3.5 text-[#2F6BFF] dark:text-[#22D3EE]" />
                  <span>Tes guides t'accueillent à l'entrée</span>
                </span>
                <div className="flex items-center gap-1.5">
                  <button
                    type="button"
                    onClick={() => setActiveGuide('male')}
                    className={`px-2.5 py-1 rounded-lg font-semibold transition-colors cursor-pointer ${
                      activeGuide === 'male'
                        ? 'bg-[#2F6BFF] dark:bg-[#06B6D4]/25 text-white dark:text-[#22D3EE] border border-[#2F6BFF] dark:border-[#22D3EE]/50'
                        : 'bg-white/80 dark:bg-white/5 text-[#1F3170] dark:text-slate-400 border border-[#C7D6F5] dark:border-transparent hover:text-[#2F6BFF] dark:hover:text-white'
                    }`}
                  >
                    Tarik
                  </button>
                  <button
                    type="button"
                    onClick={() => setActiveGuide('female')}
                    className={`px-2.5 py-1 rounded-lg font-semibold transition-colors cursor-pointer ${
                      activeGuide === 'female'
                        ? 'bg-[#7C3AED] dark:bg-[#8B5CF6]/25 text-white dark:text-[#C4B5FD] border border-[#7C3AED] dark:border-[#A78BFA]/50'
                        : 'bg-white/80 dark:bg-white/5 text-[#1F3170] dark:text-slate-400 border border-[#C7D6F5] dark:border-transparent hover:text-[#7C3AED] dark:hover:text-white'
                    }`}
                  >
                    Salma
                  </button>
                </div>
              </div>
            </div>
          </div>

          {/* COLONNE DROITE : Carte semi-transparente du formulaire de connexion */}
          <div className="lg:col-span-6 order-1 lg:order-2 min-w-0 flex justify-center">
            <div className="w-full max-w-md rounded-[2rem] bg-white/85 dark:bg-[#0B1228]/82 backdrop-blur-2xl border border-[#C7D6F5] dark:border-white/15 p-6 sm:p-8 shadow-[0_24px_70px_-14px_rgba(47,107,255,0.28)] dark:shadow-[0_24px_70px_-14px_rgba(99,102,241,0.3)] relative overflow-hidden">
              {/* Liseré supérieur dégradé */}
              <div
                aria-hidden="true"
                className="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-[#22D3EE] via-[#8B5CF6] to-[#FBBF24]"
              />

              <div className="space-y-3 mb-6 text-center sm:text-left">
                <div className="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#2F6BFF]/10 dark:bg-[#22D3EE]/10 border border-[#2F6BFF]/30 dark:border-[#22D3EE]/30 text-[#1F57E6] dark:text-[#22D3EE] text-[11px] font-bold tracking-wide">
                  <Sparkles className="w-3.5 h-3.5 text-[#F59E0B] dark:text-[#FBBF24]" />
                  <span>Portail QuestLearn AI</span>
                </div>

                <h1 className="text-2xl sm:text-3xl font-black text-[#081445] dark:text-white tracking-tight">
                  Connexion à l'Académie
                </h1>

                <p className="text-xs sm:text-sm text-[#13245C] dark:text-[#E0F2FE] font-medium leading-relaxed bg-[#EAF1FF] dark:bg-[#0E1838]/70 border border-[#2F6BFF]/20 dark:border-[#22D3EE]/20 rounded-xl px-3.5 py-2.5">
                  « Bienvenue dans ton univers d'apprentissage. Ton aventure commence ici ! »
                </p>
              </div>

              <LoginForm />

              <div className="mt-6 pt-4 border-t border-[#D5E0F7] dark:border-white/10 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-[#30427D] dark:text-slate-400">
                <span>Pas encore de compte ?</span>
                <Link
                  to="/register"
                  className="text-[#1F57E6] dark:text-[#22D3EE] hover:text-[#2F6BFF] dark:hover:text-[#67E8F9] font-bold hover:underline transition-colors"
                >
                  Créer un profil étudiant →
                </Link>
              </div>

              <div className="mt-3 flex items-center justify-center gap-1.5 text-[11px] text-[#44547F] dark:text-slate-500">
                <ShieldCheck className="w-3.5 h-3.5 text-[#059669] dark:text-[#10B981]" />
                <span>Session sécurisée Laravel Sanctum</span>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>
  )
}