# Dépôts GitHub open source à reprendre ou dont s'inspirer

[← Retour au sommaire](../README.md)

## Avant de reprendre du code : les licences

| Licence | Ce qu'on peut faire |
|---|---|
| MIT, ISC, BSD, Apache-2.0 | Reprendre, modifier et intégrer librement, y compris dans un projet fermé, en conservant la mention de licence |
| GPL-3.0 | Reprendre et modifier, mais **tout le code dérivé doit être publié sous GPL** |

Les licences peuvent changer : il faut les reconfirmer sur chaque dépôt avant toute reprise de code. Les dépôts marqués † n'ont pas été vérifiés lors de cette recherche (ils sont connus par ailleurs).

## Recette : reproduire l'image 2 (graphe de communautés)

C'est le rendu typique de Gephi. Il se reproduit dans le navigateur avec quatre briques sous licence MIT :

1. **graphology** : la structure de graphe (nœuds, arêtes, attributs).
2. **graphology-layout-forceatlas2** † : la disposition par force qui crée les grappes.
3. **graphology-communities-louvain** † : la détection de communautés, qui donne une couleur par grappe.
4. **sigma.js** : le rendu WebGL, fluide jusqu'à des dizaines de milliers d'éléments.

**Gephi Lite** utilise exactement cette pile (sigma.js + graphology). C'est l'outil idéal pour **prototyper l'apparence** de la carte de diffusion avec de fausses données avant d'écrire du code : il tourne dans le navigateur sans serveur, sur [lite.gephi.org](https://lite.gephi.org). Attention, son code est sous GPL-3.0 : on s'en inspire, on ne le copie pas.

## Recette : reproduire l'image 1 (flux de points, piste secondaire)

Aucun dépôt ne reproduit ce rendu clé en main. Si on l'utilise, on le construit :

- **D3** pour les courbes : `d3.linkHorizontal` ou la courbe `d3.curveBumpX` pour les fils qui convergent et repartent ;
- **canvas** pour la matrice de points, dès qu'il y en a plus d'un millier ;
- les **gists de particules sur Sankey** ci-dessous pour l'animation des flux.

## Graphes réseau

| Dépôt | Licence | Rendu | Pour quoi faire |
|---|---|---|---|
| [jacomyal/sigma.js](https://github.com/jacomyal/sigma.js) ([site](https://sigmajs.org)) | MIT | WebGL | Grands graphes ; environ 100 000 nœuds et arêtes de façon fluide selon une source. Communauté plus petite que D3 ou Cytoscape. |
| [graphology/graphology](https://github.com/graphology/graphology) † | MIT | — | Modèle de graphe et algorithmes (ForceAtlas2, Louvain, centralités) |
| [gephi/gephi-lite](https://github.com/gephi/gephi-lite) | GPL-3.0 | sigma.js | Application complète dans le navigateur, v1.0 sortie en octobre 2025. Référence d'expérience utilisateur. |
| [cosmosgl/graph](https://github.com/cosmosgl/graph) (cosmos.gl) | MIT | WebGL (calcul sur GPU) | Très grands graphes. Ne fonctionne pas sur certains appareils Android. |
| [vasturiano/react-force-graph](https://github.com/vasturiano/react-force-graph) | MIT | Canvas 2D, Three.js 3D, VR, AR | Intégration React rapide, même interface en 2D et en 3D |
| [reaviz/reagraph](https://github.com/reaviz/reagraph) | Apache-2.0 † | WebGL | React. Taille des nœuds selon PageRank ou centralité. |
| [cytoscape/cytoscape.js](https://github.com/cytoscape/cytoscape.js) † | MIT † | Canvas | Analyse de graphes et nombreuses dispositions. Ralentit au-delà d'environ 10 000 éléments, selon un concurrent. |

## Graphiques et tableaux de bord

| Dépôt | Licence | Pour quoi faire |
|---|---|---|
| [d3/d3](https://github.com/d3/d3) † | ISC † | Visualisations entièrement sur mesure (flux, arbres de provenance, frises) |
| [observablehq/plot](https://github.com/observablehq/plot) † | ISC † | Graphiques rapides à écrire, par l'équipe de D3 |
| [apache/echarts](https://github.com/apache/echarts) † | Apache-2.0 † | Graphiques riches, gros volumes, thèmes, cartes |
| [plouc/nivo](https://github.com/plouc/nivo) | MIT | Composants React sur D3 : Sankey, chord, sunburst, calendrier en heatmap |
| [airbnb/visx](https://github.com/airbnb/visx) † | MIT † | Briques React bas niveau pour construire sa propre couche de graphiques |
| [visgl/deck.gl](https://github.com/visgl/deck.gl) † | MIT † | Cartes et gros volumes en WebGL |
| [maplibre/maplibre-gl-js](https://github.com/maplibre/maplibre-gl-js) † | BSD-3 † | Fond de carte libre, pour la carte par pays |
| [tremorlabs/tremor](https://github.com/tremorlabs/tremor) † | Apache-2.0 † | Blocs de tableau de bord (tuiles KPI, filtres, tableaux) en Tailwind ; plus de 300 blocs désormais gratuits |

## Exemples d'animation (gists)

| Gist | Intérêt |
|---|---|
| [emeeks : particules sur un Sankey](https://gist.github.com/emeeks/21f99959d48dd0d0c746) | Particules qui suivent des chemins SVG et sont dessinées sur canvas : la base des flux de l'image 1 |
| [micahstubbs : particules colorées par source](https://gist.github.com/micahstubbs/b7e78429ce54abc2154f) | Vitesses variables, couleur héritée de la source, nœuds déplaçables |
| [Mbrownshoes : lignes de flux effilées](https://gist.github.com/Mbrownshoes/353a20371a118f7037de1ed8bec66837) | Courbes dont l'épaisseur dépend de l'intensité |
| [danwild : chemins en pointillés animés](https://gist.github.com/danwild/c38a749177e34094358b0e21572e7297) | Animation de flux très simple avec une transition D3 |
| [pbeshai : animer beaucoup de points](https://gist.github.com/pbeshai/65420c8d722cdbb0600b276c3adcc6e8) | Passage du SVG au canvas au-delà d'environ 1 000 points |

## Côté collecte des données

Les outils pour relier une image à son auteur et la retrouver ailleurs (C2PA, watermark, empreintes) sont listés dans l'[annexe technique](annexe-technique.md). Ils ne font pas partie de l'interface.

## Listes « awesome » pour aller plus loin

- [fasouto/awesome-dataviz](https://github.com/fasouto/awesome-dataviz) † : la liste d'origine, et son fork [hal9ai/awesome-dataviz](https://github.com/hal9ai/awesome-dataviz) (environ 4 000 étoiles, dernière mise à jour en janvier 2024)
- [cube-js/awesome-tools](https://github.com/cube-js/awesome-tools) : outils de data-viz pour développeurs
- [zingchart/awesome-charting](https://github.com/zingchart/awesome-charting) : bibliothèques de graphiques encore actives
- [olavtenbosch/awesome-web-visualization-frameworks](https://github.com/olavtenbosch/awesome-web-visualization-frameworks) : frameworks libres et maintenus (SVG, Canvas, WebGL)

## Stack recommandée pour RobinIA

| Besoin | Choix | Pourquoi |
|---|---|---|
| Réseau auteurs → images → sites (Explorer, Carte de diffusion) | sigma.js + graphology (ForceAtlas2, Louvain) | MIT, WebGL, c'est la pile de Gephi Lite |
| Aires empilées, matrice images × mois, frises | D3 (ou Observable Plot) | Rendu sur mesure, contrôle total des échelles |
| Graphiques du tableau de bord | nivo (si React) ou ECharts | Calendrier en heatmap, Sankey et barres prêts à l'emploi |
| Carte des usages par pays (symboles proportionnels) | MapLibre (+ deck.gl si gros volumes) | Libre, sans clé d'API obligatoire |
| Prototypage de la carte de diffusion | Gephi Lite | Tester l'apparence sans coder |

## Sources

- [Comparatif de bibliothèques de graphes JS](https://dmccreary.github.io/graph-algorithms/library-analysis), [Linkurious : sigma.js comparé](https://doc.linkurious.com/ogma/latest/compare/sigmajs.html), [Linkurious : Cytoscape comparé](https://doc.linkurious.com/ogma/latest/compare/cytoscape.html), [Cosmograph : comparatif](https://cosmograph.app/docs-lib/comparison/), [DEV : comparaison de bibliothèques de graphes](https://dev.to/timlrx/a-comparison-of-javascript-graph-network-visualisation-libraries-34a8)
- [Gephi Lite](https://gephi.org/lite/), [Gephi Lite v1.0](https://hn.jakechampion.name/reader/https://gephi.wordpress.com/2025/10/08/gephi-lite-v1), [Image Docker de Gephi Lite](https://hub.docker.com/r/ouestware/gephi-lite), [Différences avec Gephi](https://docs.gephi.org/lite/user-manual/differences-with-gephi)
- [README de cosmos.gl](https://cdn.jsdelivr.net/npm/@cosmos.gl/graph@2.6.4/README.md), [reagraph sur npm](https://npmjs.com/package/reagraph), [react-force-graph sur ecosyste.ms](https://awesome.ecosyste.ms/projects/github.com%2Fvasturiano%2Freact-force-graph)
- [Bibliothèque JavaScript de la CAI](https://opensource.contentauthenticity.org/docs/sdk-repos/c2pa-js/), [c2pa-js-legacy](https://github.com/contentauth/c2pa-js-legacy), [TrustMark (FAQ)](https://opensource.contentauthenticity.org/docs/tm-faq)
- [AdminLTE : templates Tremor](https://adminlte.io/blog/tremor-dashboard-templates/), [ThemeSelection : bibliothèques de graphiques React](https://themeselection.com/react-chart-library/)
- [hal9ai/awesome-dataviz sur ecosyste.ms](https://awesome.ecosyste.ms/lists/hal9ai%2Fawesome-dataviz)
