# Modèle de données — Merise

Périmètre : prototype Backstage, événement solidaire fictif. Le modèle ne contient
aucune donnée de bénéficiaire.

## MCD

![Capture du MCD](maquettes/MCD.png)

### Entités et propriétés

- **UTILISATEUR** : #id_utilisateur, prénom, nom, courriel, mot_de_passe_hash,
  rôle, actif, créé_le, modifié_le.
- **ÉVÉNEMENT** : #id_événement, titre, description, début, fin, état,
  créé_le, modifié_le.
- **ACTIVITÉ** : #id_activité, titre, description, lieu, début, fin, état,
  effectif_minimum, créé_le, modifié_le.
- **ÉQUIPEMENT** : #id_équipement, nom, quantité, disponibilité, créé_le,
  modifié_le.
- **INCIDENT** : #id_incident, titre, description, état, créé_le, résolu_le.
- **JOURNAL** : #id_journal, type_entité, id_entité, action, détails, créé_le.

### Associations et cardinalités

```text
UTILISATEUR (0,N) ── AFFECTER ── (0,N) ACTIVITÉ

ÉVÉNEMENT   (0,N) ── COMPREND  ── (1,1) ACTIVITÉ

ACTIVITÉ    (0,N) ── DEMANDER ── (0,N) ÉQUIPEMENT

ACTIVITÉ    (0,N) ── CONCERNER ── (1,1) INCIDENT
UTILISATEUR (0,N) ── DÉCLARER ── (0,1) INCIDENT
UTILISATEUR (0,N) ── RÉDIGER ── (0,1) JOURNAL
```

Les associations `AFFECTER` et `DEMANDER` portent respectivement les attributs
`état, créé_le` et `quantité_demandée, état, retour_prévu_le, retour_réel_le,
créé_le, modifié_le`. Elles deviendront les tables associatives `ASSIGNMENTS`
et `EQUIPMENT_ALLOCATIONS` au MLD.

Le déclarant d'un incident et l'auteur d'une entrée de journal sont facultatifs
pour permettre une création système. Le journal conserve une référence logique
à l'entité modifiée (type + identifiant) afin de couvrir plusieurs types
d'entités ; cette référence n'est pas une clé étrangère.

### Règles de gestion

1. Une activité appartient à un seul événement ; un événement peut avoir
   plusieurs activités.
2. Un utilisateur peut être affecté à plusieurs activités, et une activité
   peut recevoir plusieurs utilisateurs. Une paire utilisateur-activité ne
   peut apparaître qu'une fois ; une affectation annulée est conservée.
3. Une activité peut demander plusieurs équipements, et un équipement peut
   être demandé par plusieurs activités. Une paire activité-équipement ne
   peut apparaître qu'une fois ; une quantité demandée est strictement
   positive et une demande annulée est conservée.
4. Les intervalles d'événement et d'activité ont une fin strictement après
   leur début. Les intervalles sont traités comme semi-ouverts `[début, fin[`,
   ce qui accepte deux créneaux exactement consécutifs (B1).
5. Seules les demandes de matériel approuvées (`APPROVED`) consomment le stock.
   Les demandes consommant du stock sur des activités simultanées ne peuvent
   pas dépasser la quantité disponible ; une demande annulée (`CANCELLED`) ne
   consomme plus de stock (B3).
6. Une activité ne peut passer à l'état « prête » si le nombre d'affectations
   actives est inférieur à son effectif minimum (B5).
7. Seules les activités publiées d'un événement publié sont présentées au
   public. La validation de publication est une règle métier applicative.

## MLD

![Capture du MLD](maquettes/MLD.png)

Les clés primaires sont indiquées par `PK`, les clés étrangères par `FK` et
les contraintes d'unicité par `UQ`. Les champs `created_at` et `updated_at`
sont stockés en date/heure SQL.

```text
USERS(
  id PK, first_name, last_name, email UQ, password_hash, role, is_active,
  created_at, updated_at
)

EVENTS(
  id PK, title, description, starts_at, ends_at, status,
  created_at, updated_at
)

ACTIVITIES(
  id PK, event_id FK -> EVENTS.id, title, description, location,
  starts_at, ends_at, status, min_volunteers, created_at, updated_at
)

ASSIGNMENTS(
  id PK, activity_id FK -> ACTIVITIES.id, user_id FK -> USERS.id,
  status, created_at, UQ(activity_id, user_id)
)

EQUIPMENT(
  id PK, name, quantity, status, created_at, updated_at
)

EQUIPMENT_ALLOCATIONS(
  id PK, activity_id FK -> ACTIVITIES.id,
  equipment_id FK -> EQUIPMENT.id, quantity_requested, status,
  expected_return_at NULL, actual_return_at NULL,
  created_at, updated_at, UQ(activity_id, equipment_id)
)

INCIDENTS(
  id PK, activity_id FK -> ACTIVITIES.id,
  reported_by FK -> USERS.id NULL, title, description, status,
  created_at, resolved_at
)

AUDIT_LOGS(
  id PK, actor_user_id FK -> USERS.id NULL, entity_type, entity_id,
  action, details, created_at
)
```

## Passage au schéma SQL

Le schéma est [schema.sql](../database/schema.sql), les vues, la procédure et
le trigger sont dans [advanced.sql](../database/advanced.sql), et le jeu
fictif est [seed.sql](../database/seed.sql). Les noms SQL sont en anglais pour
rester cohérents avec le starter PHP.

### Vérification des correspondances

| MCD | MLD / table SQL | Vérification |
|---|---|---|
| UTILISATEUR | `USERS` | Courriel unique, rôle, compte actif et mot de passe haché |
| ÉVÉNEMENT | `EVENTS` | Période valide et état de publication |
| ACTIVITÉ | `ACTIVITIES` | FK obligatoire vers `EVENTS`, effectif minimum et période |
| Association AFFECTER | `ASSIGNMENTS` | FK vers activité et utilisateur, paire unique, annulation conservée |
| ÉQUIPEMENT | `EQUIPMENT` | Quantité disponible et état |
| Association DEMANDER | `EQUIPMENT_ALLOCATIONS` | FK vers activité et matériel, quantité et état |
| INCIDENT | `INCIDENTS` | FK obligatoire vers activité ; déclarant `reported_by` facultatif |
| JOURNAL | `AUDIT_LOGS` | Auteur facultatif ; `entity_type` + `entity_id` référencent logiquement l'entité modifiée |

- Les associations N–N deviennent `assignments` et `equipment_allocations`.
- Les règles d'unicité des paires et les clés étrangères sont définies en SQL.
- B1, B3 et B5 nécessitent des contrôles entre plusieurs lignes : le schéma
  documente les données nécessaires, mais la règle doit être contrôlée côté
  service dans une transaction. Elle ne se réduit pas à une contrainte de
  colonne.
- `audit_logs.entity_type` et `entity_id` forment une référence polymorphe ;
  seule la référence à l'auteur est une clé étrangère.
- `sp_create_equipment` crée un équipement depuis le repository ; les triggers
  `trg_equipment_audit_after_insert` et
  `trg_equipment_audit_after_update` inscrivent ses changements dans
  `AUDIT_LOGS`.
- `v_equipment_inventory`, `v_equipment_status_summary`,
  `v_public_program` et `v_late_equipment_returns` sont consommées par les
  repositories/services de l'application.
- Dans le MLD illustré, chaque trait relie une FK à la PK référencée. Les
  cardinalités côté table enfant sont `(1,1)` pour une FK obligatoire et
  `(0,1)` pour une FK nullable ; côté table parente, `(0,N)` signifie qu'elle
  peut être référencée par plusieurs lignes ou par aucune.

### Extensions prévues

- **B8** mémorise les dates/heures prévues et réelles dans
  `EQUIPMENT_ALLOCATIONS` ; la vue `v_late_equipment_returns` repère les retards.
- **B9** s'appuie sur les états d'`EVENTS` et d'`ACTIVITIES` ; les contrôles de
  publication restent une règle métier.
- **B10** est un indicateur calculé à partir du socle ; aucun champ de score
  n'est nécessaire dans le MLD à ce stade.

Pour une base vide nommée dans `.env`, importer dans cet ordre :

```text
database/schema.sql
database/advanced.sql
database/seed.sql
```

Le SGBD requis est MySQL 8.0.16+ ou MariaDB 10.2.1+ pour appliquer les
contraintes `CHECK`. Le compte d'import doit autoriser la création de vues,
triggers et procédures stockées.

Ces scripts ciblent MySQL/MariaDB et ne suppriment pas les tables ou données
existantes. Ils ne constituent pas une migration d'une base déjà créée.
