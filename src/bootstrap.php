<?php
// RobinIA : connexion à la base, référentiels et petites fonctions partagées.

declare(strict_types=1);

const RB_DB = __DIR__ . '/../data/robinia.sqlite';
const RB_AUJOURDHUI = '2026-11-27';   // date de référence des données d'exemple

// Types de site : ordre fixe, une couleur par type (variables CSS --c1 à --c5).
const RB_TYPES = [
    'presse'    => ['label' => 'Presse',          'c' => 'c1'],
    'reseaux'   => ['label' => 'Réseaux sociaux', 'c' => 'c2'],
    'blogs'     => ['label' => 'Blogs et sites',  'c' => 'c3'],
    'ecommerce' => ['label' => 'E-commerce',      'c' => 'c4'],
    'ia'        => ['label' => 'Datasets IA',     'c' => 'c5'],
];

// Pays des sites (les datasets IA n'en ont pas : code INT).
const RB_PAYS = [
    'FR' => 'France', 'BE' => 'Belgique', 'CH' => 'Suisse', 'CA' => 'Canada', 'DE' => 'Allemagne',
    'ES' => 'Espagne', 'IT' => 'Italie', 'GB' => 'Royaume-Uni', 'NL' => 'Pays-Bas', 'US' => 'États-Unis',
    'JP' => 'Japon', 'INT' => 'Sans pays (dataset)',
];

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

function pays_nom(string $code): string
{
    return RB_PAYS[$code] ?? $code;
}

/** Encode des données pour un <script type="application/json">. */
function json_script(string $id, mixed $data): string
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return '<script type="application/json" id="' . e($id) . '">' . $json . '</script>';
}
