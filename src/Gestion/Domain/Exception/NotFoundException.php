<?php

namespace App\Gestion\Domain\Exception;

final class NotFoundException extends DomainException
{
    public static function of(string $what, int|string $id): self
    {
        return new self(sprintf('%s introuvable (%s).', $what, $id), 'not_found');
    }
}
