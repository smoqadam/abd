<?php

namespace App\Service\Scraper;

interface ScraperInterface
{
    /**
     * Scrape listing pages and return array of books
     *
     * @param int $startPage Starting page number (1-based)
     * @param int $maxPages Maximum number of pages to scrape
     * @return array Array with 'books' and 'lastPage' keys
     */
    public function scrapeListings(int $startPage = 1, int $maxPages = 10): array;

    /**
     * Scrape book detail page and return audio URLs
     *
     * @param string $url Book detail page URL
     * @return array Array of audio file URLs
     */
    public function scrapeBookPage(string $url): array;

    /**
     * Get the site name
     *
     * @return string Site name
     */
    public function getSiteName(): string;
}
