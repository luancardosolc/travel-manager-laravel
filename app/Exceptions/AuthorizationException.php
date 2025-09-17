<?php

namespace App\Exceptions;

use Exception;

class AuthorizationException extends Exception
{
    public function __construct(string $message = 'You do not have permission to perform this action.', int $code = 403, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }

    public function render()
    {
        return response()->json([
            'success' => false,
            'message' => 'Access denied.',
            'error' => $this->getMessage(),
        ], $this->getCode());
    }
}
