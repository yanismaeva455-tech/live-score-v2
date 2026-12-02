<?php
// Calcul du classement : 3 points pour une victoire, 1 pour un nul, 0 pour une defaite.
// Tri : points, puis difference de buts, puis nom de l'equipe.
class Classement
{
    public static function calculer(array $matchs): array
    {
        $equipes = [];
        foreach ($matchs as $m) {
            foreach ([$m['dom'], $m['ext']] as $nom) {
                if (!isset($equipes[$nom])) {
                    $equipes[$nom] = ['nom' => $nom, 'j' => 0, 'pts' => 0, 'diff' => 0];
                }
            }
            $equipes[$m['dom']]['j']++;
            $equipes[$m['ext']]['j']++;
            $equipes[$m['dom']]['diff'] += $m['sd'] - $m['se'];
            $equipes[$m['ext']]['diff'] += $m['se'] - $m['sd'];
            if ($m['sd'] > $m['se']) {
                $equipes[$m['dom']]['pts'] += 3;
            } elseif ($m['sd'] < $m['se']) {
                $equipes[$m['ext']]['pts'] += 3;
            } else {
                $equipes[$m['dom']]['pts'] += 1;
                $equipes[$m['ext']]['pts'] += 1;
            }
        }
        $liste = array_values($equipes);
        usort($liste, function ($a, $b) {
            return [$b['pts'], $b['diff'], $a['nom']] <=> [$a['pts'], $a['diff'], $b['nom']];
        });
        return $liste;
    }

    // Verifie un match recu du formulaire ; retourne la liste des erreurs (vide si tout va bien).
    public static function erreurs_match(array $m): array
    {
        $erreurs = [];
        foreach (['dom', 'ext'] as $cle) {
            if (!isset($m[$cle]) || trim((string) $m[$cle]) === '') {
                $erreurs[] = "equipe '$cle' manquante";
            }
        }
        if (isset($m['dom'], $m['ext']) && trim((string) $m['dom']) === trim((string) $m['ext'])) {
            $erreurs[] = 'une equipe ne peut pas jouer contre elle-meme';
        }
        foreach (['sd', 'se'] as $cle) {
            if (!isset($m[$cle]) || !is_numeric($m[$cle]) || (int) $m[$cle] < 0 || (int) $m[$cle] != $m[$cle]) {
                $erreurs[] = "score '$cle' invalide (entier positif attendu)";
            }
        }
        return $erreurs;
    }
}
