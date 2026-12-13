# Contrat API initial

Base locale : `http://127.0.0.1:8080`. L'API est séparée des pages HTML sous
`/api` et échange du JSON UTF-8.

## Routes disponibles

| Méthode | Route | Succès | Réponse |
|---|---|---:|---|
| GET | `/api/health` | 200 | `{"status":"ok","service":"backstage-orpheopolis"}` |
| GET | `/api/csrf` | 200 | Jeton CSRF de la session connectée |
| GET | `/api/csrf` | 403 | `FORBIDDEN` si aucune session |
| GET | `/api/equipment` | 200 | Tableau d'équipements, éventuellement vide |
| GET | `/api/equipment/{id}` | 200 | Équipement demandé |
| GET | `/api/equipment/{id}` | 404 | `EQUIPMENT_NOT_FOUND` |
| GET | `/api/equipment/late-returns` | 200 | Liste des retours de matériel en retard |
| GET | `/api/program` | 200 | Activités publiées d'événements publiés uniquement |
| POST | `/api/equipment` | 201 | Équipement créé et en-tête `Location` |
| POST | `/api/equipment` | 403 | Rôle insuffisant ou jeton CSRF absent/invalide |
| POST | `/api/equipment` | 400 | `INVALID_REQUEST` : JSON absent, mal formé ou non objet |
| POST | `/api/equipment` | 415 | `INVALID_REQUEST` : type de contenu non JSON |
| POST | `/api/equipment` | 422 | `VALIDATION_ERROR` : champ métier invalide |
| POST | `/api/assignments` | 201 | Affectation acceptée |
| POST | `/api/assignments` | 403 | Rôle insuffisant ou jeton CSRF absent/invalide |
| POST | `/api/assignments` | 422 | Refus B1 : chevauchement |
| POST | `/api/assignments/{id}/cancel` | 200 | Affectation annulée et préparation de l'activité recalculée |
| POST | `/api/assignments/{id}/cancel` | 403 | Rôle insuffisant ou jeton CSRF absent/invalide |
| POST | `/api/assignments/{id}/cancel` | 404 | Affectation inconnue |
| POST | `/api/assignments/{id}/cancel` | 422 | Affectation déjà annulée |
| POST | `/api/equipment-allocations` | 201 | Allocation acceptée |
| POST | `/api/equipment-allocations` | 403 | Rôle insuffisant ou jeton CSRF absent/invalide |
| POST | `/api/equipment-allocations` | 422 | Refus B3 : stock insuffisant |
| POST | `/api/equipment-allocations/{id}/cancel` | 200 | Allocation annulée |
| POST | `/api/equipment-allocations/{id}/cancel` | 403 | Rôle insuffisant ou jeton CSRF absent/invalide |
| POST | `/api/activities/{id}/ready` | 200 | Activité déclarée prête |
| POST | `/api/activities/{id}/ready` | 403 | Rôle insuffisant ou jeton CSRF absent/invalide |
| POST | `/api/activities/{id}/ready` | 422 | Refus B5 : effectif insuffisant |

Toutes les routes d'écriture exigent une session authentifiée avec le rôle
`ADMIN` ou `MANAGER` et un jeton CSRF. Les requêtes sans session ou rôle suffisant
reçoivent `403 FORBIDDEN`; un jeton absent ou invalide reçoit
`403 CSRF_FAILED`.

Après connexion via `/login`, récupérer le jeton avec `GET /api/csrf` en
conservant le cookie de session, puis l'envoyer sur chaque écriture avec
l'en-tête `X-CSRF-Token`.

### Équipe et préparation B5

`POST /api/assignments/{id}/cancel` désaffecte durablement le bénévole en
passant l'affectation à `CANCELLED`. La réponse contient l'affectation et
l'activité avec `assigned`, `minimum`, `preparation_status` et
`preparation_label`. Après une désaffectation, une activité dont le statut
enregistré est `READY` mais dont l'effectif passe sous le minimum expose
`preparation_status: "TO_REVIEW"` et `preparation_label: "À REVOIR"`.

`READY` reste le statut métier enregistré de la dernière déclaration de
préparation. La disponibilité réelle de l'équipe est recalculée côté serveur à
chaque lecture à partir des affectations `ASSIGNED`; aucun changement de schéma
ni script JavaScript n'est nécessaire. Le tableau de bord, les fiches HTML et
la réponse API utilisent cette même préparation calculée. Si l'effectif reste
au seuil après retrait, `preparation_status` reste `READY`.

### Équipement

Exemple de création (`Content-Type: application/json`) :

```json
{
  "name": "Micro HF",
  "quantity": 2,
  "status": "AVAILABLE"
}
```

`name` est une chaîne obligatoire de 1 à 150 caractères après suppression des
espaces extérieurs. `quantity` est un entier positif ou nul (défaut : `1`).
`status` vaut `AVAILABLE`, `MAINTENANCE` ou `UNAVAILABLE` (défaut :
`AVAILABLE`). Les objets retournés comprennent `id`, `name`, `quantity`,
`status` et `created_at`.

La création passe par `sp_create_equipment`. Le trigger d'audit enregistre
l'ajout. La réponse est l'objet relu depuis la vue d'inventaire, avec son
identifiant et sa date de création. Une erreur de validation a la forme :

```json
{
  "error": "VALIDATION_ERROR",
  "message": "Le nom doit être une chaîne."
}
```

### Programme public

`GET /api/program` lit la vue `v_public_program` et ne retourne que les
activités `PUBLISHED` rattachées à un événement `PUBLISHED`. Chaque entrée
contient `event_id`, `event_title`, `activity_id`, `activity_title`,
`activity_description`, `location`, `starts_at` et `ends_at`.

### Retours en retard

`GET /api/equipment/late-returns` lit `v_late_equipment_returns`. Chaque entrée
contient l'équipement, l'activité, la quantité, les heures prévue/réelle et le
retard calculé en minutes. Une heure réelle nulle signifie que le matériel
n'est pas encore rendu.

## Gestion HTML

- La vitrine publique `GET /` et les fiches `GET /programme/{id}` sont
  consultables sans session. Elles n'exposent que les activités publiées
  d'événements publiés ; une fiche non publiée répond 404.
- Les pages HTML `/events`, `/activities`, `/volunteers`, `/equipment` et
  `/incidents` donnent accès au CRUD aux rôles `ADMIN` et `MANAGER`. Chaque
  création, modification et suppression est validée côté serveur et protégée
  par session et CSRF.
- La suppression d'une activité retire aussi ses affectations, réservations
  matérielles et incidents dans une transaction ; la trace d'audit est conservée.
- La suppression d'un événement reste bloquée tant que des activités y sont
  rattachées. Les autres suppressions référencées restent refusées.
- Les modifications d'horaires d'activités préservent B1 ; les modifications de
  quantité de matériel préservent les réservations approuvées simultanées B3.
- La gestion des affectations et réservations se fait depuis la fiche activité.
  Les refus B1, B3 et B5 sont affichés après retour serveur.

L'authentification reste une session locale, sans récupération de mot de passe.
N'utilisez pas de données réelles et n'exposez pas le serveur de démonstration
sur Internet.
