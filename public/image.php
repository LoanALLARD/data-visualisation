<?php
declare(strict_types=1);
require __DIR__ . '/../src/donnees.php';

$id = (int) ($_GET['id'] ?? 1);
$im = image($id);
if (!$im) {
    http_response_code(404);
    page_debut('Image introuvable');
    echo '<div class="wrap page"><h1 class="disp t-1">Image introuvable</h1><p class="muted">Aucune fiche ne porte ce numéro.</p><a class="btn" href="recherche.php">Rechercher une image</a></div>';
    page_fin();
    exit;
}
$usages = usages_image($id);
$parType = usages_par_type($id);
$pays = usages_par_pays('2000-01', $id);
$nbSites = count(array_unique(array_column($usages, 'site')));
$premiere = $usages ? end($usages)['vu_le'] : $im['cree_le'];
$debut = min($im['cree_le'], $premiere);
$moisEcoules = $usages ? max(1, (int) round((strtotime(RB_AUJOURDHUI) - strtotime($premiere)) / (30.44 * 86400))) : 0;

page_debut($im['titre'], '', 'Fiche de l\'image « ' . $im['titre'] . ' » et de ses usages.');
?>
<div class="wrap page" style="gap: 48px;">
  <header class="stack-v" style="gap: 14px;">
    <nav aria-label="Fil d'Ariane" class="small faint" style="display: flex; flex-wrap: wrap; gap: 8px;">
      <a href="explorer.php?auteur=<?= (int) $im['auteur_id'] ?>"><?= e($im['auteur']) ?></a><span aria-hidden="true">/</span><span><?= e($im['titre']) ?></span>
    </nav>
    <div class="row" style="justify-content: space-between; align-items: flex-end; gap: 20px;">
      <div class="stack-v" style="gap: 8px;">
        <p class="eyebrow num">Fiche n° <?= e($im['ref']) ?></p>
        <h1 class="disp t-1"><?= e($im['titre']) ?></h1>
        <p class="muted"><?= e($im['metier']) ?> : <a href="explorer.php?auteur=<?= (int) $im['auteur_id'] ?>"><?= e($im['auteur']) ?></a> · <?= e($im['ville']) ?> · <?= date_fr($im['cree_le']) ?></p>
      </div>
      <a class="btn btn-ghost" href="explorer.php?auteur=<?= (int) $im['auteur_id'] ?>"><?= icone('reseau') ?> Voir dans le réseau</a>
    </div>
  </header>

  <section class="row" style="gap: 32px; align-items: flex-start;">
    <div class="ph <?= e($im['visuel']) ?>" style="flex: 3 1 520px; aspect-ratio: 3 / 2; max-width: 100%;" role="img" aria-label="<?= e($im['titre']) ?>"><span class="ph-label">Photo d'exemple</span></div>
    <aside class="card card-pad stack-v" style="flex: 2 1 340px; gap: 18px;">
      <h2 class="disp t-3">En bref</h2>
      <dl class="kv">
        <dt>Lieu</dt><dd><?= e($im['lieu']) ?></dd>
        <dt>Licence</dt><dd><?= e($im['licence']) ?></dd>
        <dt>Créée le</dt><dd class="num"><?= date_fr($im['cree_le']) ?></dd>
        <dt>Usages connus</dt><dd class="num"><?= nb(count($usages)) ?>, sur <?= nb($nbSites) ?> sites</dd>
        <dt>Pays</dt><dd class="num"><?= count($pays) ?></dd>
      </dl>
    </aside>
  </section>

  <?php if ($usages): ?>
  <section class="row">
    <figure class="card card-pad stack-v" style="flex: 1 1 420px; gap: 16px;">
      <figcaption class="stack-v" style="gap: 4px;"><span class="disp t-3">Sur quels sites</span><span class="small muted">Les <?= count($usages) ?> usages, par type de site</span></figcaption>
      <ul class="bar-list">
        <?php $max = max($parType); foreach ($parType as $type => $n): ?><?= barre(RB_TYPES[$type]['label'], $n, $max, RB_TYPES[$type]['c']) ?><?php endforeach; ?>
      </ul>
    </figure>
    <figure class="card card-pad stack-v" style="flex: 1 1 420px; gap: 16px;">
      <figcaption class="stack-v" style="gap: 4px;"><span class="disp t-3">Dans quels pays</span><span class="small muted">Les <?= count($usages) ?> usages, par pays du site</span></figcaption>
      <ul class="bar-list">
        <?php $max = max($pays); foreach (array_slice($pays, 0, 6, true) as $code => $n): ?><?= barre(pays_nom($code), $n, $max) ?><?php endforeach; ?>
      </ul>
    </figure>
  </section>

  <section class="stack-v" style="gap: 20px;">
    <div class="row" style="justify-content: space-between; align-items: flex-end; gap: 12px;">
      <div class="stack-v" style="gap: 6px;">
        <p class="eyebrow">Diffusion</p>
        <h2 class="disp t-2"><?= count($usages) ?> usages en <?= $moisEcoules ?> mois</h2>
      </div>
      <p class="small faint">Chaque point est la première apparition de l'image sur un site. Survolez-le pour le détail.</p>
    </div>
    <div class="card viz-scroll" style="padding: 24px 28px;">
      <div data-viz="frise" data-src="donnees-frise"></div>
    </div>
  </section>

  <section class="stack-v" style="gap: 16px;">
    <div class="row" style="justify-content: space-between; align-items: baseline; gap: 12px;">
      <h2 class="disp t-3">Derniers usages connus</h2>
      <span class="small faint">Les adresses complètes ne sont visibles que par l'auteur.</span>
    </div>
    <div class="card tbl-box">
      <table class="tbl">
        <thead><tr><th scope="col">Date</th><th scope="col">Site</th><th scope="col">Type</th><th scope="col">Pays</th><th scope="col">Statut</th></tr></thead>
        <tbody>
          <?php foreach (array_slice($usages, 0, 10) as $u): $t = RB_TYPES[$u['type']]; $s = RB_STATUTS[$u['statut']]; ?>
            <tr>
              <td class="faint"><?= date_courte($u['vu_le']) ?></td>
              <td><?= e($u['site']) ?></td>
              <td><span class="tag"><span class="dot bg-<?= $t['c'] ?>"></span><?= e($t['label']) ?></span></td>
              <td><?= e(pays_nom($u['pays'])) ?></td>
              <td><span class="status"><span class="dot bg-<?= $s['c'] ?>"></span><?= e($s['label']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <?php else: ?>
    <p class="card card-pad muted">Aucun usage repéré pour cette image pour l'instant.</p>
  <?php endif; ?>
</div>
<?php
echo json_script('donnees-frise', [
    'debut' => substr($debut, 0, 7) . '-01',
    'fin' => RB_AUJOURDHUI,
    'aujourdhui' => RB_AUJOURDHUI,
    'resume' => sprintf('Frise de diffusion : %d usages entre %s et %s, répartis par type de site.', count($usages), date_fr($premiere), date_fr($usages[0]['vu_le'] ?? $premiere)),
    'usages' => array_map(fn ($u) => ['vu_le' => $u['vu_le'], 'type' => $u['type'], 'site' => $u['site'], 'pays' => pays_nom($u['pays']), 'date' => date_fr($u['vu_le'])], $usages),
]);
page_fin();
