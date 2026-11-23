# Backstage — Le festival tient-il debout ?

## Présentation
Application de préparation d'un festival : activités, bénévoles, matériel et incidents.
Projet individuel réalisé pendant la semaine intensive Projets Web (BTS SIO SLAM, novembre 2026).

## Règles métier retenues

### Contractuelles
- **B1** — Deux scènes, un seul bénévole (planning, intermédiaire)
- **B3** — Le micro voyageur (matériel / capacité, avancée)
- **B5** — Une équipe complète, sinon rien (seuil / calcul, accessible)

### Extensions
1. **B8** — Retour de matériel en retard
2. **B9** — Programme prêt à être publié
3. **B10** — Le feu tricolore de préparation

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
Scripts dans `database/` (schéma, données de démonstration).

## Documentation
- [Backlog](BACKLOG.md)
- [Choix des règles](docs/CHOIX_REGLES.md)
- [Cahier des charges](docs/cahier-des-charges.md)
- [Maquettes](docs/maquettes/)
- [Architecture](docs/ARCHITECTURE.md)
- [Notes du starter](docs/STARTER.md)

## Auteur
Lys
