<?php

namespace App\Controller;

use App\Message\ScrapeWebsiteMessage;
use App\Repository\ScraperStateRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;

class ScraperController extends AbstractController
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

    #[Route('/scrape', name: 'scrape')]
    public function scrapeAll(
        Request $request,
        MessageBusInterface $messageBus,
        ScraperStateRepository $scraperStateRepository
    ): Response {
        $fullRescan = $request->query->getBoolean('full', false);

        $queuedSites = 0;

        foreach (self::SITES as $siteName) {
            // Get or create scraper state
            $state = $scraperStateRepository->findOrCreateForSite($siteName);

            // Skip if scraping is disabled for this site
            if (!$state->isScrapingEnabled()) {
                continue;
            }

            // Determine start page and max pages
            if ($fullRescan) {
                // Full rescan: start from page 1, scrape many pages
                $startPage = 1;
                $maxPages = 100; // Scrape up to 100 pages for full scan
            } else {
                // Incremental: check last 5 pages
                $lastPage = $state->getLastScrapedPage();
                $startPage = max(1, $lastPage - 4); // Go back 4 pages to ensure overlap
                $maxPages = 5;
            }

            // Dispatch async scraping job
            $messageBus->dispatch(new ScrapeWebsiteMessage(
                siteName: $siteName,
                startPage: $startPage,
                maxPages: $maxPages,
                isFullScan: $fullRescan
            ));

            $queuedSites++;
        }

        $message = $fullRescan
            ? "Full rescan started for {$queuedSites} sites! Scraping in background..."
            : "Incremental scrape queued for {$queuedSites} sites (checking last 5 pages each)";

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
