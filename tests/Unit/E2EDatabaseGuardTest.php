<?php

use App\Support\E2EDatabaseGuard;
use PHPUnit\Framework\TestCase;

final class E2EDatabaseGuardTest extends TestCase
{
    public function test_accepts_only_explicit_consistent_e2e_configuration(): void
    {
        E2EDatabaseGuard::assertSafeConfiguration($this->config(), $this->environment());
        $this->assertTrue(true);
    }

    public function test_accepts_database_url_that_resolves_to_the_test_database(): void
    {
        $url = 'mysql://user:secret@127.0.0.1/questlearn_ai_test';
        $environment = array_replace($this->environment(), ['DB_URL' => $url]);
        $config = $this->config();
        $config['database']['connections']['mysql']['url'] = $url;

        E2EDatabaseGuard::assertSafeConfiguration($config, $environment);
        $this->assertTrue(true);
    }

    public function test_rejects_disabled_or_partially_enabled_e2e_mode(): void
    {
        foreach ([
            array_replace($this->environment(), ['QUESTLEARN_E2E' => 'false']),
            array_replace($this->environment(), ['APP_ENV' => 'local']),
        ] as $environment) {
            $this->assertRejected($this->config(), $environment);
        }
    }

    public function test_rejects_wrong_database_including_the_primary_database(): void
    {
        foreach (['other_database', 'questlearn_ai'] as $database) {
            $environment = array_replace($this->environment(), ['DB_DATABASE' => $database]);
            $config = $this->config();
            $config['database']['connections']['mysql']['database'] = $database;
            $this->assertRejected($config, $environment);
        }
    }

    public function test_rejects_contradictory_database_url_without_echoing_credentials(): void
    {
        $url = 'mysql://user:secret@127.0.0.1/questlearn_ai';
        $environment = array_replace($this->environment(), ['DB_URL' => $url]);
        $config = $this->config();
        $config['database']['connections']['mysql']['url'] = $url;

        try {
            E2EDatabaseGuard::assertSafeConfiguration($config, $environment);
            $this->fail('Expected contradictory DB_URL to be rejected.');
        } catch (RuntimeException $exception) {
            $this->assertStringNotContainsString('secret', $exception->getMessage());
            $this->assertStringNotContainsString($url, $exception->getMessage());
        }
    }

    public function test_rejects_malformed_database_url_and_effective_url_mismatch(): void
    {
        foreach ([
            ['mysql://bad url', 'mysql://bad url'],
            [null, 'mysql://user@127.0.0.1/questlearn_ai_test'],
        ] as [$environmentUrl, $effectiveUrl]) {
            $environment = array_replace($this->environment(), ['DB_URL' => $environmentUrl]);
            $config = $this->config();
            $config['database']['connections']['mysql']['url'] = $effectiveUrl;
            $this->assertRejected($config, $environment);
        }
    }

    public function test_rejects_wrong_connection_and_stale_effective_configuration(): void
    {
        $variants = [];
        $config = $this->config();
        $config['database']['default'] = 'sqlite';
        $variants[] = $config;
        $config = $this->config();
        $config['database']['connections']['mysql']['driver'] = 'sqlite';
        $variants[] = $config;
        $config = $this->config();
        $config['database']['connections']['mysql']['database'] = 'questlearn_ai';
        $variants[] = $config;
        $config = $this->config();
        $config['app']['env'] = 'testing';
        $variants[] = $config;

        foreach ($variants as $variant) {
            $this->assertRejected($variant, $this->environment());
        }
        $this->assertRejected($this->config(), array_replace($this->environment(), ['DB_CONNECTION' => 'sqlite']));
    }

    public function test_actual_database_name_must_be_exact_test_database(): void
    {
        E2EDatabaseGuard::assertActualDatabaseName('questlearn_ai_test');
        $this->expectException(RuntimeException::class);
        E2EDatabaseGuard::assertActualDatabaseName('questlearn_ai');
    }

    public function test_detects_partial_e2e_activation(): void
    {
        $this->assertTrue(E2EDatabaseGuard::isE2EActivationAttempted(['APP_ENV' => 'e2e']));
        $this->assertTrue(E2EDatabaseGuard::isE2EActivationAttempted(['QUESTLEARN_E2E' => 'true']));
        $this->assertFalse(E2EDatabaseGuard::isE2EActivationAttempted(['APP_ENV' => 'local']));
    }

    private function assertRejected(array $config, array $environment): void
    {
        try {
            E2EDatabaseGuard::assertSafeConfiguration($config, $environment);
            $this->fail('Expected unsafe E2E configuration to be rejected.');
        } catch (RuntimeException) {
            $this->assertTrue(true);
        }
    }

    private function config(): array
    {
        return [
            'app' => ['env' => 'e2e'],
            'database' => [
                'default' => 'mysql',
                'connections' => ['mysql' => ['driver' => 'mysql', 'database' => 'questlearn_ai_test', 'url' => null]],
            ],
        ];
    }

    private function environment(): array
    {
        return [
            'APP_ENV' => 'e2e',
            'QUESTLEARN_E2E' => 'true',
            'DB_CONNECTION' => 'mysql',
            'DB_DATABASE' => 'questlearn_ai_test',
            'DB_URL' => null,
        ];
    }
}
