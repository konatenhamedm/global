<?php

namespace App\Gestion\Domain\Exception;

/** Violation d'une règle métier (traduite en HTTP 422 par la couche UI). */
class DomainException extends \DomainException
{
    public function __construct(string $message, private readonly string $errorCode = 'domain_error')
    {
        parent::__construct($message);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}
