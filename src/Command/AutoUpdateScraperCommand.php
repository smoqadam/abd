<?php

namespace App\Command;

use App\Message\ScrapeWebsiteMessage;
use App\Repository\ScraperStateRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Messenger\MessageBusInterface;

#[AsCommand(
    name: 'app:auto-update',
    description: 'Automatically check all sites for new content (last 5 pages)',
)]
class AutoUpdateScraperCommand extends Command
{
    private const SITES = [
        'goldenaudiobook.net',
        'hdaudiobooks.net',
        'hotaudiobooks.com',
        'appaudiobooks.net',
        'bookaudiobook.net',
        'fulllengthaudiobooks.net',
        'bigaudiobooks.net',
    ];

    public function __construct(
        private readonly MessageBusInterface $messageBus,
        private readonly ScraperStateRepository $scraperStateRepository
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('interval', 'i', InputOption::VALUE_REQUIRED, 'Check interval in minutes (for daemon mode)', 60)
            ->addOption('daemon', 'd', InputOption::VALUE_NONE, 'Run as daemon (continuous mode)')
            ->addOption('pages', 'p', InputOption::VALUE_REQUIRED, 'Number of pages to check', 5);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $daemon = $input->getOption('daemon');
        $interval = (int) $input->getOption('interval');
        $pagesToCheck = (int) $input->getOption('pages');

        if ($daemon) {
            $io->info("Starting auto-update daemon (checking every {$interval} minutes, {$pagesToCheck} pages per site)");
            $io->note('Press Ctrl+C to stop');

            while (true) {
                $this->performUpdate($io, $pagesToCheck);
                $io->text("Sleeping for {$interval} minutes...");
                sleep($interval * 60);
            }
        } else {
            $io->title('Auto-update: Checking for new content');
            $this->performUpdate($io, $pagesToCheck);
            $io->success('Auto-update completed!');
        }

        return Command::SUCCESS;
    }

    private function performUpdate(SymfonyStyle $io, int $pagesToCheck): void
    {
        $io->text(sprintf('[%s] Starting update check...', date('Y-m-d H:i:s')));

        $queuedSites = 0;

        foreach (self::SITES as $siteName) {
            // Get or create scraper state
            $state = $this->scraperStateRepository->findOrCreateForSite($siteName);

            // Skip if scraping is disabled
            if (!$state->isScrapingEnabled()) {
                $io->text("  - Skipping {$siteName} (disabled)");
                continue;
            }

            // Check last N pages
            $lastPage = $state->getLastScrapedPage();
            $startPage = max(1, $lastPage - ($pagesToCheck - 1));

            // Queue scraping job
            $this->messageBus->dispatch(new ScrapeWebsiteMessage(
                siteName: $siteName,
                startPage: $startPage,
                maxPages: $pagesToCheck,
                isFullScan: false
            ));

            $io->text("  - Queued {$siteName} (pages {$startPage}-" . ($startPage + $pagesToCheck - 1) . ")");
            $queuedSites++;
        }

        $io->text(sprintf('[%s] Queued %d sites for update check', date('Y-m-d H:i:s'), $queuedSites));
    }
}
