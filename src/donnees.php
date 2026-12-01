<?php
// RobinIA : les données du réseau auteurs → images → sites.

require_once __DIR__ . '/bootstrap.php';

function reseau(): array
{
    $sites = q('SELECT id, nom, type, pays FROM sites WHERE id IN (SELECT site_id FROM usages)');
    foreach ($sites as &$s) {
        $s['pays_nom'] = RB_PAYS[$s['pays']] ?? $s['pays'];
    }
    return [
        'auteurs' => q('SELECT id, nom, metier, ville FROM auteurs'),
        'images' => q('SELECT id, auteur_id, titre, url_image FROM images'),
        'sites' => $sites,
        // un lien = une image vue sur un site, avec le mois (pour le filtre de période)
        'liens' => q('SELECT image_id AS i, site_id AS s, substr(vu_le, 1, 7) AS m FROM usages'),
    ];
}
