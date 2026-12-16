<?php

namespace App\Gestion\Application\Port;

interface ClientCatalogue
{
    public function trouver(int $clientId): ?ClientInfo;
}
