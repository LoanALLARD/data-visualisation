<?php
require __DIR__ . '/../src/donnees.php';
$reseau = reseau();
?><!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>RobinIA · Réseau des images</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main>
    <header>
      <h1>RobinIA</h1>
      <p>Réseau des images</p>
      <p class="discret"><?= count($reseau['auteurs']) ?> auteurs · <?= count($reseau['images']) ?> images · <?= count($reseau['sites']) ?> sites · données d'exemple</p>
    </header>
    <div id="reseau">
      <div class="commandes">
        <div class="filtres" role="group" aria-label="Types de site affichés">
          <?php foreach (RB_TYPES as $type => $nom): ?>
            <button class="<?= $type ?>" data-type="<?= $type ?>" aria-pressed="true"><i></i><?= $nom ?></button>
          <?php endforeach ?>
        </div>
        <input id="recherche" type="search" placeholder="Rechercher un auteur, une image…" aria-label="Rechercher un auteur, une image ou un site">
      </div>
      <div class="zoom">
        <button data-zoom="1.5" aria-label="Zoomer">+</button>
        <button data-zoom="0.67" aria-label="Dézoomer">−</button>
        <button data-zoom="0" aria-label="Voir tout le réseau">⤢</button>
      </div>
    </div>
  </main>

  <aside>
    <section id="fiche" aria-live="polite"></section>
    <section>
      <h2>Afficher</h2>
      <label><input type="checkbox" data-voir="auteur" checked> Auteurs</label>
      <label><input type="checkbox" data-voir="image" checked> Images</label>
      <label><input type="checkbox" data-voir="site" checked> Sites</label>
      <label><input type="checkbox" data-voir="noms" checked> Noms des auteurs</label>
      <label><input type="checkbox" id="taille-liens" checked> Taille selon le nombre de liens</label>
    </section>
    <section>
      <h2>Période</h2>
      <div class="periode">
        <input id="depuis" type="range" min="0" value="0" aria-label="Afficher les usages à partir de">
        <input id="jusqua" type="range" min="0" aria-label="Afficher les usages jusqu'à">
      </div>
      <p class="discret">Du <span id="debut"></span> à <span id="fin">aujourd’hui</span></p>
    </section>
    <section>
      <h2>Lire le réseau</h2>
      <ul class="symboles">
        <li><i class="auteur"></i>Auteur</li>
        <li><i class="image"></i>Image</li>
        <li><i class="presse"></i><i class="reseaux"></i><i class="blogs"></i><i class="ecommerce"></i><i class="ia"></i>Site, selon son type</li>
      </ul>
      <p class="discret">Plus un point a de liens, plus il est gros (case décochée : selon les usages).</p>
      <p class="discret">Molette : zoomer. Glisser : se déplacer. Clic : la fiche. Maj + survol : les liens.</p>
    </section>
  </aside>

  <div id="bulle" hidden></div>
  <script id="donnees" type="application/json"><?= json_encode($reseau, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  <script src="https://cdn.jsdelivr.net/npm/d3@7.9.0/dist/d3.min.js"></script>
  <script src="reseau.js"></script>
</body>
</html>
