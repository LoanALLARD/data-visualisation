<?php
declare(strict_types=1);
require __DIR__ . '/../src/donnees.php';

$periode = ($_GET['mois'] ?? '24') === '12' ? 12 : 24;
$mois = derniers_mois($periode);
$k = kpis($mois[0]);
$parMois = usages_par_mois($mois);
$pays = usages_par_pays($mois[0]);
$europe = $horsEurope = [];
foreach ($pays as $code => $n) {
    if (isset(RB_PAYS[$code][1]) && RB_PAYS[$code][1] !== null) {
        $europe[$code] = $n;
    } else {
        $horsEurope[$code] = $n;
    }
}
$totalEurope = array_sum($europe);
$total = array_sum($pays);
$auteurs = top_auteurs($mois[0]);
$delais = delais_reprise($mois[0]);
$tuiles = array_filter(array_map(fn ($p) => $p[1], RB_PAYS));
$debutLabel = RB_MOIS[(int) substr($mois[0], 5, 2) - 1] . ' ' . substr($mois[0], 0, 4);

page_debut('Observatoire des usages', 'observatoire', 'Comment les images sont reprises sur le web, tous auteurs confondus.');
?>
<div class="wrap page">
  <header class="row" style="justify-content: space-between; align-items: flex-end; gap: 20px;">
    <div class="stack-v" style="gap: 8px; max-width: 760px;">
      <h1 class="disp t-1">Observatoire des usages</h1>
      <p class="muted">Comment les images sont reprises sur le web, tous auteurs confondus. Données d'exemple.</p>
    </div>
    <nav class="legend" aria-label="Période">
      <a class="chip<?= $periode === 12 ? ' chip-on' : '' ?>" href="?mois=12"<?= $periode === 12 ? ' aria-current="page"' : '' ?>>12 mois</a>
      <a class="chip<?= $periode === 24 ? ' chip-on' : '' ?>" href="?mois=24"<?= $periode === 24 ? ' aria-current="page"' : '' ?>>24 mois</a>
    </nav>
  </header>

  <section aria-label="Chiffres clés" class="row">
    <div class="card card-pad stack-v" style="flex: 1 1 220px; gap: 8px;"><p class="small muted">Usages repérés</p><p class="kpi-num"><?= nb($k['usages']) ?></p><p class="xs faint">depuis <?= e($debutLabel) ?></p></div>
    <div class="card card-pad stack-v" style="flex: 1 1 220px; gap: 8px;"><p class="small muted">Images suivies</p><p class="kpi-num"><?= nb($k['images']) ?></p><p class="xs faint">dont <?= $k['images_reprises_pct'] ?> % reprises sur la période</p></div>
    <div class="card card-pad stack-v" style="flex: 1 1 220px; gap: 8px;"><p class="small muted">Auteurs</p><p class="kpi-num"><?= nb($k['auteurs']) ?></p><p class="xs faint">photographes, illustratrices, artistes</p></div>
    <div class="card card-pad stack-v" style="flex: 1 1 220px; gap: 8px;"><p class="small muted">Sites qui reprennent</p><p class="kpi-num"><?= nb($k['sites']) ?></p><p class="xs faint">dans <?= $k['pays'] ?> pays ou zones</p></div>
  </section>

  <figure class="card card-pad stack-v" style="gap: 14px;">
    <div class="row" style="justify-content: space-between; align-items: baseline; gap: 10px 20px;">
      <figcaption class="stack-v" style="gap: 4px;"><span class="disp t-3">Usages par mois</span><span class="small muted">Par type de site. Survolez le graphique pour le détail d'un mois.</span></figcaption>
      <div class="legend" aria-label="Légende">
        <?php foreach (RB_TYPES as $t): ?><span class="tag"><span class="sq bg-<?= $t['c'] ?>"></span><?= e($t['label']) ?></span><?php endforeach; ?>
      </div>
    </div>
    <div class="viz-scroll"><div data-viz="aire" data-src="donnees-mois" style="min-width: 720px;"></div></div>
  </figure>

  <section class="row">
    <figure class="card card-pad stack-v" style="flex: 3 1 520px; gap: 14px;">
      <figcaption class="stack-v" style="gap: 4px;"><span class="disp t-3">Où, en Europe</span><span class="small muted">Une case par pays, placée selon sa position approximative. L'aire du cercle est proportionnelle au nombre d'usages.</span></figcaption>
      <div class="row" style="align-items: flex-end; gap: 24px;">
        <div data-viz="tuiles" data-src="donnees-europe" data-legende="legende-europe" style="flex: 0 1 440px;"></div>
        <div class="stack-v" style="flex: 1 1 160px; gap: 10px;" id="legende-europe"><p class="xs faint">Échelle (usages)</p></div>
      </div>
    </figure>
    <section class="card card-pad stack-v" style="flex: 2 1 320px; gap: 14px;">
      <h2 class="disp t-3">Hors d'Europe</h2>
      <?php if ($horsEurope): ?>
        <ul class="bar-list">
          <?php $max = max($horsEurope); foreach ($horsEurope as $code => $n): ?><?= barre(pays_nom($code), $n, $max) ?><?php endforeach; ?>
        </ul>
      <?php else: ?><p class="small muted">Aucun usage hors d'Europe sur la période.</p><?php endif; ?>
      <p class="xs faint">Toute l'Europe : <?= nb($totalEurope) ?> usages, soit <?= $total ? round($totalEurope / $total * 100) : 0 ?> % du total.</p>
    </section>
  </section>

  <section class="row">
    <section class="card card-pad stack-v" style="flex: 1 1 420px; gap: 14px;">
      <h2 class="disp t-3">Auteurs les plus repris</h2>
      <ol class="bar-list">
        <?php $max = $auteurs ? max(array_column($auteurs, 'n')) : 1; foreach ($auteurs as $a): ?>
          <li class="bar-row">
            <a class="tag" href="explorer.php?auteur=<?= (int) $a['id'] ?>" style="color: var(--fg);"><?= e($a['nom']) ?></a>
            <span class="bar-track"><span class="bar-fill" style="width: <?= round($a['n'] / $max * 100, 1) ?>%; background: var(--s3);"></span></span>
            <span class="num strong"><?= nb((int) $a['n']) ?></span>
          </li>
        <?php endforeach; ?>
      </ol>
    </section>
    <figure class="card card-pad stack-v" style="flex: 1 1 420px; gap: 14px;">
      <figcaption class="stack-v" style="gap: 4px;"><span class="disp t-3">Délai avant reprise</span><span class="small muted">Temps écoulé entre la publication d'une image et chacune de ses reprises</span></figcaption>
      <div data-viz="histogramme" data-src="donnees-delais"></div>
    </figure>
  </section>
</div>
<?php
$premier = $parMois[0];
$dernier = end($parMois);
$tot = fn ($l) => array_sum(array_intersect_key($l, RB_TYPES));
echo json_script('donnees-mois', [
    'lignes' => $parMois,
    'resume' => sprintf('Aire empilée des usages par mois : de %s en %s à %s en %s, répartis par type de site.',
        nb($tot($premier)), $premier['mois'], nb($tot($dernier)), $dernier['mois']),
]);
echo json_script('donnees-europe', ['valeurs' => $europe, 'tuiles' => $tuiles, 'noms' => array_map(fn ($p) => $p[0], RB_PAYS)]);
echo json_script('donnees-delais', ['items' => $delais]);
page_fin();
