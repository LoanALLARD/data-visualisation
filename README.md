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
| [docs/06-donnees.md](docs/06-donnees.md) | Le jeu de données d'exemple : tables, profils des auteurs, règles de génération |
| [docs/format-donnees/](docs/format-donnees/README.md) | Format des données à nous fournir : 4 fichiers CSV avec 1 exemple chacun, schéma et règles |
| [docs/annexe-technique.md](docs/annexe-technique.md) | En bref : d'où viendraient les données (hors interface) |

## L'essentiel

1. **Deux familles de données à montrer** : les **usages** des images (combien, où, quand) et le **réseau** auteurs → images → sites.
2. **Une question, une visualisation** : barres pour comparer, aire empilée pour l'évolution, symboles proportionnels pour les pays, graphe en grappes pour le réseau, matrice images × mois pour la chronologie.
3. **Le réseau est l'image de marque de RobinIA**, inspiré du graphe de communautés de l'image de référence 2. Pour qu'il reste lisible : regrouper les sites par type, étiqueter les grappes, ne nommer que les plus gros nœuds.
4. **5 couleurs de catégorie**, une par type de site, validées pour le daltonisme et le contraste, toujours dans le même ordre.
5. **Stack conseillée** : sigma.js + graphology pour le réseau, D3 pour les graphiques sur mesure, MapLibre pour les cartes. Toutes sous licence libre (MIT, ISC ou BSD).
6. **Le prototype a un thème clair et sobre** (fond blanc, police du système, points pleins). Le thème Constellation reste celui des maquettes.

## Images de référence

- **Image 1, « Big Data Visualisation »** : des lignes courbes convergent vers une matrice de points colorés sur fond bleu nuit, puis repartent en éventail. Image Adobe Stock filigranée : **à utiliser uniquement comme inspiration**.
- **Image 2, graphe de communautés** : réseau de comptes de la communauté data-viz, en bulles de tailles variables regroupées en communautés colorées et annotées par de grandes flèches.

## Prototype du site

Pour l'instant, le site tient en **une seule page** : le réseau auteurs → images → sites en plein écran, avec un panneau latéral qui affiche la fiche de l'élément sélectionné (auteur, image ou site). Les autres écrans des maquettes ne sont pas implémentés.

**Ce qu'on peut faire**
- zoomer à la molette ou avec les boutons + et −, se déplacer en glissant le fond, déplacer un point ;
- cliquer sur un point : il est recentré, ses liens ressortent et sa fiche s'affiche dans le panneau ;
- Maj + survol : voir les liens d'un point sans le sélectionner ;
- filtrer par type de site, masquer auteurs, images ou sites, limiter à une période ;
- chercher un auteur, une image ou un site ;
- ouvrir directement sur un élément : `?auteur=1`, `?image=12` ou `?site=5`.

**Stack** : PHP 8 sans framework, SQLite, JavaScript avec [D3.js](https://d3js.org) 7.9 (chargé depuis jsDelivr), un CSS court au thème clair. Pas d'étape de compilation.

**Lancer le site** (PHP 8 avec l'extension `pdo_sqlite`) :

```bash
php data/seed.php
```

```bash
php -S localhost:8000 -t public
```

Puis ouvrir http://localhost:8000. La première commande crée `data/robinia.sqlite` avec des données d'exemple reproductibles : 10 auteurs, 44 images, 64 sites, environ 400 usages. Leurs règles sont décrites dans [docs/06-donnees.md](docs/06-donnees.md).

**Organisation**

| Fichier | Contenu |
|---|---|
| `public/index.php` | La page : barre du haut, zone du réseau, panneau latéral |
| `public/reseau.js` | Le réseau (D3-force) : mise en page, zoom, sélection, filtres, fiche du panneau |
| `public/style.css` | Thème clair et mise en page plein écran |
| `src/bootstrap.php` | Connexion à la base, types de site, pays |
| `src/donnees.php` | La requête qui fournit au réseau ses auteurs, images, sites et liens |
| `data/` | Schéma SQL et script de données d'exemple |

La page interroge la base en PHP et transmet les données au JavaScript dans un bloc `<script type="application/json">`.

## Design

Les maquettes sont sur un canevas en ligne : [RobinIA — écrans et thèmes](https://claude.ai/artifact/1VtTMrgpb63WxxqvUzqhME) (partagé à toute personne disposant du lien).

- **Page « Écrans »** : les 12 écrans de [docs/05-ecrans-et-themes.md](docs/05-ecrans-et-themes.md), dans le thème Constellation. La navigation est cliquable en mode Play.
- **Page « Thèmes »** : les 4 thèmes proposés, pour mémoire.
- **Page « Composants »** : la barre de navigation partagée.

Toutes les données affichées sont des exemples (autrice fictive : Camille Roussel).

---

*Recherche réalisée le 27 novembre 2026. Les chiffres annoncés par les entreprises proviennent souvent de leurs propres pages : il faut les vérifier avant de les citer.*
