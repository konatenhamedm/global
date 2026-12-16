<?php

namespace App\Gestion\Domain\Enum;

enum CanalRelance: string
{
    case TELEPHONE = 'TELEPHONE';
    case EMAIL = 'EMAIL';
    case WHATSAPP = 'WHATSAPP';
    case VISITE = 'VISITE';
}
