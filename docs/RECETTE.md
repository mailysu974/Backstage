# Rapport de recette — socle mardi, évolution mercredi et signalement jeudi

Projet : Backstage
Date : 26 novembre 2026

| ID | Fonction | Résultat attendu | Résultat obtenu | Statut |
|---|---|---|---|---|
| R01 | GET `/api/health` | 200 JSON | 200 JSON | ✅ |
| R02 | GET `/api/equipment` | 200 tableau | 200 tableau UTF-8 | ✅ |
| R03 | GET `/api/program` | 200 activités publiées | 200 avec 3 activités | ✅ |
| R04 | POST API sans session | 403 | 403 | ✅ |
| R05 | Connexion responsable | 303 vers `/dashboard` | 303 puis 200 | ✅ |
| R06 | B1 chevauchement | 422 explicite | Test service vert | ✅ |
| R07 | B1 créneau jointif | Accepté | Test service vert | ✅ |
| R08 | B3 stock épuisé | 422 explicite | Test service vert | ✅ |
| R09 | B3 annulation | Capacité libérée | Test service vert | ✅ |
| R10 | B5 sous seuil | 422 explicite | 422 HTTP | ✅ |
| R11 | B5 seuil atteint | Activité `READY` | Test service vert | ✅ |
| R12 | Connexion responsable | 303 vers `/dashboard` | 303 puis `/dashboard` 200 | ✅ |
| R13 | Tableau de bord | Effectifs et missions affichés | HTTP 200 avec effectifs | ✅ |
| R14 | `/api/csrf` connecté | 200 avec jeton | Jeton 64 caractères | ✅ |
| R15 | `/api/health` | 200 JSON | HTTP 200 vérifié | ✅ |
| R16 | `/api/equipment` | 200 tableau | HTTP 200 avec données MySQL | ✅ |
| R17 | `/api/program` | 200 activités publiées | 3 activités publiées | ✅ |
| R18 | Page publique `/` | 200 HTML | Programme, matériel, résumé et retours visibles | ✅ |
| R19 | B5 désaffectation 3 → 2 | `READY` devient `À REVOIR` | `preparation_status=TO_REVIEW`, 2/3 | ✅ |
| R20 | B5 désaffectation 4 → 3 | L'activité reste prête | `preparation_status=READY`, 3/3 | ✅ |
| R21 | CRUD événements / activités / bénévoles / matériel / incidents | Ajout, modification, suppression | Cas MySQL vert dans `tests/business-rules.php` | ✅ |
| R22 | CRUD sans rôle responsable ou sans CSRF | Refus serveur | Cas vert dans `tests/business-rules.php` | ✅ |
| R23 | Suppression d'activité avec références | Dépendances supprimées en transaction, audit conservé | Cas vert dans `tests/business-rules.php` | ✅ |
| R24 | Modifier un horaire avec conflit existant | Refus B1 | Cas vert dans `tests/business-rules.php` | ✅ |
| R25 | Réduire le stock sous les réservations approuvées | Refus B3 | Cas vert dans `tests/business-rules.php` | ✅ |
| R26 | Affecter / retirer un bénévole sur une fiche | Contrôle B1, mise à jour après rechargement | Cas vert dans `tests/business-rules.php` | ✅ |
| R27 | Réserver / annuler du matériel sur une fiche | Contrôle B3, mise à jour après rechargement | Cas vert dans `tests/business-rules.php` | ✅ |
| R28 | Publication d’événement avec activité sous-dotée | Refus explicite | Cas vert dans `tests/business-rules.php` | ✅ |
| R29 | Retrait du bénévole minimum d’un événement publié | L’événement repasse en brouillon | Cas vert dans `tests/business-rules.php` | ✅ |
| R30 | Sélection de bénévoles dans le formulaire activité | Affectations persistées avec contrôle B1 | Cas vert dans `tests/business-rules.php` | ✅ |
| R31 | Incident INC-MAI-01 : jointif, modification valide, chevauchement refusé | B1 côté serveur ; refus sans mutation | Route Slim exercée par requête PSR-7 ; SQL comparé avant/après, cas vert | ✅ |
| R32 | Vitrine publique et fiches publiées sans session | Accueil 200, fiche publiée 200, fiche non publiée 404 | Cas de non-régression MySQL dans `tests/business-rules.php` | ✅ |
| R33 | Filtres listes événements / activités | Recherche, état, période, événement et tri | Cas MySQL filtré dans `tests/business-rules.php` | ✅ |
| R34 | Minimum de bénévoles | 0 refusé, minimum effectif égal à 1 ou plus | Cas de validation métier et schéma SQL | ✅ |
| R35 | Qualité des saisies et données | Date passée avertie, événement sans activité signalé | Cas d’interface dans `tests/business-rules.php` | ✅ |

### Vérification finale locale — 13 décembre 2026

- `php tests/http-input.php` : 10 scénarios HTTP/CSRF verts.
- PHP MAMP 8.3.1 avec `pdo_mysql` : tests métier/CRUD/B1/B3/B5 verts.
- Serveur PHP sur `127.0.0.1:8080` :
  - `GET /api/health` : 200 ;
  - `GET /api/program` : 200 avec les activités publiées ;
  - `GET /` : 200 avec le programme public.

### Preuve avant / après B5

- Avant : activité enregistrée `READY`, 3 affectations actives pour un minimum
  de 3 ; le tableau de bord calcule `READY`.
- Après : une affectation est persistée `CANCELLED`, 2 restent actives ; au
  rechargement, le serveur calcule `TO_REVIEW` (« À REVOIR ») et affiche 2/3.
- Cas de contrôle : 4 affectations pour un minimum de 3, puis désaffectation ;
  il reste 3/3 et l'état calculé demeure `READY`.

Le statut opérationnel est calculé côté serveur, pas par JavaScript. Le champ
en base `READY` reste la dernière déclaration enregistrée ; `preparation_status`
reflète l'effectif actuel et est la source de présentation HTML/API.

### Gestion des données

Les responsables peuvent ajouter, modifier et supprimer événements, activités,
bénévoles, matériel et incidents. Les formulaires et suppressions sont protégés
par rôle et CSRF. La suppression d'une activité supprime ses affectations,
allocations matérielles et incidents liés dans une transaction, tout en
conservant la trace d'audit ; la suppression d'un événement avec des activités
reste refusée. B1 est aussi contrôlée lors de la modification d'un horaire
d'activité ; B3 lors d'une réduction d'inventaire. Les affectations et
réservations se gèrent depuis la fiche activité.

Pour vérifier l'interface : connexion comme responsable, puis ouvrir
`/events`, `/activities`, `/volunteers`, `/equipment` ou `/incidents`. Les pages
affichent un message après chaque écriture ou refus, et conservent les valeurs
du formulaire après une erreur de validation.

Les scénarios CRUD et B1 ont été exécutés avec PHP MAMP 8.3.1 et `pdo_mysql`
sur la base configurée localement. `tests/business-rules.php` termine avec les
règles métier, CRUD, B1, B3 et B5 vertes ; `tests/http-input.php` valide ses dix
scénarios HTTP/CSRF. Le cas INC-MAI-01 passe par le routeur Slim en requêtes
PSR-7, sans navigateur ni serveur TCP. Les fixtures de recette sont nettoyées
par le test ; lancer ces écritures uniquement sur une base de test.

Le résultat et les limites du signalement non confirmé sont détaillés dans le
[rapport d’investigation INC-MAI-01](INC-MAI-01.md).

### Publication d'événements et affectation

Le formulaire d'activité permet de choisir plusieurs bénévoles actifs. Les
sélections sont vérifiées par B1 puis enregistrées avec l'activité. Un événement
ne peut être publié que s'il a au moins une activité non annulée et si chaque
activité active compte au moins un bénévole et respecte son minimum B5. Si une
désaffectation casse cette règle, son statut est immédiatement remis à
`DRAFT`; il faudra corriger les effectifs puis le republier.

### Analyse d'impact

- **Modèle** : aucun changement de schéma. `assignments.status` possède déjà
  l'état `CANCELLED`; le statut `activities.status=READY` reste la dernière
  validation enregistrée.
- **Repository** : lecture d'une affectation et transition persistée
  `ASSIGNED` → `CANCELLED`.
- **Service** : désaffectation, recalcul du nombre actif et état dérivé
  (`READY` ou `TO_REVIEW`) au seuil B5.
- **Contrôleur/API** : `POST /api/assignments/{id}/cancel`, protégé par rôle et
  CSRF; la réponse fournit les mêmes champs calculés que le tableau de bord.
- **Vues HTML** : tableau de bord, liste d'activités et fiche affichent
  « À REVOIR » lorsqu'une activité READY passe sous son minimum.
- **B1/B3** : les contrôles existants restent en place ; les changements
  d'horaire et de quantité passent aussi par ces règles.

## Comptes de démonstration

- `camille.durand@example.test` / `password` : ADMIN
- `alex.bernard@example.test` / `password` : MANAGER
- `sarah.petit@example.test` / `password` : VOLUNTEER
