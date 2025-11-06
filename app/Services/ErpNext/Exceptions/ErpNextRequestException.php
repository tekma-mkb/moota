<?php

namespace App\Services\ErpNext\Exceptions;

use Illuminate\Http\Client\RequestException;

class ErpNextRequestException extends ErpNextException
{
    /**
     * Create the exception from an HTTP client exception.
     */
    public static function fromRequestException(RequestException $exception): self
    {
        return new self($exception->getMessage(), (int) $exception->getCode(), $exception);
    }
}

