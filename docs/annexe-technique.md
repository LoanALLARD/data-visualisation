# Annexe : d'où viennent les données

[← Retour au sommaire](../README.md)

Le projet porte sur la visualisation. Cette annexe résume seulement comment RobinIA pourrait obtenir les données qu'il visualise. Elle n'est pas au cœur de l'interface.

## En bref

| Étape | Technique | Outils open source |
|---|---|---|
| Relier une image à son auteur | Métadonnées EXIF/IPTC, Content Credentials (C2PA), watermark invisible | [c2pa-js](https://github.com/contentauth/c2pa-js), TrustMark (Adobe, MIT) |
| Retrouver l'image ailleurs | Empreinte perceptuelle (pHash, PDQ), puis comparaison par IA (CLIP, DINO) | PDQ (Meta), imagededup, clip-retrieval |
| Savoir où chercher | Crawl du web, réseaux sociaux publics, datasets publics (LAION-5B), résumés de données d'entraînement de l'AI Act | — |
| Prévenir l'auteur | Alerte groupée, validation par l'auteur | — |

## Limites à garder en tête pour les visualisations

- **Couverture partielle** : seuls les contenus publics sont visibles. Une visualisation doit dire de quelles sources viennent ses données.
- **Faux positifs** : une correspondance n'est pas une certitude. L'auteur confirme ou rejette chaque usage.
- **Côté IA** : les résumés publiés au titre de l'AI Act (obligatoires depuis le 2 août 2025) sont déclaratifs.

## Sources

- [TrustMark (FAQ)](https://opensource.contentauthenticity.org/docs/tm-faq), [CAI : Durable Content Credentials](https://contentauthenticity.org/blog/digital-watermarking-interoperable-durable-content-credentials), [CAI : état des lieux 2026](https://contentauthenticity.org/blog/the-state-of-content-authenticity-in-2026)
- [Détection de quasi-doublons (arXiv)](https://arxiv.org/pdf/2203.07167), [Mixpeek : hash perceptuel](https://mixpeek.com/guides/perceptual-image-hashing-near-duplicate-detection)
- [Diffusion d'une image sur le web, JCDL 2023 (arXiv)](https://arxiv.org/pdf/2307.06458v1.pdf)
- [Spécification TDMRep (W3C CG)](https://www.w3.org/community/reports/tdmrep/CG-FINAL-tdmrep-20240510/), [Commission européenne : résumé des données d'entraînement](https://digital-strategy.ec.europa.eu/en/news/commission-presents-template-general-purpose-ai-model-providers-summarise-data-used-train-their)
