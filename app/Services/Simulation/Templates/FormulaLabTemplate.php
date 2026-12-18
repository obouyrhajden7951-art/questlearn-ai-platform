<?php

namespace App\Services\Simulation\Templates;

use App\Services\Simulation\SafeFormula;

/**
 * Simulation générique pour les cours quantitatifs (maths, physique, finance...) :
 * l'IA choisit les variables et la formule du cours, le moteur calcule et vérifie tout.
 */
class FormulaLabTemplate implements GameTemplate
{
    public function id(): string { return 'formula_lab'; }

    public function label(): string { return 'Simulation (maths, physique)'; }

    public function manual(): bool { return false; }

    public function description(): string { return 'L’étudiant règle un paramètre et observe le résultat d’une formule du cours.'; }

    public function promptSpec(): string
    {
        return 'Simulation « laboratoire de formule » pour un cours scientifique. Choisis UNE formule présente dans le cours. Ajoute : '
            . '"variables" (1 à 4 objets {"name":"V","label":"Tension","unit":"V","min":0,"max":24,"step":1,"default":12}), '
            . '"output" ({"label":"Courant","unit":"A","formula":"V / R"}) et "challenges" (3 à 6 objets '
            . '{"prompt":"Règle V pour obtenir 2 A","adjust":"V","fixed":{"R":6},"target":2}). '
            . 'La formule utilise uniquement les noms des variables, des nombres, + - * / ^, des parenthèses et les fonctions sqrt abs sin cos tan ln exp ; '
            . 'écris toujours * pour multiplier. "fixed" donne une valeur à chaque variable autre que "adjust".';
    }

    public function validatePlan(array $plan, string $source): array
    {
        $errors = [];
        $variables = [];
        foreach (array_slice((array) ($plan['variables'] ?? []), 0, 4) as $v) {
            $name = (string) ($v['name'] ?? '');
            $min = $v['min'] ?? null;
            $max = $v['max'] ?? null;
            $step = $v['step'] ?? null;
            if (! preg_match('/^[A-Za-z][A-Za-z0-9_]{0,9}$/', $name) || isset(SafeFormula::FUNCTIONS[$name]) || isset(SafeFormula::CONSTANTS[$name])
                || isset($variables[$name]) || ! is_numeric($min) || ! is_numeric($max) || ! is_numeric($step)
                || $min >= $max || $step <= 0 || ($max - $min) / $step > 2000) {
                $errors[] = "Variable invalide : {$name}.";
                continue;
            }
            $default = is_numeric($v['default'] ?? null) ? min(max((float) $v['default'], (float) $min), (float) $max) : (float) $min;
            $variables[$name] = [
                'name' => $name, 'label' => mb_substr(trim(strip_tags((string) ($v['label'] ?? $name))), 0, 60),
                'unit' => mb_substr(trim(strip_tags((string) ($v['unit'] ?? ''))), 0, 12),
                'min' => (float) $min, 'max' => (float) $max, 'step' => (float) $step, 'default' => $default,
            ];
        }
        if (! $variables) {
            return [[], array_merge($errors, ['Aucune variable valide.']), []];
        }

        $out = (array) ($plan['output'] ?? []);
        $formulaText = trim((string) ($out['formula'] ?? ''));
        try {
            $formula = new SafeFormula($formulaText);
            if ($formula->variables() === [] || array_diff($formula->variables(), array_keys($variables))) {
                throw new \InvalidArgumentException('La formule doit utiliser uniquement les variables déclarées.');
            }
        } catch (\InvalidArgumentException $e) {
            return [[], array_merge($errors, ['Formule refusée : ' . $e->getMessage()]), []];
        }

        $challenges = [];
        foreach (array_slice((array) ($plan['challenges'] ?? []), 0, 6) as $i => $c) {
            $n = $i + 1;
            $adjust = (string) ($c['adjust'] ?? '');
            $target = $c['target'] ?? null;
            if (! isset($variables[$adjust]) || ! is_numeric($target)) {
                $errors[] = "Défi {$n} invalide.";
                continue;
            }
            $fixed = [];
            foreach ($variables as $name => $var) {
                if ($name !== $adjust) {
                    $given = $c['fixed'][$name] ?? $var['default'];
                    $fixed[$name] = min(max(is_numeric($given) ? (float) $given : $var['default'], $var['min']), $var['max']);
                }
            }
            // Le moteur parcourt le curseur : la cible doit être atteignable, et il en déduit la solution.
            $a = $variables[$adjust];
            $outputs = [];
            for ($k = 0, $steps = (int) round(($a['max'] - $a['min']) / $a['step']); $k <= $steps; $k++) {
                $x = round($a['min'] + $k * $a['step'], 6);
                if (($y = $formula->evaluate($fixed + [$adjust => $x])) !== null) {
                    $outputs[(string) $x] = $y;
                }
            }
            if (! $outputs) {
                $errors[] = "Défi {$n} : la formule ne donne aucun résultat.";
                continue;
            }
            $tolerance = max(abs((float) $target) * 0.03, (max($outputs) - min($outputs)) * 0.01);
            $diffs = array_map(fn ($y) => abs($y - (float) $target), $outputs);
            asort($diffs);
            $solution = array_key_first($diffs);
            if (reset($diffs) > $tolerance) {
                $errors[] = "Défi {$n} : la cible {$target} n’est pas atteignable avec cette formule.";
                continue;
            }
            $challenges[] = [
                'prompt' => mb_substr(trim(strip_tags((string) ($c['prompt'] ?? "Défi {$n}"))), 0, 200),
                'adjust' => $adjust, 'fixed' => $fixed, 'target' => (float) $target,
                'tolerance' => round($tolerance, 6), 'solution' => (float) $solution,
            ];
        }
        if (count($challenges) < 3) {
            $errors[] = 'Il faut au moins 3 défis valides.';
        }

        return [
            [
                'variables' => array_values($variables),
                'output' => [
                    'label' => mb_substr(trim(strip_tags((string) ($out['label'] ?? 'Résultat'))), 0, 60),
                    'unit' => mb_substr(trim(strip_tags((string) ($out['unit'] ?? ''))), 0, 12),
                    'formula' => $formulaText,
                ],
                'challenges' => $challenges,
            ],
            $errors,
            ["Formule générée par l’IA, à comparer avec le cours : {$formulaText}"],
        ];
    }

    public function studentView(array $config): array
    {
        return [
            'variables' => $config['variables'],
            'output' => $config['output'],
            'challenges' => array_map(fn ($c) => array_diff_key($c, ['solution' => 1, 'tolerance' => 1]), $config['challenges']),
        ];
    }

    public function answerRules(array $config): array
    {
        return ['answers' => 'required|array|size:' . count($config['challenges']), 'answers.*' => 'required|numeric'];
    }

    public function grade(array $config, array $answers): array
    {
        $formula = new SafeFormula($config['output']['formula']);
        $vars = array_column($config['variables'], null, 'name');
        $flags = [];
        foreach ($config['challenges'] as $i => $c) {
            $x = isset($answers[$i]) && is_numeric($answers[$i]) ? (float) $answers[$i] : null;
            $range = $vars[$c['adjust']];
            $y = ($x === null || $x < $range['min'] || $x > $range['max']) ? null : $formula->evaluate($c['fixed'] + [$c['adjust'] => $x]);
            $flags[] = $y !== null && abs($y - $c['target']) <= $c['tolerance'];
        }

        return [count(array_filter($flags)), count($flags), $flags];
    }
}
