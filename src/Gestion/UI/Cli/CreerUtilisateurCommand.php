<?php

namespace App\Gestion\UI\Cli;

use App\Gestion\Application\Equipe\GererEquipe;
use App\Gestion\Domain\Exception\DomainException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:gestion:creer-utilisateur', description: 'Crée un compte du backoffice (premier accès direction, dépannage).')]
final class CreerUtilisateurCommand extends Command
{
    public function __construct(private readonly GererEquipe $equipe)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED)
            ->addArgument('nom', InputArgument::REQUIRED)
            ->addArgument('role', InputArgument::OPTIONAL, 'ROLE_DIRECTION | ROLE_COMMERCIAL | ROLE_OPERATION', 'ROLE_DIRECTION');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $mdp = (string) $io->askHidden('Mot de passe (8 caractères minimum)');
        try {
            $u = $this->equipe->creer((string) $input->getArgument('email'), (string) $input->getArgument('nom'), '', $mdp, (string) $input->getArgument('role'));
        } catch (DomainException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
        $io->success(sprintf('Compte créé : %s (%s)', $u['email'], $u['role']));

        return Command::SUCCESS;
    }
}
