export const Footer = () => {
  return (
    <footer className="w-full border-t border-gray-800/80 bg-gray-950 py-6 text-center text-xs text-gray-500">
      <div className="max-w-7xl mx-auto px-4 flex flex-col sm:flex-row items-center justify-between gap-3">
        <p>© 2026 QuestLearn AI — Plateforme d'apprentissage gamifiée & Escape Game Pédagogique.</p>
        <div className="flex items-center gap-4 text-gray-400">
          <span>React + Vite</span>
          <span>•</span>
          <span>Tailwind CSS</span>
          <span>•</span>
          <span className="text-indigo-400 font-semibold">Backend Sanctum API Ready</span>
        </div>
      </div>
    </footer>
  )
}
