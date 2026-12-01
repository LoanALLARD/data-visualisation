<?php
// RobinIA : connexion à la base et référentiels.

const RB_DB = __DIR__ . '/../data/robinia.sqlite';
const RB_AUJOURDHUI = '2026-11-27'; // date de référence des données d'exemple

// Types de site, dans l'ordre d'affichage (couleurs dans public/style.css)
const RB_TYPES = [
    'presse' => 'Presse',
    'reseaux' => 'Réseaux sociaux',
    'blogs' => 'Blogs et sites',
    'ecommerce' => 'E-commerce',
    'ia' => 'Datasets IA',
];

// Pays des sites (les datasets IA n'en ont pas : code INT)
const RB_PAYS = [
    'FR' => 'France', 'BE' => 'Belgique', 'CH' => 'Suisse', 'CA' => 'Canada', 'DE' => 'Allemagne',
    'ES' => 'Espagne', 'IT' => 'Italie', 'GB' => 'Royaume-Uni', 'NL' => 'Pays-Bas', 'US' => 'États-Unis',
    'JP' => 'Japon', 'INT' => 'sans pays (dataset)',
];

/** Exécute une requête et renvoie toutes les lignes. */
function q(string $sql): array
{
    static $pdo = null;
    if (!is_file(RB_DB)) {
        exit('La base de données est absente. Lancez d\'abord : php data/seed.php');
    }
    $pdo ??= new PDO('sqlite:' . RB_DB, options: [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    return $pdo->query($sql)->fetchAll();
}
