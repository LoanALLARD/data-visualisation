<?php
// RobinIA : données du réseau auteurs → images → sites.

declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/**
 * Tout ce que le réseau affiche : les auteurs, leurs images, les sites qui les reprennent
 * et les liens image → site (avec le mois de la reprise, pour le filtre de période).
 */
function reseau(): array
{
    $sites = q('SELECT id, nom, type, pays FROM sites WHERE id IN (SELECT DISTINCT site_id FROM usages) ORDER BY id');
    foreach ($sites as &$s) {
        $s['pays_nom'] = pays_nom($s['pays']);
    }
    unset($s);
    return [
        'auteurs' => q('SELECT id, nom, metier, ville FROM auteurs ORDER BY id'),
        'images' => q('SELECT id, auteur_id, titre, visuel FROM images ORDER BY id'),
        'sites' => $sites,
        'liens' => array_map(
            fn ($l) => ['i' => (int) $l['image_id'], 's' => (int) $l['site_id'], 'm' => substr($l['vu_le'], 0, 7)],
            q('SELECT image_id, site_id, vu_le FROM usages')
        ),
    ];
}
