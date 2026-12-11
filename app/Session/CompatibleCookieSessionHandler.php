<?php

namespace App\Session;

use App\Session\Concerns\CreatesSessionId;
use Illuminate\Session\CookieSessionHandler;

/**
 * CookieSessionHandler + create_sid() (compatibilité PHP 8.6/9.0, Laravel 12).
 *
 * @see \App\Session\Concerns\CreatesSessionId
 */
class CompatibleCookieSessionHandler extends CookieSessionHandler
{
    use CreatesSessionId;
}
