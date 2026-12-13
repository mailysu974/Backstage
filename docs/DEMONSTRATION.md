# Scénario de démonstration — Backstage

**Étudiant :** Lys
**Sujet :** Backstage — événement solidaire fictif
**Règles :** B1, B3, B5

## Données de démonstration

Le public ouvre `/` sans compte et consulte uniquement le programme publié.
Chaque fiche publiée est accessible par le lien « Voir la fiche » sous
`/programme/{id}` ; une activité non publiée n'est pas visible sur ce parcours.
Se connecter comme responsable avec `alex.bernard@example.test` / `password`
pour consulter les effectifs sur `/dashboard`.

## Démonstration

1. Présenter le problème de coordination des bénévoles, du matériel et des activités.
2. Ouvrir la page publique `/` sans session, consulter une fiche publiée, puis
   montrer le tableau de bord après connexion responsable.
3. B1 : affecter un bénévole à deux activités dont les horaires se chevauchent ; montrer le refus.
4. B1 limite : créer ou montrer des créneaux exactement consécutifs acceptés.
5. B3 : demander plus de matériel que le stock restant sur des activités simultanées ; montrer le refus.
6. B5 : déclarer l’activité de préparation prête avec seulement 0 bénévole sur un seuil de 2 ; montrer le refus.
7. Montrer les réponses JSON, les rôles serveur et les tests automatisés.
