<?php

namespace App\Services\Simulation\Templates;

/**
 * CyberTyping Hero : l'étudiant tape les mots du cours pour détruire des ennemis qui descendent.
 * Les listes de mots (courts, moyens, longs) sont saisies par l'admin ; le moteur du jeu est le même pour tous les cours.
 */
class CyberTypingTemplate implements GameTemplate
{
    public const DEFAULT_WORDS = [
        'short' => ['int', 'for', 'auto', 'char', 'bool', 'void', 'node', 'byte', 'ping', 'port'],
        'medium' => ['class', 'float', 'while', 'return', 'string', 'vector', 'cipher', 'kernel', 'packet', 'daemon'],
        'long' => ['template', 'namespace', 'nullptr', 'virtual', 'iostream', 'unique_ptr', 'encryption', 'firewall', 'protocol'],
    ];

    public function id(): string { return 'cyber_typing'; }

    public function label(): string { return 'CyberTyping Hero'; }

    public function manual(): bool { return true; }

    public function description(): string { return 'Jeu de frappe : taper les mots du cours pour détruire les ennemis avant qu’ils touchent le bas.'; }

    public function promptSpec(): string
    {
        return 'Jeu de frappe : ajoute "words" avec trois listes "short" (mots de 3 à 5 lettres), "medium" (6 à 8 lettres) et "long" (9 lettres ou plus), '
            . 'de 8 à 12 mots chacune, tirés du vocabulaire du cours : un seul mot par entrée, sans espace, en minuscules, sans accent.';
    }

    /** Nombre total d'ennemis pour un nombre de vagues (5 + 2n par vague, comme dans le jeu d'origine). */
    public static function totalEnemies(int $waves): int
    {
        return array_sum(array_map(fn ($n) => 5 + 2 * $n, range(1, $waves)));
    }

    public function validatePlan(array $plan, string $source): array
    {
        $errors = [];
        $words = [];
        foreach (['short' => 'courts', 'medium' => 'moyens', 'long' => 'longs'] as $tier => $label) {
            $list = [];
            foreach (array_slice((array) ($plan['words'][$tier] ?? []), 0, 20) as $w) {
                $w = mb_strtolower(trim(strip_tags((string) $w)));
                if (preg_match('/^[\p{L}0-9_-]{2,16}$/u', $w) && ! in_array($w, $list, true)) {
                    $list[] = $w;
                }
            }
            if (count($list) < 5) {
                $errors[] = "Il faut au moins 5 mots {$label} (lettres, chiffres, _ ou -, sans espace).";
            }
            $words[$tier] = $list;
        }
        $waves = (int) ($plan['waves'] ?? 3);
        if ($waves < 2 || $waves > 6) {
            $errors[] = 'Le nombre de vagues doit être entre 2 et 6.';
        }

        return [['words' => $words, 'waves' => $waves], $errors, []];
    }

    public function studentView(array $config): array
    {
        return ['words' => $config['words'], 'waves' => $config['waves']];
    }

    /** answers[i] = mot tapé pour détruire le i-ème ennemi (vide s'il n'a pas été détruit). */
    public function answerRules(array $config): array
    {
        return ['answers' => 'required|array|size:' . self::totalEnemies($config['waves']), 'answers.*' => 'nullable|string|max:16'];
    }

    /**
     * Le serveur ne peut pas rejouer une partie : il vérifie que chaque mot déclaré fait partie de la liste du jeu.
     * Un étudiant qui contourne l'interface peut donc tricher ; à réserver aux jeux d'entraînement.
     */
    public function grade(array $config, array $answers): array
    {
        $allowed = array_flip(array_merge(...array_values($config['words'])));
        $flags = [];
        for ($i = 0, $n = self::totalEnemies($config['waves']); $i < $n; $i++) {
            $word = isset($answers[$i]) && is_string($answers[$i]) ? mb_strtolower(trim($answers[$i])) : '';
            $flags[] = $word !== '' && isset($allowed[$word]);
        }

        return [count(array_filter($flags)), count($flags), $flags];
    }
}
