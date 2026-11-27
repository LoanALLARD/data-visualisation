<?php
declare(strict_types=1);
require __DIR__ . '/../src/donnees.php';

$mois = derniers_mois(24);
$parType = usages_par_type();
arsort($parType);
$pays = array_slice(array_diff_key(usages_par_pays($mois[0]), ['INT' => 0]), 0, 5, true);
$reseau = reseau([1, 2, 3, 4, 5, 6]);

page_debut('Accueil', '', 'RobinIA cartographie les usages des images sur le web et prévient leurs auteurs.');
?>
<section class="ambient" style="padding-top: 64px; padding-bottom: 64px; border-bottom: 1px solid var(--line);">
  <div class="wrap stack-v" style="gap: 36px;">
    <div class="row" style="justify-content: space-between; align-items: flex-end; gap: 28px;">
      <div class="stack-v" style="flex: 1 1 560px; gap: 20px; max-width: 860px;">
        <p class="eyebrow">Les usages des images, en visualisations</p>
        <h1 class="disp t-hero">Voyez où vivent les images, et qui les a créées</h1>
        <p class="lead">RobinIA cartographie les usages des images sur le web : combien de fois, où et quand elles sont reprises, et par quels sites. Chaque auteur est prévenu quand son image circule.</p>
      </div>
      <form role="search" action="recherche.php" method="get" class="stack-v" style="flex: 1 1 360px; max-width: 440px; gap: 8px;">
        <label class="lbl" for="q-accueil">Rechercher une image ou un auteur</label>
        <div style="display: flex; gap: 8px;">
          <input id="q-accueil" name="q" class="input" type="search" placeholder="Titre, lieu ou auteur" style="flex: 1 1 auto; min-width: 0;">
          <button class="btn" type="submit" aria-label="Lancer la recherche"><?= icone('recherche') ?></button>
        </div>
      </form>
    </div>

    <figure class="card" style="padding: 20px 20px 16px; display: flex; flex-direction: column; gap: 12px;">
      <div class="row" style="justify-content: space-between; align-items: center; gap: 10px 24px;">
        <figcaption class="small muted">Données d'exemple : <?= count($reseau['auteurs']) ?> auteurs, <?= count($reseau['images']) ?> images et <?= count($reseau['sites']) ?> sites</figcaption>
        <div class="legend" aria-label="Légende">
          <span class="tag"><span class="dot bg-acc" style="width: 14px; height: 14px;"></span>Auteur</span>
          <span class="tag"><span class="dot" style="background: var(--fg-2);"></span>Image</span>
          <span class="tag"><?php foreach (RB_TYPES as $t): ?><span class="dot bg-<?= $t['c'] ?>" style="width: 7px; height: 7px;"></span><?php endforeach; ?>Site, coloré par type</span>
        </div>
      </div>
      <div class="viz-scroll">
        <div class="reseau" data-reseau data-src="donnees-reseau" data-largeur="1200" data-hauteur="560" style="min-width: 720px;"></div>
      </div>
      <div class="row" style="justify-content: space-between; align-items: center; gap: 12px;">
        <p class="xs faint">Taille d'un point : nombre d'usages. Survolez un point pour le détail, cliquez sur une image pour ouvrir sa fiche.</p>
        <a class="btn btn-ghost btn-sm" href="explorer.php">Explorer tout le réseau</a>
      </div>
    </figure>
  </div>
</section>

<section class="section">
  <div class="wrap stack-v" style="gap: 32px;">
    <div class="row" style="justify-content: space-between; align-items: flex-end; gap: 16px;">
      <div class="stack-v" style="gap: 10px; max-width: 720px;">
        <p class="eyebrow">Ce que montre RobinIA</p>
        <h2 class="disp t-1">Combien, où et quand</h2>
      </div>
      <p class="small faint">Usages repérés en 24 mois, données d'exemple</p>
    </div>
    <div class="row">
      <figure class="card card-pad stack-v" style="flex: 1 1 340px; gap: 16px;">
        <figcaption class="stack-v" style="gap: 4px;"><span class="disp t-4">Combien</span><span class="small muted">Usages par type de site</span></figcaption>
        <ul class="bar-list">
          <?php $max = max($parType); foreach ($parType as $type => $n): ?>
            <?= barre(RB_TYPES[$type]['label'], $n, $max, RB_TYPES[$type]['c']) ?>
          <?php endforeach; ?>
        </ul>
      </figure>
      <figure class="card card-pad stack-v" style="flex: 1 1 340px; gap: 16px;">
        <figcaption class="stack-v" style="gap: 4px;"><span class="disp t-4">Où</span><span class="small muted">Les 5 pays où les images sont le plus reprises</span></figcaption>
        <div data-viz="cercles" data-src="donnees-pays"></div>
      </figure>
      <figure class="card card-pad stack-v" style="flex: 1 1 340px; gap: 16px;">
        <figcaption class="stack-v" style="gap: 4px;"><span class="disp t-4">Quand</span><span class="small muted">Usages repérés chaque mois</span></figcaption>
        <div data-viz="mini-aire" data-src="donnees-mois"></div>
      </figure>
    </div>
    <a class="btn btn-ghost" href="observatoire.php" style="align-self: flex-start;">Ouvrir l'observatoire des usages</a>
  </div>
</section>

<section id="auteurs" style="padding-bottom: 80px;">
  <div class="wrap row">
    <div class="card ambient stack-v" style="flex: 1 1 420px; padding: clamp(24px, 4vw, 44px); gap: 14px;">
      <p class="eyebrow">Pour les auteurs</p>
      <h2 class="disp t-2">Suivez vos images, où qu'elles aillent</h2>
      <p class="muted" style="max-width: 56ch;">Une alerte dès qu'une de vos images est reprise, et tous ses usages en visualisations : par site, par pays et dans le temps. L'espace auteur arrive dans une prochaine version.</p>
    </div>
    <div class="card stack-v" style="flex: 1 1 420px; padding: clamp(24px, 4vw, 44px); gap: 14px;">
      <p class="eyebrow">D'où viennent ces données</p>
      <h2 class="disp t-2">Des usages publics, confirmés par les auteurs</h2>
      <p class="muted" style="max-width: 56ch;">Les visualisations reposent sur les usages repérés sur le web public et dans les datasets publics. Les contenus privés n'y figurent pas. Les chiffres de ce prototype sont des exemples.</p>
    </div>
  </div>
</section>

<?= json_script('donnees-reseau', $reseau) ?>
<?= json_script('donnees-pays', ['items' => array_map(fn ($c, $n) => ['label' => pays_nom($c), 'n' => $n], array_keys($pays), $pays)]) ?>
<?= json_script('donnees-mois', ['lignes' => usages_par_mois($mois)]) ?>
<?php page_fin(['reseau.js']);
