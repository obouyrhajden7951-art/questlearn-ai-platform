<?php

namespace App\Support;

use Illuminate\Database\ConfigurationUrlParser;
use RuntimeException;

/** Fail-closed checks for processes explicitly running in E2E mode. */
final class E2EDatabaseGuard
{
    public const DATABASE = 'questlearn_ai_test';

    /** @param array<string, mixed> $config @param array<string, mixed> $environment */
    public static function assertSafeConfiguration(array $config, array $environment): void
    {
        if (($environment['APP_ENV'] ?? null) !== 'e2e'
            || ! self::isEnabled($environment['QUESTLEARN_E2E'] ?? null)
            || ($config['app']['env'] ?? null) !== 'e2e') {
            throw new RuntimeException('E2E database access is not explicitly enabled or the effective app environment is inconsistent.');
        }

        $databaseConfig = $config['database'] ?? [];
        $mysqlConfig = $databaseConfig['connections']['mysql'] ?? [];
        if (($environment['DB_CONNECTION'] ?? null) !== 'mysql'
            || ($databaseConfig['default'] ?? null) !== 'mysql'
            || ($mysqlConfig['driver'] ?? null) !== 'mysql') {
            throw new RuntimeException('E2E requires a consistent MySQL connection configuration.');
        }

        if (($environment['DB_DATABASE'] ?? null) !== self::DATABASE
            || ($mysqlConfig['database'] ?? null) !== self::DATABASE) {
            throw new RuntimeException('E2E database target must be exactly questlearn_ai_test.');
        }

        $environmentUrl = $environment['DB_URL'] ?? null;
        $effectiveUrl = $mysqlConfig['url'] ?? null;
        if ($environmentUrl !== $effectiveUrl) {
            throw new RuntimeException('E2E DB_URL differs from the effective Laravel configuration.');
        }

        if ($environmentUrl !== null && $environmentUrl !== '') {
            try {
                $parsed = (new ConfigurationUrlParser)->parseConfiguration([
                    'url' => $environmentUrl,
                    'driver' => 'mysql',
                    'database' => self::DATABASE,
                ]);
            } catch (\Throwable) {
                throw new RuntimeException('E2E DB_URL is malformed or cannot be validated safely.');
            }

            if (($parsed['driver'] ?? null) !== 'mysql' || ($parsed['database'] ?? null) !== self::DATABASE) {
                throw new RuntimeException('E2E DB_URL must target exactly questlearn_ai_test using MySQL.');
            }
        }
    }

    public static function assertActualDatabaseName(mixed $databaseName): void
    {
        if ($databaseName !== self::DATABASE) {
            throw new RuntimeException('The connected MySQL server did not select the required E2E database.');
        }
    }

    public static function isE2EActivationAttempted(array $environment): bool
    {
        return ($environment['APP_ENV'] ?? null) === 'e2e'
            || self::isEnabled($environment['QUESTLEARN_E2E'] ?? null);
    }

    private static function isEnabled(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true'], true);
    }
}
