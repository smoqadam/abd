<?php

namespace App\MessageHandler;

use App\Entity\Book;
use App\Message\ScrapeWebsiteMessage;
use App\Repository\BookRepository;
use App\Repository\ScraperStateRepository;
use App\Service\Scraper\AppAudiobooksScraper;
use App\Service\Scraper\BigAudiobooksScraper;
use App\Service\Scraper\BookAudiobookScraper;
use App\Service\Scraper\FullLengthAudiobooksScraper;
use App\Service\Scraper\GoldenAudiobookScraper;
use App\Service\Scraper\HdAudiobooksScraper;
use App\Service\Scraper\HotAudiobooksScraper;
use App\Service\Scraper\ScraperInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class ScrapeWebsiteMessageHandler
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly ScraperStateRepository $scraperStateRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    public function __invoke(ScrapeWebsiteMessage $message): void
    {
        $siteName = $message->getSiteName();
        $scraper = $this->getScraperForSite($siteName);

        if (!$scraper) {
            $this->logger->error('Unknown scraper site', ['site' => $siteName]);
            return;
        }

        try {
            $this->logger->info('Starting scrape', [
                'site' => $siteName,
                'start_page' => $message->getStartPage(),
                'max_pages' => $message->getMaxPages(),
                'is_full_scan' => $message->isFullScan()
            ]);

            // Get or create scraper state
            $state = $this->scraperStateRepository->findOrCreateForSite($siteName);

            // If full scan, reset state
            if ($message->isFullScan()) {
                $this->scraperStateRepository->resetSite($siteName);
                $state = $this->scraperStateRepository->findOrCreateForSite($siteName);
            }

            // Scrape the site
            $result = $scraper->scrapeListings(
                $message->getStartPage(),
                $message->getMaxPages()
            );

            $books = $result['books'] ?? $result;
            $lastPage = $result['lastPage'] ?? $message->getStartPage();

            // Check which URLs already exist
            $urls = array_column($books, 'bookUrl');
            $existingUrls = $this->bookRepository->findExistingUrls($urls);

            $newBooksCount = 0;
            foreach ($books as $bookData) {
                if (!in_array($bookData['bookUrl'], $existingUrls)) {
                    $book = new Book();
                    $book->setTitle($bookData['title']);
                    $book->setAuthor($bookData['author'] ?? 'Unknown');
                    $book->setCoverUrl($bookData['coverUrl'] ?? null);
                    $book->setBookUrl($bookData['bookUrl']);
                    $book->setSourceSite($siteName);
                    $book->setScrapedAt(new \DateTime());

                    $this->bookRepository->save($book);
                    $newBooksCount++;
                }
            }

            // Update scraper state
            $state->setLastScrapedPage($lastPage);
            $state->setLastScrapedAt(new \DateTime());
            $state->incrementTotalBooksScraped($newBooksCount);
            $this->scraperStateRepository->save($state);

            $this->logger->info('Scraping completed', [
                'site' => $siteName,
                'total_found' => count($books),
                'new_books' => $newBooksCount,
                'last_page' => $lastPage
            ]);

        } catch (\Exception $e) {
            $this->logger->error('Scraping failed', [
                'site' => $siteName,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e; // Re-throw for Messenger retry mechanism
        }
    }

    private function getScraperForSite(string $siteName): ?ScraperInterface
    {
        return match ($siteName) {
            'goldenaudiobook.net' => new GoldenAudiobookScraper(),
            'hdaudiobooks.net' => new HdAudiobooksScraper(),
            'hotaudiobooks.com' => new HotAudiobooksScraper(),
            'appaudiobooks.net' => new AppAudiobooksScraper(),
            'bookaudiobook.net' => new BookAudiobookScraper(),
            'fulllengthaudiobooks.net' => new FullLengthAudiobooksScraper(),
            'bigaudiobooks.net' => new BigAudiobooksScraper(),
            default => null,
        };
    }
}
