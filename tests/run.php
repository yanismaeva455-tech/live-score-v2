<?php
// Tests unitaires sans outil externe : php tests/run.php
// Code de sortie 0 = tout est vert, 1 = au moins un test echoue (c'est ce que lit la CI).
require_once __DIR__ . '/../src/Classement.php';
require_once __DIR__ . '/../src/Stockage.php';

$echecs = 0;
$total = 0;
function verifier(string $nom, bool $condition, string $detail = ''): void
{
    global $echecs, $total;
    $total++;
    if ($condition) {
        echo "[ OK ] $nom\n";
    } else {
        $echecs++;
        echo "[ECHEC] $nom" . ($detail !== '' ? " : $detail" : '') . "\n";
    }
}

$matchs = json_decode(file_get_contents(__DIR__ . '/../data/matchs.json'), true);
$c = Classement::calculer($matchs);
verifier('le classement contient 4 equipes', count($c) === 4, 'obtenu ' . count($c));
verifier('le leader est Compilateurs', $c[0]['nom'] === 'Compilateurs', 'obtenu ' . $c[0]['nom']);
verifier('Compilateurs : 9 points, difference +5', $c[0]['pts'] === 9 && $c[0]['diff'] === 5);
verifier('Debuggers : 4 points, difference 0', $c[1]['nom'] === 'Debuggers' && $c[1]['pts'] === 4 && $c[1]['diff'] === 0);
verifier('le dernier est Routeurs avec 1 point', $c[3]['nom'] === 'Routeurs' && $c[3]['pts'] === 1);

$nul = Classement::calculer([['dom' => 'A', 'ext' => 'B', 'sd' => 1, 'se' => 1]]);
verifier('un match nul donne 1 point a chacun', $nul[0]['pts'] === 1 && $nul[1]['pts'] === 1);

$egalite = Classement::calculer([
    ['dom' => 'B', 'ext' => 'C', 'sd' => 1, 'se' => 1],
]);
verifier('a egalite parfaite, ordre alphabetique', $egalite[0]['nom'] === 'B');

verifier('un match correct est accepte', Classement::erreurs_match(['dom' => 'A', 'ext' => 'B', 'sd' => '2', 'se' => '1']) === []);
verifier('une equipe contre elle-meme est refusee', count(Classement::erreurs_match(['dom' => 'A', 'ext' => 'A', 'sd' => 1, 'se' => 0])) === 1);
verifier('un score negatif est refuse', Classement::erreurs_match(['dom' => 'A', 'ext' => 'B', 'sd' => -1, 'se' => 0]) !== []);
verifier('un score non numerique est refuse', Classement::erreurs_match(['dom' => 'A', 'ext' => 'B', 'sd' => 'x', 'se' => 0]) !== []);

// Stockage : on travaille dans un dossier temporaire pour ne pas toucher aux vraies donnees.
$tmp = sys_get_temp_dir() . '/livescore_' . bin2hex(random_bytes(4));
mkdir($tmp);
putenv("DATA_DIR=$tmp");
verifier('stockage vide : liste vide', Stockage::lire() === []);
Stockage::ajouter(['dom' => 'A', 'ext' => 'B', 'sd' => '3', 'se' => '2']);
$lu = Stockage::lire();
verifier('un match ajoute est relu', count($lu) === 1 && $lu[0]['sd'] === 3);
unlink($tmp . '/matchs.json');
rmdir($tmp);

echo "----\n";
echo $total - $echecs . "/$total tests reussis\n";
exit($echecs > 0 ? 1 : 0);
