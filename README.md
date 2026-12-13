# Backstage — Événement solidaire inspiré d'Orphéopolis

## Présentation
Prototype pédagogique indépendant pour préparer un événement solidaire fictif, en prenant Orphéopolis comme inspiration de contexte. Le périmètre métier reste celui du sujet Backstage : activités, bénévoles, matériel, incidents et programme public.

Ce projet étudiant n'est ni une commande, ni un outil officiel, ni un service d'Orphéopolis. Les données de démonstration sont fictives et ne doivent pas contenir d'informations sur de vrais bénéficiaires.

Projet individuel réalisé pendant la semaine intensive Projets Web (BTS SIO SLAM, novembre 2026).

## Règles métier retenues

### Contractuelles
- **B1** — Deux scènes, un seul bénévole : une personne ne peut pas être affectée à deux activités qui se chevauchent.
- **B3** — Le micro voyageur : les demandes simultanées ne dépassent pas la quantité de matériel disponible.
- **B5** — Une équipe complète, sinon rien : une activité n'est prête que si elle atteint son effectif minimum.

### Extensions
1. **B8** — Retour de matériel en retard
2. **B9** — Programme prêt à être publié
3. **B10** — Le feu tricolore de préparation

Le projet doit aussi respecter le socle Backstage et la clause SQL avancé de l'énoncé : vitrine publique, comptes et rôles, API JSON, historique minimal, un trigger métier, une procédure stockée appelée depuis un repository et deux vues SQL exploitées dans l'application.

## Stack
PHP 8.2+, Slim 4, Medoo/PDO, MySQL/MariaDB.

## Installation

```bash
composer install
cp .env.example .env   # PowerShell : Copy-Item .env.example .env
composer serve
```

Ne jamais committer `.env`.

## Base de données
Créez une base vide correspondant à votre `.env`, puis importez
`database/schema.sql`, `database/advanced.sql` puis `database/seed.sql` dans cet
ordre. Le premier script crée les tables, le second les vues, le trigger et la
procédure, et le dernier ajoute les données fictives. Importez-les une seule
fois dans une base vide ; `advanced.sql` peut être réimporté pour recréer les
objets SQL avancés. Voir le [MCD / MLD](docs/MCD-MLD.md).

Prérequis SQL : MySQL 8.0.16+ ou MariaDB 10.2.1+ (contraintes `CHECK`
appliquées). Le compte SQL doit pouvoir créer vues, triggers et procédures.

## Documentation
- [Backlog](BACKLOG.md)
- [Choix des règles](docs/CHOIX_REGLES.md)
- [Cahier des charges](docs/cahier-des-charges.md)
- [Contrat API initial](docs/api.md)
- [MCD / MLD Merise](docs/MCD-MLD.md)
- [Maquettes](docs/maquettes/)
- [Architecture](docs/ARCHITECTURE.md)
- [Recette fonctionnelle](docs/RECETTE.md)
- [Rapport d’incident INC-MAI-01](docs/INC-MAI-01.md)
- [Notes du starter](docs/STARTER.md)

## Comptes de démonstration

Mot de passe commun : `password`

- Administrateur : `camille.durand@example.test`
- Responsable : `alex.bernard@example.test`
- Bénévole : `sarah.petit@example.test`

## Tests mardi et évolution du mercredi

```bash
php tests/http-input.php
# Avec le PHP MAMP/PDO MySQL :
/c/MAMP/bin/php/php8.3.1/php.exe -c /c/MAMP/conf/php8.3.1/php.ini tests/business-rules.php
```

Le test métier affiche aussi les deux preuves B5 :
`3/3 READY -> 2/3 À REVOIR` et `4/3 READY -> 3/3 READY`.
Il couvre également les formulaires CRUD et les refus B1/B3 liés aux
modifications de planning et de stock.

Pour lancer l'application sous Windows avec le PHP MAMP (qui fournit `pdo_mysql`),
démarrer d'abord MySQL dans MAMP, puis exécuter :

```powershell
& 'C:\MAMP\bin\php\php8.3.1\php.exe' -c 'C:\MAMP\conf\php8.3.1\php.ini' -S 127.0.0.1:8080 -t public public/router.php
```

Ouvrir ensuite `http://127.0.0.1:8080`. `composer serve` convient si le PHP CLI
utilisé par Composer dispose aussi de l'extension `pdo_mysql`.

## Gestion des données

Après connexion avec un compte `ADMIN` ou `MANAGER`, les pages Événements,
Activités, Bénévoles, Matériel et Incidents proposent l'ajout, la modification
et la suppression. La suppression d'une activité efface dans une transaction
ses affectations, allocations matérielles et incidents liés, tout en conservant
une trace d'audit. Les événements et autres éléments encore référencés ne sont
pas supprimés. Les formulaires vérifient les rôles et le jeton CSRF côté serveur ;
B1 protège aussi les changements d'horaires et B3 les changements de stock.
Depuis une fiche activité, un responsable peut gérer les affectations et les
réservations de matériel.

Les listes d'événements et d'activités peuvent être recherchées et filtrées par
état, période et événement, puis triées par date ou par nom. Le formulaire
d'activité exige au moins un bénévole ; les dates passées sont autorisées pour
l'historique mais signalées avant enregistrement. Le jeu de démonstration inclut
un programme publié visible sur la vitrine.

Les comptes bénévoles sont créés par un responsable avec un mot de passe initial
d'au moins 8 caractères. Les rôles administrateur et responsable ne sont pas
modifiables depuis la page Bénévoles.

Le formulaire d'activité permet de choisir les bénévoles affectés. Un événement
ne peut être publié que si chaque activité non annulée respecte son minimum B5
et compte au moins un bénévole. Si une désaffectation fait passer une activité
sous ce seuil, l'événement repasse en brouillon et doit être republié après
correction de l'effectif.

La vitrine publique est accessible sans compte à `/`. Elle ne présente que le
programme publié ; les fiches publiques sont disponibles sous
`/programme/{id}` et une activité non publiée y répond 404.

## Auteur
Lys
