<?php
// RobinIA : crée data/robinia.sqlite et le remplit avec des données d'exemple.
// Usage : php data/seed.php
//
// Les données sont fictives mais suivent des règles simples, décrites dans docs/06-donnees.md :
//  - chaque auteur a un profil (le type de site qui reprend surtout ses images) ;
//  - chaque auteur est repris par un petit groupe de sites habituels, ce qui fait apparaître
//    des communautés dans le réseau ;
//  - une reprise sur deux environ arrive peu après la publication, avec un délai qui dépend du type
//    de site (la presse reprend vite, les datasets IA tard) ; les autres s’étalent jusqu’à aujourd’hui ;
//  - le statut d'un usage dépend de son ancienneté et de son caractère commercial.
// La graine est fixe : on obtient toujours la même base.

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
/** Tire une clé selon des poids : choix(['a' => 3, 'b' => 1]). */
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

$TYPES = array_keys(RB_TYPES); // presse, reseaux, blogs, ecommerce, ia

$pdo->beginTransaction();

// ---------------------------------------------------------------------------
// Auteurs et leur profil
// profil : part attendue de chaque type de site parmi les reprises
//          [presse, reseaux, blogs, ecommerce, ia]
// notoriete : multiplie le nombre moyen de reprises par image
// ---------------------------------------------------------------------------
$auteurs = [
    1  => ['Camille Roussel', 'Photographe', 'Marseille', [30, 35, 15, 12, 8], 1.0],   // presse régionale et réseaux
    2  => ['Léo Marchetti', 'Photographe', 'Nice', [60, 15, 10, 10, 5], 1.3],          // photographe de presse
    3  => ['Inès Belkacem', 'Illustratrice', 'Lyon', [5, 70, 10, 10, 5], 1.5],         // très partagée sur les réseaux
    4  => ['Hugo Lefèvre', 'Photographe', 'Lille', [12, 13, 60, 10, 5], 0.8],          // blogs et sites de tourisme
    5  => ['Maëlle Tran', 'Illustratrice', 'Nantes', [5, 20, 10, 5, 60], 1.0],         // style aspiré par les datasets IA
    6  => ['Samuel Okafor', 'Photographe', 'Paris', [10, 15, 10, 60, 5], 1.0],         // revendu en affiches et objets
    7  => ['Clara Dubois', 'Artiste peintre', 'Bordeaux', [10, 30, 5, 50, 5], 0.9],    // tirages vendus en ligne
    8  => ['Yanis Moreau', 'Photographe', 'Toulouse', [45, 10, 35, 5, 5], 0.9],        // presse et blogs
    9  => ['Zoé Lambert', 'Illustratrice', 'Strasbourg', [5, 45, 5, 5, 40], 1.0],      // réseaux et datasets IA
    10 => ['Paul Nguyen', 'Photographe', 'Rennes', [30, 15, 45, 5, 5], 0.6],           // blogs et presse régionale
];
$st = $pdo->prepare('INSERT INTO auteurs (id, nom, metier, ville) VALUES (?, ?, ?, ?)');
foreach ($auteurs as $id => $a) {
    $st->execute([$id, $a[0], $a[1], $a[2]]);
}

// ---------------------------------------------------------------------------
// Images : [auteur, titre, lieu, licence, créée le, visuel]
// ---------------------------------------------------------------------------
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

// ---------------------------------------------------------------------------
// Sites : des noms qui disent ce qu'ils sont, et un pays cohérent.
// Les datasets IA n'ont pas de pays (code INT).
// ---------------------------------------------------------------------------
$sites = [
    'presse' => [
        ['Quotidien régional', 'FR'], ['Hebdo régional', 'FR'], ['Magazine voyage', 'FR'], ['Revue nature', 'CH'],
        ['Magazine en ligne', 'FR'], ['Quotidien national', 'FR'], ['Mensuel photo', 'FR'], ['Agence photo européenne', 'BE'],
        ['Hebdo culturel', 'BE'], ['Gazette des Alpes', 'CH'], ['Kunstblatt Online', 'DE'], ['Diario Viajes', 'ES'],
        ['Rivista Luce', 'IT'], ['Travel Notes Magazine', 'US'],
    ],
    'reseaux' => [
        ['@calanques_lover', 'FR'], ['@balades.marseille', 'FR'], ['@soleil.sud', 'BE'], ['@mer.et.lumiere', 'BE'],
        ['@voyages.provence', 'CH'], ['@photo.nord', 'CA'], ['@lyon.street', 'FR'], ['@dessins.du.jour', 'FR'],
        ['@paris.toits', 'FR'], ['@bordeaux.vibes', 'FR'], ['@strasbourg.noel', 'FR'], ['@bretagne.paysages', 'FR'],
        ['@nantes.creative', 'FR'], ['@illus.daily', 'US'], ['@art.inspiration', 'US'], ['@travel.inspo', 'GB'],
        ['@wanderlust.eu', 'DE'], ['@japan.loves.france', 'JP'],
    ],
    'blogs' => [
        ['Forum photo', 'FR'], ['Blog de randonnée', 'FR'], ['Blog de voyage', 'FR'], ['Carnet de route', 'BE'],
        ['Site d’office de tourisme', 'FR'], ['Wiki des paysages', 'FR'], ['Blog déco', 'FR'], ['Site d’une association', 'FR'],
        ['Blog architecture', 'FR'], ['Forum montagne', 'CH'], ['Wanderblog', 'DE'], ['Viajeros', 'ES'],
        ['Hiking notes', 'US'], ['Blog photo québécois', 'CA'],
    ],
    'ecommerce' => [
        ['Boutique de décoration en ligne', 'BE'], ['Affiches et posters', 'CA'], ['Agence de voyages', 'CH'], ['Imprimerie en ligne', 'FR'],
        ['Toiles et cadres', 'FR'], ['Papeterie créative', 'FR'], ['Cartes postales', 'FR'], ['Coques et accessoires', 'DE'],
        ['Vêtements imprimés', 'IT'], ['Mobilier design', 'NL'], ['Puzzles et jeux', 'GB'], ['Place de marché', 'US'],
    ],
    'ia' => [
        ['LAION-5B (dataset public)', 'INT'], ['Dataset image-texte A', 'INT'], ['Dataset image-texte B', 'INT'],
        ['Corpus de légendes d’images', 'INT'], ['Banque d’images d’entraînement', 'INT'], ['Dataset d’illustrations', 'INT'],
    ],
];
$st = $pdo->prepare('INSERT INTO sites (id, nom, domaine, type, pays) VALUES (?, ?, ?, ?, ?)');
$siteId = [];      // nom => id
$parType = [];     // type => [id => pays]
$id = 0;
foreach ($sites as $type => $liste) {
    foreach ($liste as [$nom, $pays]) {
        $id++;
        $domaine = $type === 'reseaux' ? 'reseau-photo.example/' . $nom : slug($nom) . '.example';
        $st->execute([$id, $nom, $domaine, $type, $pays]);
        $siteId[$nom] = $id;
        $parType[$type][$id] = $pays;
    }
}

// ---------------------------------------------------------------------------
// Sites habituels de chaque auteur : un petit groupe par type, de taille
// proportionnelle à son profil. Les sites français (et francophones) sont préférés.
// ---------------------------------------------------------------------------
$affinitePays = fn (string $p) => match ($p) { 'FR' => 3, 'BE', 'CH', 'CA' => 2, default => 1 };
$habituels = []; // auteur => type => [ids]
foreach ($auteurs as $aid => $a) {
    foreach ($TYPES as $k => $type) {
        $taille = min(count($parType[$type]), 2 + (int) round($a[3][$k] / 10));
        $restants = $parType[$type];
        $groupe = [];
        while (count($groupe) < $taille && $restants) {
            $poids = [];
            foreach ($restants as $sid => $pays) {
                $poids[$sid] = $affinitePays($pays);
            }
            $sid = (int) choix($poids);
            $groupe[] = $sid;
            unset($restants[$sid]);
        }
        $habituels[$aid][$type] = $groupe;
    }
}

// ---------------------------------------------------------------------------
// Usages
// ---------------------------------------------------------------------------
$aujourdhui = jours(RB_AUJOURDHUI);
// Délai moyen avant une reprise, en jours, selon le type de site
$delaiMoyen = ['presse' => 12, 'reseaux' => 20, 'blogs' => 60, 'ecommerce' => 75, 'ia' => 150];
$commercial = fn (string $type) => in_array($type, ['presse', 'ecommerce'], true) ? 1 : 0;
/** Statut selon l'ancienneté et le type d'usage. */
function statut(string $type, int $jour, int $aujourdhui, int $commercial): string
{
    if ($jour > $aujourdhui - 21) {
        return $commercial || $type === 'ia' ? 'a_traiter' : 'a_verifier';
    }
    if ($type === 'ia') {
        return choix(['resolu' => 70, 'a_traiter' => 30]);
    }
    return $commercial ? choix(['resolu' => 60, 'autorise' => 40]) : choix(['autorise' => 85, 'resolu' => 15]);
}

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
    $type = array_key_first(array_filter($parType, fn ($l) => isset($l[$sid])));
    $stU->execute([1, $sid, $date, $commercial($type), $statut]);
}

foreach ($images as $i => $im) {
    $imageId = $i + 1;
    if ($imageId === 1) {
        continue;
    }
    $aid = $im[0];
    [$nom, , , $profil, $notoriete] = $auteurs[$aid];
    $cree = jours($im[4]);
    // Nombre de reprises visé : environ 9 en moyenne, multiplié par la notoriété de l'auteur
    $vise = (int) max(2, min(30, round(exp(gauss() * 0.5 + 2.2) * $notoriete)));
    $pris = [];
    for ($essai = 0; count($pris) < $vise && $essai < $vise * 4; $essai++) {
        $type = choix(array_combine($TYPES, $profil));
        // 85 % du temps : un site habituel de l'auteur ; sinon, n'importe quel site du type
        $groupe = alea() < 0.85 ? $habituels[$aid][$type] : array_keys($parType[$type]);
        $libres = array_values(array_diff($groupe, array_keys($pris)));
        if (!$libres) {
            continue;
        }
        // 60 % des reprises arrivent dans la vague qui suit la publication (délai selon le type de site),
        // 40 % s'étalent ensuite jusqu'à aujourd'hui (une image continue de circuler)
        $jour = alea() < 0.6
            ? $cree + 1 + (int) round(-log(max(alea(), 1e-9)) * $delaiMoyen[$type])
            : $cree + 1 + (int) round(alea() * ($aujourdhui - $cree - 1));
        if ($jour > $aujourdhui) {
            continue; // pas encore repris : les images récentes ont naturellement moins d'usages
        }
        $sid = $libres[mt_rand(0, count($libres) - 1)];
        $c = $commercial($type);
        $pris[$sid] = true;
        $stU->execute([$imageId, $sid, iso($jour), $c, statut($type, $jour, $aujourdhui, $c)]);
    }
}

$pdo->commit();

$c = fn (string $t) => (int) $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
printf("Base créée : %s\n%d auteurs, %d images, %d sites, %d usages\n", realpath(RB_DB), $c('auteurs'), $c('images'), $c('sites'), $c('usages'));
