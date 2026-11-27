<?php
declare(strict_types=1);
require __DIR__ . '/../src/donnees.php';

$texte = trim((string) ($_GET['q'] ?? ''));
$resultats = $texte !== '' ? recherche($texte) : [];
$premier = $resultats[0] ?? null;
$suggestions = q('SELECT i.id, i.titre, i.visuel, a.nom auteur, (SELECT COUNT(*) FROM usages u WHERE u.image_id = i.id) usages
                  FROM images i JOIN auteurs a ON a.id = i.auteur_id ORDER BY usages DESC LIMIT 4');

page_debut($texte !== '' ? 'Recherche : ' . $texte : 'Rechercher une image', 'recherche');

/** Carte de résultat compacte. */
function carte_resultat(array $r, string $styleLi = ''): string
{
    return '<li' . ($styleLi ? ' style="' . e($styleLi) . '"' : '') . '><a class="card result" href="image.php?id=' . (int) $r['id'] . '">'
        . '<span class="ph ' . e($r['visuel']) . '" style="width: 96px; height: 64px; flex: none; border-radius: 10px;"></span>'
        . '<span style="flex: 1 1 auto; min-width: 0;"><span class="small strong" style="display: block;">' . e($r['titre']) . '</span>'
        . '<span class="xs faint">' . e($r['auteur']) . '</span></span>'
        . '<span class="mono strong num" style="white-space: nowrap;">' . nb((int) $r['usages']) . ' <span class="xs faint">usages</span></span>'
        . '</a></li>';
}
?>
<div class="wrap page" style="gap: 40px;">
  <form role="search" method="get" action="recherche.php" class="card" style="padding: 14px; display: flex; flex-wrap: wrap; align-items: center; gap: 12px;">
    <label for="q" class="sr-only">Titre, lieu ou auteur</label>
    <input id="q" name="q" class="input" type="search" value="<?= e($texte) ?>" placeholder="Titre, lieu ou auteur (ex. calanque, Lyon, Clara Dubois)" style="flex: 1 1 320px; min-width: 0;">
    <button class="btn" type="submit"><?= icone('recherche') ?> Rechercher</button>
    <p class="xs faint" style="flex: 1 1 100%;">La recherche à partir d'un fichier ou de l'adresse d'une image arrivera avec le moteur de comparaison visuelle.</p>
  </form>

  <?php if ($premier):
      $im = image((int) $premier['id']);
      $usages = usages_image((int) $premier['id']);
      $parType = usages_par_type((int) $premier['id']);
      $pays = array_keys(usages_par_pays('2000-01', (int) $premier['id']));
      $paysTexte = $pays ? implode(', ', array_map('pays_nom', array_slice($pays, 0, 3))) . (count($pays) > 3 ? ' et ' . (count($pays) - 3) . ' autres' : '') : '—';
  ?>
  <section class="stack-v" style="gap: 24px;">
    <div class="stack-v" style="gap: 14px;">
      <span class="status" style="align-self: flex-start;"><span class="ic-ok"><?= icone('ok', 15) ?></span>Correspondance trouvée</span>
      <h1 class="disp t-1">Cette image appartient à <?= e($im['auteur']) ?></h1>
    </div>
    <div class="row" style="gap: 32px; align-items: flex-start;">
      <figure class="stack-v" style="flex: 1 1 520px; gap: 10px;">
        <a href="image.php?id=<?= (int) $im['id'] ?>" class="ph <?= e($im['visuel']) ?>" style="display: block; aspect-ratio: 3 / 2; max-width: 100%;" aria-label="<?= e($im['titre']) ?>"></a>
        <figcaption class="small faint">Photo d'exemple.</figcaption>
      </figure>
      <article class="card stack-v" style="flex: 1 1 400px; padding: 28px; gap: 20px;">
        <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
          <span class="avatar" style="width: 56px; height: 56px; font-size: 18px;" aria-hidden="true"><?= e(initiales($im['auteur'])) ?></span>
          <div class="stack-v" style="gap: 2px;">
            <a href="explorer.php?auteur=<?= (int) $im['auteur_id'] ?>" class="disp t-3" style="color: var(--fg); text-decoration: none;"><?= e($im['auteur']) ?></a>
            <span class="small muted"><?= e($im['metier']) ?> · <?= e($im['ville']) ?></span>
          </div>
          <?php if ($im['verifie']): ?><span class="status" style="margin-left: auto;"><span class="ic-ok"><?= icone('verifie', 15) ?></span>Auteur vérifié</span><?php endif; ?>
        </div>
        <hr class="divider">
        <div class="stack-v" style="gap: 4px;">
          <p class="eyebrow">Œuvre</p>
          <p class="t-4 strong"><?= e($im['titre']) ?></p>
        </div>
        <dl class="kv">
          <dt>Licence</dt><dd><?= e($im['licence']) ?></dd>
          <dt>Créée le</dt><dd class="num"><?= date_fr($im['cree_le']) ?></dd>
          <dt>Usages connus</dt><dd class="num"><?= nb(count($usages)) ?></dd>
          <dt>Pays</dt><dd><?= e($paysTexte) ?></dd>
          <dt>Dernier usage</dt><dd class="num"><?= $usages ? date_fr($usages[0]['vu_le']) : '—' ?></dd>
        </dl>
        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
          <a class="btn" href="image.php?id=<?= (int) $im['id'] ?>">Voir la fiche de l'image</a>
          <a class="btn btn-ghost" href="explorer.php?auteur=<?= (int) $im['auteur_id'] ?>"><?= icone('reseau') ?> Voir son réseau</a>
        </div>
      </article>
    </div>
  </section>

  <section class="row" style="gap: 32px;">
    <div class="card card-pad stack-v" style="flex: 1 1 520px; gap: 18px;">
      <div class="row" style="justify-content: space-between; align-items: baseline; gap: 8px;">
        <h2 class="disp t-3">Usages connus de cette image</h2>
        <span class="small faint num"><?= nb(count($usages)) ?> usages</span>
      </div>
      <ul class="bar-list">
        <?php $max = max(1, max($parType)); foreach ($parType as $type => $n): ?><?= barre(RB_TYPES[$type]['label'], $n, $max, RB_TYPES[$type]['c']) ?><?php endforeach; ?>
      </ul>
      <a href="image.php?id=<?= (int) $im['id'] ?>" class="small">Voir le détail et la frise de diffusion</a>
    </div>
    <div class="stack-v" style="flex: 1 1 380px; gap: 16px;">
      <h2 class="disp t-3"><?= count($resultats) > 1 ? 'Autres résultats' : 'Images les plus reprises' ?></h2>
      <ul class="stack-v" style="gap: 12px;">
        <?php foreach (count($resultats) > 1 ? array_slice($resultats, 1, 4) : array_filter($suggestions, fn ($s) => $s['id'] !== $premier['id']) as $r): ?><?= carte_resultat($r) ?><?php endforeach; ?>
      </ul>
    </div>
  </section>

  <?php else: ?>
  <section class="stack-v" style="gap: 20px;">
    <?php if ($texte !== ''): ?>
      <h1 class="disp t-2">Aucune image ne correspond à « <?= e($texte) ?> »</h1>
      <p class="muted">Essayez un titre, un lieu ou le nom d'un auteur.</p>
    <?php else: ?>
      <h1 class="disp t-1">Rechercher une image</h1>
      <p class="muted">Retrouvez une image, son auteur et tous ses usages connus.</p>
    <?php endif; ?>
    <h2 class="disp t-3" style="margin-top: 12px;">Les images les plus reprises</h2>
    <ul class="row" style="gap: 12px;">
      <?php foreach ($suggestions as $r): ?><?= carte_resultat($r, 'flex: 1 1 380px; min-width: 0;') ?><?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</div>
<?php page_fin();
