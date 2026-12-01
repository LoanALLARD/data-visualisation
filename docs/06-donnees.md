# Le jeu de données d'exemple

[← Retour au sommaire](../README.md)

Le prototype tourne sur une base SQLite fictive, créée par `php data/seed.php`. Les données ne sont pas tirées au hasard : elles suivent quelques règles simples, pour que chaque visualisation raconte quelque chose de lisible. La graine est fixe, donc la base est toujours la même.

## Ce que contient la base

| Table | Contenu | Volume |
|---|---|---|
| `auteurs` | Nom, métier, ville | 10 |
| `images` | Titre, auteur, lieu, licence, date de création, lien vers l'image (vide pour les exemples) | 44 |
| `sites` | Nom, type de site, pays | 64 |
| `usages` | Une image reprise par un site : date de première apparition, usage commercial ou non, statut | environ 400 |

Un usage relie **une image** à **un site**. Une même image n'est comptée qu'une fois par site.

## Les cinq types de site

| Type | Exemples | Pays | Délai moyen avant reprise |
|---|---|---|---|
| Presse | Quotidien régional, Magazine voyage, Agence photo européenne | Surtout France, Belgique, Suisse | le plus court (environ 3 mois) |
| Réseaux sociaux | @calanques_lover, @lyon.street, @illus.daily | Surtout France, puis Belgique, États-Unis… | environ 4 mois |
| Blogs et sites | Blog de randonnée, Site d'office de tourisme, Forum photo | Surtout France | environ 4 mois |
| E-commerce | Affiches et posters, Toiles et cadres, Boutique de décoration en ligne | France, Belgique, Canada… | environ 5 mois |
| Datasets IA | LAION-5B, Dataset image-texte A, Dataset d'illustrations | **Sans pays** | le plus long (environ 7 mois) |

Les datasets IA n'ont pas de pays : ils n'apparaissent pas sur les cartes, et l'observatoire les compte à part.

## Le profil de chaque auteur

Chaque auteur est surtout repris par un type de site. C'est ce qui fait apparaître des communautés dans le réseau : un auteur est tiré vers la grappe de son type principal.

| Auteur | Ville | Surtout repris par | Ce que ça illustre |
|---|---|---|---|
| Camille Roussel | Marseille | Réseaux sociaux et presse | L'autrice d'exemple ; sa photo de la calanque a 14 usages fixes |
| Léo Marchetti | Nice | Presse | Un photographe de presse, très repris |
| Inès Belkacem | Lyon | Réseaux sociaux | Des illustrations partagées en masse |
| Hugo Lefèvre | Lille | Blogs et sites | Le tourisme et les associations |
| Maëlle Tran | Nantes | Datasets IA | Un style aspiré pour entraîner des IA |
| Samuel Okafor | Paris | E-commerce | Des photos revendues en affiches et objets |
| Clara Dubois | Bordeaux | E-commerce et réseaux | Des tableaux vendus en tirages |
| Yanis Moreau | Toulouse | Presse et blogs | Un profil mixte, peu repris |
| Zoé Lambert | Strasbourg | Réseaux sociaux et datasets IA | Une illustratrice exposée aux deux |
| Paul Nguyen | Rennes | Blogs et presse régionale | Peu repris |

## Les règles de génération

1. **Nombre de reprises par image** : environ 9 en moyenne, multiplié par la notoriété de l'auteur (de 0,6 pour Paul Nguyen à 1,5 pour Inès Belkacem), entre 2 et 30.
2. **Type de site** : tiré selon le profil de l'auteur (tableau ci-dessus).
3. **Sites habituels** : chaque auteur a un petit groupe de sites qui reprennent régulièrement ses images (85 % des reprises). Les sites français et francophones y sont plus fréquents. Les 15 % restants viennent de n'importe quel site du type.
4. **Date** : 60 % des reprises arrivent dans la vague qui suit la publication, avec un délai qui dépend du type de site (la presse en 12 jours en moyenne, les datasets IA en 150). Les 40 % restants s'étalent jusqu'à aujourd'hui, car une image continue de circuler.
5. **Usage commercial** : les reprises par la presse et l'e-commerce sont commerciales, les autres non.
6. **Statut** :
   - moins de 3 semaines : « À traiter » si l'usage est commercial ou dans un dataset IA, sinon « À vérifier » ;
   - plus ancien : usages commerciaux réglés (« Résolu », 60 %) ou autorisés (40 %), usages non commerciaux surtout autorisés, datasets IA surtout « Résolu » (demande de retrait faite).
7. **Date de référence** : aujourd'hui = 27 novembre 2026. Les données couvrent de septembre 2024 à novembre 2026.

## Ce que montre le réseau

- Chaque auteur est placé du côté de la grappe qui reprend le plus ses images : Léo Marchetti vers la presse, Inès Belkacem vers les réseaux sociaux, Samuel Okafor et Clara Dubois vers l'e-commerce, Maëlle Tran vers les datasets IA, Hugo Lefèvre et Paul Nguyen vers les blogs.
- Un auteur est relié à ses images, et chaque image aux sites qui la reprennent.
- La taille d'un point suit le nombre d'usages.
- Le filtre de période s'appuie sur le mois de chaque reprise.

## Modifier les données

Tout est dans `data/seed.php` : la liste des auteurs et leur profil, les images, les sites et les règles. Après une modification, relancez `php data/seed.php` pour recréer la base.
