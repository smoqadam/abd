<?php

namespace App\Command;

use App\Entity\Book;
use App\Repository\BookRepository;
use App\Service\Scraper\GoldenAudiobookScraper;
use App\Service\Scraper\HdAudiobooksScraper;
use App\Service\Scraper\HotAudiobooksScraper;
use App\Service\Scraper\AppAudiobooksScraper;
use App\Service\Scraper\BookAudiobookScraper;
use App\Service\Scraper\FullLengthAudiobooksScraper;
use App\Service\Scraper\BigAudiobooksScraper;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:scrape-audiobooks',
    description: 'Scrapes audiobooks from all configured sites',
)]
class ScrapeAudiobooksCommand extends Command
{
    public function __construct(
        private BookRepository $bookRepository
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Audiobook Scraper');
        $io->text('Starting to scrape audiobooks from all sites...');

        $scrapers = [
            new GoldenAudiobookScraper(),
            // new HdAudiobooksScraper(),
            // new HotAudiobooksScraper(),
            new AppAudiobooksScraper(),
            new BookAudiobookScraper(),
            // new FullLengthAudiobooksScraper(),
            new BigAudiobooksScraper(),
        ];

        $totalBooks = 0;
        $failedSites = [];

        foreach ($scrapers as $scraper) {
            $siteName = $scraper->getSiteName();
            $io->section("Scraping: {$siteName}");

            try {
                $io->text('Scraping multiple pages (up to 10 pages per site)...');
                $books = $scraper->scrapeListings();
                $siteBookCount = 0;
                $totalScraped = count($books);

                $io->text("Found {$totalScraped} books total, checking for new entries...");

                foreach ($books as $bookData) {
                    // Check if book already exists
                    if (!$this->bookRepository->bookExists($bookData['bookUrl'])) {
                        $book = new Book();
                        $book->setTitle($bookData['title']);
                        $book->setAuthor($bookData['author']);
                        $book->setCoverUrl($bookData['coverUrl']);
                        $book->setBookUrl($bookData['bookUrl']);
                        $book->setSourceSite($scraper->getSiteName());
                        $book->setScrapedAt(new \DateTime());

                        $this->bookRepository->save($book);
                        $siteBookCount++;
                        $totalBooks++;
                    }
                }

                $io->success("Scraped {$totalScraped} books, added {$siteBookCount} new books from {$siteName}");

            } catch (\Exception $e) {
                $failedSites[] = $siteName;
                $io->error("Failed to scrape {$siteName}: " . $e->getMessage());
            }
        }

        $io->newLine();
        $io->success("Scraping complete! Added {$totalBooks} new books to database.");

        if (!empty($failedSites)) {
            $io->warning('Failed to scrape the following sites:');
            $io->listing($failedSites);
        }

        return Command::SUCCESS;
    }
}
