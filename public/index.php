<?php
// RobinIA : le réseau auteurs → images → sites, en plein écran, avec le détail de l'élément sélectionné.
declare(strict_types=1);
require __DIR__ . '/../src/donnees.php';

$reseau = reseau();
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>RobinIA · Réseau des images</title>
<meta name="description" content="Le réseau des auteurs, de leurs images et des sites qui les reprennent.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Unbounded:wght@500;600&display=swap">
<link rel="stylesheet" href="assets/css/robinia.css">
</head>
<body>
<div class="app">
  <main class="scene">
    <header class="barre">
      <a class="logo" href="./" aria-label="RobinIA, réseau des images">
        <svg viewBox="0 0 32 32" width="30" height="30" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 9L20 6M8 9L13 22M20 6L25 18M13 22L25 18M8 9L25 18"/><circle cx="8" cy="9" r="3" fill="currentColor"/><circle cx="20" cy="6" r="2" fill="currentColor"/><circle cx="13" cy="22" r="4" fill="currentColor"/><circle cx="25" cy="18" r="2.5" fill="currentColor"/></svg>
        <span class="logo-word">Robin<span class="logo-ia">IA</span></span>
      </a>
      <div class="barre-titre">
        <h1 class="small strong">Réseau des images</h1>
        <p class="xs faint"><?= count($reseau['auteurs']) ?> auteurs, <?= count($reseau['images']) ?> images, <?= count($reseau['sites']) ?> sites · données d'exemple</p>
      </div>
    </header>
    <div class="reseau-zone ambient">
      <div class="reseau" data-reseau data-src="donnees-reseau" data-selection="a1"></div>
      <!-- Commandes flottantes, posées sur le réseau -->
      <div class="calque-haut">
        <div class="filtres" role="group" aria-label="Types de site affichés">
          <?php foreach (RB_TYPES as $cle => $t): ?>
            <button type="button" class="chip" aria-pressed="true" data-filtre-type="<?= $cle ?>"><span class="dot bg-<?= $t['c'] ?>"></span><?= e($t['label']) ?></button>
          <?php endforeach; ?>
        </div>
        <div class="barre-recherche">
          <label for="trouver" class="sr-only">Trouver un auteur, une image ou un site</label>
          <input id="trouver" class="input" type="search" placeholder="Trouver un auteur, une image, un site" autocomplete="off">
        </div>
      </div>
    </div>
  </main>

  <aside class="cote" aria-label="Détail et options">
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

    <section class="card card-pad stack-v" style="gap: 10px;">
      <h2 class="t-4 strong">Lire le réseau</h2>
      <ul class="stack-v xs muted" style="gap: 6px;">
        <li class="tag xs"><span class="dot bg-acc" style="width: 12px; height: 12px;"></span>Auteur</li>
        <li class="tag xs"><span class="dot" style="background: var(--fg-2);"></span>Image</li>
        <li class="tag xs"><span class="dot bg-c2" style="width: 8px; height: 8px;"></span>Site, coloré par type</li>
        <li>Taille d'un point : nombre d'usages.</li>
        <li>Molette : zoomer. Glisser le fond : se déplacer.</li>
        <li>Clic sur un point : sa fiche ici. Maj + survol : ses liens.</li>
      </ul>
    </section>
  </aside>
</div>
<div class="tooltip" id="tooltip" role="status" hidden></div>
<?= json_script('donnees-reseau', $reseau) ?>
<script src="https://cdn.jsdelivr.net/npm/d3@7.9.0/dist/d3.min.js"></script>
<script src="assets/js/reseau.js"></script>
</body>
</html>
