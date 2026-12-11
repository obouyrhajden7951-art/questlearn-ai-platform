// Diagnostic RAG de bout en bout (couche FastAPI) — QuestLearn.
// Usage :
//   node scripts/test-chatbot-rag.mjs "Qu'est-ce qu'une variable ?" [chapterId]
// Prérequis : FastAPI RAG démarré sur http://127.0.0.1:8010 (rag_service),
//             Ollama + modèles, Chroma indexé (php artisan questlearn:rag-index).
// Lit RAG_API_TOKEN depuis rag_service/.env (jamais affiché).

import { readFileSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { dirname, join } from 'node:path'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const envText = readFileSync(join(root, 'rag_service', '.env'), 'utf8')
const token = envText.match(/^RAG_API_TOKEN=(.+)$/m)?.[1]?.trim()
if (!token) {
  console.error('RAG_API_TOKEN introuvable dans rag_service/.env')
  process.exit(1)
}

const question = process.argv[2] ?? "Qu'est-ce qu'une variable en programmation ?"
const chapterId = process.argv[3] ? Number(process.argv[3]) : null

const started = Date.now()
const res = await fetch('http://127.0.0.1:8010/v1/chat', {
  method: 'POST',
  headers: {
    Authorization: `Bearer ${token}`,
    'Content-Type': 'application/json',
  },
  body: JSON.stringify({
    request_id: `diag-${Date.now()}`,
    allowed_course_ids: [1],
    allowed_group_ids: [1],
    chapter_id: chapterId,
    question,
    history: [],
    max_sources: 5,
  }),
})
const elapsed = ((Date.now() - started) / 1000).toFixed(1)
const body = await res.text()
console.log(`HTTP ${res.status} en ${elapsed}s`)
console.log(body.slice(0, 4000))
process.exit(res.ok ? 0 : 1)
