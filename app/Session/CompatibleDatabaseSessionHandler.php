<?php

namespace App\Session;

use App\Session\Concerns\CreatesSessionId;
use Illuminate\Session\DatabaseSessionHandler;

/**
 * DatabaseSessionHandler + create_sid() (compatibilité PHP 8.6/9.0, Laravel 12).
 *
 * @see \App\Session\Concerns\CreatesSessionId
 */
class CompatibleDatabaseSessionHandler extends DatabaseSessionHandler
{
    use CreatesSessionId;
}
