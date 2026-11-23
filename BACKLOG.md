# Backlog — Backstage

Légende : ⬜ à faire · 🟨 en cours · ✅ terminé (démontrable, contrôlé serveur, testé, persisté, commité, explicable)

## Lundi — conception et socle
- ⬜ Cahier des charges personnalisé (`docs/cahier-des-charges.md`)
- ⬜ Acteurs et cas d'usage
- ⬜ MCD / MLD / schéma relationnel (`database/schema.sql`)
- ⬜ Architecture MVC / Slim
- ⬜ Maquettes : accueil, tableau de bord, fiche activité, formulaire, cas de refus (`docs/maquettes/`)
- ⬜ Contrat API initial (`docs/api.md`)
- ⬜ Première victoire : une donnée SQL affichée dans le navigateur

## Socle commun
- ⬜ Authentification et rôles (responsable / bénévole)
- ⬜ CRUD Event, Activity
- ⬜ Affectations (Assignment, relation N–N)
- ⬜ Matériel (Equipment, EquipmentAllocation)
- ⬜ Incidents
- ⬜ Invariants partagés (fin > début, quantité ≥ 0, activité non publiée invisible…)
- ⬜ Clause SQL avancé : vues, procédure, trigger, SQL versionné
- ⬜ Données de démonstration (`database/seed.sql`)

## Règles contractuelles
- ⬜ **B1** — Deux scènes, un seul bénévole
  - tests : chevauchement refusé ; créneaux jointifs acceptés ; modification d'horaires recontrôlée
- ⬜ **B3** — Le micro voyageur
  - tests : stock épuisé ; stock restant ; annulation libérant la capacité
- ⬜ **B5** — Une équipe complète, sinon rien
  - tests : sous le seuil → refus ; seuil atteint → acceptation ; affichage « X / minimum »

## Extensions (après le contractuel)
- ⬜ **B8** — Retour de matériel en retard
- ⬜ **B9** — Programme prêt à être publié
- ⬜ **B10** — Le feu tricolore de préparation

## Qualité et livraison
- ⬜ API REST (codes 200/201/400/403/404/415/422)
- ⬜ Tests et sécurité (CSRF, droits, injections)
- ⬜ Déploiement documenté
- ⬜ Évolution client / rapport d'incident
- ⬜ Recette et démonstration de vendredi
- ⬜ Tag de release
