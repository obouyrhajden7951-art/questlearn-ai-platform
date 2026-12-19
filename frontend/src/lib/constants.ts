const env = (typeof import.meta !== 'undefined' && (import.meta as any).env) || {}

export const APP_CONFIG = {
  APP_NAME: 'QuestLearn AI',
  APP_VERSION: '1.0.0',
  API_BASE_URL: env.VITE_API_URL || '/api',
  USE_MOCK_DATA: env.PROD ? false : env.VITE_USE_MOCK_DATA !== 'false',
  STORAGE_KEYS: {
    AUTH_TOKEN: 'questlearn_auth_token',
    USER: 'questlearn_user',
    THEME: 'questlearn_theme',
  },
  DEFAULT_STARS: 5,
} as const
