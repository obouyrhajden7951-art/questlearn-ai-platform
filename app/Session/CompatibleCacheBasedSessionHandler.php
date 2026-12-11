<?php

namespace App\Session;

use App\Session\Concerns\CreatesSessionId;
use Illuminate\Session\CacheBasedSessionHandler;

/**
 * CacheBasedSessionHandler + create_sid() (PHP 8.6/9.0, Laravel 12).
 * Couvre les drivers cache, redis, memcached, apc et dynamodb.
 *
 * @see \App\Session\Concerns\CreatesSessionId
 */
class CompatibleCacheBasedSessionHandler extends CacheBasedSessionHandler
{
    use CreatesSessionId;
}
