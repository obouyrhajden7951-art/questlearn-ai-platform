<?php

namespace Tests\Unit;

use App\Services\Simulation\SafeFormula;
use App\Services\Simulation\Templates\FormulaLabTemplate;
use PHPUnit\Framework\TestCase;

class FormulaLabTest extends TestCase
{
    public function test_formule_priorites_et_fonctions(): void
    {
        $this->assertSame(14.0, (new SafeFormula('2 + 3 * 4'))->evaluate([]));
        $this->assertSame(-4.0, (new SafeFormula('-2^2'))->evaluate([]));
        $this->assertSame(512.0, (new SafeFormula('2^3^2'))->evaluate([]));
        $this->assertSame(2.0, (new SafeFormula('V / R'))->evaluate(['V' => 12, 'R' => 6]));
        $this->assertEqualsWithDelta(5.0, (new SafeFormula('sqrt(a^2 + b^2)'))->evaluate(['a' => 3, 'b' => 4]), 1e-9);
        $this->assertNull((new SafeFormula('1 / x'))->evaluate(['x' => 0]));
        $this->assertSame(['V', 'R'], (new SafeFormula('V / R + pi'))->variables());
    }

    /** @dataProvider formulesInterdites */
    public function test_syntaxe_dangereuse_refusee(string $formula): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SafeFormula($formula);
    }

    public static function formulesInterdites(): array
    {
        return [["system('ls')"], ['`ls`'], ['2 +'], ['(1 + 2'], ['a; b'], ['$x'], ['sqrt 4'], [str_repeat('1+', 150) . '1']];
    }

    private function ohm(array $overrides = []): array
    {
        return array_replace([
            'variables' => [
                ['name' => 'V', 'label' => 'Tension', 'unit' => 'V', 'min' => 0, 'max' => 24, 'step' => 1, 'default' => 12],
                ['name' => 'R', 'label' => 'Résistance', 'unit' => 'Ω', 'min' => 1, 'max' => 20, 'step' => 1, 'default' => 6],
            ],
            'output' => ['label' => 'Courant', 'unit' => 'A', 'formula' => 'V / R'],
            'challenges' => [
                ['prompt' => 'a', 'adjust' => 'V', 'fixed' => ['R' => 6], 'target' => 2],
                ['prompt' => 'b', 'adjust' => 'R', 'fixed' => ['V' => 12], 'target' => 3],
                ['prompt' => 'c', 'adjust' => 'V', 'fixed' => ['R' => 10], 'target' => 1.5],
            ],
        ], $overrides);
    }

    public function test_plan_valide_solution_calculee_par_le_moteur_et_correction(): void
    {
        $t = new FormulaLabTemplate();
        [$config, $errors] = $t->validatePlan($this->ohm(), '');
        $this->assertSame([], $errors);
        $this->assertSame([12.0, 4.0, 15.0], array_column($config['challenges'], 'solution'));

        $view = $t->studentView($config);
        $this->assertArrayNotHasKey('solution', $view['challenges'][0]);
        $this->assertSame([3, 3, [true, true, true]], $t->grade($config, ['12', '4', '15']));
        $this->assertSame([2, 3, [true, true, false]], $t->grade($config, ['12', '4', '99']));
        $this->assertSame([1, 3, [true, false, false]], $t->grade($config, ['12', 'abc', '-5']));
    }

    public function test_cible_inatteignable_et_variable_inconnue_refusees(): void
    {
        $t = new FormulaLabTemplate();
        $bad = $this->ohm(['challenges' => [
            ['prompt' => 'x', 'adjust' => 'V', 'fixed' => ['R' => 6], 'target' => 500],
            ['prompt' => 'y', 'adjust' => 'Z', 'target' => 1],
            ['prompt' => 'z', 'adjust' => 'V', 'fixed' => ['R' => 6], 'target' => 2],
        ]]);
        [, $errors] = $t->validatePlan($bad, '');
        $this->assertNotEmpty($errors);

        [, $errors] = $t->validatePlan($this->ohm(['output' => ['formula' => 'V / Q']]), '');
        $this->assertStringContainsString('Formule refusée', $errors[0]);
    }
}
