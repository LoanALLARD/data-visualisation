# RobinIA — data-visualisation

> Un site qui montre, en visualisations, où et comment les images sont utilisées, qui en sont les auteurs, et qui prévient chaque auteur quand son image est reprise.

Ce dépôt rassemble la recherche et le design de l'interface web. Le cœur du projet est la **visualisation des données** : les usages des images (combien, où, quand) et le réseau qui relie auteurs, images et sites.

## Sommaire

| Fichier | Contenu |
|---|---|
| [docs/01-etat-de-l-art.md](docs/01-etat-de-l-art.md) | Services existants autour des images et de leurs auteurs, et place de RobinIA |
| [docs/02-visualisations.md](docs/02-visualisations.md) | Quoi visualiser et comment : une visualisation par question, réseau, temps, lieux, couleurs, interactions |
| [docs/03-inspirations.md](docs/03-inspirations.md) | Ce qu'on reprend des deux images de référence |
| [docs/04-depots-open-source.md](docs/04-depots-open-source.md) | Dépôts GitHub de data-visualisation à reprendre ou dont s'inspirer, licences, stack recommandée |
| [docs/05-ecrans-et-themes.md](docs/05-ecrans-et-themes.md) | Les 12 écrans et le thème retenu |
| [docs/annexe-technique.md](docs/annexe-technique.md) | En bref : d'où viendraient les données (hors interface) |

## L'essentiel

1. **Deux familles de données à montrer** : les **usages** des images (combien, où, quand) et le **réseau** auteurs → images → sites.
2. **Une question, une visualisation** : barres pour comparer, aire empilée pour l'évolution, symboles proportionnels pour les pays, graphe en grappes pour le réseau, matrice images × mois pour la chronologie.
3. **Le réseau est l'image de marque de RobinIA**, inspiré du graphe de communautés de l'image de référence 2. Pour qu'il reste lisible : regrouper les sites par type, étiqueter les grappes, ne nommer que les plus gros nœuds.
4. **5 couleurs de catégorie**, une par type de site, validées pour le daltonisme et le contraste, toujours dans le même ordre.
5. **Stack conseillée** : sigma.js + graphology pour le réseau, D3 pour les graphiques sur mesure, MapLibre pour les cartes. Toutes sous licence libre (MIT, ISC ou BSD).
6. **Thème retenu : Constellation** (fond noir, cyan lumineux, nœuds qui brillent).

## Images de référence

- **Image 1, « Big Data Visualisation »** : des lignes courbes convergent vers une matrice de points colorés sur fond bleu nuit, puis repartent en éventail. Image Adobe Stock filigranée : **à utiliser uniquement comme inspiration**.
- **Image 2, graphe de communautés** : réseau de comptes de la communauté data-viz, en bulles de tailles variables regroupées en communautés colorées et annotées par de grandes flèches.

## Prototype du site

Les 5 écrans du parcours visiteur sont implémentés : accueil, explorer le réseau, observatoire des usages, recherche et fiche image.

**Stack** : PHP 8 sans framework, SQLite, JavaScript avec [D3.js](https://d3js.org) 7.9 (chargé depuis jsDelivr), CSS du thème Constellation. Pas d'étape de compilation.

**Lancer le site** (PHP 8 avec l'extension `pdo_sqlite`) :

```bash
php data/seed.php
```

```bash
php -S localhost:8000 -t public
```

Puis ouvrir http://localhost:8000. La première commande crée `data/robinia.sqlite` avec des données d'exemple reproductibles : 10 auteurs, 44 images, 95 sites, environ 800 usages.

**Organisation**

| Dossier | Contenu |
|---|---|
| `public/` | Les pages (`index.php`, `explorer.php`, `observatoire.php`, `recherche.php`, `image.php`) et les fichiers statiques |
| `public/assets/css/robinia.css` | Thème Constellation et composants |
| `public/assets/js/viz.js` | Graphiques D3 : aire empilée, carte en tuiles, histogramme, frise, mini-graphiques |
| `public/assets/js/reseau.js` | Réseau auteurs → images → sites (D3-force), filtres et sélection de l'explorateur |
| `src/bootstrap.php` | Connexion à la base, référentiels (types de site, pays, statuts), en-tête et pied de page |
| `src/donnees.php` | Requêtes SQL utilisées par les pages |
| `data/` | Schéma SQL et script de données d'exemple |

Chaque page interroge la base en PHP et transmet ses données au JavaScript dans un bloc `<script type="application/json">`. Les visualisations sont calculées à partir de ces données réelles de la base, pas recopiées des maquettes.

## Design

Les maquettes sont sur un canevas en ligne : [RobinIA — écrans et thèmes](https://claude.ai/artifact/1VtTMrgpb63WxxqvUzqhME) (partagé à toute personne disposant du lien).

- **Page « Écrans »** : les 12 écrans de [docs/05-ecrans-et-themes.md](docs/05-ecrans-et-themes.md), dans le thème Constellation. La navigation est cliquable en mode Play.
- **Page « Thèmes »** : les 4 thèmes proposés, pour mémoire.
- **Page « Composants »** : la barre de navigation partagée.

Toutes les données affichées sont des exemples (autrice fictive : Camille Roussel).

---

*Recherche réalisée le 27 novembre 2026. Les chiffres annoncés par les entreprises proviennent souvent de leurs propres pages : il faut les vérifier avant de les citer.*
