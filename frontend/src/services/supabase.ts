import { createClient, type SupabaseClient } from '@supabase/supabase-js'

/**
 * Client Supabase (navigateur, frontend Vite).
 *
 * Utilise la clé *publishable* (anon) : publique par conception, l'accès
 * réel est régi par les Row Level Security côté Supabase. Ne jamais
 * mettre ici la clé secrète (SUPABASE_SECRET_KEY) — elle reste serveur.
 * Équivalent navigateur des helpers Next.js (@supabase/ssr) : en SPA Vite,
 * createClient de @supabase/supabase-js suffit, pas de middleware serveur.
 */
const supabaseUrl = import.meta.env.VITE_SUPABASE_URL as string | undefined
const supabasePublishableKey = import.meta.env.VITE_SUPABASE_PUBLISHABLE_KEY as string | undefined

export const isSupabaseConfigured = Boolean(supabaseUrl && supabasePublishableKey)

let client: SupabaseClient | null = null

export function getSupabaseClient(): SupabaseClient {
  if (!isSupabaseConfigured) {
    throw new Error(
      'Supabase non configuré : définissez VITE_SUPABASE_URL et VITE_SUPABASE_PUBLISHABLE_KEY dans frontend/.env',
    )
  }
  client ??= createClient(supabaseUrl!, supabasePublishableKey!)
  return client
}
