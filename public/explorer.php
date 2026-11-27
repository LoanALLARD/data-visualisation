<?php
declare(strict_types=1);
require __DIR__ . '/../src/donnees.php';

$reseau = reseau();
page_debut('Explorer le réseau', 'explorer', 'Le réseau des auteurs, de leurs images et des sites qui les reprennent.');
?>
<div class="wrap wrap-large page" style="gap: 20px; padding-top: 28px; padding-bottom: 48px;">
  <header class="row" style="justify-content: space-between; align-items: flex-end; gap: 16px;">
    <div class="stack-v" style="gap: 6px;">
      <h1 class="disp t-2">Explorer le réseau</h1>
      <p class="muted num"><?= count($reseau['auteurs']) ?> auteurs, <?= count($reseau['images']) ?> images et <?= count($reseau['sites']) ?> sites qui les reprennent · données d'exemple</p>
    </div>
    <div>
      <label for="trouver" class="sr-only">Trouver un auteur ou une image</label>
      <input id="trouver" class="input" type="search" placeholder="Trouver un auteur ou une image" style="width: 320px; max-width: 100%;">
    </div>
  </header>

  <div class="legend" role="group" aria-label="Types de site affichés">
    <?php foreach (RB_TYPES as $cle => $t): ?>
      <button type="button" class="chip" aria-pressed="true" data-filtre-type="<?= $cle ?>"><span class="dot bg-<?= $t['c'] ?>"></span><?= e($t['label']) ?></button>
    <?php endforeach; ?>
  </div>

  <div class="row" style="align-items: flex-start;">
    <figure class="card ambient" style="flex: 3 1 640px; padding: 12px; overflow: hidden;">
      <div class="viz-scroll">
        <div class="reseau" data-reseau data-explorer data-src="donnees-reseau" data-largeur="1000" data-hauteur="700" data-selection="1" style="min-width: 640px;"></div>
      </div>
      <figcaption class="xs faint legend" style="padding: 8px 6px 2px;">
        <span class="tag xs"><span class="dot bg-acc" style="width: 12px; height: 12px;"></span>Auteur</span>
        <span class="tag xs"><span class="dot" style="background: var(--fg-2);"></span>Image</span>
        <span class="tag xs"><span class="dot bg-c2" style="width: 7px; height: 7px;"></span>Site, coloré par type</span>
        <span>Taille d'un point : nombre d'usages. Cliquez sur un auteur pour le sélectionner, sur une image pour ouvrir sa fiche.</span>
      </figcaption>
    </figure>

    <aside class="stack-v" style="flex: 1 1 300px; gap: 16px;">
      <section class="card card-pad card-accent stack-v" style="gap: 14px;" id="panneau-auteur" aria-live="polite">
        <p class="eyebrow">Auteur sélectionné</p>
        <div style="display: flex; align-items: center; gap: 12px;">
          <span class="avatar" aria-hidden="true" data-champ="initiales"></span>
          <div>
            <h2 class="t-4 strong" data-champ="nom"></h2>
            <p class="xs muted" data-champ="meta"></p>
          </div>
        </div>
        <dl style="margin: 0; display: flex; gap: 24px;">
          <div><dt class="xs faint">Images</dt><dd style="margin: 0;" class="strong num" data-champ="images"></dd></div>
          <div><dt class="xs faint">Usages</dt><dd style="margin: 0;" class="strong num" data-champ="usages"></dd></div>
          <div><dt class="xs faint">Sites</dt><dd style="margin: 0;" class="strong num" data-champ="sites"></dd></div>
        </dl>
        <div class="stack-v" style="gap: 6px;">
          <p class="xs faint">Usages par type de site</p>
          <div class="stack" role="img" data-champ="pile"></div>
          <div class="xs muted" style="display: flex; flex-wrap: wrap; gap: 2px 12px;" data-champ="detail"></div>
        </div>
        <a class="btn btn-sm" href="#" data-champ="lien" style="align-self: flex-start; white-space: normal; text-align: left;">Voir son image la plus reprise</a>
      </section>
      <section class="card card-pad" id="panneau-vide" hidden>
        <p class="small muted">Cliquez sur un auteur dans le réseau pour voir ses chiffres.</p>
      </section>

      <section class="card card-pad stack-v" style="gap: 4px;">
        <h2 class="t-4 strong" style="margin-bottom: 4px;">Afficher</h2>
        <label class="check-row"><input type="checkbox" data-voir="a" checked> Auteurs</label>
        <label class="check-row"><input type="checkbox" data-voir="i" checked> Images</label>
        <label class="check-row"><input type="checkbox" data-voir="s" checked> Sites</label>
        <label class="check-row"><input type="checkbox" data-voir="noms" checked> Noms des auteurs</label>
      </section>

      <section class="card card-pad stack-v" style="gap: 10px;">
        <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 8px;">
          <label class="t-4 strong" for="periode">Période</label>
          <span class="xs muted" id="periode-valeur" aria-live="polite"></span>
        </div>
        <input type="range" id="periode" min="0" max="0" value="0">
        <div class="xs faint" style="display: flex; justify-content: space-between;"><span id="periode-debut"></span><span>aujourd'hui</span></div>
      </section>
    </aside>
  </div>
</div>
<?= json_script('donnees-reseau', $reseau) ?>
<?php page_fin(['reseau.js']);
