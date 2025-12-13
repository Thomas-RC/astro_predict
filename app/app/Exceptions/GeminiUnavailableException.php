<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;

/**
 * Wyjątek rzucany gdy serwis Gemini jest niedostępny.
 * Ten wyjątek NIE przerywa procesu - używany jest fallback.
 */
class GeminiUnavailableException extends Exception
{
    public function __construct(string $message = 'Serwis interpretacji snów tymczasowo niedostępny.')
    {
        parent::__construct($message);
    }
}
