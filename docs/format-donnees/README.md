# RobinIA : format des données à nous fournir

Nous avons besoin de **4 fichiers CSV**. Chacun contient ici une ligne d'exemple, à remplacer par vos données en gardant exactement les mêmes en-têtes.

| Fichier | Une ligne = | Exemple |
|---|---|---|
| `auteurs.csv` | un auteur (photographe, illustrateur, artiste…) | Camille Roussel |
| `images.csv` | une image, rattachée à son auteur | Calanque de Sormiou au lever du jour |
| `sites.csv` | un site qui reprend des images | Quotidien régional |
| `usages.csv` | une image repérée sur un site | la calanque, vue sur le Quotidien régional le 6 février 2026 |

## Schéma

```mermaid
erDiagram
    AUTEURS ||--o{ IMAGES : "a créé"
    IMAGES ||--o{ USAGES : "est reprise dans"
    SITES ||--o{ USAGES : "reprend"

    AUTEURS {
        id id_auteur PK
        texte nom
        texte metier
        texte ville
    }
    IMAGES {
        id id_image PK
        id id_auteur FK
        texte titre
        date date_creation
        texte lieu
        texte licence
        url url_image
    }
    SITES {
        id id_site PK
        texte nom
        type type
        code pays
        url url
    }
    USAGES {
        id id_image FK
        id id_site FK
        date date_detection
        url url_page
        booleen commercial
        statut statut
        nombre similarite
    }
```

Un auteur a plusieurs images. Une image peut être reprise par plusieurs sites, et un site peut reprendre plusieurs images : c'est le fichier `usages.csv` qui fait le lien.

## Colonnes

### `auteurs.csv`

| Colonne | Obligatoire | Format | Exemple | Description |
|---|---|---|---|---|
| `id_auteur` | oui | identifiant unique | `1` | Nombre ou texte, stable d'une livraison à l'autre |
| `nom` | oui | texte | `Camille Roussel` | Nom affiché |
| `metier` | non | texte | `Photographe` | Photographe, illustratrice, artiste peintre… |
| `ville` | non | texte | `Marseille` | Ville de l'auteur |

### `images.csv`

| Colonne | Obligatoire | Format | Exemple | Description |
|---|---|---|---|---|
| `id_image` | oui | identifiant unique | `1` | |
| `id_auteur` | oui | identifiant | `1` | Doit exister dans `auteurs.csv` |
| `titre` | oui | texte | `Calanque de Sormiou au lever du jour` | |
| `date_creation` | oui | `AAAA-MM-JJ` | `2025-03-12` | Date de création ou de première publication par l'auteur |
| `lieu` | non | texte | `Calanque de Sormiou, Marseille` | |
| `licence` | non | texte | `Tous droits réservés` | |
| `url_image` | non | URL | `https://…/calanque-sormiou.jpg` | Lien vers l'image ou une vignette, affichée dans la fiche |

### `sites.csv`

| Colonne | Obligatoire | Format | Exemple | Description |
|---|---|---|---|---|
| `id_site` | oui | identifiant unique | `1` | |
| `nom` | oui | texte | `Quotidien régional` | Nom du site ou du compte (`@nom.du.compte` pour un réseau social) |
| `type` | oui | une valeur de la liste ci-dessous | `presse` | Type de site |
| `pays` | oui | code pays à 2 lettres, ou `INT` | `FR` | Pays du site (ISO 3166-1 alpha-2) ; `INT` pour un dataset sans pays |
| `url` | non | URL | `https://quotidien-regional.example` | Adresse du site |

### `usages.csv`

| Colonne | Obligatoire | Format | Exemple | Description |
|---|---|---|---|---|
| `id_image` | oui | identifiant | `1` | Doit exister dans `images.csv` |
| `id_site` | oui | identifiant | `1` | Doit exister dans `sites.csv` |
| `date_detection` | oui | `AAAA-MM-JJ` | `2026-02-06` | Date à laquelle l'image a été vue pour la première fois sur ce site |
| `url_page` | non | URL | `https://…/calanques-au-printemps` | Page précise où l'image apparaît |
| `commercial` | non | `0` ou `1` | `1` | `1` si l'usage est commercial (vente, publicité, presse payante) |
| `statut` | non | une valeur de la liste ci-dessous | `autorise` | Où en est le traitement de cet usage |
| `similarite` | non | nombre de 0 à 1 | `0.97` | Score de ressemblance avec l'image d'origine, si vous l'avez |

## Valeurs autorisées

**`type` (sites.csv)**

| Valeur | Signification |
|---|---|
| `presse` | Journaux, magazines, agences de presse, en ligne ou imprimés |
| `reseaux` | Comptes et publications sur les réseaux sociaux |
| `blogs` | Blogs, forums, sites d'associations, de tourisme, wikis |
| `ecommerce` | Boutiques en ligne, impressions sur produits, places de marché |
| `ia` | Datasets d'images utilisés pour entraîner des IA |

**`statut` (usages.csv)**

| Valeur | Signification |
|---|---|
| `a_traiter` | Usage à examiner par l'auteur (en particulier s'il est commercial) |
| `a_verifier` | Correspondance incertaine, à confirmer |
| `autorise` | Usage autorisé par l'auteur |
| `resolu` | Usage réglé : licence payée, crédit ajouté ou retrait obtenu |

Si vous n'avez pas de statut, laissez la colonne vide : l'usage sera considéré comme « à vérifier ».

## Règles de format

1. **Encodage UTF-8**, séparateur **virgule**, première ligne = en-têtes, exactement comme dans les fichiers d'exemple.
2. Un champ qui contient une virgule est entouré de guillemets doubles : `"Calanque de Sormiou, Marseille"`.
3. **Dates au format `AAAA-MM-JJ`** (par exemple `2026-02-06`).
4. **Identifiants** : uniques dans leur fichier et stables d'une livraison à l'autre. Tout `id_auteur`, `id_image` ou `id_site` cité dans un fichier doit exister dans le fichier correspondant.
5. **Une seule ligne par couple image + site** dans `usages.csv`, avec la date de la première apparition. Si l'image apparaît sur plusieurs pages du même site, gardez la plus ancienne.
6. Les colonnes facultatives peuvent rester vides, mais l'en-tête doit être présent.

## Volume

Pour que le réseau reste lisible, quelques dizaines d'auteurs, quelques centaines d'images et jusqu'à environ 300 sites suffisent pour le prototype. Au-delà, le graphe devient très chargé.
