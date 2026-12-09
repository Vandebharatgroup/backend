<?php

namespace App\Support;

use Exception;

// Carries an HTTP status alongside the message, so the error middleware can
// return the right code instead of always defaulting to 400/500.
class ApiException extends Exception
{
    public int $status;

    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}
