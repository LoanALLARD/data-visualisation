<?php
// RobinIA : crée data/robinia.sqlite et le remplit avec des données d'exemple.
// Usage : php data/seed.php
// Les données sont fictives et reproductibles (graine fixe).

declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';

if (is_file(RB_DB)) {
    unlink(RB_DB);
}
$pdo = new PDO('sqlite:' . RB_DB, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));

mt_srand(2026);
function alea(): float { return mt_rand() / mt_getrandmax(); }
function gauss(): float { return sqrt(-2 * log(max(alea(), 1e-9))) * cos(2 * M_PI * alea()); }
function choix(array $poids): string
{
    $u = alea() * array_sum($poids);
    foreach ($poids as $cle => $p) {
        if (($u -= $p) <= 0) {
            return (string) $cle;
        }
    }
    return (string) array_key_last($poids);
}
function slug(string $s): string
{
    $s = iconv('UTF-8', 'ASCII//TRANSLIT', $s);
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
}
function jours(string $iso): int { return intdiv(strtotime($iso . ' 12:00 UTC'), 86400); }
function iso(int $j): string { return gmdate('Y-m-d', $j * 86400); }

$pdo->beginTransaction();

// --- Auteurs
$auteurs = [
    [1, 'Camille Roussel', 'Photographe', 'Marseille'],
    [2, 'Léo Marchetti', 'Photographe', 'Nice'],
    [3, 'Inès Belkacem', 'Illustratrice', 'Lyon'],
    [4, 'Hugo Lefèvre', 'Photographe', 'Lille'],
    [5, 'Maëlle Tran', 'Illustratrice', 'Nantes'],
    [6, 'Samuel Okafor', 'Photographe', 'Paris'],
    [7, 'Clara Dubois', 'Artiste peintre', 'Bordeaux'],
    [8, 'Yanis Moreau', 'Photographe', 'Toulouse'],
    [9, 'Zoé Lambert', 'Illustratrice', 'Strasbourg'],
    [10, 'Paul Nguyen', 'Photographe', 'Rennes'],
];
$st = $pdo->prepare('INSERT INTO auteurs (id, nom, metier, ville) VALUES (?, ?, ?, ?)');
foreach ($auteurs as $a) {
    $st->execute($a);
}

// --- Images : [auteur, titre, lieu, licence, créée le, visuel]
$images = [
    [1, 'Calanque de Sormiou au lever du jour', 'Calanque de Sormiou, Marseille', 'Tous droits réservés, licence presse sur demande', '2025-03-12', 'ph-1'],
    [1, 'Sainte-Victoire en hiver', 'Montagne Sainte-Victoire', 'Tous droits réservés', '2025-01-18', 'ph-6'],
    [1, 'Lavandes près de Valensole', 'Plateau de Valensole', 'Licence presse disponible', '2025-07-02', 'ph-7'],
    [1, 'Sous-bois des Alpilles', 'Alpilles', 'Tous droits réservés', '2025-04-10', 'ph-3'],
    [1, 'Vieux-Port au crépuscule', 'Marseille', 'Tirage d’art', '2026-01-08', 'ph-4'],
    [1, 'Crique de l’Estaque', 'L’Estaque, Marseille', 'Licence presse disponible', '2026-04-21', 'ph-8'],
    [1, 'Dunes de l’Espiguette', 'Le Grau-du-Roi', 'Licence édition', '2026-02-14', 'ph-2'],
    [1, 'Portrait d’atelier', 'Marseille', 'Tous droits réservés', '2026-05-30', 'ph-5'],
    [2, 'Baie des Anges au matin', 'Nice', 'Licence presse disponible', '2024-09-14', 'ph-8'],
    [2, 'Ruelle du Vieux-Nice', 'Nice', 'Tous droits réservés', '2025-02-03', 'ph-4'],
    [2, 'Cap Ferrat', 'Saint-Jean-Cap-Ferrat', 'CC BY-NC 4.0', '2025-06-22', 'ph-1'],
    [2, 'Marché aux fleurs', 'Nice', 'Tous droits réservés', '2025-10-05', 'ph-7'],
    [2, 'Promenade des Anglais', 'Nice', 'Licence presse disponible', '2026-03-17', 'ph-8'],
    [3, 'Le renard des pentes', 'Lyon', 'Tous droits réservés', '2024-11-20', 'ph-5'],
    [3, 'Croix-Rousse en couleurs', 'Lyon', 'CC BY-NC 4.0', '2025-03-30', 'ph-7'],
    [3, 'Carnet de Fourvière', 'Lyon', 'Tous droits réservés', '2025-09-12', 'ph-6'],
    [3, 'Lumières de décembre', 'Lyon', 'Licence édition', '2025-12-08', 'ph-4'],
    [4, 'Beffroi sous la pluie', 'Lille', 'Tous droits réservés', '2024-10-02', 'ph-6'],
    [4, 'Vieux-Lille la nuit', 'Lille', 'Licence presse disponible', '2025-01-25', 'ph-4'],
    [4, 'Côte d’Opale', 'Wissant', 'Tous droits réservés', '2025-05-18', 'ph-2'],
    [4, 'Terrils au couchant', 'Loos-en-Gohelle', 'CC BY-NC 4.0', '2025-11-11', 'ph-1'],
    [4, 'Gare Saint-Sauveur', 'Lille', 'Tous droits réservés', '2026-06-06', 'ph-3'],
    [5, 'Île de Nantes', 'Nantes', 'Tous droits réservés', '2025-02-27', 'ph-8'],
    [5, 'Le grand éléphant', 'Nantes', 'Licence édition', '2025-08-09', 'ph-5'],
    [5, 'Estuaire', 'Saint-Nazaire', 'CC BY-NC 4.0', '2026-02-02', 'ph-2'],
    [6, 'Canal Saint-Martin', 'Paris', 'Licence presse disponible', '2024-12-12', 'ph-3'],
    [6, 'Métro aérien', 'Paris', 'Tous droits réservés', '2025-04-04', 'ph-4'],
    [6, 'Toits de Paris', 'Paris', 'Licence presse disponible', '2025-09-28', 'ph-6'],
    [6, 'Belleville au matin', 'Paris', 'Tous droits réservés', '2026-04-15', 'ph-1'],
    [7, 'Vignes en automne', 'Saint-Émilion', 'Tous droits réservés', '2024-10-21', 'ph-7'],
    [7, 'Miroir d’eau', 'Bordeaux', 'Tirage d’art', '2025-03-08', 'ph-8'],
    [7, 'Bassin à flot', 'Bordeaux', 'CC BY-NC 4.0', '2025-07-30', 'ph-4'],
    [7, 'Dune du Pilat', 'La Teste-de-Buch', 'Licence presse disponible', '2025-12-19', 'ph-2'],
    [7, 'Garonne bleue', 'Bordeaux', 'Tous droits réservés', '2026-05-05', 'ph-8'],
    [8, 'Capitole au crépuscule', 'Toulouse', 'Tous droits réservés', '2025-01-09', 'ph-4'],
    [8, 'Pont-Neuf', 'Toulouse', 'Licence presse disponible', '2025-06-14', 'ph-1'],
    [8, 'Briques roses', 'Toulouse', 'CC BY-NC 4.0', '2026-01-26', 'ph-7'],
    [9, 'Petite France', 'Strasbourg', 'Tous droits réservés', '2024-12-28', 'ph-3'],
    [9, 'Cigognes d’Alsace', 'Strasbourg', 'Licence édition', '2025-05-02', 'ph-5'],
    [9, 'Cathédrale en dentelle', 'Strasbourg', 'Tous droits réservés', '2025-12-01', 'ph-6'],
    [10, 'Parlement de Bretagne', 'Rennes', 'Tous droits réservés', '2025-02-11', 'ph-6'],
    [10, 'Marché des Lices', 'Rennes', 'CC BY-NC 4.0', '2025-06-01', 'ph-7'],
    [10, 'Côte de granit rose', 'Ploumanac’h', 'Licence presse disponible', '2025-10-23', 'ph-8'],
    [10, 'Forêt de Brocéliande', 'Paimpont', 'Tous droits réservés', '2026-03-03', 'ph-3'],
];
$st = $pdo->prepare('INSERT INTO images (id, auteur_id, titre, lieu, licence, cree_le, visuel, ref) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
foreach ($images as $i => $im) {
    $id = $i + 1;
    $ref = $id === 1 ? 'RB-2025-0412-0087' : sprintf('RB-%s-%s-%04d', substr($im[4], 0, 4), substr($im[4], 5, 2) . substr($im[4], 8, 2), 100 + $id * 7);
    $st->execute([$id, ...$im, $ref]);
}

// --- Sites
$paysGeneriques = ['FR' => 36, 'DE' => 10, 'BE' => 8, 'CH' => 6, 'ES' => 6, 'IT' => 6, 'GB' => 5, 'NL' => 3, 'US' => 8, 'CA' => 5, 'PT' => 2, 'PL' => 2, 'AT' => 1, 'SE' => 1, 'JP' => 1];
$sites = [
    'presse' => [
        ['Quotidien régional', 'FR'], ['Magazine voyage', 'FR'], ['Hebdo régional', 'FR'], ['Revue nature', 'CH'],
        ['Magazine en ligne', 'FR'], ['Gazette du Nord', 'BE'], ['Mensuel photo', 'FR'], ['Gazette des Alpes', 'CH'],
        ['Courrier culture', 'FR'], ['Coastline Weekly', 'GB'], ['Kunstblatt Online', 'DE'], ['Diario Viajes', 'ES'],
        ['Rivista Luce', 'IT'], ['Travel Notes Magazine', 'US'], ['Nordlicht Magazin', 'AT'], ['Revista Sol', 'PT'],
        ['Revue des voyages', 'FR'], ['Hebdo des arts', 'BE'],
    ],
    'reseaux' => [
        ['@soleil.sud', 'BE'], ['@calanques_lover', 'FR'], ['@mer.et.lumiere', 'BE'], ['@voyages.provence', 'CH'],
        ['@photo.nord', 'CA'], ['@balades.marseille', 'FR'],
    ],
    'blogs' => [
        ['Forum photo', 'FR'], ['Blog de randonnée', 'FR'], ['Blog de voyage', 'FR'], ['Carnet de route', 'FR'],
        ['Blog cuisine du Sud', 'FR'], ['Wiki des paysages', 'INT'], ['Blog déco', 'FR'], ['Journal de bord', 'BE'],
        ['Le petit guide', 'FR'], ['Site d’une association', 'FR'], ['Forum montagne', 'CH'], ['Blog de mariage', 'FR'],
        ['Wanderblog', 'DE'], ['Viajeros', 'ES'], ['Fotoforum', 'DE'], ['Travel diary', 'GB'],
        ['Blog nature', 'BE'], ['Portfolio étudiant', 'FR'], ['Site municipal', 'FR'], ['Blog architecture', 'CH'],
        ['Hiking notes', 'US'], ['Blog photo', 'CA'],
    ],
    'ecommerce' => [
        ['Boutique de décoration en ligne', 'BE'], ['Affiches et posters', 'CA'], ['Agence de voyages', 'CH'], ['Imprimerie en ligne', 'FR'],
        ['Papeterie créative', 'FR'], ['Coques et accessoires', 'DE'], ['Toiles et cadres', 'FR'], ['Hôtel en ligne', 'ES'],
        ['Vêtements imprimés', 'IT'], ['Cartes postales', 'FR'], ['Place de marché', 'US'], ['Mobilier design', 'NL'],
        ['Location de vacances', 'PT'], ['Puzzles et jeux', 'GB'],
    ],
    'ia' => [
        ['LAION-5B (dataset public)', 'INT'], ['Dataset image-texte public A', 'INT'], ['Dataset image-texte public B', 'INT'],
        ['Corpus de légendes', 'INT'], ['Banque d’entraînement ouverte', 'INT'], ['Dataset photo libre', 'US'],
        ['Résumé AI Act, modèle A', 'INT'], ['Résumé AI Act, modèle B', 'INT'], ['Dataset multimodal', 'INT'],
    ],
];
// Comptes de réseaux sociaux supplémentaires, jusqu'à 32
$prefixes = ['regards', 'carnet', 'instants', 'horizon', 'lumiere', 'escapade', 'pixel', 'ailleurs', 'vagabond', 'cadrage', 'atelier', 'reflets', 'nuances', 'chemins', 'paysages', 'urbain'];
$suffixes = ['.photo', '_voyage', '.daily', '.fr', '_art', '.studio'];
while (count($sites['reseaux']) < 32) {
    $h = '@' . $prefixes[mt_rand(0, count($prefixes) - 1)] . $suffixes[mt_rand(0, count($suffixes) - 1)];
    if (!in_array($h, array_column($sites['reseaux'], 0), true)) {
        $sites['reseaux'][] = [$h, choix($paysGeneriques)];
    }
}
$st = $pdo->prepare('INSERT INTO sites (id, nom, domaine, type, pays) VALUES (?, ?, ?, ?, ?)');
$siteId = [];      // nom => id
$parType = [];     // type => [ids]
$id = 0;
foreach ($sites as $type => $liste) {
    foreach ($liste as [$nom, $pays]) {
        $id++;
        $domaine = $type === 'reseaux' ? 'reseau-photo.example/' . $nom : slug($nom) . '.example';
        $st->execute([$id, $nom, $domaine, $type, $pays]);
        $siteId[$nom] = $id;
        $parType[$type][] = $id;
    }
}
$typeDuSite = [];
foreach ($parType as $type => $ids) {
    foreach ($ids as $sid) {
        $typeDuSite[$sid] = $type;
    }
}

// --- Usages
$stU = $pdo->prepare('INSERT INTO usages (image_id, site_id, vu_le, commercial, statut) VALUES (?, ?, ?, ?, ?)');

// Image 1 (Calanque de Sormiou) : usages fixes, repris sur les maquettes
$calanque = [
    ['Magazine voyage', '2025-04-08', 'autorise'], ['Hebdo régional', '2025-04-20', 'autorise'],
    ['Revue nature', '2025-06-26', 'resolu'], ['Quotidien régional', '2026-02-06', 'autorise'],
    ['@soleil.sud', '2025-06-04', 'resolu'], ['@calanques_lover', '2025-06-16', 'autorise'],
    ['@mer.et.lumiere', '2025-08-19', 'resolu'], ['@voyages.provence', '2025-12-07', 'autorise'],
    ['@photo.nord', '2026-05-11', 'resolu'],
    ['Forum photo', '2026-02-01', 'autorise'], ['Blog de randonnée', '2026-07-02', 'autorise'],
    ['Affiches et posters', '2025-07-08', 'resolu'], ['Boutique de décoration en ligne', '2026-08-14', 'a_traiter'],
    ['LAION-5B (dataset public)', '2025-09-03', 'a_traiter'],
];
foreach ($calanque as [$nom, $date, $statut]) {
    $sid = $siteId[$nom];
    $stU->execute([1, $sid, $date, in_array($typeDuSite[$sid], ['presse', 'ecommerce'], true) ? 1 : 0, $statut]);
}

// Les autres images : usages tirés au hasard
$debut = jours('2024-12-01');
$fin = jours(RB_AUJOURDHUI);
$poidsTypes = ['presse' => 0.19, 'reseaux' => 0.38, 'blogs' => 0.22, 'ecommerce' => 0.15, 'ia' => 0.06];
foreach ($images as $i => $im) {
    $imageId = $i + 1;
    if ($imageId === 1) {
        continue;
    }
    $n = (int) max(2, min(40, round(exp(gauss() * 0.7 + 2.6))));
    $depart = max($debut, jours($im[4]) + 2);
    $dejaPris = [];
    for ($k = 0; $k < $n; $k++) {
        $t = alea() ** 0.85;
        $jour = (int) round($depart + $t * ($fin - $depart));
        $frac = ($jour - $debut) / ($fin - $debut);
        $poids = $poidsTypes;
        $poids['ia'] *= 0.3 + 1.7 * $frac;
        $type = choix($poids);
        $libres = array_values(array_diff($parType[$type], $dejaPris));
        if (!$libres) {
            continue;
        }
        $sid = $libres[mt_rand(0, count($libres) - 1)];
        $dejaPris[] = $sid;
        $commercial = match ($type) {
            'ecommerce' => 1,
            'presse' => alea() < 0.7 ? 1 : 0,
            'reseaux' => alea() < 0.08 ? 1 : 0,
            'blogs' => alea() < 0.15 ? 1 : 0,
            default => 0,
        };
        $recent = $jour >= $fin - 14;
        $statut = $recent
            ? choix(['a_traiter' => 55, 'a_verifier' => 20, 'autorise' => 20, 'pas_mon_image' => 5])
            : choix(['autorise' => 72, 'resolu' => 18, 'pas_mon_image' => 5, 'a_verifier' => 2, 'a_traiter' => 3]);
        $stU->execute([$imageId, $sid, iso($jour), $commercial, $statut]);
    }
}

$pdo->commit();

$c = fn (string $t) => (int) $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
printf("Base créée : %s\n%d auteurs, %d images, %d sites, %d usages\n", realpath(RB_DB), $c('auteurs'), $c('images'), $c('sites'), $c('usages'));
