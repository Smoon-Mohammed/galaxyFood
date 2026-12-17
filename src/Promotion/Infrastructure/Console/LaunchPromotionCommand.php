<?php

namespace App\Promotion\Infrastructure\Console;

use App\Promotion\Application\LaunchPromotion;
use App\Shared\Domain\Money;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Le marketing n'a pas d'écran : il lance ses codes par cette commande. Exemple : app:promotion:lancer PIZZA5 5 */
#[AsCommand('app:promotion:lancer', 'Lance un code promo qui retire un montant fixe en euros')]
final class LaunchPromotionCommand extends Command
{
    public function __construct(private readonly LaunchPromotion $launchPromotion)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('code', InputArgument::REQUIRED, 'Le code, par exemple PIZZA5')
            ->addArgument('montant', InputArgument::REQUIRED, 'Le montant retiré, en euros, par exemple 5 ou 2,50');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $amount = str_replace(',', '.', (string) $input->getArgument('montant'));
        if (1 !== preg_match('/^\d{1,4}(\.\d{1,2})?$/D', $amount)) {
            $io->error('Indiquez un montant en euros, par exemple 5 ou 2,50.');

            return Command::INVALID;
        }

        try {
            $promotion = ($this->launchPromotion)((string) $input->getArgument('code'), Money::fromCents((int) round(100 * (float) $amount)));
        } catch (\DomainException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }
        $io->success(sprintf('Le code %s retire %s.', $promotion->getCode(), $promotion->getAmount()->format()));

        return Command::SUCCESS;
    }
}
