# Réservation de la personnalisation

**Étudiant :** Lys  
**Projet :** Backstage — événement solidaire fictif inspiré d'Orphéopolis (prototype pédagogique indépendant)
**Date :** 23/11/2026  
**Validation enseignant :**

## 3 règles contractuelles à livrer

| ID | Famille | Difficulté | Entités concernées | Démo / cas de refus |
|---|---|---|---|---|
| B1 | planning | intermédiaire | User, Activity, Assignment | Une même bénévole est affectée à deux activités solidaires qui se chevauchent : refus ; deux créneaux jointifs : acceptés |
| B3 | matériel / capacité | avancée | Equipment, EquipmentAllocation, Activity | Un seul micro HF disponible pour deux activités simultanées : la seconde affectation est refusée |
| B5 | seuil / calcul | accessible | Activity, Assignment | Une activité demande 3 bénévoles minimum ; avec 2 affectés, « déclarer prête » est refusé |

**Triplet trié (sans ordre) :** `B1 + B3 + B5`

## 3 extensions réservées

| Priorité | ID | Intérêt pour le client | Quand l'envisager ? |
|---:|---|---|---|
| 1 | B8 | Repérer le matériel prêté qui n'a pas été rendu à temps | après socle et 3 contractuelles |
| 2 | B9 | Ne publier que le programme complet des actions | si temps restant |
| 3 | B10 | Voir d'un coup d'œil si les actions sont prêtes | piste d'évolution |

## Mon scénario de démonstration en une phrase

> « Je suis responsable de la préparation d'une action solidaire d'Orphéopolis, je veux affecter une bénévole à deux activités. Comme elle ne peut pas être à deux endroits en même temps, l'application refuse le chevauchement et conserve les deux créneaux dans le planning. »

## Mon risque technique le plus important

> B3 : calculer le matériel déjà affecté sur les créneaux qui se chevauchent (intersection d'intervalles), sans compter les affectations annulées.

## Vérifications avant validation

- [ ] même triplet interdit pour les étudiants ayant le même sujet ;
- [x] deux familles différentes ou plus ;
- [x] au moins une règle multi-entités ;
- [x] au moins une règle intermédiaire ou avancée ;
- [x] trois règles réellement démontrables, et non trois champs `required` ;
- [x] extensions séparées de l'engagement contractuel ;
- [ ] date et validation enseignant.
