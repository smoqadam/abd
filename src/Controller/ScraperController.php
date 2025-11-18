<?php

namespace App\Controller;

use App\Entity\Book;
use App\Repository\BookRepository;
use App\Repository\ScraperStateRepository;
use App\Service\Scraper\GoldenAudiobookScraper;
use App\Service\Scraper\HdAudiobooksScraper;
use App\Service\Scraper\HotAudiobooksScraper;
use App\Service\Scraper\AppAudiobooksScraper;
use App\Service\Scraper\BookAudiobookScraper;
use App\Service\Scraper\FullLengthAudiobooksScraper;
use App\Service\Scraper\BigAudiobooksScraper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ScraperController extends AbstractController
{
    #[Route('/scrape', name: 'scrape')]
    public function scrapeAll(
        Request $request,
        BookRepository $bookRepository,
        ScraperStateRepository $scraperStateRepository
    ): Response {
        $fullRescan = $request->query->getBoolean('full', false);

        $scrapers = [
            new GoldenAudiobookScraper(),
            new HdAudiobooksScraper(),
            new HotAudiobooksScraper(),
            new AppAudiobooksScraper(),
            new BookAudiobookScraper(),
            new FullLengthAudiobooksScraper(),
            new BigAudiobooksScraper(),
        ];

        $totalBooks = 0;
        $totalPages = 0;

        foreach ($scrapers as $scraper) {
            try {
                $siteName = $scraper->getSiteName();

                // Get or create scraper state
                $state = $scraperStateRepository->findOrCreateForSite($siteName);

                // Skip if scraping is disabled for this site
                if (!$state->isScrapingEnabled()) {
                    continue;
                }

                // Determine start page
                $startPage = $fullRescan ? 1 : ($state->getLastScrapedPage() + 1);

                // If full rescan, reset the state
                if ($fullRescan) {
                    $scraperStateRepository->resetSite($siteName);
                }

                // Scrape with incremental approach (10 pages at a time by default)
                $result = $scraper->scrapeListings($startPage, 10);
                $books = $result['books'];
                $lastPage = $result['lastPage'];

                $newBooksCount = 0;
                foreach ($books as $bookData) {
                    // Check if book already exists
                    if (!$bookRepository->bookExists($bookData['bookUrl'])) {
                        $book = new Book();
                        $book->setTitle($bookData['title']);
                        $book->setAuthor($bookData['author']);
                        $book->setCoverUrl($bookData['coverUrl']);
                        $book->setBookUrl($bookData['bookUrl']);
                        $book->setSourceSite($siteName);
                        $book->setScrapedAt(new \DateTime());

                        $bookRepository->save($book);
                        $newBooksCount++;
                        $totalBooks++;
                    }
                }

                // Update scraper state
                $state->setLastScrapedPage($lastPage);
                $state->setLastScrapedAt(new \DateTime());
                $state->incrementTotalBooksScraped($newBooksCount);
                $scraperStateRepository->save($state);

                $totalPages += ($lastPage - $startPage + 1);

            } catch (\Exception $e) {
                // Continue with next scraper if one fails
                $this->addFlash('error', "Error scraping {$scraper->getSiteName()}: " . $e->getMessage());
            }
        }

        $message = $fullRescan
            ? "Full rescan: Scraped {$totalBooks} new books from {$totalPages} pages!"
            : "Incremental scrape: Found {$totalBooks} new books from {$totalPages} pages!";

        $this->addFlash('success', $message);

        return $this->redirectToRoute('home');
    }

    #[Route('/scrape/reset', name: 'scrape_reset')]
    public function resetScraperStates(ScraperStateRepository $scraperStateRepository): Response
    {
        $scraperStateRepository->resetAll();
        $this->addFlash('success', 'All scraper states have been reset. Next scrape will start from page 1.');

        return $this->redirectToRoute('home');
    }
}
