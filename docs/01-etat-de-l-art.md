# État de l'art : les services existants

[← Retour au sommaire](../README.md)

## Tableau comparatif

| Service | Ce qu'il fait | Modèle économique | Ce qu'on en retient pour RobinIA |
|---|---|---|---|
| **Pixsy** | Recherche inversée sur le web, alerte à chaque nouvel usage, gestion des cas et recouvrement | Commission sur les sommes récupérées | Filtres par pays et par domaine. Regroupement automatique par pays, catégorie et « commercialité » de l'usage. Les utilisateurs aiment parcourir les correspondances par pays. Des faux positifs sont signalés. |
| **Copytrack** (Allemagne) | Même logique : détection puis réclamation | Commission de 30 à 50 % selon la complexité et le pays, rien à payer d'avance | Orienté litige et argent |
| **Imatag** (France) | Watermark invisible inséré dans les pixels, crawler qui le recherche sur le web, alerte par email | Freemium (tarifs de 2017, à vérifier) | Le marquage résiste au redimensionnement, au recadrage, au partage sur les réseaux sociaux et aux captures d'écran : c'est une preuve plus solide qu'une simple ressemblance. Sert aussi à tracer les fuites, avec une copie marquée par destinataire. |
| **Have I Been Trained** (Spawning) | Vérifie si une image figure dans LAION-5B, le dataset de Stable Diffusion. Registre « Do Not Train » | Gratuit | Ne couvre **qu'un seul dataset** : un résultat négatif ne prouve rien. L'opt-out ne vaut que pour les entraînements futurs et n'est respecté que par les entreprises qui le veulent bien. Un guide de 2026 signale que l'interface est parfois hors ligne. |
| **Adobe Content Authenticity** | Appose des Content Credentials (C2PA) : nom vérifié, comptes sociaux, préférences sur l'usage par l'IA | Gratuit (bêta publique depuis avril 2025) | Le standard d'attribution qui monte. Adobe relaie que Google intègre la vérification dans Search, Chrome et Gemini, et qu'OpenAI rend ses images conformes à C2PA. Ces chiffres d'adoption viennent surtout d'Adobe. |

## Positionnement de RobinIA

- Pixsy et Copytrack = **l'argent** (réparer un préjudice)
- Have I Been Trained = **l'IA** (présence dans un dataset)
- Adobe Content Credentials = **la signature** (attribution)
- **RobinIA = la transparence** : un seul endroit pour savoir à qui appartient une image, où elle circule (sur le web et dans l'IA), et prévenir son auteur.

### Différenciateurs possibles

- **Une partie publique** : n'importe qui peut vérifier une image et découvrir son auteur, en plus de l'espace réservé aux auteurs.
- **La data-visualisation au cœur de l'expérience** (carte de diffusion, pipeline animé), là où les concurrents affichent surtout des listes.
- **L'honnêteté sur l'incertitude** : scores, sources, angles morts affichés, plutôt qu'une promesse de détection totale.
- **Les volets web et IA réunis** dans un même tableau de bord.

## Limites constatées chez les concurrents

- Faux positifs dans la détection par ressemblance.
- Couverture géographique partielle (certains pays ne sont pas gérés par Pixsy).
- Opt-out IA non rétroactif : retirer une image d'un modèle déjà entraîné (« machine unlearning ») reste un problème non résolu.
- L'outil d'opt-out promis par OpenAI en 2024 (Media Manager) n'existait toujours pas début 2026, selon un guide tiers.
- Chiffres d'audience incohérents d'une source à l'autre (Pixsy : 25 millions ou 150 millions d'images surveillées, 100 000 ou 200 000 utilisateurs selon les pages).

## Sources

- [Pixsy](https://pixsy.com/), [Pixsy : inscription et fonctionnalités](https://pixsy.com/register), [Pixsy : à propos](https://pixsy.com/about), [Pixsy : presse](https://www.pixsy.com/press)
- [Blog d'un photographe : la mise à jour de Pixsy](https://scottdavenport.squarespace.com/blog/pixsy-gets-a-major-update)
- [Light Stalking : test de Copytrack](https://www.lightstalking.com/copytrack-review/)
- [TechCrunch : Imatag](https://techcrunch.com/2020/03/24/imatag-inserts-invisible-watermarks-to-track-images-around-the-web), [Fstoppers : test d'Imatag](https://fstoppers.com/review/auto-detect-copyright-infringements-putting-imatag-test-231606), [PetaPixel : Imatag](https://petapixel.com/2017/12/22/imatag-uses-invisible-watermarks-protect-photos/), [MSU : traçage des images contrefaites](https://bpp.msu.edu/magazine/traitor-tracing-of-infringing-images-june2021/)
- [Have I Been Trained : test 2026](https://www.toolcenter.ai/en/articles/have-i-been-trained-review-2026), [Guide de l'opt-out IA pour les artistes (2026)](https://blog.promise.legal/visual-artist-ai-training-opt-out-guide/), [Spawning : les opt-outs qui fonctionnent](https://spawning.substack.com/p/opt-outs-that-work-in-the-world-of), [Open Future : 80 millions d'œuvres en opt-out chez Spawning](https://openfuture.eu/note/spawning-ai-announces-to-have-collected-opt-out-requests-for-80-million-artworks/)
- [Adobe : Content Authenticity en bêta publique](https://blog.adobe.com/en/publish/2025/04/24/adobe-content-authenticity-now-public-beta-helps-creators-secure-attribution), [Adobe : Content Authenticity pour l'entreprise](https://business.adobe.com/fr/blog/content-authenticity-for-enterprise), [Adobe : présentation des Content Credentials](https://helpx.adobe.com/lu_en/creative-cloud/help/content-credentials.html), [CAI : état des lieux en 2026](https://contentauthenticity.org/blog/the-state-of-content-authenticity-in-2026)
