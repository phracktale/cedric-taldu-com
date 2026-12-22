<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * PHPStan ne lit que src/ : une classe déplacée dans le cœur laissait un script
 * de bin/ importer un nom disparu, sans que rien ne le signale.
 */
#[CoversNothing]
final class ScriptsTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function scripts(): iterable
    {
        foreach (glob(dirname(__DIR__, 2) . '/bin/*.php') ?: [] as $script) {
            yield basename($script) => [$script];
        }
    }

    #[DataProvider('scripts')]
    public function test_un_script_n_importe_que_des_classes_qui_existent(string $script): void
    {
        preg_match_all('/^use ([\w\\\\]+)(?: as \w+)?;$/m', (string) file_get_contents($script), $imports);

        $absentes = array_filter(
            $imports[1],
            static fn (string $c): bool => !class_exists($c) && !interface_exists($c) && !enum_exists($c),
        );

        $this->assertSame([], array_values($absentes));
    }
}
