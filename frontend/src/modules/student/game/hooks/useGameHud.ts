import { useOutletContext } from 'react-router-dom'

/** Informations que la page affichée transmet à la barre supérieure du GameLayout. */
export interface GameHudInfo {
  /** Lieu affiché à côté du logo (ex. « Salle des Connaissances »). */
  location?: string
  /** Progression de la salle, en %. */
  progression?: number
}

export interface GameOutletContext {
  setHud: (info: GameHudInfo) => void
  /** Bulle « Conseil Ada » visible sur la scène. */
  adaOpen: boolean
  setAdaOpen: (open: boolean) => void
}

export const useGameHud = () => useOutletContext<GameOutletContext>()
