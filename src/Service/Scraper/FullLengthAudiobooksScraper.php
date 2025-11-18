<?php

namespace App\Service\Scraper;

class FullLengthAudiobooksScraper extends AbstractScraper
{
    private const BASE_URL = 'https://fulllengthaudiobooks.net';
    private const SITE_NAME = 'fulllengthaudiobooks.net';

    protected string $baseUrl = self::BASE_URL;

    public function scrapeListings(int $startPage = 1, int $maxPages = 10): array
    {
        $allBooks = [];
        $client = $this->createClient();
        $currentPage = $startPage;
        $lastPageScraped = $startPage;
        $pagesScraped = 0;
        $currentUrl = self::BASE_URL;

        try {
            // Navigate to the start page if it's not page 1
            if ($startPage > 1) {
                // Navigate through pages to reach the start page
                $crawler = $client->request('GET', $currentUrl);
                $client->waitFor('.post', 10);

                for ($i = 1; $i < $startPage; $i++) {
                    if ($this->hasNextPage($crawler)) {
                        $currentUrl = $this->getNextPageUrl($crawler);
                        if ($currentUrl) {
                            $crawler = $client->request('GET', $currentUrl);
                            $client->waitFor('.post', 10);
                        } else {
                            break;
                        }
                    } else {
                        break;
                    }
                }
            }

            while ($pagesScraped < $maxPages) {
                $crawler = $client->request('GET', $currentUrl);
                $client->waitFor('.post', 10);

                $pageBooks = $this->extractBooksFromPage($crawler);

                // If no books found, we've reached the end
                if (empty($pageBooks)) {
                    break;
                }

                $allBooks = array_merge($allBooks, $pageBooks);
                $lastPageScraped = $currentPage;
                $pagesScraped++;

                if ($this->hasNextPage($crawler)) {
                    $nextUrl = $this->getNextPageUrl($crawler);
                    if ($nextUrl && $nextUrl !== $currentUrl) {
                        $currentUrl = $nextUrl;
                        $currentPage++;
                        sleep(1);
                    } else {
                        break;
                    }
                } else {
                    break;
                }
            }

        } catch (\Exception $e) {
            // Handle error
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
            $client->waitFor('audio, .audio-player', 5);

            $crawler->filter('audio')->each(function ($node) use (&$audioUrls) {
                $src = $this->safeGetAttribute($node, 'src');
                if ($src) {
                    $audioUrls[] = $src;
                }

                $node->filter('source')->each(function ($source) use (&$audioUrls) {
                    $src = $this->safeGetAttribute($source, 'src');
                    if ($src) {
                        $audioUrls[] = $src;
                    }
                });
            });

            $crawler->filter('a[href$=".mp3"], a[href$=".m4a"], a[href$=".m4b"]')->each(function ($node) use (&$audioUrls) {
                $href = $this->safeGetAttribute($node, 'href');
                if ($href) {
                    $audioUrls[] = $href;
                }
            });

        } catch (\Exception $e) {
            // Handle error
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
