# Visualiser les usages et le réseau

[← Retour au sommaire](../README.md)

RobinIA est d'abord un site de **data-visualisation** : il montre combien, où et quand les images sont utilisées, et le réseau qui relie les images, leurs auteurs et les sites qui les reprennent. Cette note décrit quoi visualiser et comment.

## Les données

| Entité | Ce qu'on garde pour les visualisations |
|---|---|
| **Auteur** | Nom, ville, nombre d'images |
| **Image** | Titre, auteur, date, série |
| **Site** | Nom, type (presse, réseaux sociaux, blogs et sites, e-commerce, datasets IA), pays |
| **Usage** | Image, site, date de première apparition, commercial ou non, statut (à traiter, autorisé, résolu) |

Un **usage** est un lien entre une image et un site. Le **réseau** relie trois niveaux : auteurs → images → sites.

## Une question, une visualisation

| Question | Visualisation | Pourquoi ce choix | Écrans |
|---|---|---|---|
| Combien d'usages, et de quel type ? | Barres triées ; barres empilées par semaine | La longueur se compare précisément | Tableau de bord, Observatoire |
| Quand les images sont-elles utilisées ? | Aire empilée par mois | Montre à la fois le total et sa composition | Observatoire, Chronologie |
| Quel est le rythme au quotidien ? | Calendrier en heatmap | Fait ressortir les jours et les périodes chargés | Tableau de bord |
| Quelle image est utilisée, et quand ? | Matrice images × mois | Compare toutes les images sur la même échelle de temps | Chronologie |
| Où ? | Symboles proportionnels par pays, ou barres si peu de pays | Adapté aux comptes bruts | Observatoire, Fiche image |
| Quelles images sont les plus reprises ? | Barres empilées par image, triées | Classement et répartition par type en un coup d'œil | Mes images, Profil auteur |
| Qui est relié à qui ? | Graphe auteurs → images → sites, en grappes par type de site | La structure du réseau, comme l'image de référence 2 | Explorer, Carte de diffusion |
| Où circule une image précise ? | Réseau centré sur l'image et frise de diffusion | Le parcours d'une seule image | Fiche image |

## Le réseau : éviter la « pelote »

Un graphe de plusieurs milliers de nœuds devient vite illisible (le « hairball »). Les pistes qui reviennent dans la littérature :

- **Regrouper avant d'afficher.** Grouper les sites par type, ou détecter des communautés (algorithmes de Louvain ou de Leiden). Au-delà de quelques centaines de nœuds, montrer une bulle par groupe, puis le détail au zoom.
- **Calculer, puis dessiner.** Faire le regroupement d'abord et adapter la mise en page ensuite. Des grappes séparées à l'écran ne prouvent pas à elles seules une vraie structure.
- **Regrouper les liens en faisceaux** (edge bundling) quand il y en a beaucoup.
- **Étiqueter les grappes directement**, comme les flèches annotées de l'image de référence 2, et seulement les plus gros nœuds.
- **Encodage choisi pour RobinIA** : la taille d'un nœud suit le nombre d'usages, la couleur suit le type de site, et le niveau (auteur, image, site) se lit par la taille et la position.
- **Interactions** : survol pour le détail, clic pour ouvrir la fiche, filtres par type, curseur temporel, zoom.

## Le temps

- **Aire empilée** quand le total et sa composition comptent. Ordre des couches fixe, la plus grosse en bas, étiquettes directes.
- **Streamgraph** : spectaculaire, mais on perd l'axe et la lecture précise. À réserver à un visuel d'ambiance.
- **Petits multiples** (un petit graphique par type) quand il faut comparer les types un à un.
- **Calendrier en heatmap** pour le rythme jour par jour.

## Les lieux

- Pour des **comptes bruts** (nombre d'usages par pays), utiliser des **symboles proportionnels** : un cercle par pays, d'aire proportionnelle. Une carte choroplèthe (pays coloriés) est trompeuse pour des comptes, car les grands pays dominent visuellement.
- Pour des **taux** (usages pour 1 000 images suivies, par exemple), une choroplèthe est possible.
- Avec peu de pays, des **barres triées** sont plus lisibles qu'une carte.

## Couleurs

- **5 couleurs de catégorie**, une par type de site, toujours dans le même ordre : presse, réseaux sociaux, blogs et sites, e-commerce, datasets IA. Elles ont été validées pour le daltonisme et le contraste dans chaque thème.
- **Intensité** (heatmaps, matrices) : une seule teinte, de la plus discrète à la plus lumineuse.
- **Statuts** (à traiter, autorisé) : couleurs réservées, toujours accompagnées d'un libellé.
- Les textes, valeurs et légendes restent dans les couleurs de texte, jamais dans la couleur de la série.
- Quand on filtre, une catégorie garde sa couleur.

Palette retenue (thème Constellation, fond `#0F1018`) :

| Type de site | Couleur |
|---|---|
| Presse | `#9C8D34` |
| Réseaux sociaux | `#1B76E7` |
| Blogs et sites | `#317A45` |
| E-commerce | `#C24705` |
| Datasets IA | `#B23CA1` |

## Interactions et accessibilité

- Infobulle au survol sur chaque point, barre ou case.
- Filtres regroupés sur une ligne au-dessus des graphiques.
- Une légende dès qu'il y a deux séries, et des étiquettes directes quand il y en a peu.
- Jamais d'information portée par la couleur seule : doubler par un libellé, une position ou une forme.
- Une vue en tableau pour chaque graphique.

## Sources

- Réseaux : [Untangling the hairball (T. Peixoto)](https://skewed.de/lab/posts/hairball/), [BioFabric : peigner la pelote (PMC)](https://www.ncbi.nlm.nih.gov/pmc/articles/PMC3574047/), [Visualisation multi-échelle de communautés (Uncharted)](https://uncharted.software/assets/multi-scale-community-visualization.pdf), [Le problème du hairball (Medium)](https://medium.com/@harikrishnank497/hairball-graph-problem-a8ce62d324d5), [Chapitre « Visualizing networks » (Cambridge)](https://resolve.cambridge.org/core/services/aop-cambridge-core/content/view/B3B164A152EB29338E713E321AC62346/9781009212595c13_203-222.pdf/visualizing-networks.pdf), [Tutoriel de visualisation de graphes (Aarhus)](https://cs.au.dk/~hjschulz/pdfs/tutorial2013.pdf)
- Temps : [Guide de data-visualisation de l'UE : aires et streamgraphs](https://data.europa.eu/apps/data-visualisation-guide/area-charts-and-streamgraphs), [Storytelling with Data : les graphiques en aire](https://www.storytellingwithdata.com/blog/2020/4/9/what-is-an-area-graph), [Atlassian : guide des graphiques en aire](https://www.atlassian.com/fr/data/charts/area-chart-complete-guide), [Domo : streamgraphs](https://www.domo.com/fr/learn/charts/stream-graphs)
- Lieux : [Axis Maps : symboles proportionnels](https://www.axismaps.com/guide/proportional-symbols), [Penn State : choisir ses symboles](https://courses.ems.psu.edu/geog486/book/export/html/893), [Wikipédia : carte à symboles proportionnels](https://en.wikipedia.org/wiki/Proportional_symbol_map), [Open University : visualisation](https://www.open.edu/openlearn/science-maths-technology/visualisation-visual-representations-data-and-information/content-section-5.5), [ICA 2019 : choroplèthes et données absolues](https://ica-abs.copernicus.org/articles/1/274/2019/)
