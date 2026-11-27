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
    <figure class="card ambient" style="flex: 3 1 540px; padding: 12px; overflow: hidden;">
      <div class="reseau" data-reseau data-explorer data-src="donnees-reseau" data-largeur="1000" data-hauteur="700" data-selection="a1"></div>
      <figcaption class="xs faint legend" style="padding: 8px 6px 2px;">
        <span class="tag xs"><span class="dot bg-acc" style="width: 12px; height: 12px;"></span>Auteur</span>
        <span class="tag xs"><span class="dot" style="background: var(--fg-2);"></span>Image</span>
        <span class="tag xs"><span class="dot bg-c2" style="width: 7px; height: 7px;"></span>Site, coloré par type</span>
        <span>Taille d'un point : nombre d'usages. Molette pour zoomer, glisser le fond pour se déplacer. Clic sur un point : son détail et ses liens. Maj + survol : aperçu de ses liens.</span>
      </figcaption>
    </figure>

    <aside class="stack-v explorer-aside" style="flex: 1 1 300px; gap: 16px;">
      <section class="card card-pad card-accent panneau" id="panneau-detail" aria-live="polite"></section>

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
