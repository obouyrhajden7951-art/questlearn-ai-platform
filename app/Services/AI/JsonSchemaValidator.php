<?php

namespace App\Services\AI;

/**
 * Validateur JSON Schema minimal (sous-ensemble suffisant pour les
 * générations structurées de l'application) :
 * type(s), required/properties (objets), items + minItems/maxItems (arrays),
 * enum, minLength/maxLength (chaînes), minimum/maximum (nombres).
 */
class JsonSchemaValidator
{
    /**
     * @return list<string> erreurs de validation (vide = valide)
     */
    public function validate(mixed $value, array $schema, string $path = '$'): array
    {
        $errors = [];

        if (isset($schema['enum']) && is_array($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            $errors[] = "{$path} : valeur hors enum autorisé.";

            return $errors;
        }

        $expectedTypes = isset($schema['type'])
            ? (array) $schema['type']
            : [];

        if ($expectedTypes !== []) {
            $matches = false;
            foreach ($expectedTypes as $type) {
                if ($this->matchesType($value, (string) $type)) {
                    $matches = true;
                    break;
                }
            }
            if (! $matches) {
                $errors[] = "{$path} : type attendu ".implode('|', $expectedTypes).", reçu ".$this->typeOf($value).".";

                return $errors;
            }
        }

        if (is_string($value)) {
            $length = mb_strlen($value);
            if (isset($schema['minLength']) && $length < (int) $schema['minLength']) {
                $errors[] = "{$path} : chaîne trop courte (min {$schema['minLength']}).";
            }
            if (isset($schema['maxLength']) && $length > (int) $schema['maxLength']) {
                $errors[] = "{$path} : chaîne trop longue (max {$schema['maxLength']}).";
            }
        }

        if (is_int($value) || is_float($value)) {
            if (isset($schema['minimum']) && $value < $schema['minimum']) {
                $errors[] = "{$path} : valeur inférieure au minimum {$schema['minimum']}.";
            }
            if (isset($schema['maximum']) && $value > $schema['maximum']) {
                $errors[] = "{$path} : valeur supérieure au maximum {$schema['maximum']}.";
            }
        }

        if (is_array($value) && array_is_list($value)) {
            if (isset($schema['minItems']) && count($value) < (int) $schema['minItems']) {
                $errors[] = "{$path} : tableau trop court (min {$schema['minItems']} éléments).";
            }
            if (isset($schema['maxItems']) && count($value) > (int) $schema['maxItems']) {
                $errors[] = "{$path} : tableau trop long (max {$schema['maxItems']} éléments).";
            }
            if (isset($schema['items']) && is_array($schema['items'])) {
                foreach ($value as $index => $item) {
                    array_push($errors, ...$this->validate($item, $schema['items'], "{$path}[{$index}]"));
                }
            }
        }

        if (is_array($value) && ! array_is_list($value)) {
            $properties = is_array($schema['properties'] ?? null) ? $schema['properties'] : [];
            $required = is_array($schema['required'] ?? null) ? $schema['required'] : [];

            foreach ($required as $key) {
                if (! array_key_exists((string) $key, $value)) {
                    $errors[] = "{$path}.{$key} : champ requis manquant.";
                }
            }

            foreach ($properties as $key => $propertySchema) {
                if (array_key_exists((string) $key, $value) && is_array($propertySchema)) {
                    array_push($errors, ...$this->validate($value[$key], $propertySchema, "{$path}.{$key}"));
                }
            }
        }

        return $errors;
    }

    private function matchesType(mixed $value, string $type): bool
    {
        return match ($type) {
            'object' => is_array($value) && ! array_is_list($value),
            'array' => is_array($value) && array_is_list($value),
            'string' => is_string($value),
            'integer' => is_int($value) || (is_float($value) && floor($value) === $value),
            'number' => is_int($value) || is_float($value),
            'boolean' => is_bool($value),
            'null' => $value === null,
            default => false,
        };
    }

    private function typeOf(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return 'boolean';
        }
        if (is_int($value) || is_float($value)) {
            return 'number';
        }
        if (is_string($value)) {
            return 'string';
        }
        if (is_array($value)) {
            return array_is_list($value) ? 'array' : 'object';
        }

        return gettype($value);
    }
}
