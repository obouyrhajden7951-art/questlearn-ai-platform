import React from 'react'
import { Badge } from '@/components/ui/Badge'
import type {
  ChallengeDifficulty,
  ChallengeStatus,
  ChallengeType,
} from '../types/challenges.types'

export const DifficultyBadge: React.FC<{ difficulty: ChallengeDifficulty }> = ({ difficulty }) => {
  switch (difficulty) {
    case 'FACILE':
      return <Badge variant="success" size="sm">Facile</Badge>
    case 'MOYEN':
      return <Badge variant="cyan" size="sm">Moyen</Badge>
    case 'DIFFICILE':
      return <Badge variant="warning" size="sm">Difficile</Badge>
    case 'EXPERT':
      return <Badge variant="danger" size="sm">Expert</Badge>
  }
}

export const StatusBadge: React.FC<{ status: ChallengeStatus }> = ({ status }) => {
  switch (status) {
    case 'PUBLIE':
      return <Badge variant="success" size="sm">Publié</Badge>
    case 'BROUILLON':
      return <Badge variant="default" size="sm">Brouillon</Badge>
    case 'A_VALIDER':
      return <Badge variant="warning" size="sm">En attente</Badge>
    case 'REFUSE':
      return <Badge variant="danger" size="sm">Refusé</Badge>
    case 'ARCHIVE':
      return <Badge variant="secondary" size="sm">Archivé</Badge>
  }
}

export const TypeBadge: React.FC<{ type: ChallengeType }> = ({ type }) => {
  const labels: Record<ChallengeType, string> = {
    QCM: 'QCM',
    TEXTE_COURT: 'Réponse courte',
    VIDEO_INTERACTIVE: 'Vidéo interactive',
    EXERCICE_PRATIQUE: 'Exercice pratique',
    DEFI_GROUPE: 'Défi de groupe',
  }
  return <Badge variant="primary" size="sm">{labels[type]}</Badge>
}
