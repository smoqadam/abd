<?php

namespace App\Entity;

use App\Repository\BookRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\Table(name: 'books')]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $title = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $author = null;

    #[ORM\Column(type: 'string', length: 500, nullable: true)]
    private ?string $coverUrl = null;

    #[ORM\Column(type: 'string', length: 500, unique: true)]
    private ?string $bookUrl = null;

    #[ORM\Column(type: 'string', length: 255)]
    private ?string $sourceSite = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $scrapedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function setAuthor(?string $author): self
    {
        $this->author = $author;
        return $this;
    }

    public function getCoverUrl(): ?string
    {
        return $this->coverUrl;
    }

    public function setCoverUrl(?string $coverUrl): self
    {
        $this->coverUrl = $coverUrl;
        return $this;
    }

    public function getBookUrl(): ?string
    {
        return $this->bookUrl;
    }

    public function setBookUrl(string $bookUrl): self
    {
        $this->bookUrl = $bookUrl;
        return $this;
    }

    public function getSourceSite(): ?string
    {
        return $this->sourceSite;
    }

    public function setSourceSite(string $sourceSite): self
    {
        $this->sourceSite = $sourceSite;
        return $this;
    }

    public function getScrapedAt(): ?\DateTimeInterface
    {
        return $this->scrapedAt;
    }

    public function setScrapedAt(\DateTimeInterface $scrapedAt): self
    {
        $this->scrapedAt = $scrapedAt;
        return $this;
    }
}
