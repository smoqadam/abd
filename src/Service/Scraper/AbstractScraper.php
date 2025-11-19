<?php

namespace App\Service\Scraper;

use Symfony\Component\Panther\Client;

abstract class AbstractScraper implements ScraperInterface
{
    // Maximum number of pages to scrape per incremental run
    protected int $incrementalMaxPages = 10;

    // Base URL for the site (to be defined by child classes)
    protected string $baseUrl = '';

    /**
     * Get URL for a specific page number
     * Override this in child classes if pagination uses different format
     */
    protected function getPageUrl(int $pageNumber): string
    {
        if ($pageNumber === 1) {
            return $this->baseUrl;
        }
        return $this->baseUrl . '/page/' . $pageNumber . '/';
    }

    protected function createClient(): Client
    {
        $options = [
            '--headless',
            '--disable-gpu',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            '--disable-setuid-sandbox',
            '--disable-web-security',
            '--window-size=1920,1080',
        ];

        // Use custom Chrome binary if specified (for Docker)
        $arguments = [];
        if ($chromeBinary = getenv('PANTHER_CHROME_BINARY')) {
            $arguments['connection_timeout_in_ms'] = 10000;
            $arguments['request_timeout_in_ms'] = 30000;
        }

        return Client::createChromeClient(null, $options, $arguments);
    }

    protected function safeGetText($element): ?string
    {
        try {
            return $element ? trim($element->text()) : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function safeGetAttribute($element, string $attribute): ?string
    {
        try {
            return $element ? $element->getAttribute($attribute) : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * Extract books from a page
     */
    protected function extractBooksFromPage($crawler): array
    {
        $books = [];

        $crawler->filter('.post')->each(function ($node) use (&$books) {
            try {
                $titleElement = $node->filter('h2 a, .post-title a, h3 a, .entry-title a')->first();
                $title = $this->safeGetText($titleElement);
                $bookUrl = $this->safeGetAttribute($titleElement, 'href');

                $coverElement = $node->filter('img')->first();
                $coverUrl = $this->safeGetAttribute($coverElement, 'src');

                // Try data-src for lazy loaded images
                if (!$coverUrl) {
                    $coverUrl = $this->safeGetAttribute($coverElement, 'data-src');
                }

                $authorElement = $node->filter('.post-meta, .author, .entry-meta, p')->first();
                $author = $this->safeGetText($authorElement);

                if ($title && $bookUrl) {
                    $books[] = [
                        'title' => $title,
                        'author' => $author ?: 'Unknown',
                        'coverUrl' => $coverUrl,
                        'bookUrl' => $bookUrl,
                    ];
                }
            } catch (\Exception $e) {
                // Skip this book if there's an error
            }
        });

        return $books;
    }

    /**
     * Check if next page exists
     */
    protected function hasNextPage($crawler): bool
    {
        try {
            // Common pagination selectors
            $nextLink = $crawler->filter('.next, .next-page, a.next, .pagination .next, .pagination .cv-pageitem-next a, .nav-next a, .nav-links .next')->first();
            return $nextLink->count() > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Get next page URL
     */
    protected function getNextPageUrl($crawler): ?string
    {
        try {
            // Fixed: Added missing comma between selectors
            $nextLink = $crawler->filter('.next, .next-page, a.next, .pagination .next, .pagination .cv-pageitem-next a, .nav-next a, .nav-links .next')->first();
            return $this->safeGetAttribute($nextLink, 'href');
        } catch (\Exception $e) {
            return null;
        }
    }
}
