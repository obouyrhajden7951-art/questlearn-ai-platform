<?php

namespace App\Services\Simulation\Templates;

/**
 * Jeu d'association (tri de cartes) : 2 à 4 boîtes = les concepts ; des cartes = les mots-clés.
 * L'étudiant glisse chaque carte dans la boîte du concept auquel elle se rapporte.
 * Même interface pour tous les cours : seul le contenu saisi par l'admin change.
 */
class MatchConceptsTemplate implements GameTemplate
{
    public function id(): string { return 'match_concepts'; }

    public function label(): string { return 'Jeu d’association'; }

    public function manual(): bool { return true; }

    public function description(): string { return 'L’étudiant glisse chaque mot-clé dans la boîte du concept auquel il se rapporte.'; }

    public function promptSpec(): string
    {
        return 'Jeu d’association : ajoute "categories" (2 concepts importants du cours, noms courts) et "cards" '
            . '(8 à 12 objets {"text":"mot-clé","category":0}) où "category" est l’indice (0 ou 1...) du concept auquel le mot-clé se rapporte ; '
            . 'répartis les mots-clés de façon équilibrée entre les concepts.';
    }

    public function validatePlan(array $plan, string $source): array
    {
        $errors = $warnings = [];
        $names = [];
        foreach (array_slice((array) ($plan['categories'] ?? []), 0, 4) as $c) {
            $name = mb_substr(trim(strip_tags((string) (is_array($c) ? ($c['name'] ?? '') : $c))), 0, 60);
            if ($name !== '' && ! in_array(mb_strtolower($name), array_map('mb_strtolower', $names), true)) {
                $names[] = $name;
            }
        }
        if (count($names) < 2) {
            $errors[] = 'Il faut au moins 2 concepts (boîtes) différents.';
        }

        $cards = [];
        foreach (array_slice((array) ($plan['cards'] ?? []), 0, 16) as $card) {
            $text = mb_substr(trim(strip_tags((string) ($card['text'] ?? ''))), 0, 80);
            $cat = $card['category'] ?? null;
            if (is_string($cat) && ! is_numeric($cat)) {
                $found = array_search(mb_strtolower(trim($cat)), array_map('mb_strtolower', $names), true);
                $cat = $found === false ? null : $found;
            }
            if ($text === '' || ! is_numeric($cat) || (int) $cat < 0 || (int) $cat >= count($names)
                || in_array(mb_strtolower($text), array_map(fn ($c) => mb_strtolower($c['text']), $cards), true)) {
                continue;
            }
            $cards[] = ['text' => $text, 'category' => (int) $cat];
        }
        if (count($cards) < 4) {
            $errors[] = 'Il faut au moins 4 mots-clés valides et différents.';
        }
        foreach ($names as $i => $name) {
            if (count(array_filter($cards, fn ($c) => $c['category'] === $i)) < 2) {
                $errors[] = "Le concept « {$name} » doit avoir au moins 2 mots-clés.";
            }
        }
        if ($source !== '') {
            foreach ($cards as $c) {
                if (mb_stripos($source, $c['text']) === false) {
                    $warnings[] = "Le mot-clé « {$c['text']} » n’apparaît pas dans le cours : à vérifier.";
                }
            }
        }

        return [['categories' => $names, 'cards' => $cards], $errors, $warnings];
    }

    /** Cartes mélangées ; chaque carte garde son identifiant (sa position dans la configuration) sans révéler sa boîte. */
    public function studentView(array $config): array
    {
        $cards = [];
        foreach ($config['cards'] as $id => $card) {
            $cards[] = ['id' => $id, 'text' => $card['text']];
        }
        shuffle($cards);

        return ['categories' => $config['categories'], 'cards' => $cards];
    }

    /** answers[i] = indice de la boîte choisie pour la carte d'identifiant i. */
    public function answerRules(array $config): array
    {
        return [
            'answers' => 'required|array|size:' . count($config['cards']),
            'answers.*' => 'required|integer|min:0|max:' . (count($config['categories']) - 1),
        ];
    }

    public function grade(array $config, array $answers): array
    {
        $flags = [];
        foreach ($config['cards'] as $i => $card) {
            $flags[] = isset($answers[$i]) && (int) $answers[$i] === $card['category'];
        }

        return [count(array_filter($flags)), count($flags), $flags];
    }
}
