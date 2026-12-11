<?php

namespace App\Support;

use RuntimeException;

final class ResourceStorageDisk
{
    public static function select(mixed $appEnvironment, mixed $e2eEnabled, string $normalDisk = 'local'): string
    {
        $enabled = in_array($e2eEnabled, [true, 1, '1', 'true'], true);

        if ($appEnvironment === 'e2e' && $enabled) {
            return 'e2e';
        }

        return $normalDisk === 'e2e' ? 'local' : $normalDisk;
    }

    public static function assertEffectiveSelection(
        mixed $effectiveDisk,
        mixed $appEnvironment,
        mixed $e2eEnabled,
        string $normalDisk = 'local',
    ): void {
        if ($effectiveDisk !== self::select($appEnvironment, $e2eEnabled, $normalDisk)) {
            throw new RuntimeException('The effective resource storage disk is inconsistent with the process environment.');
        }
    }
}
