<?php

namespace App\Message;

class ScrapeWebsiteMessage
{
    public function __construct(
        private readonly string $siteName,
        private readonly int $startPage = 1,
        private readonly int $maxPages = 10,
        private readonly bool $isFullScan = false
    ) {
    }

    public function getSiteName(): string
    {
        return $this->siteName;
    }

    public function getStartPage(): int
    {
        return $this->startPage;
    }

    public function getMaxPages(): int
    {
        return $this->maxPages;
    }

    public function isFullScan(): bool
    {
        return $this->isFullScan;
    }
}
