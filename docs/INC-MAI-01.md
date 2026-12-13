# Rapport d’investigation — INC-MAI-01

**Projet :** Backstage — événement fictif  
**Date d’investigation :** 26 novembre 2026  
**Issue reçue :** [AstrowareConception/BTS2-projets-web#5](https://github.com/AstrowareConception/BTS2-projets-web/issues/5)  
**Issue de suivi :** à créer dans `mailysu974/Backstage` (publication GitHub en attente d’authentification)  
**Version :** arbre de travail basé sur `6b82e92` ; modifications locales non commitées  
**Environnement :** PHP MAMP 8.3.1 avec `pdo_mysql`, application PHP/Slim et base MySQL configurée pour la recette ; données de test fictives créées puis supprimées par le test  
**Statut proposé :** Non reproduit — protections vérifiées dans les conditions testées

## 1. Qualification

**Signalement (non confirmé).** Une bénévole aurait déplacé un atelier et vu la même personne sur deux missions qui semblaient se chevaucher. Après actualisation, elle ne savait pas si le changement avait été enregistré. Le rapport est ponctuel et ne comprend ni URL, ni identifiant des activités, ni capture, ni requête/réponse HTTP.

**Règle et attendu.** B1 interdit à une personne d’être affectée à deux activités dont les intervalles se recouvrent. Les créneaux jointifs sont permis. Le contrôle doit être appliqué lors d’une affectation et lors d’une modification d’horaire. Un refus ne doit pas altérer les horaires ni les affectations persistés.

**Impact potentiel.** Un conflit réel pourrait compromettre la coordination du festival et l’intégrité du planning. La priorité « urgent » est rapportée, pas confirmée ; aucun conflit persistant n’a été observé pendant cette enquête. L’impact réel et la gravité restent à qualifier avec la déclarante.

**Faits connus :** signalement rapporté une seule fois ; aucun artefact technique reçu.  
**Hypothèses testées :** conflit accepté lors d’une édition ; auto-conflit de l’activité éditée ; refus sans conservation cohérente ; comportement voisin de B5.  
**Informations manquantes :** URI/page, date et heures complètes avec fuseau, IDs événement/activités/bénévole, action exacte (édition d’horaire ou affectation), rôle réellement utilisé, confirmation du résultat après rechargement, méthode/statut HTTP et éventuel message affiché.

**Questions à adresser à Nora :**

1. Quelle page et quelle URL (sans paramètres ou données confidentielles) avez-vous ouvertes ?
2. Avez-vous modifié les heures de l’activité, ajouté/déplacé une affectation, ou seulement consulté un calendrier ?
3. Pouvez-vous transmettre les IDs fictifs de l’événement, des deux activités et du compte bénévole, ainsi que les heures avant/après ?
4. Après le rechargement, quelles heures et affectations étaient visibles ? Le message de validation a-t-il changé ?
5. Si vous pouvez reproduire, pouvez-vous fournir une capture expurgée et, depuis l’onglet Réseau, méthode, chemin, statut HTTP et corps de réponse expurgé ? Ne transmettez aucun cookie, jeton CSRF, mot de passe ni donnée personnelle réelle.

## 2. Stratégie et résultats

| Hypothèse | Vérification | Résultat |
|---|---|---|
| H1 — B1 autorise une affectation conflictuelle lors d’une édition d’activité | POST routé vers `/manage/activities/{id}` avec heures qui recouvrent une autre activité affectée à la même personne | Non reproduit : refus B1, redirection vers le formulaire d’édition, aucune mutation SQL |
| H2 — Les créneaux jointifs sont traités comme un conflit | Affectation du même bénévole à 17:00–18:00 et 18:00–19:00 | Non : les deux affectations sont acceptées |
| H3 — L’activité éditée est comptée comme conflit avec elle-même | Édition de B affectée, déplacement à 19:00–20:00 | Non : changement accepté, affectation conservée |
| H4 — Une modification d’horaire sans conflit perturbe les règles voisines | Contrôle du statut et des affectations ; exécution de la suite B5 | Non observé ; les tests B5 restent verts |

## 3. Jeu de données

Toutes les données ci-dessous sont fictives et ont été générées dans le test. Le test supprime les enregistrements à la fin.

- Compte de recette : utilisateur `id=2`, rôle `MANAGER` (session et CSRF de test) ; bénévole `id=3`, rôle `VOLUNTEER`.
- Événement : `id=16`, brouillon.
- Activité A : `id=86`, `PLANNED`, minimum 1, le 1er février 2027, 17:00–18:00.
- Activité B : `id=87`, `PLANNED`, minimum 1, le 1er février 2027, 18:00–19:00.
- Affectation A : `id=111`, activité 86 / bénévole 3 / `ASSIGNED`.
- Affectation B : `id=112`, activité 87 / bénévole 3 / `ASSIGNED`.
- Les heures sont des valeurs `DATETIME` de la base, sans changement d’horloge système.

## 4. Essais et preuves

Les appels ci-dessous sont envoyés à l’application Slim avec un objet PSR-7, par la route Web déclarée ; ils ne passent pas par un serveur TCP ni par un vrai navigateur Edge.

| ID | Étapes et résultat | HTTP | État SQL |
|---|---|---|---|
| T01 | Affecter le bénévole 3 à A (17:00–18:00) puis B (18:00–19:00) | Service métier : accepté | A et B ont chacune une ligne `ASSIGNED` |
| T02 | POST ` /manage/activities/87 `, déplacer B à 19:00–20:00 et garder le bénévole 3 sélectionné | `303` vers `/activities` | B passe à 19:00–20:00 ; A reste à 17:00–18:00 ; les affectations 111 et 112 restent `ASSIGNED` |
| T03 | POST ` /manage/activities/87 `, tenter B à 17:30–18:30 avec le même bénévole | `303` vers `/manage/activities/87/edit`, flash de validation B1 | B reste à 19:00–20:00 ; A reste à 17:00–18:00 ; les lignes 111 et 112, leurs IDs, relations et statuts restent identiques |
| T04 | Variante création : affecter le même bénévole à des créneaux jointifs, puis essayer un troisième créneau qui se chevauche | Tests du service métier | Jointif accepté ; chevauchement refusé |
| T05 | Modifier A pour la faire chevaucher B après le déplacement accepté | Tests du service métier | Refus B1 |

La trace du test de recette indique : `B1 POST /manage/activities/87: événement=16, A=86 [17:00-18:00], B=87 [18:00-19:00], bénévole=3; affectations=111,112; jointif accepté; déplacement B à 19:00-20:00 persisté, puis chevauchement demandé 17:30-18:30 refusé (HTTP 303) sans changement SQL.`

Le parcours utilise une session fictive `MANAGER` et un jeton CSRF de test. La réponse de refus est une redirection HTML avec message flash, et non une réponse JSON. Aucune valeur d’authentification réelle n’est incluse dans ce rapport.

### Rejouer

Depuis la racine du dépôt, avec MySQL accessible et les dépendances présentes :

```powershell
& 'C:\MAMP\bin\php\php8.3.1\php.exe' -c 'C:\MAMP\conf\php8.3.1\php.ini' tests/business-rules.php
php tests/http-input.php
```

Le premier test crée des événements, activités, affectations et réservations temporaires, puis les nettoie dans ses blocs `finally`. Il doit être lancé uniquement sur une base de recette jetable/configurée pour les tests. L’instance de base exacte derrière la configuration locale n’a pas été vérifiée indépendamment dans ce rapport.

## 5. Contrôles examinés et décision

Le formulaire d’activité envoie la modification à `POST /manage/activities/{id}`. Le contrôleur vérifie le rôle et le CSRF ; le service valide la sélection des bénévoles, puis appelle le contrôle des horaires avant la transaction d’écriture. Le repository vérifie les autres activités assignées à la même personne et exclut l’activité cible. Les conditions strictes `other.starts_at < endsAt` et `other.ends_at > startsAt` permettent les créneaux exactement jointifs et refusent un vrai chevauchement. Le chemin de synchronisation revalide aussi les affectations au sein de la transaction.

**Décision : non reproduit — protections vérifiées dans les conditions testées.** Aucun correctif de production n’est justifié par les éléments disponibles. Un test de non-régression couvrant l’édition via le routeur Slim et la comparaison SQL a été ajouté à [`tests/business-rules.php`](../tests/business-rules.php). Les tests B1, B3, B5 et CRUD, ainsi que les 10 scénarios HTTP/sécurité, passent.

**Limites et risque résiduel :**

- Le navigateur Edge de la déclarante, son état de cache et son parcours visuel n’ont pas été reproduits.
- Aucun échange réseau réel (serveur HTTP TCP / HAR) n’a été collecté ; l’application a été exercée au niveau du routeur Slim avec des requêtes PSR-7.
- L’événement signalé et ses données originales ne sont pas accessibles ; le résultat ne permet donc pas de statuer sur ce qui s’est produit chez la testeuse.
- Les mises à jour concurrentes ne sont pas simulées. Le contrôle B1 repose sur une lecture avant écriture et ne constitue pas une contrainte SQL d’exclusion contre deux requêtes simultanées.
- Le statut et les affectations B5 sont vérifiés par la suite de tests ; aucune régression voisine n’a été constatée, sans prétendre prouver l’absence de tout défaut.

## 6. Réponse proposée à la testeuse

> Bonjour Nora,  
> Merci pour votre signalement INC-MAI-01. Nous n’avons pas pu confirmer le conflit rapporté, faute d’URL, d’identifiants et de réponse réseau. Sur des données fictives, nous avons vérifié l’affectation sur deux créneaux jointifs, une modification sans conflit, puis une modification qui crée un chevauchement. Les deux premiers cas sont acceptés ; le dernier est refusé côté serveur et les horaires comme les affectations restent inchangés en base.  
>   
> Le test automatisé passe par la route d’édition de Backstage. Il ne reproduit toutefois pas votre navigateur Edge ni le Wi-Fi du festival, et ne permet pas de confirmer si votre première modification avait été enregistrée. Nous n’avons donc pas apporté de correctif préventif.  
>   
> Pour poursuivre, pourriez-vous nous transmettre l’URL/page, les IDs fictifs des activités et du bénévole, leurs horaires avant/après, et le statut HTTP ou une capture expurgée si le problème se reproduit ? Merci de ne transmettre aucun mot de passe, cookie, jeton CSRF ni donnée personnelle réelle.  
>   
> Cordialement,  
> Équipe Backstage

## 7. Brouillon de l’issue de suivi (non publiée)

**Titre proposé :** `[INC-MAI-01] B1 — vérifier les modifications d’horaires et préserver le planning en cas de refus`

**Corps proposé :**

> Suivi du signalement fictif [AstrowareConception/BTS2-projets-web#5](https://github.com/AstrowareConception/BTS2-projets-web/issues/5).  
>   
> **Statut :** non reproduit ; protections vérifiées dans les conditions décrites dans [`docs/INC-MAI-01.md`](docs/INC-MAI-01.md).  
> **Constat :** les créneaux jointifs sont acceptés ; une modification sans conflit est persistée ; une modification créant un chevauchement est refusée par B1 sans mutation des horaires ni affectations. Le scénario est conservé dans `tests/business-rules.php`.  
> **Limites :** pas de reproduction Edge ni de requête navigateur TCP/HAR, données originales absentes et concurrence non simulée. Informations à demander à Nora avant de conclure sur l’incident d’origine.  
> **Clôture :** à réévaluer si la déclarante fournit les IDs, horaires et la requête/réponse expurgée.

La réponse finale à publier comme commentaire est la section 6 ci-dessus. Elle n’a pas été publiée : GitHub était déconnecté et aucun outil d’écriture GitHub n’est disponible dans cette session.

