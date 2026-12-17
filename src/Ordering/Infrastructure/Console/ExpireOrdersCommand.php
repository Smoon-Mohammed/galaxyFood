<?php

namespace App\Ordering\Infrastructure\Console;

use App\Ordering\Application\ExpireUnansweredOrders;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** À lancer chaque minute (cron) pour que les clients soient remboursés même si personne n'ouvre le site. */
#[AsCommand('app:commandes:expirer', 'Annule les commandes restées 3 minutes sans réponse du restaurant')]
final class ExpireOrdersCommand extends Command
{
    public function __construct(private readonly ExpireUnansweredOrders $expireOrders)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(sprintf('%d commande(s) annulée(s).', ($this->expireOrders)()));

        return Command::SUCCESS;
    }
}
