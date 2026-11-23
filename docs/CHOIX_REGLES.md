# Réservation de la personnalisation

**Étudiant :** Lys  
**Projet :** Backstage  
**Date :** 23/11/2026  
**Validation enseignant :**

## 3 règles contractuelles à livrer

| ID | Famille | Difficulté | Entités concernées | Démo / cas de refus |
|---|---|---|---|---|
| B1 | planning | intermédiaire | User, Activity, Assignment | Léa 17h–18h coulisses puis 17h30–18h30 billetterie : refus ; 18h–19h : accepté |
| B3 | matériel / capacité | avancée | Equipment, EquipmentAllocation, Activity | 1 seul micro HF déjà sur scène A : 2e affectation simultanée refusée |
| B5 | seuil / calcul | accessible | Activity, Assignment | Atelier à 3 bénévoles minimum, 2 affectés : « déclarer prête » refusé |

**Triplet trié (sans ordre) :** `B1 + B3 + B5`

## 3 extensions réservées

| Priorité | ID | Intérêt pour le client | Quand l'envisager ? |
|---:|---|---|---|
| 1 | B8 | Savoir quel matériel revient en retard | après socle et 3 contractuelles |
| 2 | B9 | Ne publier qu'un programme complet | si temps restant |
| 3 | B10 | Voir d'un coup d'œil si le festival est prêt | piste d'évolution |

## Mon scénario de démonstration en une phrase

> « Vendredi, je montrerai à un responsable qui tente d'affecter Léa à deux activités qui se chevauchent, et l'application refuse parce qu'un bénévole ne peut pas être à deux endroits en même temps. »

## Mon risque technique le plus important

> B3 : calculer la quantité déjà consommée sur des créneaux qui se chevauchent (requête SQL d'intersection d'intervalles), en ignorant les demandes annulées.

## Vérifications avant validation

- [ ] même triplet interdit pour les étudiants ayant le même sujet ;
- [x] deux familles différentes ou plus ;
- [x] au moins une règle multi-entités ;
- [x] au moins une règle intermédiaire ou avancée ;
- [x] trois règles réellement démontrables, et non trois champs `required` ;
- [x] extensions séparées de l'engagement contractuel ;
- [ ] date et validation enseignant.
