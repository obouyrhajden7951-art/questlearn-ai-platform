<?php

namespace App\Session;

use App\Session\Concerns\CreatesSessionId;
use Illuminate\Session\ArraySessionHandler;

/**
 * ArraySessionHandler + create_sid() (compatibilité PHP 8.6/9.0, Laravel 12).
 * Driver utilisé notamment par PHPUnit.
 *
 * @see \App\Session\Concerns\CreatesSessionId
 */
class CompatibleArraySessionHandler extends ArraySessionHandler
{
    use CreatesSessionId;
}
