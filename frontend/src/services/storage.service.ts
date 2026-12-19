import { APP_CONFIG } from '../lib/constants'

// Safe in-memory fallback for non-browser environments (Node.js tests, SSR)
const memoryStore = new Map<string, string>()

function getStorage(type: 'local' | 'session'): Storage | null {
  if (typeof window === 'undefined') return null
  try {
    return type === 'local' ? window.localStorage : window.sessionStorage
  } catch {
    return null
  }
}

export const storageService = {
  getToken(): string | null {
    try {
      const local = getStorage('local')
      const session = getStorage('session')
      if (local && session) {
        return local.getItem(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN) || session.getItem(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN)
      }
      return memoryStore.get(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN) || null
    } catch {
      return null
    }
  },

  setToken(token: string, rememberMe: boolean = false): void {
    try {
      const local = getStorage('local')
      const session = getStorage('session')
      if (local && session) {
        if (rememberMe) {
          local.setItem(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN, token)
          session.removeItem(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN)
        } else {
          session.setItem(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN, token)
          local.removeItem(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN)
        }
      } else {
        memoryStore.set(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN, token)
      }
    } catch (e) {
      console.error('Erreur stockage token', e)
    }
  },

  removeToken(): void {
    try {
      const local = getStorage('local')
      const session = getStorage('session')
      if (local && session) {
        local.removeItem(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN)
        session.removeItem(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN)
      }
      memoryStore.delete(APP_CONFIG.STORAGE_KEYS.AUTH_TOKEN)
    } catch (e) {
      console.error('Erreur suppression token', e)
    }
  },

  getUser<T>(): T | null {
    try {
      const local = getStorage('local')
      const session = getStorage('session')
      let data: string | null = null
      if (local && session) {
        data = local.getItem(APP_CONFIG.STORAGE_KEYS.USER) || session.getItem(APP_CONFIG.STORAGE_KEYS.USER)
      } else {
        data = memoryStore.get(APP_CONFIG.STORAGE_KEYS.USER) || null
      }
      return data ? JSON.parse(data) : null
    } catch {
      return null
    }
  },

  setUser<T>(user: T, rememberMe: boolean = false): void {
    try {
      const serialized = JSON.stringify(user)
      const local = getStorage('local')
      const session = getStorage('session')
      if (local && session) {
        if (rememberMe) {
          local.setItem(APP_CONFIG.STORAGE_KEYS.USER, serialized)
          session.removeItem(APP_CONFIG.STORAGE_KEYS.USER)
        } else {
          session.setItem(APP_CONFIG.STORAGE_KEYS.USER, serialized)
          local.removeItem(APP_CONFIG.STORAGE_KEYS.USER)
        }
      } else {
        memoryStore.set(APP_CONFIG.STORAGE_KEYS.USER, serialized)
      }
    } catch (e) {
      console.error('Erreur stockage utilisateur', e)
    }
  },

  removeUser(): void {
    try {
      const local = getStorage('local')
      const session = getStorage('session')
      if (local && session) {
        local.removeItem(APP_CONFIG.STORAGE_KEYS.USER)
        session.removeItem(APP_CONFIG.STORAGE_KEYS.USER)
      }
      memoryStore.delete(APP_CONFIG.STORAGE_KEYS.USER)
    } catch (e) {
      console.error('Erreur suppression utilisateur', e)
    }
  },

  clearAll(): void {
    this.removeToken()
    this.removeUser()
    memoryStore.clear()
  },
}
