# Architecture du starter

## Vue d'ensemble

```text
public/index.php
      │
      ├── charge .env + settings
      ├── crée Slim
      ├── crée Medoo
      ├── câble Repository / Service / Controller
      │
      └── charge les routes
              │
              ▼
          Controller
              │
              ▼
            Service
              │
              ▼
          Repository
              │
              ▼
             Medoo
              │
              ▼
              SQL
```

## Objets SQL avancés

Après `database/schema.sql`, le script `database/advanced.sql` crée :

- `sp_create_equipment`, appelée par `EquipmentRepository` pour les créations ;
- les triggers d'audit des insertions et modifications d'équipements ;
- `v_equipment_inventory` et `v_equipment_status_summary`, utilisées par
  `EquipmentRepository` ;
- `v_public_program`, utilisée par `ProgramRepository` et l'API publique ;
- `v_late_equipment_returns`, utilisée par le tableau de bord et l'API.

Les scripts et leur ordre d'import sont décrits dans le [README](../README.md).

## Pourquoi un Service ?

Le repository sait **lire et écrire les données**.

Le service sait **appliquer les règles métier**.

Exemple :
- Repository : « donne-moi les réservations qui se chevauchent ».
- Service : « si une réservation se chevauche, refuser la nouvelle réservation ».

Ne mettez pas vos règles importantes directement dans les routes ou les vues.

### B5 après une désaffectation

Le statut `READY` enregistré représente la dernière déclaration de préparation.
L'état opérationnel `preparation_status` est calculé par `PlanningService` à
partir du nombre courant d'affectations actives et du minimum de bénévoles.
Après une désaffectation persistée (`ASSIGNED` → `CANCELLED`), une activité
`READY` sous son minimum est présentée comme `TO_REVIEW` / « À REVOIR ». Ce choix
évite de dupliquer une donnée dérivable et garantit le même résultat après
rechargement dans le tableau de bord et dans la réponse API.

## Pourquoi un Repository ?

Le contrôleur ne doit pas connaître chaque détail de requête SQL/Medoo.

Cela rend :
- la lecture du code plus facile ;
- la logique métier plus claire ;
- les tests plus simples ;
- le changement d'accès aux données moins invasif.

## Gestion HTML et règles métier

La route publique `/` rend la vitrine à partir de `v_public_program`. Les fiches
publiques `/programme/{id}` lisent la même vue afin qu'une activité non publiée
ou rattachée à un événement non publié ne soit pas exposée.

`ManagementController` traite les formulaires de gestion et délègue à
`ManagementService`, puis `ManagementRepository`. Chaque écriture requiert un
rôle `ADMIN` ou `MANAGER` et un jeton CSRF. Les suppressions vérifient les
références avant d'écrire, sauf pour une activité : sa suppression efface ses
affectations, allocations matérielles et incidents dans une transaction, puis
conserve une trace d'audit de la suppression. Les changements d'horaire
d'activité et de quantité d'équipement sont validés contre B1 et B3. La création
de matériel continue d'utiliser `sp_create_equipment` via `EquipmentService`
afin de conserver le contrat SQL et son audit.

Les listes, formulaires et fiches partagent le rendu du site. Les listes
d'événements et d'activités filtrent côté serveur par recherche, période, état
et événement ; les filtres invalides sont signalés. Les affectations et
réservations sont créées/annulées via `PlanningService`, sans contourner ses
contrôles B1, B3 et B5.

La publication est refusée si l'événement n'a aucune activité non annulée ou si
une activité active ne compte pas au moins `max(1, min_volunteers)` affectations
actives. Une désaffectation qui casse cette condition repasse l'événement en
brouillon. Le formulaire synchronise les bénévoles sélectionnés avec les
affectations dans la même transaction que l'activité ; B1 est vérifiée avant
tout changement.

## Pourquoi des fichiers de routes séparés ?

On distingue ici :
- `routes/web.php` : HTML / navigation utilisateur ;
- `routes/api.php` : JSON / échanges applicatifs.

Ce n'est pas obligatoire dans Slim, mais c'est lisible et adapté au projet.

## Limites restantes

- récupération de mot de passe ;
- transactions métier complexes et concurrence d'écritures ;
- pagination des listes.

Les sessions locales et les comptes de démonstration ne sont pas prévus pour
une exposition publique.
