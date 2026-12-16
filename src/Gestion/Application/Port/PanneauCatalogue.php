<?php

namespace App\Gestion\Application\Port;

/** Accès en lecture au catalogue des panneaux (site public / legacy) — le domaine ne connaît que cette interface. */
interface PanneauCatalogue
{
    public function trouver(int $panneauId): ?PanneauInfo;

    public function trouverParReference(string $reference): ?PanneauInfo;
}
