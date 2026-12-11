<?php

namespace App\Session\Concerns;

use RuntimeException;

/**
 * Compatibilité PHP 8.6 / PHP 9.0 pour les handlers de session Laravel 12.
 *
 * PHP 8.6 émet une dépréciation convertie en exception par Laravel lorsque
 * une classe implémentant SessionHandlerInterface ne possède pas la méthode
 * create_sid() (qui deviendra obligatoire sous PHP 9.0) :
 *
 *   Class Illuminate\Session\FileSessionHandler implementing
 *   SessionHandlerInterface is missing the create_sid() method...
 *
 * Laravel 13 corrige cela dans le framework ; en Laravel 12, ce trait ajoute
 * la même méthode aux handlers utilisés par l'application (voir
 * AppServiceProvider::boot). À retirer après migration vers Laravel 13.
 */
trait CreatesSessionId
{
    public function create_sid(): string
    {
        return session_create_id() ?: throw new RuntimeException('Unable to create a session ID.');
    }

    /**
     * PHP 9.0 exigera aussi validateId() sur SessionHandlerInterface
     * (absent de tous les handlers Laravel 12, présent dès Laravel 13).
     * Retourner true est sans effet sous PHP < 9 : read() renvoie déjà
     * une chaîne vide pour un id inconnu/expiré. CompatibleFileSessionHandler
     * surcharge cette méthode avec la vérification réelle (fichier présent).
     */
    public function validateId($id): bool
    {
        return true;
    }
}
