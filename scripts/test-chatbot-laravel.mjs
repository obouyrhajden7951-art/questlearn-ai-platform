// Test chatbot RAG de bout en bout via Laravel — QuestLearn.
// Usage :
//   php artisan serve --host=127.0.0.1 --port=8080   (terminal 1)
//   node scripts/test-chatbot-laravel.mjs            (terminal 2)
// Prérequis : FastAPI RAG (8010) démarré, indexation faite
//             (php artisan questlearn:rag-index --course=1),
//             comptes démo seedés (php scripts/seed-chatbot-demo.php).
// Surcharge via env : LARAVEL_URL, STUDENT_EMAIL, STUDENT_PASSWORD, CHAPTER_ID.

const BASE = (process.env.LARAVEL_URL ?? 'http://127.0.0.1:8080/api').replace(/\/$/, '')
const EMAIL = process.env.STUDENT_EMAIL ?? 'etudiant.demo@questlearn.example'
const PASSWORD = process.env.STUDENT_PASSWORD ?? 'Etudiant123!'
const CHAPTER_ID = Number(process.env.CHAPTER_ID ?? 1)
const QUESTION =
  process.argv[2] ?? "Qu'est-ce qu'une variable en programmation ? Donne un exemple."

async function call(method, path, token, body) {
  const res = await fetch(`${BASE}${path}`, {
    method,
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: body ? JSON.stringify(body) : undefined,
  })
  const text = await res.text()
  let json = null
  try {
    json = JSON.parse(text)
  } catch {
    json = { raw: text.slice(0, 500) }
  }
  return { status: res.status, json }
}

function check(name, ok, detail = '') {
  console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${detail ? ` — ${detail}` : ''}`)
  if (!ok) process.exitCode = 1
}

const login = await call('POST', '/auth/login', null, { email: EMAIL, motDePasse: PASSWORD })
check('Connexion étudiant démo', login.status === 200 && Boolean(login.json.token), `HTTP ${login.status}`)
const token = login.json.token
if (!token) process.exit(1)

const started = Date.now()
const start = await call('POST', '/etudiant/ai/course-chat', token, {
  idChapitre: CHAPTER_ID,
  message: QUESTION,
})
const elapsed = ((Date.now() - started) / 1000).toFixed(1)
check('POST /course-chat (1er message RAG)', start.status === 201, `HTTP ${start.status} en ${elapsed}s`)
if (start.status !== 201) {
  console.log(JSON.stringify(start.json).slice(0, 800))
  process.exit(1)
}

const interaction = start.json?.data?.interaction
const conversationId = start.json?.data?.conversation?.idConversation
check('Réponse IA présente', Boolean(interaction?.aiMessage?.contenuMessageIA), `conversation=${conversationId}`)
check(
  'Sources RAG non vides',
  Array.isArray(interaction?.sources) && interaction.sources.length > 0,
  `sources=${interaction?.sources?.length ?? 0} : ${(interaction?.sources ?? []).map((s) => s.title).join(' | ')}`
)

const detail = await call('GET', `/etudiant/ai/course-conversations/${conversationId}`, token)
const persisted = detail.json?.data?.messages ?? []
check(
  'Conversation persistée (2 messages relus)',
  detail.status === 200 && persisted.length >= 2,
  `HTTP ${detail.status}, messages=${persisted.length}, rôles=${persisted.map((m) => m.roleMessage).join(',')}`
)

const close = await call('POST', `/etudiant/ai/course-conversations/${conversationId}/close`, token)
check('Clôture conversation', close.status === 200, `HTTP ${close.status}`)

console.log(process.exitCode ? '\nRésultat : ÉCHEC(S) ci-dessus.' : '\nRésultat : chatbot RAG Laravel OK de bout en bout.')
