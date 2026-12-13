# Backlog — Backstage / Orphéopolis

Contexte : événement solidaire fictif inspiré d'Orphéopolis, en conservant le périmètre Backstage (activités, bénévoles, matériel et incidents). Aucun lien officiel ; données de démonstration uniquement.

Légende : ⬜ à faire · 🟨 en cours · ✅ terminé (démontrable, contrôlé serveur, testé, persisté, commité, explicable)

## Lundi — conception et socle
- ✅ Cahier des charges personnalisé (`docs/cahier-des-charges.md`)
- ✅ Acteurs et cas d'usage
- ✅ MCD / MLD / schéma relationnel (`database/schema.sql`)
- ✅ Architecture MVC / Slim
- ✅ Maquettes : accueil, tableau de bord, fiche activité, formulaire, cas de refus (`docs/maquettes/`)
- ✅ Contrat API initial (`docs/api.md`)
- ✅ Première victoire : une donnée SQL affichée dans le navigateur

## Socle commun
- ✅ Vitrine publique : présentation, programme et fiche publiée (routes vérifiées avec fixtures de test)
- ✅ Connexion / déconnexion et rôles serveur (administrateur / responsable / bénévole)
- ✅ CRUD Event, Activity (titre, lieu, début, fin, état)
- ✅ CRUD bénévoles, équipements (quantité), demandes de matériel et incidents
- ✅ Affectations (Assignment, relation N–N)
- ✅ Recherche, filtres et tableau de bord « aujourd'hui / à traiter »
- ✅ Parcours création → mise à jour → consultation avec relations persistées
- ✅ Historique minimal des changements significatifs (date et auteur)
- ✅ Invariants partagés (fin > début, quantité ≥ 0, activité non publiée invisible…)
- ✅ Clause SQL avancé : trigger métier, procédure stockée appelée par un repository, quatre vues utilisées dans l'application
- ✅ Vues, procédure et triggers versionnés et documentés
- 🟨 Données de démonstration (`database/seed.sql`) : le serveur actif renvoie actuellement 0 activité publiée ; import/configuration de la base à confirmer
- ✅ API JSON indépendante du HTML : liste, détail et création métier
- ✅ Authentification, autorisations, CSRF, validation serveur et tests de sécurité

## Règles contractuelles
- ✅ **B1** — Deux scènes, un seul bénévole
  - tests : chevauchement refusé ; créneaux jointifs acceptés ; modification d'horaires recontrôlée
- ✅ **B3** — Le micro voyageur
  - tests : stock épuisé ; stock restant ; annulation libérant la capacité
- ✅ **B5** — Une équipe complète, sinon rien
  - tests : sous le seuil → refus ; seuil atteint → acceptation ; affichage « X / minimum »
  - mercredi : désaffectation persistée ; état de préparation recalculé en « À REVOIR » sous le minimum, sans changement si l'effectif reste suffisant
- 🟨 **B1 / INC-MAI-01** — signalement enquêté : jointif autorisé, modification sans conflit persistée, chevauchement refusé sans mutation SQL ; test route Slim ajouté (`docs/INC-MAI-01.md`). Issue/commentaire GitHub et commit restent à faire.

## Extensions (après le contractuel)
- ✅ **B8** — Retour de matériel en retard (champs, vue, affichage et API)
- ✅ **B9** — Programme prêt à être publié
- ✅ **B10** — Le feu tricolore de préparation

## Qualité et livraison
- ✅ API REST (codes 200/201/400/403/404/415/422)
- ✅ Tests et sécurité mardi (CSRF, droits, validation serveur)
- ✅ Déploiement documenté (installation MAMP/Windows, base SQL et démarrage)
- 🟨 Évolution client / rapport d'incident : rapport et test prêts ; issue liée et commentaire de clôture non publiés (authentification GitHub requise)
- ✅ Recette et démonstration vérifiées localement : HTTP, MySQL, API, vitrine et règles métier
- ✅ Tag de release `v1.0.0`
