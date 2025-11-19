<?php

namespace App\Service\Scraper;

class GoldenAudiobookScraper extends AbstractScraper
{
    private const BASE_URL = 'https://goldenaudiobook.net';
    private const SITE_NAME = 'goldenaudiobook.net';

    protected string $baseUrl = self::BASE_URL;

    public function scrapeListings(int $startPage = 1, int $maxPages = 10): array
    {
        $allBooks = [];
        $client = $this->createClient();
        $currentPage = $startPage;
        $lastPageScraped = $startPage;
        $pagesScraped = 0;

        try {
            while ($pagesScraped < $maxPages) {
                $currentUrl = $this->getPageUrl($currentPage);

                // Scrape current page
                $crawler = $client->request('GET', $currentUrl);

                // Wait for content to load with timeout
                try {
                    $client->waitFor('.post', 10);
                } catch (\Exception $e) {
                    // Timeout or element not found - likely reached end
                    break;
                }

                // Extract books from this page
                $pageBooks = $this->extractBooksFromPage($crawler);

                // If no books found, we've reached the end
                if (empty($pageBooks)) {
                    break;
                }

                $allBooks = array_merge($allBooks, $pageBooks);
                $lastPageScraped = $currentPage;
                $pagesScraped++;

                // Check if there's a next page
                if (!$this->hasNextPage($crawler)) {
                    break;
                }

                $currentPage++;

                // Small delay to avoid hammering the server
                sleep(1);
            }

        } catch (\Exception $e) {
            // If we scraped at least one page, return what we have
            // Otherwise re-throw
            if ($pagesScraped === 0) {
                throw $e;
            }
        } finally {
            $client->quit();
        }

        return [
            'books' => $allBooks,
            'lastPage' => $lastPageScraped,
        ];
    }

    public function scrapeBookPage(string $url): array
    {
        $audioUrls = [];
        $client = $this->createClient();

        try {
            $crawler = $client->request('GET', $url);

            // Wait for audio elements to load
            $client->waitFor('audio, .audio-player', 5);

            // Find all audio tags and their source URLs
            $crawler->filter('audio')->each(function ($node) use (&$audioUrls) {
                // Try to get src from audio tag directly
                $src = $this->safeGetAttribute($node, 'src');
                if ($src) {
                    $audioUrls[] = $src;
                }

                // Or from source tags inside audio
                $node->filter('source')->each(function ($source) use (&$audioUrls) {
                    $src = $this->safeGetAttribute($source, 'src');
                    if ($src) {
                        $audioUrls[] = $src;
                    }
                });
            });

            // Also check for direct links to audio files
            $crawler->filter('a[href$=".mp3"], a[href$=".m4a"], a[href$=".m4b"]')->each(function ($node) use (&$audioUrls) {
                $href = $this->safeGetAttribute($node, 'href');
                if ($href) {
                    $audioUrls[] = $href;
                }
            });

        } catch (\Exception $e) {
            // Log error or handle it
        } finally {
            $client->quit();
        }

        return array_unique($audioUrls);
    }

    public function getSiteName(): string
    {
        return self::SITE_NAME;
    }
}
