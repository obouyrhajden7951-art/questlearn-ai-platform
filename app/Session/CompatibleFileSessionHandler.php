<?php

namespace App\Session;

use App\Session\Concerns\CreatesSessionId;
use Illuminate\Session\FileSessionHandler;

/**
 * FileSessionHandler + create_sid() (compatibilité PHP 8.6/9.0, Laravel 12).
 *
 * @see \App\Session\Concerns\CreatesSessionId
 */
class CompatibleFileSessionHandler extends FileSessionHandler
{
    use CreatesSessionId;

    /**
     * Équivalent à FileSessionHandler::validateId() de Laravel 13.
     */
    public function validateId($id): bool
    {
        return $this->files->isFile($this->path.'/'.$id);
    }
}
