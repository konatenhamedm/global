<?php

namespace App\Gestion\Application\Port;

final readonly class ClientInfo
{
    public function __construct(public int $id, public string $nom, public ?string $contact, public ?string $email)
    {
    }
}
