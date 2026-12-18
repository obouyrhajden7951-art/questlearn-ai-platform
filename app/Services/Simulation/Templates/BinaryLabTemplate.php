<?php

namespace App\Services\Simulation\Templates;

class BinaryLabTemplate implements GameTemplate
{
    public function id(): string { return 'binary_lab'; }

    public function label(): string { return 'Laboratoire binaire'; }

    public function manual(): bool { return false; }

    public function description(): string { return 'L’étudiant active des bits pour atteindre un nombre décimal.'; }

    public function promptSpec(): string
    {
        return 'Jeu « laboratoire binaire » : ajoute les clés "bits" (entier de 4 à 16) et "targets" '
            . '(4 à 8 nombres entiers différents, de préférence cités dans le cours).';
    }

    public function validatePlan(array $plan, string $source): array
    {
        $errors = $warnings = [];
        $bits = (int) ($plan['bits'] ?? 0);
        if ($bits < 4 || $bits > 16) {
            $errors[] = 'Le nombre de bits doit être entre 4 et 16.';
        }
        $targets = collect($plan['targets'] ?? [])->filter(fn ($t) => is_int($t))->unique()->values();
        if ($targets->count() < 3 || $targets->count() > 8 || $targets->contains(fn ($t) => $t < 0 || $t >= 2 ** max($bits, 1))) {
            $errors[] = 'Il faut de 3 à 8 cibles entières entre 0 et 2^bits - 1.';
        }
        foreach ($targets as $t) {
            if (! preg_match('/(?<!\d)' . $t . '(?!\d)/', $source)) {
                $warnings[] = "La cible {$t} n’apparaît pas dans le cours : à vérifier.";
            }
        }

        return [['bits' => $bits, 'targets' => $targets->all()], $errors, $warnings];
    }

    public function studentView(array $config): array
    {
        return ['bits' => $config['bits'], 'targets' => $config['targets']];
    }

    public function answerRules(array $config): array
    {
        return ['answers' => 'required|array|size:' . count($config['targets']), 'answers.*' => 'required|string|regex:/^[01]{1,16}$/'];
    }

    public function grade(array $config, array $answers): array
    {
        $flags = [];
        foreach ($config['targets'] as $i => $target) {
            $flags[] = isset($answers[$i]) && bindec($answers[$i]) === $target;
        }

        return [count(array_filter($flags)), count($flags), $flags];
    }
}
