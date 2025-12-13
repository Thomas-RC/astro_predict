<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Wyjątek rzucany gdy serwis ML (Rust) jest niedostępny.
 */
class MLServiceUnavailableException extends Exception
{
    public function __construct(string $message = 'Serwis ML tymczasowo niedostępny.')
    {
        parent::__construct($message);
    }

    /**
     * Renderuje wyjątek jako odpowiedź HTTP.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Serwis tymczasowo niedostępny. Spróbuj ponownie później.',
            'code' => 'ML_SERVICE_DOWN',
        ], 503);
    }
}
