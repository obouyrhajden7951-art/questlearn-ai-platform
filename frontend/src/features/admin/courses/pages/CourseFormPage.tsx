import React, { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { AlertCircle, ArrowLeft, BookOpen, Save } from 'lucide-react'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { Textarea } from '@/components/ui/Textarea'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/Card'
import { Skeleton } from '@/components/ui/Skeleton'
import { courseApi, courseApiError, courseApiErrorMessage } from '../services/courseApi'

interface CourseDraftInput {
  titreCours: string
  descriptionCours: string
}

export const CourseFormPage: React.FC = () => {
  const navigate = useNavigate()
  const { id } = useParams<{ id: string }>()
  const courseId = id ? Number(id) : null
  const isEditMode = courseId !== null && Number.isFinite(courseId)

  const [formData, setFormData] = useState<CourseDraftInput>({ titreCours: '', descriptionCours: '' })
  const [errors, setErrors] = useState<Record<string, string>>({})
  const [pageError, setPageError] = useState('')
  const [isLoading, setIsLoading] = useState(isEditMode)
  const [isSaving, setIsSaving] = useState(false)

  useEffect(() => {
    if (!isEditMode || !courseId) return
    let active = true
    setIsLoading(true)
    courseApi.getCourse(courseId)
      .then((course) => {
        if (!active) return
        if (!course) {
          setPageError('Cours introuvable.')
          return
        }
        setFormData({ titreCours: course.titreCours, descriptionCours: course.descriptionCours ?? '' })
      })
      .catch((error: unknown) => {
        if (active) setPageError(courseApiErrorMessage(error, 'Impossible de charger le cours.'))
      })
      .finally(() => { if (active) setIsLoading(false) })
    return () => { active = false }
  }, [courseId, isEditMode])

  const validate = () => {
    const next: Record<string, string> = {}
    const title = formData.titreCours.trim()
    if (!title) next.titreCours = 'Le titre du cours est obligatoire.'
    else if (title.length > 200) next.titreCours = 'Le titre ne doit pas dépasser 200 caractères.'
    setErrors(next)
    return Object.keys(next).length === 0
  }

  const handleSubmit = async (event: React.FormEvent) => {
    event.preventDefault()
    if (isSaving || !validate()) return
    setIsSaving(true)
    setPageError('')
    try {
      const payload = {
        titreCours: formData.titreCours.trim(),
        descriptionCours: formData.descriptionCours.trim(),
      }
      const course = isEditMode && courseId
        ? await courseApi.updateCourse(courseId, payload)
        : await courseApi.createCourse(payload)
      navigate(`/admin/courses/${course.idCours}`, {
        state: { successMessage: isEditMode ? 'Cours mis à jour.' : 'Cours créé en brouillon.' },
      })
    } catch (error: unknown) {
      const apiError = courseApiError(error)
      const next: Record<string, string> = {}
      for (const [field, messages] of Object.entries(apiError.fieldErrors)) {
        next[field] = messages[0] ?? 'Valeur invalide.'
      }
      setErrors(next)
      setPageError(courseApiErrorMessage(apiError, 'Impossible d’enregistrer le cours.'))
    } finally {
      setIsSaving(false)
    }
  }

  if (isLoading) {
    return <div className="space-y-6"><Skeleton className="h-12 w-72 rounded-xl" /><Skeleton className="h-64 rounded-2xl" /></div>
  }

  return (
    <div className="mx-auto max-w-4xl space-y-6 pb-12">
      <div className="flex items-center gap-3">
        <Button type="button" variant="ghost" onClick={() => navigate(-1)} leftIcon={<ArrowLeft className="h-4 w-4" />}>
          Retour
        </Button>
        <div>
          <h1 className="text-2xl font-bold tracking-tight text-[#20243A] dark:text-[#F1F3F9]">
            {isEditMode ? 'Modifier le cours' : 'Nouveau cours'}
          </h1>
          <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
            Les champs proposés ici sont ceux enregistrés par l’API Laravel.
          </p>
        </div>
      </div>

      {pageError && (
        <div role="alert" className="flex items-start gap-2 rounded-xl border border-[#EF4444]/20 bg-[#EF4444]/10 p-3 text-sm text-[#B91C1C]">
          <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
          <span>{pageError}</span>
        </div>
      )}

      <form onSubmit={handleSubmit} noValidate className="space-y-6">
        <Card>
          <CardHeader>
            <div className="flex items-center gap-2">
              <BookOpen className="h-5 w-5 text-[#6C63FF]" />
              <CardTitle>Informations du cours</CardTitle>
            </div>
            <CardDescription>Le cours sera créé en brouillon. Vous pourrez le publier depuis sa page de gestion.</CardDescription>
          </CardHeader>
          <CardContent className="space-y-4">
            <Input
              label="Titre du cours"
              required
              maxLength={200}
              placeholder="Ex. Architecture des ordinateurs"
              value={formData.titreCours}
              onChange={(event) => setFormData((current) => ({ ...current, titreCours: event.target.value }))}
              error={errors.titreCours}
            />
            <Textarea
              label="Description"
              rows={5}
              placeholder="Présentez les notions abordées dans ce cours."
              value={formData.descriptionCours}
              onChange={(event) => setFormData((current) => ({ ...current, descriptionCours: event.target.value }))}
              error={errors.descriptionCours}
            />
          </CardContent>
        </Card>

        <div className="flex justify-end gap-3 border-t border-[#E2E6F0] pt-4 dark:border-[#252D4A]">
          <Button type="button" variant="ghost" onClick={() => navigate(-1)} disabled={isSaving}>Annuler</Button>
          <Button type="submit" variant="primary" isLoading={isSaving} disabled={isSaving} leftIcon={<Save className="h-4 w-4" />}>
            {isEditMode ? 'Enregistrer' : 'Créer en brouillon'}
          </Button>
        </div>
      </form>
    </div>
  )
}
