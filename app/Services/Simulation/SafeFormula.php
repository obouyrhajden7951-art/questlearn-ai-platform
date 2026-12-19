<?php

namespace App\Services\Simulation;

/**
 * Évaluateur de formules mathématiques sans eval() : nombres, variables, + - * / ^, parenthèses,
 * fonctions sqrt abs sin cos tan ln exp et constantes pi e. Toute autre syntaxe est refusée.
 */
final class SafeFormula
{
    public const FUNCTIONS = ['sqrt' => 'sqrt', 'abs' => 'abs', 'sin' => 'sin', 'cos' => 'cos', 'tan' => 'tan', 'ln' => 'log', 'exp' => 'exp'];
    public const CONSTANTS = ['pi' => M_PI, 'e' => M_E];

    private array $tokens;
    private int $pos = 0;
    private array $ast;
    /** @var string[] */
    private array $names = [];

    public function __construct(string $source)
    {
        if (mb_strlen($source) > 200) {
            throw new \InvalidArgumentException('Formule trop longue.');
        }
        $this->tokens = self::tokenize($source);
        $this->ast = $this->expression();
        if ($this->pos < count($this->tokens)) {
            throw new \InvalidArgumentException('Formule invalide.');
        }
    }

    /** Noms de variables utilisés dans la formule. @return string[] */
    public function variables(): array
    {
        return array_values(array_unique($this->names));
    }

    /** @param array<string, float|int> $vars  @return float|null null si le résultat n'est pas un nombre fini */
    public function evaluate(array $vars): ?float
    {
        $v = $this->eval($this->ast, $vars);

        return is_finite($v) ? $v : null;
    }

    private static function tokenize(string $s): array
    {
        $tokens = [];
        $len = strlen($s);
        for ($i = 0; $i < $len;) {
            if (ctype_space($s[$i])) { $i++; continue; }
            if (preg_match('/\G(\d+(?:\.\d+)?)/', $s, $m, 0, $i)) {
                $tokens[] = ['n', (float) $m[1]]; $i += strlen($m[1]);
            } elseif (preg_match('/\G([A-Za-z_][A-Za-z0-9_]*)/', $s, $m, 0, $i)) {
                $tokens[] = ['id', $m[1]]; $i += strlen($m[1]);
            } elseif (str_contains('+-*/^()', $s[$i])) {
                $tokens[] = ['op', $s[$i]]; $i++;
            } else {
                throw new \InvalidArgumentException('Caractère non autorisé dans la formule.');
            }
        }

        return $tokens;
    }

    private function peekOp(string ...$ops): ?string
    {
        $t = $this->tokens[$this->pos] ?? null;

        return ($t && $t[0] === 'op' && in_array($t[1], $ops, true)) ? $t[1] : null;
    }

    private function expression(): array
    {
        $left = $this->term();
        while ($op = $this->peekOp('+', '-')) {
            $this->pos++;
            $left = ['bin', $op, $left, $this->term()];
        }

        return $left;
    }

    private function term(): array
    {
        $left = $this->unary();
        while ($op = $this->peekOp('*', '/')) {
            $this->pos++;
            $left = ['bin', $op, $left, $this->unary()];
        }

        return $left;
    }

    private function unary(): array
    {
        if ($this->peekOp('-')) {
            $this->pos++;

            return ['neg', $this->unary()];
        }

        return $this->power();
    }

    private function power(): array
    {
        $base = $this->primary();
        if ($this->peekOp('^')) {
            $this->pos++;

            return ['bin', '^', $base, $this->unary()];
        }

        return $base;
    }

    private function primary(): array
    {
        $t = $this->tokens[$this->pos++] ?? throw new \InvalidArgumentException('Formule incomplète.');
        if ($t[0] === 'n') {
            return ['n', $t[1]];
        }
        if ($t[0] === 'op' && $t[1] === '(') {
            $inner = $this->expression();
            if (! $this->peekOp(')')) {
                throw new \InvalidArgumentException('Parenthèse manquante.');
            }
            $this->pos++;

            return $inner;
        }
        if ($t[0] === 'id') {
            $name = $t[1];
            if ($this->peekOp('(')) {
                if (! isset(self::FUNCTIONS[$name])) {
                    throw new \InvalidArgumentException("Fonction non autorisée : {$name}.");
                }
                $this->pos++;
                $arg = $this->expression();
                if (! $this->peekOp(')')) {
                    throw new \InvalidArgumentException('Parenthèse manquante.');
                }
                $this->pos++;

                return ['f', $name, $arg];
            }
            if (isset(self::CONSTANTS[$name])) {
                return ['n', self::CONSTANTS[$name]];
            }
            $this->names[] = $name;

            return ['v', $name];
        }
        throw new \InvalidArgumentException('Formule invalide.');
    }

    private function eval(array $n, array $vars): float
    {
        return match ($n[0]) {
            'n' => $n[1],
            'v' => (float) ($vars[$n[1]] ?? NAN),
            'neg' => -$this->eval($n[1], $vars),
            'f' => (float) (self::FUNCTIONS[$n[1]])($this->eval($n[2], $vars)),
            'bin' => $this->binary($n[1], $this->eval($n[2], $vars), $this->eval($n[3], $vars)),
        };
    }

    private function binary(string $op, float $a, float $b): float
    {
        return match ($op) {
            '+' => $a + $b,
            '-' => $a - $b,
            '*' => $a * $b,
            '/' => $b == 0.0 ? NAN : $a / $b,
            '^' => (float) pow($a, $b),
        };
    }
}
