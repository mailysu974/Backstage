# Cahier des charges — Backstage, événement solidaire fictif

## 1. Organisation cliente
Le sujet Backstage porte sur une association fictive qui organise un événement sur deux jours. Pour personnaliser le contexte, le projet s'inspire de l'identité et de la mission solidaire d'Orphéopolis, sans prétendre répondre à une commande réelle ni représenter son système d'information.

L'événement fictif rassemble plusieurs activités, des bénévoles, du matériel et des responsables. Comme dans le sujet Backstage, l'équipe coordonne son programme et ses opérations depuis des fichiers et échanges épars ; elle a besoin d'une vue fiable de ce qui est prêt et de ce qui bloque.

Le prototype ne gère ni dossiers d'accompagnement ni données de bénéficiaires. Tous les exemples sont fictifs.

## 2. Objectifs
- Présenter publiquement l'événement et son programme publié.
- Donner à l'équipe un tableau de bord des activités, affectations, incidents et tâches à traiter.
- Permettre à chaque bénévole de consulter ses missions.
- Empêcher côté serveur les conflits d'affectation, les dépassements de matériel et les activités sous-dotées.
- Exposer les mêmes données métier nécessaires dans une API JSON indépendante du HTML.

## 3. Acteurs
- **Public** : consulte la présentation, le programme publié et les fiches d'activités publiées.
- **Administrateur** : gère les comptes et les rôles.
- **Responsable** : gère les événements, activités, affectations, demandes de matériel et incidents.
- **Bénévole** : consulte ses affectations et les informations utiles aux activités qui lui sont confiées.

Les contrôles d'accès s'effectuent côté serveur ; masquer un bouton ne constitue pas une autorisation.

### Cas d'utilisation principaux

| Acteur | Cas d'utilisation |
|---|---|
| Public | Consulter la présentation, le programme publié et une fiche d'activité publiée |
| Administrateur | Se connecter, créer/modifier/désactiver un compte et attribuer un rôle |
| Responsable | Gérer les événements et activités ; affecter des bénévoles ; demander/valider du matériel ; déclarer un incident ; consulter le tableau de bord |
| Responsable | Marquer une activité prête et publier le programme si les règles métier le permettent |
| Bénévole | Se connecter, consulter ses affectations et les informations pratiques de ses activités |
| Tous les utilisateurs authentifiés | Se déconnecter |

## 4. Périmètre fonctionnel
### Must have
- Vitrine publique avec présentation de l'événement, programme publié et fiche d'activité publiée.
- Connexion, déconnexion et rôles administrateur, responsable et bénévole.
- Gestion des événements, activités (titre, lieu, début, fin, état), bénévoles, affectations, équipements (quantité), demandes de matériel et incidents.
- Listes, fiches, recherche, filtres et tableau de bord « aujourd'hui / à traiter ».
- Un parcours complet de création, mise à jour et consultation avec relations persistées.
- Historique minimal des changements significatifs avec date et auteur.
- API JSON indépendante de l'HTML avec au minimum liste, détail et création métier.
- Mise en œuvre serveur des règles B1, B3 et B5, avec tests positifs et négatifs.
- Clause SQL avancé : un trigger métier, une procédure stockée appelée depuis un repository PHP et deux vues SQL exploitées depuis PHP ; scripts versionnés et reproductibles.

### Should have
- Extensions retenues B8, B9 et B10, après stabilisation du socle et des règles contractuelles.
- Messages de refus qui expliquent la règle métier déclenchée.
- Parcours d'essai adapté à chaque rôle.

### Hors périmètre
- Paiement, vente de billets, SMS, géolocalisation temps réel et intégration à des services externes.
- Dossiers d'accompagnement, données personnelles de mineurs, familles ou policiers.
- Déploiement d'un outil réellement utilisé par Orphéopolis.

## 5. Règles contractuelles
- **B1 — Deux scènes, un seul bénévole** : un bénévole ne peut pas être affecté à deux activités qui se chevauchent. Des créneaux exactement consécutifs sont acceptés ; une modification d'horaires déclenche un nouveau contrôle.
- **B3 — Le micro voyageur** : les demandes validées d'activités simultanées ne doivent pas dépasser la quantité de matériel disponible. Une demande annulée ne consomme plus de stock.
- **B5 — Une équipe complète, sinon rien** : chaque activité définit son effectif minimum. Le tableau de bord affiche « X / minimum » et une activité sous le seuil ne peut pas être déclarée prête.

## 6. Extensions
- **B8 — Retour de matériel en retard** : mémoriser les heures prévue et réelle de retour, et signaler un retour tardif.
- **B9 — Programme prêt à être publié** : refuser la publication d'un événement incomplet ou sans activité publiée, en indiquant les éléments manquants.
- **B10 — Le feu tricolore de préparation** : afficher un score de préparation explicable, borné entre 0 et 100, calculé à partir du socle.

## 7. Données
Le modèle de départ du sujet est conservé : `User`, `Event`, `Activity`, `Assignment`, `Equipment`, `EquipmentAllocation` et `Incident`. `Assignment` matérialise la relation plusieurs-à-plusieurs entre bénévoles et activités. Les règles peuvent nécessiter des données complémentaires, notamment la quantité demandée, l'état d'une affectation matériel ou l'effectif minimum d'une activité.

Les données de démonstration décrivent un événement fictif, ses activités, six utilisateurs aux rôles distincts, des équipements, des affectations et des incidents. Aucune donnée de vrai bénéficiaire n'est requise.

## 8. Contraintes
- **Stack** : PHP 8.2+, Slim 4, Medoo/PDO, MySQL/MariaDB.
- **Architecture** : contrôleurs, services métier, repositories et vues HTML ; routes API séparées.
- **Sécurité** : authentification, autorisations, CSRF, validation serveur, requêtes paramétrées, mots de passe hachés et tests des refus.
- **SQL avancé** : trigger, procédure appelée depuis un repository, deux vues utilisées dans l'application ; leur création et évolution doivent être versionnées.
- **Délais** : projet individuel à livrer vendredi ; les extensions restent secondaires par rapport au socle et aux trois règles contractuelles.
- **Données** : jeu de démonstration fictif uniquement.

Le starter fourni dans le dépôt n'implémente pas encore toute l'authentification ni l'ensemble de ces protections. Il ne doit pas être exposé comme application réelle avant leur réalisation.

## 9. Critères d'acceptation
- Le public ne voit que les activités publiées ; un responsable peut administrer le programme après connexion.
- Les trois rôles ont des droits réellement contrôlés par le serveur.
- Une donnée créée ou lue en base apparaît dans l'interface et reste présente après rechargement.
- B1 refuse un chevauchement, accepte des créneaux jointifs et recontrôle une modification d'horaires.
- B3 refuse un dépassement de stock et libère la quantité après annulation.
- B5 refuse l'état « prête » sous le minimum et affiche le nombre actuel ainsi que le seuil.
- Une ressource métier est consultable en HTML et dans l'API ; les statuts et réponses JSON sont documentés et testés.
- Le trigger, la procédure et les deux vues sont appelés/utilisés dans les parcours documentés et peuvent être recréés depuis le dépôt.
- La démonstration montre un cas accepté et un refus compréhensible pour chacune des règles contractuelles.

## 10. Risques
| Risque | Réponse |
|---|---|
| Le prototype est pris pour un service officiel d'Orphéopolis. | Présenter explicitement le contexte comme fictif et le projet comme étudiant, sans affiliation. |
| Des données personnelles réelles sont saisies pendant les essais. | N'utiliser que des comptes et données fictifs ; exclure les dossiers des bénéficiaires. |
| Les règles d'intervalles et de capacité ont des cas limites. | Tester chevauchements, limites jointives, annulations, modifications et stock restant. |
| Le délai conduit à bâcler les règles ou la sécurité. | Prioriser le socle, les trois règles et leurs tests avant les extensions. |
| Le starter sans authentification est exposé par erreur. | Ne pas le déployer comme outil réel avant l'ajout et la vérification des protections. |
