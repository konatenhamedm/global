<?php

namespace App\Shared\UI\Cli;

use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Les fixtures sont disponibles en production pour charger des données de démonstration, mais sans l'option --append
 * la commande VIDERAIT toute la base : on la refuse.
 */
final class ProtegerFixturesEnProduction implements EventSubscriberInterface
{
    public function __construct(private readonly string $environnement)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [ConsoleEvents::COMMAND => 'avant'];
    }

    public function avant(ConsoleCommandEvent $e): void
    {
        $cmd = $e->getCommand();
        if ($this->environnement === 'prod' && $cmd?->getName() === 'doctrine:fixtures:load' && !$e->getInput()->getOption('append')) {
            $e->getOutput()->writeln('<error>Refusé en production : sans --append, doctrine:fixtures:load supprimerait toutes les données.</error>');
            $e->disableCommand();
        }
    }
}
