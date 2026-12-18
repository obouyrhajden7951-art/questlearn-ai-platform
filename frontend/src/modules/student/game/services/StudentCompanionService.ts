import { apiClient } from '@/services/api'

/**
 * Compagnon IA de jeu : conversation rattachée à la salle courante,
 * indices progressifs 1→3, sans jamais exposer de clé API côté React.
 */
class StudentCompanionService {
  private idConversation: number | null = null
  private salleId: number | null = null

  reset(): void {
    this.idConversation = null
    this.salleId = null
  }

  private async ensureConversation(idSalle?: number): Promise<void> {
    const cible = idSalle ?? null
    if (this.idConversation && this.salleId === cible) return

    this.idConversation = null
    const res = await apiClient.post('/etudiant/ai/companion-chat', cible ? { idSalle: cible } : {})
    const conversation = res.data?.data
    this.idConversation = conversation?.idConversation ?? null
    this.salleId = cible
  }

  async envoyer(
    message: string,
    options: { idSalle?: number; idDefi?: number; niveauIndice?: number } = {},
  ): Promise<{ aiMessage?: { contenuMessageIA?: string }; sources?: unknown[] }> {
    await this.ensureConversation(options.idSalle)

    const res = await apiClient.post(
      `/etudiant/ai/companion-conversations/${this.idConversation}/messages`,
      {
        message,
        idDefi: options.idDefi,
        niveauIndice: options.niveauIndice,
      },
    )

    return res.data?.data ?? {}
  }
}

export const studentCompanionService = new StudentCompanionService()
