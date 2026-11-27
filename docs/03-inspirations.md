# Inspirations : les deux images de référence

[← Retour au sommaire](../README.md)

## Image 2 : le graphe de communautés → le réseau RobinIA

C'est l'inspiration principale. L'image montre un graphe dessiné par force (le style typique de Gephi avec la disposition ForceAtlas2), coloré par communauté : chaque bulle est un compte, sa taille reflète son influence, et de grandes flèches annotées nomment les communautés.

Transposé à RobinIA :

| Dans l'image | Dans RobinIA |
|---|---|
| Bulles | Auteurs, images et sites |
| Taille d'une bulle | Nombre d'usages |
| Couleur | Type de site : presse, réseaux sociaux, blogs et sites, e-commerce, datasets IA |
| Liens | Un auteur a publié une image, un site a repris une image |
| Grandes flèches annotées | Les noms des grappes de sites |

Le réseau est au cœur de l'accueil, de l'écran **Explorer** (tout le réseau public) et de la **Carte de diffusion** (le réseau d'un auteur). Il colle au thème retenu, Constellation : les nœuds brillent sur fond noir comme un ciel étoilé.

## Image 1 : le flux de points → une piste secondaire

L'image montre des fils qui convergent vers une matrice de points de plus en plus dense, puis repartent en éventail. Le flux n'est pas une priorité du projet. Sa matrice de points inspire en revanche la **Chronologie** : une ligne par image, une colonne par mois, et une case d'autant plus lumineuse que l'image a été utilisée ce mois-là.

## Ce qu'on garde des deux images

- Un fond sombre qui fait ressortir les données.
- Des marques simples (points, liens fins) en grand nombre, plutôt que des graphiques décoratifs.
- Des annotations directes sur la visualisation, plutôt qu'une légende seule.

Les règles pour construire chaque visualisation sont dans [02-visualisations.md](02-visualisations.md).
