# RÈGLES DE PROGRESSION PÉDAGOGIQUE ET ÉTAT DES LEÇONS (PHASE 10)
## Projet : QuestLearn AI

---

## 1. Machine à états d'une leçon

Chaque leçon pédagogique suit un cycle de vie d'apprentissage strict à 3 états, défini dans `learning.types.ts` par le type `LessonStatus` :

```
                  ┌──────────────────────┐
                  │    NON_COMMENCE      │
                  └──────────┬───────────┘
                             │
                             │ (Première ouverture de la leçon)
                             ▼
                  ┌──────────────────────┐
                  │       EN_COURS       │◄────────┐
                  └──────────┬───────────┘         │
                             │                     │
                             │ (Clic sur "Marquer  │ (Révision /
                             │  comme terminée")   │  Réouverture)
                             ▼                     │
                  ┌──────────────────────┐         │
                  │       TERMINE        │─────────┘
                  └──────────────────────┘
```

### Signification des statuts :
1. **`NON_COMMENCE` :** La leçon est accessible dans le programme mais l'apprenant n'a pas encore consulté son contenu. Badge gris neutre.
2. **`EN_COURS` :** L'apprenant a ouvert la leçon, consulte les notions, regarde la vidéo ou télécharge les documents. Badge bleu / ambre avec indicateur d'activité.
3. **`TERMINE` :** L'étudiant a explicitement validé la complétion de la leçon via l'action dédiée. Badge vert émeraude avec icône de coche (`CheckCircle2`).

---

## 2. Règles de calcul de progression

### A. Progression d'un chapitre
La progression d'un chapitre est calculée sur la base du ratio de leçons achevées :
$$\text{Progression}_{\text{chapitre}} (\%) = \text{round}\left( \frac{\sum \text{Leçons validées (TERMINE)}}{\text{Nombre total de leçons du chapitre}} \times 100 \right)$$

*Remarque :* Si un chapitre ne comporte aucune leçon, la progression par défaut est de 0%.

### B. Progression d'un cours
La progression globale d'un cours agrège l'ensemble des leçons de tous ses chapitres :
$$\text{Progression}_{\text{cours}} (\%) = \text{round}\left( \frac{\sum_{\text{chapitres}} \text{Leçons validées}}{\sum_{\text{chapitres}} \text{Total leçons}} \times 100 \right)$$

### C. Statut global d'un cours (`CourseStatus`)
Le statut du cours est déduit dynamiquement de la progression calculée :
- **`NON_COMMENCE` :** Progression = 0% et aucune leçon en cours.
- **`EN_COURS` :** $0\% < \text{Progression} < 100\%$ ou au moins une leçon à l'état `EN_COURS`.
- **`TERMINE` :** Progression = 100% (toutes les leçons ont le statut `TERMINE`).

---

## 3. Règle de navigation séquentielle

Pour préserver la cohérence didactique et éviter les sauts désordonnés dans les notions :
- **Leçon précédente :** pointe vers la leçon immédiatement antérieure dans l'ordre séquentiel du chapitre (ou `null` s'il s'agit de la toute première leçon du chapitre).
- **Leçon suivante :** pointe vers la leçon immédiatement postérieure dans l'ordre séquentiel (ou `null` s'il s'agit de la dernière leçon).
- Lorsqu'une leçon est marquée comme terminée, l'interface active instantanément l'action rapide d'avancement vers la leçon suivante.

---

## 4. Persistance et synchronisation

1. **Session Frontend :** L'état de progression est stocké de manière réactive par `MockLearningService` et mis à jour immédiatement lors de l'appel à `markLessonCompleted(idLecon)`.
2. **Synchronisation API :** Lors de la connexion avec le backend Laravel, un appel `POST /api/etudiant/lecons/{id}/completer` est émis pour synchroniser la base relationnelle SQL (`tentatives`, `progression_cours`). En mode hors-ligne ou de secours, la persistance in-memory garantit le bon fonctionnement immédiat dans l'interface et la réussite des tests de recette.
