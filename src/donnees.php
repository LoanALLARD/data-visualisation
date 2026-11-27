<?php
// RobinIA : requêtes de données utilisées par les pages.

declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

/** Liste des N derniers mois (AAAA-MM), le plus ancien en premier. */
function derniers_mois(int $n): array
{
    $mois = [];
    $d = new DateTimeImmutable(substr(RB_AUJOURDHUI, 0, 7) . '-01');
    for ($i = $n - 1; $i >= 0; $i--) {
        $mois[] = $d->modify("-$i month")->format('Y-m');
    }
    return $mois;
}

/** Chiffres clés de la plateforme, sur une période (premier mois inclus). */
function kpis(string $depuis): array
{
    $u = q('SELECT COUNT(*) n, COUNT(DISTINCT u.site_id) sites, COUNT(DISTINCT u.image_id) images_reprises, COUNT(DISTINCT s.pays) pays
            FROM usages u JOIN sites s ON s.id = u.site_id WHERE u.vu_le >= ?', [$depuis . '-01'])[0];
    $images = (int) q('SELECT COUNT(*) n FROM images')[0]['n'];
    $auteurs = (int) q('SELECT COUNT(*) n FROM auteurs')[0]['n'];
    return [
        'usages' => (int) $u['n'],
        'images' => $images,
        'images_reprises_pct' => $images ? round($u['images_reprises'] / $images * 100) : 0,
        'auteurs' => $auteurs,
        'sites' => (int) $u['sites'],
        'pays' => (int) $u['pays'],
    ];
}

/** Usages par type de site, triés du plus grand au plus petit. */
function usages_par_type(?int $imageId = null): array
{
    $sql = 'SELECT s.type, COUNT(*) n FROM usages u JOIN sites s ON s.id = u.site_id'
        . ($imageId ? ' WHERE u.image_id = ?' : '') . ' GROUP BY s.type';
    $par = array_fill_keys(array_keys(RB_TYPES), 0);
    foreach (q($sql, $imageId ? [$imageId] : []) as $r) {
        $par[$r['type']] = (int) $r['n'];
    }
    return $par;
}

/** Usages par mois et par type : [{mois, presse, reseaux, ...}] */
function usages_par_mois(array $mois): array
{
    $vide = array_fill_keys(array_keys(RB_TYPES), 0);
    $lignes = [];
    foreach ($mois as $m) {
        $lignes[$m] = ['mois' => $m] + $vide;
    }
    $rows = q('SELECT substr(u.vu_le, 1, 7) m, s.type, COUNT(*) n FROM usages u JOIN sites s ON s.id = u.site_id
               WHERE u.vu_le >= ? GROUP BY m, s.type', [$mois[0] . '-01']);
    foreach ($rows as $r) {
        if (isset($lignes[$r['m']])) {
            $lignes[$r['m']][$r['type']] = (int) $r['n'];
        }
    }
    return array_values($lignes);
}

/** Usages par pays du site : [code => n], triés. */
function usages_par_pays(string $depuis = '2000-01', ?int $imageId = null): array
{
    $sql = 'SELECT s.pays, COUNT(*) n FROM usages u JOIN sites s ON s.id = u.site_id WHERE u.vu_le >= ?'
        . ($imageId ? ' AND u.image_id = ?' : '') . ' GROUP BY s.pays ORDER BY n DESC, s.pays';
    $par = [];
    foreach (q($sql, $imageId ? [$depuis . '-01', $imageId] : [$depuis . '-01']) as $r) {
        $par[$r['pays']] = (int) $r['n'];
    }
    return $par;
}

/** Auteurs les plus repris. */
function top_auteurs(string $depuis, int $n = 6): array
{
    return q('SELECT a.id, a.nom, COUNT(*) n FROM usages u JOIN images i ON i.id = u.image_id JOIN auteurs a ON a.id = i.auteur_id
              WHERE u.vu_le >= ? GROUP BY a.id ORDER BY n DESC LIMIT ' . $n, [$depuis . '-01']);
}

/** Délai entre la création de l'image et chaque reprise, par tranche. */
function delais_reprise(string $depuis): array
{
    $tranches = [['< 1 sem.', 7], ['1-4 sem.', 30], ['1-3 mois', 91], ['3-6 mois', 182], ['6-12 mois', 365], ['> 1 an', PHP_INT_MAX]];
    $out = array_map(fn ($t) => ['label' => $t[0], 'n' => 0], $tranches);
    $rows = q('SELECT CAST(julianday(u.vu_le) - julianday(i.cree_le) AS INTEGER) j FROM usages u JOIN images i ON i.id = u.image_id WHERE u.vu_le >= ?', [$depuis . '-01']);
    foreach ($rows as $r) {
        foreach ($tranches as $k => $t) {
            if ((int) $r['j'] < $t[1]) {
                $out[$k]['n']++;
                break;
            }
        }
    }
    return $out;
}

/** Données du réseau auteurs → images → sites. */
function reseau(?array $auteurIds = null): array
{
    $filtre = $auteurIds ? ' WHERE i.auteur_id IN (' . implode(',', array_map('intval', $auteurIds)) . ')' : '';
    $auteurs = q('SELECT a.id, a.nom, a.metier, a.ville FROM auteurs a'
        . ($auteurIds ? ' WHERE a.id IN (' . implode(',', array_map('intval', $auteurIds)) . ')' : '') . ' ORDER BY a.id');
    $images = q('SELECT i.id, i.auteur_id, i.titre, i.visuel FROM images i' . $filtre . ' ORDER BY i.id');
    $liens = q('SELECT u.image_id i, u.site_id s, u.vu_le d FROM usages u JOIN images i ON i.id = u.image_id' . $filtre);
    $siteIds = array_unique(array_column($liens, 's'));
    $sites = $siteIds ? q('SELECT id, nom, type, pays FROM sites WHERE id IN (' . implode(',', $siteIds) . ') ORDER BY id') : [];
    return [
        'auteurs' => $auteurs,
        'images' => $images,
        'sites' => $sites,
        'liens' => array_map(fn ($l) => ['i' => (int) $l['i'], 's' => (int) $l['s'], 'm' => substr($l['d'], 0, 7)], $liens),
        'types' => RB_TYPES,
    ];
}

/** Statistiques d'un auteur (pour le panneau de l'explorateur). */
function stats_auteurs(): array
{
    $out = [];
    $rows = q('SELECT i.auteur_id a, s.type, COUNT(*) n, COUNT(DISTINCT u.site_id) sites FROM usages u
               JOIN images i ON i.id = u.image_id JOIN sites s ON s.id = u.site_id GROUP BY i.auteur_id, s.type');
    foreach ($rows as $r) {
        $out[$r['a']]['types'][$r['type']] = (int) $r['n'];
    }
    foreach (q('SELECT i.auteur_id a, COUNT(*) n, COUNT(DISTINCT u.site_id) sites FROM usages u JOIN images i ON i.id = u.image_id GROUP BY i.auteur_id') as $r) {
        $out[$r['a']]['usages'] = (int) $r['n'];
        $out[$r['a']]['sites'] = (int) $r['sites'];
    }
    foreach (q('SELECT auteur_id a, COUNT(*) n FROM images GROUP BY auteur_id') as $r) {
        $out[$r['a']]['images'] = (int) $r['n'];
    }
    return $out;
}

function image(int $id): ?array
{
    $r = q('SELECT i.*, a.nom auteur, a.metier, a.ville, a.verifie FROM images i JOIN auteurs a ON a.id = i.auteur_id WHERE i.id = ?', [$id]);
    return $r[0] ?? null;
}

function usages_image(int $id): array
{
    return q('SELECT u.vu_le, u.statut, u.commercial, s.nom site, s.type, s.pays FROM usages u JOIN sites s ON s.id = u.site_id
              WHERE u.image_id = ? ORDER BY u.vu_le DESC', [$id]);
}

/** Recherche par titre, lieu ou auteur. Les titres qui commencent par le mot cherché passent en premier. */
function recherche(string $texte): array
{
    $t = '%' . $texte . '%';
    return q('SELECT i.id, i.titre, i.visuel, i.cree_le, a.nom auteur, a.verifie,
                (SELECT COUNT(*) FROM usages u WHERE u.image_id = i.id) usages
              FROM images i JOIN auteurs a ON a.id = i.auteur_id
              WHERE i.titre LIKE :t OR i.lieu LIKE :t OR a.nom LIKE :t
              ORDER BY (i.titre LIKE :debut) DESC, usages DESC LIMIT 12', ['t' => $t, 'debut' => $texte . '%']);
}
