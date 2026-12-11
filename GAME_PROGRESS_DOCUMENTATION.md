# RÈGLES DE PROGRESSION ET LOGIQUE DE DÉBLOCAGE ESCAPE GAME (PHASE 11)
## Projet : QuestLearn AI

---

## 1. Modèle de Progression d'une Salle

Chaque secteur du complexe Escape Game intègre des métriques de complétion précises :
- **Nombre de missions :** entre 1 et 3 missions par salle.
- **Progression d'une salle :**
$$\text{Progression}_{\text{salle}} (\%) = \text{round}\left( \frac{\sum \text{Progression des missions}}{\text{Nombre total de missions de la salle}} \right)$$

Lorsque la progression atteint 100%, le statut de la salle bascule automatiquement à `COMPLETED`.

---

## 2. Matrice des Conditions de Déblocage

Les transitions d'état entre les 5 salles s'articulent selon la règle de dépendance séquentielle :

```
┌─────────────────────────────────┐
│     Salle 01 : Initiation       │  Statut initial : COMPLETED (100%)
└────────────────┬────────────────┘
                 │
                 ▼ Déverrouille automatiquement
┌─────────────────────────────────┐
│     Salle 02 : Assembleur       │  Statut initial : IN_PROGRESS (60%)
└────────────────┬────────────────┘
                 │ Condition : Compléter Mission Delta (#202)
                 ▼
┌─────────────────────────────────┐
│     Salle 03 : Réseaux          │  Statut initial : AVAILABLE (0%)
└────────────────┬────────────────┘
                 │ Condition : Compléter Missions 301 & 302
                 ▼
┌─────────────────────────────────┐
│     Salle 04 : I.A.             │  Statut initial : LOCKED
└────────────────┬────────────────┘
                 │ Condition : Salle 04 validée + 12 étoiles cumulées
                 ▼
┌─────────────────────────────────┐
│     Salle 05 : Quantique        │  Statut initial : LOCKED (Épreuve Finale)
└─────────────────────────────────┘
```

---

## 3. Sécurité d'Accès Côté Frontend

1. **Vérification via Service (`canAccessRoom`) :**
   Avant toute navigation vers `/student/game/rooms/:roomId`, le routeur interroge `studentGameService.canAccessRoom(roomId)`.
2. **Double barrière dans `GameRoomPage` :**
   Si un utilisateur saisit manuellement l'URL d'une salle verrouillée (ex: `/student/game/rooms/4`), la page active l'intercepteur de sécurité `ShieldAlert`, désactive le rendu des missions et propose un bouton de retour vers la carte.
3. **Protection des Missions :**
   Une mission dont le statut est `LOCKED` désactive son bouton d'action et affiche un cadenas explicite.
