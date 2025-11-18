<?php

namespace App\Entity;

use App\Repository\ScraperStateRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ScraperStateRepository::class)]
#[ORM\Table(name: 'scraper_states')]
class ScraperState
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255, unique: true)]
    private ?string $siteName = null;

    #[ORM\Column(type: 'integer')]
    private int $lastScrapedPage = 0;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $lastScrapedAt = null;

    #[ORM\Column(type: 'integer')]
    private int $totalBooksScraped = 0;

    #[ORM\Column(type: 'boolean')]
    private bool $scrapingEnabled = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSiteName(): ?string
    {
        return $this->siteName;
    }

    public function setSiteName(string $siteName): self
    {
        $this->siteName = $siteName;
        return $this;
    }

    public function getLastScrapedPage(): int
    {
        return $this->lastScrapedPage;
    }

    public function setLastScrapedPage(int $lastScrapedPage): self
    {
        $this->lastScrapedPage = $lastScrapedPage;
        return $this;
    }

    public function getLastScrapedAt(): ?\DateTimeInterface
    {
        return $this->lastScrapedAt;
    }

    public function setLastScrapedAt(\DateTimeInterface $lastScrapedAt): self
    {
        $this->lastScrapedAt = $lastScrapedAt;
        return $this;
    }

    public function getTotalBooksScraped(): int
    {
        return $this->totalBooksScraped;
    }

    public function setTotalBooksScraped(int $totalBooksScraped): self
    {
        $this->totalBooksScraped = $totalBooksScraped;
        return $this;
    }

    public function incrementTotalBooksScraped(int $count = 1): self
    {
        $this->totalBooksScraped += $count;
        return $this;
    }

    public function isScrapingEnabled(): bool
    {
        return $this->scrapingEnabled;
    }

    public function setScrapingEnabled(bool $scrapingEnabled): self
    {
        $this->scrapingEnabled = $scrapingEnabled;
        return $this;
    }
}
