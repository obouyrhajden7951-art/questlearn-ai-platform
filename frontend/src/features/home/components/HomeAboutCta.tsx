import React from 'react'
import { Link } from 'react-router-dom'
import { Sparkles, ArrowRight, LogIn, Shield, Compass, GraduationCap } from 'lucide-react'
import { MoroccanGuideCharacter } from '@/components/characters/MoroccanGuides'
import { useAuthStore } from '@/stores/useAuthStore'

export const HomeAboutCta: React.FC = () => {
  const { isAuthenticated, user } = useAuthStore()

  const ctaTarget =
    isAuthenticated && user
      ? user.role === 'ADMIN'
        ? '/admin/dashboard'
        : '/student/dashboard'
      : '/register'

  return (
    <>
      {/* SECTION À PROPOS */}
      <section
        id="a-propos"
        className="relative py-20 bg-[var(--hp-surface)] border-t border-white/5 overflow-hidden"
      >
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="ql-reveal rounded-3xl border border-white/10 bg-gradient-to-br from-[var(--hp-surface)]/90 via-[var(--hp-surface)]/90 to-[var(--hp-surface)]/90 p-7 sm:p-10 lg:p-12 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center shadow-2xl">
            <div className="lg:col-span-7 space-y-5">
              <span className="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#F59E0B]/15 border border-[#FBBF24]/35 text-[#FBBF24] text-xs font-bold uppercase tracking-wider">
                À propos de QuestLearn AI
              </span>
              <h2 className="text-2xl sm:text-3xl lg:text-4xl font-black text-white tracking-tight">
                Une académie numérique ancrée dans l'excellence et l'identité marocaine
              </h2>
              <p className="text-sm sm:text-base text-slate-300 leading-relaxed">
                Pensée pour les étudiants universitaires et les apprenants exigeants,{' '}
                <strong className="text-white">QuestLearn AI</strong> unit rigueur scientifique,
                accompagnement par intelligence artificielle et esthétique d'aventure inspirée du
                patrimoine marocain modernisé.
              </p>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                <div className="rounded-2xl bg-white/5 border border-white/10 p-4">
                  <GraduationCap className="w-5 h-5 text-[#22D3EE] mb-2" />
                  <p className="text-xs font-bold text-white">Rigueur Universitaire</p>
                  <p className="text-[11px] text-slate-400 mt-1">
                    Cours structurés, objectifs pédagogiques et validation continue.
                  </p>
                </div>
                <div className="rounded-2xl bg-white/5 border border-white/10 p-4">
                  <Compass className="w-5 h-5 text-[#FBBF24] mb-2" />
                  <p className="text-xs font-bold text-white">Immersion Culturelle</p>
                  <p className="text-[11px] text-slate-400 mt-1">
                    Deux guides 3D marocains qui incarnent logique et créativité.
                  </p>
                </div>
                <div className="rounded-2xl bg-white/5 border border-white/10 p-4">
                  <Shield className="w-5 h-5 text-[#A78BFA] mb-2" />
                  <p className="text-xs font-bold text-white">Suivi Encadré</p>
                  <p className="text-[11px] text-slate-400 mt-1">
                    Analyses IA et remédiation ciblée pour progresser sereinement.
                  </p>
                </div>
              </div>
            </div>

            {/* Vignette des deux guides réutilisés */}
            <div className="lg:col-span-5 grid grid-cols-2 gap-3 items-end justify-items-center pt-4 lg:pt-0">
              <MoroccanGuideCharacter character="male" size="md" showNameplate />
              <MoroccanGuideCharacter character="female" size="md" showNameplate />
            </div>
          </div>
        </div>
      </section>

      {/* SECTION FINALE CTA */}
      <section className="relative py-20 sm:py-24 bg-[var(--hp-bg)] border-t border-white/5 overflow-hidden">
        <div className="absolute inset-0 ql-moroccan-lattice opacity-40 pointer-events-none" />
        <div
          aria-hidden="true"
          className="pointer-events-none absolute inset-x-0 top-1/2 -translate-y-1/2 mx-auto w-[540px] h-[260px] rounded-full bg-gradient-to-r from-[#6366F1]/30 via-[#06B6D4]/25 to-[#F59E0B]/25 blur-[110px]"
        />

        <div className="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 text-center">
          <div className="ql-reveal rounded-[2rem] border border-[#22D3EE]/30 bg-gradient-to-b from-[var(--hp-surface)]/90 to-[var(--hp-surface)]/95 px-6 py-12 sm:px-12 sm:py-16 shadow-[0_24px_80px_-15px_rgba(99,102,241,0.4)] space-y-6">
            <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-[#F59E0B]/15 border border-[#FBBF24]/40 text-[#FBBF24] text-xs font-extrabold uppercase tracking-wider">
              <Sparkles className="w-3.5 h-3.5" />
              <span>Portail de l'Académie Ouvert</span>
            </div>

            <h2 className="text-3xl sm:text-4xl lg:text-5xl font-black text-white tracking-tight">
              Ton aventure commence maintenant !
            </h2>

            <p className="text-sm sm:text-base text-slate-300 max-w-2xl mx-auto leading-relaxed">
              Rejoins QuestLearn AI dès aujourd'hui, reçois tes 5 étoiles de départ et entre dans
              la première salle de ton parcours.
            </p>

            <div className="flex flex-col sm:flex-row items-center justify-center gap-4 pt-2">
              <Link
                to={ctaTarget}
                className="w-full sm:w-auto inline-flex items-center justify-center gap-2.5 px-8 py-4 rounded-2xl text-base font-extrabold text-[#060918] bg-gradient-to-r from-[#FBBF24] via-[#F59E0B] to-[#22D3EE] hover:brightness-110 shadow-[0_12px_35px_-5px_rgba(34,211,238,0.45)] hover:-translate-y-0.5 transition-all"
              >
                <span>Rejoindre QuestLearn AI</span>
                <ArrowRight className="w-5 h-5" />
              </Link>

              {!isAuthenticated && (
                <Link
                  to="/login"
                  className="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-4 rounded-2xl text-sm font-bold text-slate-200 hover:text-white bg-white/5 hover:bg-white/10 border border-white/15 transition-all"
                >
                  <LogIn className="w-4 h-4 text-[#22D3EE]" />
                  <span>J'ai déjà un compte</span>
                </Link>
              )}
            </div>
          </div>
        </div>
      </section>

      {/* Footer spécifique page d'accueil */}
      <footer className="bg-[var(--hp-bg)] border-t border-white/10 py-8 text-xs text-slate-400">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4">
          <p>© 2026 QuestLearn AI — Apprentissage Universitaire Gamifié & Escape Game Pédagogique.</p>
          <div className="flex items-center gap-5">
            <Link to="/login" className="hover:text-[#22D3EE] transition-colors">
              Se connecter
            </Link>
            <Link to="/register" className="hover:text-[#FBBF24] transition-colors">
              S'inscrire
            </Link>
            <Link to="/design-system" className="hover:text-white transition-colors">
              Design System
            </Link>
          </div>
        </div>
      </footer>
    </>
  )
}
