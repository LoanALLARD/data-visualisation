# Écrans et thème

[← Retour au sommaire](../README.md)

> **Prototype actuel** : seule la vue réseau est implémentée, en plein écran, avec la fiche de l'élément sélectionné dans un panneau latéral. Les écrans ci-dessous restent la cible du design.

Chaque écran est construit autour d'une visualisation principale. Deux publics : les **visiteurs**, qui explorent les images, leurs auteurs et leurs usages, et les **auteurs**, qui suivent l'usage de leurs propres images et reçoivent les alertes.

## Les écrans

### Parcours visiteur

| # | Écran | Visualisation principale | Autres éléments |
|---|---|---|---|
| 1 | Accueil | Réseau auteurs → images → sites | Recherche d'une image, trois mini-visualisations (combien, où, quand) |
| 2 | Explorer le réseau | Graphe plein écran, grappes par type de site | Filtres par type, recherche d'un auteur, détail du nœud sélectionné |
| 3 | Observatoire des usages | Aire empilée des usages par mois | Carte en tuiles de l'Europe à symboles proportionnels, pays hors Europe, auteurs les plus repris |
| 4 | Résultat de recherche | Usages de l'image par type de site | Auteur, pays, mini-frise |
| 5 | Fiche image | Réseau centré sur l'image | Frise de diffusion, usages par pays, liste des usages |
| 6 | Profil d'un auteur | Images les plus reprises, en barres empilées par type | Réseau de l'auteur, portfolio, licences |

### Espace auteur

| # | Écran | Visualisation principale | Autres éléments |
|---|---|---|---|
| 7 | Tableau de bord | Usages par semaine, en barres empilées | Chiffres clés avec courbes, pays, calendrier en heatmap, dernières alertes |
| 8 | Mes images | Classement des images par nombre d'usages | Galerie avec la répartition par type de chaque image |
| 9 | Usages | Répartition par type de site | Filtres et tableau des usages à traiter |
| 10 | Carte de diffusion | Réseau de l'auteur : ses images et les sites qui les reprennent | Filtres, période, site sélectionné |
| 11 | Chronologie | Matrice images × mois | Aire empilée des usages de l'auteur par mois |
| 12 | Notifications | Liste d'alertes groupées par période | Préférences : canaux, fréquence, types de site |

Les données affichées sont des exemples, autour d'une autrice fictive (Camille Roussel, photographe à Marseille).

## Thème retenu : Constellation

> Le prototype en ligne utilise pour l'instant un thème clair et sobre, plus simple à faire évoluer. Constellation reste le thème des maquettes.

Choisi le 27 novembre 2026, parmi quatre propositions (Nuit de données, Sherwood, Éditorial, Constellation).

- Fond noir profond `#07070C`, surfaces `#0F1018`, texte `#ECEDF7`
- Accent cyan lumineux `#3DF5FF`, avec un léger halo sur les nœuds des graphes
- Typographies : Unbounded pour les titres, Inter pour le texte, JetBrains Mono pour les données
- Couleurs des types de site : voir [02-visualisations.md](02-visualisations.md)

Les trois autres thèmes restent visibles sur la page « Thèmes » du canevas.

## Questions encore ouvertes

1. La cible prioritaire : artistes et photographes indépendants, ou agences et banques d'images ?
2. Le site est-il uniquement en français ?
3. Faut-il prévoir une version mobile des écrans ?
