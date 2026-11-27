<?php
// RobinIA : connexion à la base, référentiels et petites fonctions partagées.

declare(strict_types=1);

const RB_DB = __DIR__ . '/../data/robinia.sqlite';
const RB_AUJOURDHUI = '2026-11-27';   // date de référence des données d'exemple

// Types de site : ordre fixe, une couleur par type (variables CSS --c1 à --c5).
const RB_TYPES = [
    'presse'    => ['label' => 'Presse',          'court' => 'Presse',  'c' => 'c1'],
    'reseaux'   => ['label' => 'Réseaux sociaux', 'court' => 'Réseaux', 'c' => 'c2'],
    'blogs'     => ['label' => 'Blogs et sites',  'court' => 'Blogs',   'c' => 'c3'],
    'ecommerce' => ['label' => 'E-commerce',      'court' => 'E-com.',  'c' => 'c4'],
    'ia'        => ['label' => 'Datasets IA',     'court' => 'IA',      'c' => 'c5'],
];

// Pays : nom, et position (colonne, ligne) dans la carte en tuiles de l'Europe.
const RB_PAYS = [
    'FR' => ['France', [1, 3]],      'DE' => ['Allemagne', [3, 2]],  'BE' => ['Belgique', [2, 3]],
    'ES' => ['Espagne', [1, 4]],     'IT' => ['Italie', [2, 5]],     'GB' => ['Royaume-Uni', [1, 1]],
    'CH' => ['Suisse', [2, 4]],      'NL' => ['Pays-Bas', [2, 2]],   'PT' => ['Portugal', [0, 4]],
    'PL' => ['Pologne', [4, 2]],     'AT' => ['Autriche', [3, 4]],   'SE' => ['Suède', [4, 0]],
    'IE' => ['Irlande', [0, 1]],     'DK' => ['Danemark', [3, 1]],   'NO' => ['Norvège', [3, 0]],
    'GR' => ['Grèce', [5, 6]],       'CZ' => ['Tchéquie', [3, 3]],   'FI' => ['Finlande', [5, 0]],
    'RO' => ['Roumanie', [5, 4]],    'HU' => ['Hongrie', [4, 4]],    'IS' => ['Islande', [0, 0]],
    'EE' => ['Estonie', [5, 1]],     'LV' => ['Lettonie', [5, 2]],   'LT' => ['Lituanie', [5, 3]],
    'SK' => ['Slovaquie', [4, 3]],   'SI' => ['Slovénie', [3, 5]],   'HR' => ['Croatie', [4, 5]],
    'RS' => ['Serbie', [5, 5]],      'BG' => ['Bulgarie', [6, 5]],
    'US' => ['États-Unis', null],    'CA' => ['Canada', null],       'JP' => ['Japon', null],
    'BR' => ['Brésil', null],        'AU' => ['Australie', null],    'MA' => ['Maroc', null],
    'INT' => ['International', null],
];

const RB_STATUTS = [
    'a_traiter'     => ['label' => 'À traiter',     'c' => 'warn'],
    'a_verifier'    => ['label' => 'À vérifier',    'c' => 'line'],
    'autorise'      => ['label' => 'Autorisé',      'c' => 'ok'],
    'pas_mon_image' => ['label' => 'Pas mon image', 'c' => 'line'],
    'resolu'        => ['label' => 'Résolu',        'c' => 'ok'],
];

const RB_MOIS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
const RB_MOIS_LONGS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        if (!is_file(RB_DB)) {
            http_response_code(500);
            exit('La base de données est absente. Lancez d\'abord : php data/seed.php');
        }
        $pdo = new PDO('sqlite:' . RB_DB, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}

/** Exécute une requête préparée et renvoie toutes les lignes. */
function q(string $sql, array $params = []): array
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** Échappe une valeur pour l'HTML. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Nombre au format français : 1 349 000 (espace fine insécable). */
function nb(int|float $n): string
{
    return number_format((float) $n, 0, ',', "\u{202F}");
}

/** 2026-08-14 → 14 août 2026 */
function date_fr(string $iso): string
{
    [$a, $m, $j] = array_map('intval', explode('-', $iso));
    return ($j === 1 ? '1er' : (string) $j) . ' ' . RB_MOIS_LONGS[$m - 1] . ' ' . $a;
}

/** 2026-08-14 → 14/08/2026 */
function date_courte(string $iso): string
{
    [$a, $m, $j] = explode('-', $iso);
    return "$j/$m/$a";
}

function pays_nom(string $code): string
{
    return RB_PAYS[$code][0] ?? $code;
}

function initiales(string $nom): string
{
    $mots = preg_split('/\s+/u', trim($nom));
    return mb_strtoupper(mb_substr($mots[0], 0, 1) . mb_substr(end($mots), 0, 1));
}

/** Encode des données pour un <script type="application/json">. */
function json_script(string $id, mixed $data): string
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<script type="application/json" id="' . e($id) . '">' . $json . '</script>';
}

/** Barre horizontale (liste de barres rendue côté serveur). */
function barre(string $label, int|float $valeur, int|float $max, ?string $typeCouleur = null): string
{
    $pct = $max > 0 ? round($valeur / $max * 100, 1) : 0;
    $dot = $typeCouleur ? '<span class="dot bg-' . e($typeCouleur) . '"></span>' : '';
    $fill = $typeCouleur ? 'bg-' . e($typeCouleur) : 'bg-acc';
    return '<li class="bar-row">'
        . '<span class="tag">' . $dot . e($label) . '</span>'
        . '<span class="bar-track"><span class="bar-fill ' . $fill . '" style="width:' . $pct . '%"></span></span>'
        . '<span class="num strong">' . nb($valeur) . '</span>'
        . '</li>';
}

/** Icônes en traits (24 × 24). */
function icone(string $nom, int $taille = 18): string
{
    $chemins = [
        'recherche' => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'ok'        => '<circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.5 2.5L16 9.5"/>',
        'verifie'   => '<path d="M12 2l2.4 2.1 3.2-.3.9 3.1 2.8 1.6-1.2 3 1.2 3-2.8 1.6-.9 3.1-3.2-.3L12 22l-2.4-2.1-3.2.3-.9-3.1-2.8-1.6 1.2-3-1.2-3 2.8-1.6.9-3.1 3.2.3z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'reseau'    => '<circle cx="6" cy="6" r="2.5"/><circle cx="18" cy="8" r="2.5"/><circle cx="10" cy="18" r="2.5"/><path d="M8.4 6.4l7.2 1.2M7 8.3l2.2 7.4M16.6 10.2l-4.9 6"/>',
    ];
    return '<svg viewBox="0 0 24 24" width="' . $taille . '" height="' . $taille . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($chemins[$nom] ?? '') . '</svg>';
}

/** Début de page : <head>, barre de navigation. */
function page_debut(string $titre, string $actif = '', string $description = ''): void
{
    $liens = [
        'explorer'     => ['explorer.php', 'Explorer le réseau'],
        'observatoire' => ['observatoire.php', 'Observatoire des usages'],
        'recherche'    => ['recherche.php', 'Rechercher une image'],
    ];
    ?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titre) ?> · RobinIA</title>
<?php if ($description): ?><meta name="description" content="<?= e($description) ?>"><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&family=Unbounded:wght@500;600&display=swap">
<link rel="stylesheet" href="assets/css/robinia.css">
</head>
<body>
<a class="sr-only sr-only-focusable" href="#contenu">Aller au contenu</a>
<header class="nav-bar">
  <div class="wrap nav-inner">
    <a class="logo" href="index.php" aria-label="RobinIA, accueil">
      <svg viewBox="0 0 32 32" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M8 9L20 6M8 9L13 22M20 6L25 18M13 22L25 18M8 9L25 18"/><circle cx="8" cy="9" r="3" fill="currentColor"/><circle cx="20" cy="6" r="2" fill="currentColor"/><circle cx="13" cy="22" r="4" fill="currentColor"/><circle cx="25" cy="18" r="2.5" fill="currentColor"/></svg>
      <span class="logo-word">Robin<span class="logo-ia">IA</span></span>
    </a>
    <nav aria-label="Navigation principale" class="nav-links">
      <?php foreach ($liens as $cle => [$href, $label]): ?>
        <a class="nav-link<?= $cle === $actif ? ' nav-on' : '' ?>" href="<?= $href ?>"<?= $cle === $actif ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <a class="btn btn-sm" href="index.php#auteurs">Espace auteur</a>
  </div>
</header>
<main id="contenu">
<?php
}

/** Fin de page : pied de page et scripts. */
function page_fin(array $scripts = []): void
{
    ?>
</main>
<footer class="footer">
  <div class="wrap footer-inner">
    <span class="logo-word">Robin<span class="logo-ia">IA</span></span>
    <nav aria-label="Liens de pied de page" class="nav-links">
      <a class="nav-link" href="explorer.php">Explorer le réseau</a>
      <a class="nav-link" href="observatoire.php">Observatoire</a>
      <a class="nav-link" href="recherche.php">Rechercher une image</a>
    </nav>
    <p class="xs faint">Données d'exemple · © 2026 RobinIA</p>
  </div>
</footer>
<div class="tooltip" id="tooltip" role="status" hidden></div>
<script src="https://cdn.jsdelivr.net/npm/d3@7.9.0/dist/d3.min.js"></script>
<script src="assets/js/viz.js"></script>
<?php foreach ($scripts as $s): ?><script src="assets/js/<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
