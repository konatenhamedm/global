<?php

namespace App\Gestion\UI\Cli;

use App\Gestion\Infrastructure\Referentiel\ChargeurReferentiel;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:referentiel:charger', description: 'Charge les données de référence (paramétrage) manquantes ; sans risque, rien n\'est écrasé.')]
final class ChargerReferentielCommand extends Command
{
    public function __construct(private readonly ChargeurReferentiel $chargeur, private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->chargeur->charger($this->em);
        (new SymfonyStyle($input, $output))->success('Référentiel à jour (pays, villes, réseaux, types, tailles, éclairages, civilités, fonctions…).');

        return Command::SUCCESS;
    }
}
