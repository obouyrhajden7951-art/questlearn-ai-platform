import React, { useEffect, useState } from 'react'
import { apiClient } from '@/services/api'

export interface CourseCoverImageProps {
  courseId: number
  hasCover: boolean
  alt: string
  className?: string
  fallback: React.ReactNode
  /** Incrémenter après un remplacement/suppression côté serveur pour recharger le blob. */
  refreshKey?: number | string
}

/**
 * Affiche l'image de couverture d'un cours servie par l'endpoint
 * authentifié GET /api/cours/{id}/image-couverture (disque privé côté
 * serveur). Le token Bearer n'étant pas envoyé par une balise <img>,
 * l'image est récupérée en blob via apiClient — même patron que les
 * téléchargements de ressources. Sans couverture (ou en cas d'erreur),
 * le fallback fourni par l'appelant est affiché : aucune image fictive.
 */
export const CourseCoverImage: React.FC<CourseCoverImageProps> = ({
  courseId,
  hasCover,
  alt,
  className,
  fallback,
  refreshKey,
}) => {
  const [objectUrl, setObjectUrl] = useState<string | null>(null)

  useEffect(() => {
    // Repartir du fallback à chaque (re)chargement : l'ancien Blob URL
    // est révoqué par le nettoyage ci-dessous avant le nouvel appel.
    setObjectUrl(null)
    if (!hasCover) return
    let cancelled = false
    let createdUrl: string | null = null

    apiClient
      .get<Blob>(`/cours/${courseId}/image-couverture`, { responseType: 'blob' })
      .then((response) => {
        if (cancelled) return
        createdUrl = URL.createObjectURL(response.data)
        setObjectUrl(createdUrl)
      })
      .catch(() => {
        if (!cancelled) setObjectUrl(null)
      })

    return () => {
      cancelled = true
      if (createdUrl) URL.revokeObjectURL(createdUrl)
    }
  }, [courseId, hasCover, refreshKey])

  if (!hasCover || !objectUrl) {
    return <>{fallback}</>
  }

  return <img src={objectUrl} alt={alt} className={className} loading="lazy" />
}

export default CourseCoverImage
